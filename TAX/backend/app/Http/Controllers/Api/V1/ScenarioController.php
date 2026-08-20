<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Tax\BorrowerType;
use App\Domain\Tax\Money;
use App\Domain\Tax\ScenarioEngine;
use App\Domain\Tax\ScenarioInput;
use App\Domain\Tax\ScenarioResult;
use App\Domain\TaxRules\TaxRuleNotFoundException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreScenarioCalculationRequest;
use DateTimeImmutable;
use Illuminate\Http\JsonResponse;

/**
 * The loan-optimisation scenario calculator (K §10). A pure computation over
 * SARS rules — no tenant data is read or written — so it is gated only by the
 * `tax:read` ability.
 */
class ScenarioController extends Controller
{
    public function __construct(private readonly ScenarioEngine $engine)
    {
    }

    public function store(StoreScenarioCalculationRequest $request): JsonResponse
    {
        $validated = $request->validated();

        try {
            $scenarios = $this->engine->analyse(new ScenarioInput(
                principalCents: Money::toCents($validated['principal']),
                contractualRateBps: $validated['contractual_rate_bps'],
                userDefinedRateBps: $validated['user_defined_rate_bps'],
                from: new DateTimeImmutable($validated['from']),
                to: new DateTimeImmutable($validated['to']),
                asOf: new DateTimeImmutable($validated['as_of']),
                taxYear: $validated['tax_year'],
                ageBand: $validated['age_band'],
                employmentIncomeCents: Money::toCents($validated['employment_income'] ?? '0'),
                otherTaxableIncomeCents: Money::toCents($validated['other_taxable_income'] ?? '0'),
                donationsAlreadyUsingExemptionCents: Money::toCents($validated['donations_already_using_exemption'] ?? '0'),
                connectedPerson: $validated['connected_person'] ?? null,
                borrowerType: BorrowerType::from($validated['borrower_type']),
            ));
        } catch (TaxRuleNotFoundException $e) {
            abort(422, $e->getMessage());
        }

        return response()->json([
            'data' => [
                'assumptions' => ScenarioResult::ASSUMPTIONS,
                'scenarios' => array_map(
                    static fn (ScenarioResult $s): array => [
                        'scenario' => $s->scenario,
                        'rate_bps' => $s->rateBps,
                        'annual_contractual_interest_cents' => $s->annualContractualInterestCents,
                        'company_interest_expense_cents' => $s->companyInterestExpenseCents,
                        'potential_company_tax_effect_cents' => $s->potentialCompanyTaxEffectCents,
                        'personal_interest_income_cents' => $s->personalInterestIncomeCents,
                        'personal_interest_exemption_used_cents' => $s->personalInterestExemptionUsedCents,
                        'additional_taxable_personal_income_cents' => $s->additionalTaxablePersonalIncomeCents,
                        'estimated_personal_income_tax_effect_cents' => $s->estimatedPersonalIncomeTaxEffectCents,
                        'section_7c_deemed_donation_cents' => $s->section7cDeemedDonationCents,
                        'donations_exemption_used_cents' => $s->donationsExemptionUsedCents,
                        'potential_donations_tax_cents' => $s->potentialDonationsTaxCents,
                        'net_company_cash_impact_cents' => $s->netCompanyCashImpactCents,
                        'net_personal_cash_impact_cents' => $s->netPersonalCashImpactCents,
                        'net_estimated_tax_impact_cents' => $s->netEstimatedTaxImpactCents,
                        'label' => $s->label->value,
                    ],
                    $scenarios,
                ),
            ],
        ]);
    }
}
