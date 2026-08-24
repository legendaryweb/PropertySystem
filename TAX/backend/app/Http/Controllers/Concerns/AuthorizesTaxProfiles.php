<?php

namespace App\Http\Controllers\Concerns;

use App\Domain\Auth\GrantLevel;
use App\Models\TaxProfile;
use App\Models\User;

trait AuthorizesTaxProfiles
{
    protected function profileVisibleTo(User $user, string $taxProfileId): TaxProfile
    {
        return TaxProfile::query()
            ->visibleTo($user)
            ->with(['entity', 'taxYear'])
            ->findOrFail($taxProfileId);
    }

    protected function profileWritableBy(User $user, string $taxProfileId): TaxProfile
    {
        $profile = $this->profileVisibleTo($user, $taxProfileId);
        $level = $profile->grantLevelFor($user);

        if ($level === null || ! $level->atLeast(GrantLevel::Integrate)) {
            abort(403, 'Writing tax facts requires an integrate grant or higher.');
        }

        return $profile;
    }
}
