<?php

namespace App\Infrastructure\TaxRules;

use App\Domain\TaxRules\AmbiguousRuleResolutionException;
use App\Domain\TaxRules\RuleCandidatePicker;
use App\Domain\TaxRules\RuleResolution;
use App\Domain\TaxRules\RuleStatus;
use App\Domain\TaxRules\RuleUnit;
use App\Domain\TaxRules\TaxRuleNotFoundException;
use App\Domain\TaxRules\TaxRuleRepository;
use App\Models\RuleProposal;
use App\Models\SarsTaxRule;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use InvalidArgumentException;

/**
 * Eloquent reader of `sars_tax_rules` (K §4.3). The only production class that
 * may query the table. Writes belong to the 6.8 approval path.
 */
final class EloquentTaxRuleRepository implements TaxRuleRepository
{
    public function get(string $ruleId, string $taxYear): RuleResolution
    {
        $rows = $this->resolvable()
            ->where('rule_id', $ruleId)
            ->where('tax_year', $taxYear)
            ->orderBy('id')
            ->get();

        $row = RuleCandidatePicker::pick(
            $this->candidates($rows),
            static function (int $count) use ($ruleId, $taxYear): never {
                throw AmbiguousRuleResolutionException::forTaxYear($ruleId, $taxYear, $count);
            },
            static function () use ($ruleId, $taxYear): never {
                throw TaxRuleNotFoundException::forTaxYear($ruleId, $taxYear);
            },
        );
        assert($row instanceof SarsTaxRule);

        return $this->resolve($row);
    }

    public function getOn(string $ruleId, DateTimeInterface $date): RuleResolution
    {
        $dateString = $date->format('Y-m-d');

        $rows = $this->resolvable()
            ->where('rule_id', $ruleId)
            ->where('effective_from', '<=', $dateString)
            ->where(function (Builder $q) use ($dateString): void {
                $q->whereNull('effective_to')->orWhere('effective_to', '>=', $dateString);
            })
            ->orderBy('id')
            ->get();

        $row = RuleCandidatePicker::pick(
            $this->candidates($rows),
            static function (int $count) use ($ruleId, $dateString): never {
                throw AmbiguousRuleResolutionException::forDate($ruleId, $dateString, $count);
            },
            static function () use ($ruleId, $dateString): never {
                throw TaxRuleNotFoundException::forDate($ruleId, $dateString);
            },
        );
        assert($row instanceof SarsTaxRule);

        return $this->resolve($row);
    }

    public function getOfficialInterestRate(string $currency, DateTimeInterface $date): RuleResolution
    {
        if (strtoupper($currency) !== 'ZAR') {
            throw new InvalidArgumentException(
                "Official rate is ZAR-only; received '{$currency}'."
            );
        }

        return $this->getOn('SECTION_7C_OFFICIAL_RATE', $date);
    }

    public function getPersonalIncomeTaxBracket(string $taxYear, int $taxableIncomeCents): RuleResolution
    {
        $resolution = $this->get('PERSONAL_INCOME_TAX_BRACKETS', $taxYear);
        $resolution->matchingBracket($taxableIncomeCents);

        return $resolution;
    }

    public function getPersonalInterestExemption(string $taxYear, string $ageBand): RuleResolution
    {
        $resolution = $this->get('PERSONAL_INTEREST_EXEMPTION', $taxYear);
        $bands = $resolution->ageBandTable();

        if (! isset($bands[$ageBand])) {
            throw new InvalidArgumentException(
                "Unknown age band '{$ageBand}' (expected under_65|65_and_over)."
            );
        }

        return new RuleResolution(
            ruleId: $resolution->ruleId,
            value: $bands[$ageBand],
            unit: RuleUnit::Zar->value,
            rowId: $resolution->rowId,
            taxYear: $resolution->taxYear,
            effectiveFrom: $resolution->effectiveFrom,
            effectiveTo: $resolution->effectiveTo,
            ruleName: $resolution->ruleName,
            sourceUrl: $resolution->sourceUrl,
        );
    }

    /**
     * Write the ACTIVE rule row for an approved proposal and close the row it
     * replaces (K §13, §4.2). The only production write to `sars_tax_rules`; it
     * is reached solely through the admin-gated approval endpoint.
     */
    public function activate(RuleProposal $proposal): SarsTaxRule
    {
        $cutoff = $proposal->effective_from->copy()->subDay();

        $target = SarsTaxRule::query()
            ->where('rule_id', $proposal->rule_id)
            ->where('status', RuleStatus::Active);

        // A proposal that names the row it replaces supersedes exactly that row
        // (same-period corrections). Otherwise the supersession is scoped to the
        // same tax_year (K §4.2 rule 4 — one ACTIVE row per (rule_id, scope)) so
        // adding a later year's rule never disturbs an earlier year's row.
        if ($proposal->supersedes_rule_id !== null) {
            $target->where('id', $proposal->supersedes_rule_id);
        } else {
            $target->where('tax_year', $proposal->tax_year)
                ->where('effective_from', '<', $proposal->effective_from);
        }

        $target->get()->each(function (SarsTaxRule $row) use ($cutoff): void {
            $row->update([
                'status' => RuleStatus::Superseded,
                // Close to the day before the new rule, but never before the
                // row's own start (a same-period correction closes to a
                // zero-length range rather than inverting it).
                'effective_to' => $cutoff->greaterThan($row->effective_from)
                    ? $cutoff
                    : $row->effective_from,
            ]);
        });

        return SarsTaxRule::query()->create([
            'rule_id' => $proposal->rule_id,
            'tax_type' => $proposal->tax_type,
            'rule_name' => $proposal->rule_name,
            'effective_from' => $proposal->effective_from,
            'effective_to' => $proposal->effective_to,
            'tax_year' => $proposal->tax_year,
            'value' => $proposal->value,
            'unit' => $proposal->unit,
            'calculation_method' => $proposal->calculation_method,
            'source_url' => $proposal->source_url,
            'source_document' => $proposal->source_document,
            'source_date' => $proposal->source_date,
            'retrieved_at' => now(),
            'status' => RuleStatus::Active,
            'confidence' => $proposal->confidence,
            'notes' => $proposal->notes,
            'supersedes_rule_id' => $proposal->supersedes_rule_id,
        ]);
    }

    /**
     * @return Builder<SarsTaxRule>
     */
    private function resolvable(): Builder
    {
        return SarsTaxRule::query()->whereIn('status', RuleStatus::resolvableValues());
    }

    /**
     * @param  Collection<int, SarsTaxRule>  $rows
     * @return list<array{status: string, row: SarsTaxRule}>
     */
    private function candidates(Collection $rows): array
    {
        $candidates = [];
        foreach ($rows as $row) {
            $candidates[] = [
                'status' => $row->status->value,
                'row' => $row,
            ];
        }

        return $candidates;
    }

    private function resolve(SarsTaxRule $row): RuleResolution
    {
        return new RuleResolution(
            ruleId: $row->rule_id,
            value: $row->value,
            unit: $row->unit->value,
            rowId: $row->id,
            taxYear: $row->tax_year,
            effectiveFrom: $row->effective_from->toDateString(),
            effectiveTo: $row->effective_to?->toDateString(),
            ruleName: $row->rule_name,
            sourceUrl: $row->source_url,
        );
    }
}
