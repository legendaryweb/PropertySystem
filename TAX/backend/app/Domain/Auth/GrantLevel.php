<?php

namespace App\Domain\Auth;

/**
 * Profile access grant levels (K §3.2).
 *
 * A grant is held by a user on a single tax profile. Levels are strictly
 * ordered — `view` is the weakest, `owner` the strongest — so a capability
 * check is expressed as "does this grant meet or exceed the required level?"
 *
 * `integrate` exists because the engine's value is cross-entity: a section 7C
 * calculation needs both the lender's and the borrower's profiles. `integrate`
 * lets a user pull a profile into a cross-profile calculation without gaining
 * write access to it (K §3.2).
 */
enum GrantLevel: string
{
    case View = 'view';
    case Integrate = 'integrate';
    case Admin = 'admin';
    case Owner = 'owner';

    /**
     * Hydrate a stored grant. `tryFrom()` TypeErrors on null or int, and
     * `value('grant_level')` is null when the user has no row.
     */
    public static function fromStored(mixed $level): ?self
    {
        if ($level instanceof self) {
            return $level;
        }

        if (is_string($level)) {
            return self::tryFrom($level);
        }

        return null;
    }

    public function atLeast(GrantLevel $required): bool
    {
        return $this->rank() >= $required->rank();
    }

    private function rank(): int
    {
        return match ($this) {
            self::View => 1,
            self::Integrate => 2,
            self::Admin => 3,
            self::Owner => 4,
        };
    }
}
