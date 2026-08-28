<?php

namespace Tests\Support;

use App\Domain\TaxRules\AmbiguousRuleResolutionException;
use App\Domain\TaxRules\RuleCandidatePicker;
use App\Domain\TaxRules\RuleResolution;
use App\Domain\TaxRules\RuleStatus;
use App\Domain\TaxRules\RuleUnit;
use App\Domain\TaxRules\TaxRuleNotFoundException;
use App\Domain\TaxRules\TaxRuleRepository;
use DateTimeInterface;
use InvalidArgumentException;
use JsonException;
use RuntimeException;

/**
 * Deterministic, offline stand-in for TaxRuleRepository (K §4.3, M §2.1).
 *
 * Reads the production catalogue at database/data/sars_tax_rules.json plus an
 * optional overlay of non-ACTIVE rows so unit tests can prove status filtering
 * without booting Laravel.
 */
final class FakeTaxRuleRepository implements TaxRuleRepository
{
    /** @var list<array<string, mixed>> */
    private array $rows = [];

    public function __construct(?string $cataloguePath = null, ?string $overlayPath = null)
    {
        $cataloguePath ??= dirname(__DIR__, 2).'/database/data/sars_tax_rules.json';
        $this->load($cataloguePath);

        if ($overlayPath !== null) {
            $this->load($overlayPath);
        }
    }

    public static function withNonActiveOverlay(): self
    {
        return new self(
            null,
            dirname(__DIR__).'/Fixtures/SarsRules/non_active.json',
        );
    }

    public function get(string $ruleId, string $taxYear): RuleResolution
    {
        $matches = array_values(array_filter(
            $this->resolvable(),
            static fn (array $row): bool => $row['rule_id'] === $ruleId && $row['tax_year'] === $taxYear,
        ));

        return $this->pick($matches, static function (int $count) use ($ruleId, $taxYear): never {
            throw AmbiguousRuleResolutionException::forTaxYear($ruleId, $taxYear, $count);
        }, static function () use ($ruleId, $taxYear): never {
            throw TaxRuleNotFoundException::forTaxYear($ruleId, $taxYear);
        });
    }

    public function getOn(string $ruleId, DateTimeInterface $date): RuleResolution
    {
        $dateString = $date->format('Y-m-d');
        $matches = array_values(array_filter(
            $this->resolvable(),
            static function (array $row) use ($ruleId, $dateString): bool {
                if ($row['rule_id'] !== $ruleId) {
                    return false;
                }
                if ($row['effective_from'] > $dateString) {
                    return false;
                }
                $to = $row['effective_to'];

                return $to === null || $to >= $dateString;
            },
        ));

        return $this->pick($matches, static function (int $count) use ($ruleId, $dateString): never {
            throw AmbiguousRuleResolutionException::forDate($ruleId, $dateString, $count);
        }, static function () use ($ruleId, $dateString): never {
            throw TaxRuleNotFoundException::forDate($ruleId, $dateString);
        });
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
     * @return list<array<string, mixed>>
     */
    private function resolvable(): array
    {
        $allowed = RuleStatus::resolvableValues();

        return array_values(array_filter(
            $this->rows,
            static fn (array $row): bool => in_array($row['status'], $allowed, true),
        ));
    }

    /**
     * @param  list<array<string, mixed>>  $matches
     * @param  callable(int): never  $ambiguous
     * @param  callable(): never  $missing
     */
    private function pick(array $matches, callable $ambiguous, callable $missing): RuleResolution
    {
        usort($matches, static fn (array $a, array $b): int => strcmp((string) $a['id'], (string) $b['id']));

        $candidates = [];
        foreach ($matches as $row) {
            $candidates[] = [
                'status' => (string) $row['status'],
                'row' => $row,
            ];
        }

        /** @var array<string, mixed> $chosen */
        $chosen = RuleCandidatePicker::pick($candidates, $ambiguous, $missing);

        return $this->toResolution($chosen);
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function toResolution(array $row): RuleResolution
    {
        $value = $row['value'];
        if (is_array($value)) {
            $value = json_encode($value, JSON_THROW_ON_ERROR);
        }

        return new RuleResolution(
            ruleId: $row['rule_id'],
            value: is_string($value) || $value === null ? $value : (string) $value,
            unit: $row['unit'],
            rowId: $row['id'],
            taxYear: $row['tax_year'],
            effectiveFrom: $row['effective_from'],
            effectiveTo: $row['effective_to'],
            ruleName: $row['rule_name'],
            sourceUrl: $row['source_url'] ?? null,
        );
    }

    private function load(string $path): void
    {
        if (! is_file($path)) {
            throw new RuntimeException("SARS fixture missing at {$path}.");
        }

        try {
            /** @var array{rows: list<array<string, mixed>>} $payload */
            $payload = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new RuntimeException("SARS fixture is not valid JSON: {$e->getMessage()}", 0, $e);
        }

        foreach ($payload['rows'] as $row) {
            $row['id'] = $this->syntheticId($row);
            $this->rows[] = $row;
        }
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function syntheticId(array $row): string
    {
        $seed = $row['rule_id'].'|'.$row['effective_from'].'|'.$row['status'];
        $hex = substr(hash('sha256', $seed), 0, 32);

        return sprintf(
            '%s-%s-%s-%s-%s',
            substr($hex, 0, 8),
            substr($hex, 8, 4),
            substr($hex, 12, 4),
            substr($hex, 16, 4),
            substr($hex, 20, 12),
        );
    }
}
