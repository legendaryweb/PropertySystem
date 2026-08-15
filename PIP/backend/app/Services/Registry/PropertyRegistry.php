<?php

namespace App\Services\Registry;

use App\Contracts\RegistryResolver;
use App\Models\Registry\RegistryProperty;
use App\Models\Registry\RegistryPropertyAlias;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The property registry engine (deliverable E §3).
 *
 * Applies the resolution rules of E §3.3 in order and stops at the first hit:
 *
 *   1. `(source, source_ref)` already seen         → exact
 *   2. `title_deed_number` matches                 → exact
 *   3. `(scheme_number, unit_number)` match        → strong
 *   4. `(scheme_name, unit_number, suburb)` match  → strong
 *   5. `(erf_number, municipality)` match          → strong
 *   6. nothing matches                             → mint a new uid
 *
 * Rules 3–5 compare normalised values (case-fold, collapse whitespace, strip
 * punctuation, drop noise words). There is deliberately no fuzzy address
 * matching — a bad merge is worse than a duplicate (E §3.3).
 */
class PropertyRegistry implements RegistryResolver
{
    /**
     * @param  array<string, mixed>  $claims
     * @return array{property_uid: string, matched: bool, resolved_by: string}
     */
    public function resolve(array $claims): array
    {
        return DB::transaction(function () use ($claims): array {
            $n = $this->normaliseClaims($claims);

            // Rule 1 — the caller's own identifier for this property.
            if ($n['source'] !== null && $n['source_ref'] !== null) {
                $uid = $this->aliasUid($n['source'], $n['source_ref']);
                if ($uid !== null) {
                    $this->recordAlias($uid, $claims, $n, 'exact', 1.0);

                    return $this->result($uid, true, 'exact');
                }
            }

            // Rule 2 — title deed number (strongest identity).
            if ($n['title_deed_number'] !== null) {
                $uid = $this->matchOne('title_deed_number_norm', $n['title_deed_number']);
                if ($uid !== null) {
                    $this->recordAlias($uid, $claims, $n, 'exact', 1.0);

                    return $this->result($uid, true, 'exact');
                }
            }

            // Rule 3 — sectional title scheme number + unit.
            if ($n['scheme_number'] !== null && $n['unit_number'] !== null) {
                $uid = $this->matchWhere([
                    'scheme_number_norm' => $n['scheme_number'],
                    'unit_number_norm' => $n['unit_number'],
                ]);
                if ($uid !== null) {
                    $this->recordAlias($uid, $claims, $n, 'strong', 0.9);

                    return $this->result($uid, true, 'strong');
                }
            }

            // Rule 4 — scheme name + unit + suburb.
            if ($n['scheme_name'] !== null && $n['unit_number'] !== null && $n['suburb'] !== null) {
                $uid = $this->matchWhere([
                    'scheme_name_norm' => $n['scheme_name'],
                    'unit_number_norm' => $n['unit_number'],
                    'suburb_norm' => $n['suburb'],
                ]);
                if ($uid !== null) {
                    $this->recordAlias($uid, $claims, $n, 'strong', 0.9);

                    return $this->result($uid, true, 'strong');
                }
            }

            // Rule 5 — erf number + municipality.
            if ($n['erf_number'] !== null && $n['municipality'] !== null) {
                $uid = $this->matchWhere([
                    'erf_number_norm' => $n['erf_number'],
                    'municipality_norm' => $n['municipality'],
                ]);
                if ($uid !== null) {
                    $this->recordAlias($uid, $claims, $n, 'strong', 0.9);

                    return $this->result($uid, true, 'strong');
                }
            }

            // Rule 6 — nothing matches: mint (or adopt a proposed uid from
            // reconciliation, E §3.6) and flag thin claims as low confidence.
            $uid = $this->mintUid($n['proposed_uid']);
            $this->createProperty($uid, $claims, $n);

            $confidence = $this->hasIdentity($claims) ? 0.7 : 0.3;
            $this->recordAlias($uid, $claims, $n, 'new', $confidence);

            return $this->result($uid, false, 'new');
        });
    }

    /**
     * @param  array<string, mixed>  $claims
     * @return array<string, string|null>
     */
    private function normaliseClaims(array $claims): array
    {
        return [
            'source' => $this->present($claims['source'] ?? null),
            'source_ref' => $this->present($claims['source_ref'] ?? null),
            'proposed_uid' => $this->present($claims['proposed_uid'] ?? null),
            'erf_number' => $this->normalise($claims['erf_number'] ?? null),
            'scheme_name' => $this->normalise($claims['scheme_name'] ?? null),
            'scheme_number' => $this->normalise($claims['scheme_number'] ?? null),
            'unit_number' => $this->normalise($claims['unit_number'] ?? null),
            'title_deed_number' => $this->normalise($claims['title_deed_number'] ?? null),
            'municipality' => $this->normalise($claims['municipality'] ?? null),
            'suburb' => $this->normalise($claims['suburb'] ?? null),
            'address' => $this->normalise($claims['address'] ?? null),
        ];
    }

    /**
     * Trim and convert empty input to null.
     */
    private function present(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    /**
     * E §3.3 normalisation: case-fold, strip punctuation, drop common noise
     * words ("unit", "estate", "complex", "no."), then concatenate the remaining
     * tokens. Concatenation removes whitespace ambiguity — "T1234/2020" and
     * "T 1234 / 2020" both become "t12342020" — without introducing fuzzy
     * matching. Names are compared through several fields at once (rules 3–5), so
     * a single-field concatenation cannot silently merge two different units.
     */
    private function normalise(mixed $value): ?string
    {
        $value = $this->present($value);

        if ($value === null) {
            return null;
        }

        $value = mb_strtolower($value);
        $value = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $value);
        $value = preg_replace('/\s+/u', ' ', trim($value));

        $noise = ['unit', 'units', 'estate', 'complex', 'no', 'number'];
        $words = array_values(array_filter(
            explode(' ', $value),
            fn (string $word): bool => $word !== '' && ! in_array($word, $noise, true),
        ));

        $normalised = implode('', $words);

        return $normalised === '' ? null : $normalised;
    }

    private function aliasUid(string $source, string $sourceRef): ?string
    {
        return RegistryPropertyAlias::query()
            ->where('source', $source)
            ->where('source_ref', $sourceRef)
            ->value('uid');
    }

    private function matchOne(string $column, string $value): ?string
    {
        return RegistryProperty::query()->where($column, $value)->value('uid');
    }

    /**
     * @param  array<string, string>  $columns
     */
    private function matchWhere(array $columns): ?string
    {
        $query = RegistryProperty::query();

        foreach ($columns as $column => $value) {
            $query->where($column, $value);
        }

        return $query->value('uid');
    }

    /**
     * Adopt a caller-supplied uid when minting new (reconciliation keeps PIP's
     * provisional uids stable — E §3.6), otherwise mint a UUIDv7.
     */
    private function mintUid(?string $proposed): string
    {
        if ($proposed !== null
            && Str::isUuid($proposed)
            && ! RegistryProperty::query()->where('uid', $proposed)->exists()) {
            return $proposed;
        }

        return (string) Str::uuid7();
    }

    /**
     * @param  array<string, mixed>  $claims
     * @param  array<string, string|null>  $n
     */
    private function createProperty(string $uid, array $claims, array $n): void
    {
        RegistryProperty::query()->create([
            'uid' => $uid,
            'erf_number' => $claims['erf_number'] ?? null,
            'scheme_name' => $claims['scheme_name'] ?? null,
            'scheme_number' => $claims['scheme_number'] ?? null,
            'unit_number' => $claims['unit_number'] ?? null,
            'title_deed_number' => $claims['title_deed_number'] ?? null,
            'municipality' => $claims['municipality'] ?? null,
            'suburb' => $claims['suburb'] ?? null,
            'normalised_address' => $n['address'],
            'erf_number_norm' => $n['erf_number'],
            'scheme_name_norm' => $n['scheme_name'],
            'scheme_number_norm' => $n['scheme_number'],
            'unit_number_norm' => $n['unit_number'],
            'title_deed_number_norm' => $n['title_deed_number'],
            'municipality_norm' => $n['municipality'],
            'suburb_norm' => $n['suburb'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $claims
     * @param  array<string, string|null>  $n
     */
    private function recordAlias(string $uid, array $claims, array $n, string $resolvedBy, float $confidence): void
    {
        $claimedIdentity = [
            'erf_number' => $claims['erf_number'] ?? null,
            'scheme_name' => $claims['scheme_name'] ?? null,
            'scheme_number' => $claims['scheme_number'] ?? null,
            'unit_number' => $claims['unit_number'] ?? null,
            'title_deed_number' => $claims['title_deed_number'] ?? null,
            'municipality' => $claims['municipality'] ?? null,
            'suburb' => $claims['suburb'] ?? null,
            'address' => $claims['address'] ?? null,
        ];

        $attributes = [
            'uid' => $uid,
            'claimed_identity' => $claimedIdentity,
            'confidence' => $confidence,
            'resolved_by' => $resolvedBy,
        ];

        if ($n['source'] !== null && $n['source_ref'] !== null) {
            // One alias row per external identifier; re-resolving updates it.
            RegistryPropertyAlias::query()->updateOrCreate(
                ['source' => $n['source'], 'source_ref' => $n['source_ref']],
                $attributes,
            );

            return;
        }

        RegistryPropertyAlias::query()->create([
            ...$attributes,
            'source' => null,
            'source_ref' => null,
        ]);
    }

    /**
     * @param  array<string, mixed>  $claims
     */
    private function hasIdentity(array $claims): bool
    {
        foreach (['erf_number', 'scheme_name', 'scheme_number', 'unit_number', 'title_deed_number', 'municipality', 'suburb'] as $key) {
            if ($this->present($claims[$key] ?? null) !== null) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array{property_uid: string, matched: bool, resolved_by: string}
     */
    private function result(string $uid, bool $matched, string $resolvedBy): array
    {
        return [
            'property_uid' => $uid,
            'matched' => $matched,
            'resolved_by' => $resolvedBy,
        ];
    }
}
