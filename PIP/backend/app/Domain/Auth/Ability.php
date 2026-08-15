<?php

namespace App\Domain\Auth;

/**
 * The PIP-enforced service-token ability vocabulary (deliverable D §4.2).
 *
 * Naming is `{system}:{capability}`. PIP only defines and enforces its own
 * abilities and the registry's; `pmd:*` / `tax:*` will be defined by those
 * systems when they exist, and are deliberately absent here.
 */
enum Ability: string
{
    case PipRead = 'pip:read';
    case PipWrite = 'pip:write';
    case PipIngest = 'pip:ingest';
    case RegistryResolve = 'registry:resolve';
}
