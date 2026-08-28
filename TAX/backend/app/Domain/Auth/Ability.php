<?php

namespace App\Domain\Auth;

/**
 * The TAX-enforced service-token ability vocabulary (deliverable D §4.2,
 * K §13.4).
 *
 * Naming is `{system}:{capability}`. TAX defines and enforces only its own
 * abilities; `pip:*` / `pmd:*` are defined by those systems. `tax:rules:propose`
 * is the only thing Hermes may hold — it can create PENDING_REVIEW proposals but
 * never write an ACTIVE rule (K §13.4).
 */
enum Ability: string
{
    case TaxRead = 'tax:read';
    case TaxWrite = 'tax:write';
    case TaxIngest = 'tax:ingest';
    case TaxRulesPropose = 'tax:rules:propose';
}
