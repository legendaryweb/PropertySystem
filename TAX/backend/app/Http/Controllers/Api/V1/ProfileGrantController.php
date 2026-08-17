<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Auth\GrantLevel;
use App\Http\Controllers\Controller;
use App\Http\Requests\ProfileGrant\StoreGrantRequest;
use App\Http\Resources\ProfileGrantResource;
use App\Models\ProfileGrant;
use App\Models\TaxProfile;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProfileGrantController extends Controller
{
    public function index(Request $request, string $taxProfile): AnonymousResourceCollection
    {
        $user = $request->user();

        $profile = TaxProfile::query()->visibleTo($user)->findOrFail($taxProfile);

        $this->requireAdmin($profile, $user);

        return ProfileGrantResource::collection(
            $profile->grants()->with('user')->get()
        );
    }

    public function store(StoreGrantRequest $request, string $taxProfile): ProfileGrantResource
    {
        $user = $request->user();

        $profile = TaxProfile::query()->visibleTo($user)->findOrFail($taxProfile);

        $this->requireAdmin($profile, $user);

        $grant = $profile->grants()->updateOrCreate(
            ['user_id' => $request->validated('user_id')],
            ['grant_level' => $request->validated('grant_level')],
        );

        return new ProfileGrantResource($grant->load('user'));
    }

    public function destroy(Request $request, string $taxProfile, string $user): JsonResponse
    {
        $actor = $request->user();

        $profile = TaxProfile::query()->visibleTo($actor)->findOrFail($taxProfile);

        $this->requireAdmin($profile, $actor);

        $targetUserId = (int) $user;

        // Ownership continuity (K §3.2): revoking the last owner would orphan
        // the profile. Transfer is a distinct owner action, not a revoke.
        if ($this->isLastOwner($profile, $targetUserId)) {
            abort(409, 'The last owner grant cannot be revoked.');
        }

        $profile->grants()->where('user_id', $targetUserId)->delete();

        return response()->json(['message' => 'Deleted']);
    }

    private function requireAdmin(TaxProfile $profile, User $user): void
    {
        if (! $profile->grantLevelFor($user)?->atLeast(GrantLevel::Admin)) {
            abort(403, 'Managing grants requires an admin or owner grant.');
        }
    }

    private function isLastOwner(TaxProfile $profile, int $userId): bool
    {
        $grant = $profile->grants()->where('user_id', $userId)->first();

        if ($grant === null || $grant->grant_level !== GrantLevel::Owner) {
            return false;
        }

        return $profile->grants()
            ->where('grant_level', GrantLevel::Owner->value)
            ->where('user_id', '!=', $userId)
            ->doesntExist();
    }
}
