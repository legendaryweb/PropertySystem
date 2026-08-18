<?php

namespace App\Infrastructure\TaxRules;

use App\Domain\TaxRules\AmbiguousRuleResolutionException;
use App\Domain\TaxRules\RuleCandidatePicker;
use App\Domain\TaxRules\RuleResolution;
use App\Domain\TaxRules\RuleStatus;
use App\Domain\TaxRules\TaxRuleNotFoundException;
use App\Domain\TaxRules\TaxRuleRepository;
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
