<?php

namespace App\Contracts;

/**
 * The property registry (deliverable E §3): the only component that mints
 * `property_uid`. PIP obtains uids through this contract, never by reaching into
 * `registry.*` tables directly, so the registry can be promoted to its own
 * database later with a connection/HTTP change rather than a code change.
 */
interface RegistryResolver
{
    /**
     * Resolve identity claims to a stable `property_uid`.
     *
     * @param  array<string, mixed>  $claims  source, source_ref, proposed_uid,
     *                                        erf_number, scheme_name, scheme_number,
     *                                        unit_number, title_deed_number,
     *                                        municipality, suburb, address
     * @return array{property_uid: string, matched: bool, resolved_by: string}
     */
    public function resolve(array $claims): array;
}
