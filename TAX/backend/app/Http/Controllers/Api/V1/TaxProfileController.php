<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Auth\GrantLevel;
use App\Http\Controllers\Controller;
use App\Http\Requests\TaxProfile\StoreTaxProfileRequest;
use App\Http\Requests\TaxProfile\UpdateTaxProfileRequest;
use App\Http\Resources\TaxProfileResource;
use App\Models\TaxEntity;
use App\Models\TaxProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TaxProfileController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        return TaxProfileResource::collection(
            $this->paginateOrAll(
                TaxProfile::query()->visibleTo($request->user())->with(['entity', 'taxYear'])->latest(),
                $request,
            )
        );
    }

    public function store(StoreTaxProfileRequest $request): TaxProfileResource
    {
        $user = $request->user();

        $entity = TaxEntity::query()
            ->visibleTo($user)
            ->findOrFail($request->validated('tax_entity_id'));

        // Self-service: only the entity's creator, or a holder of an admin-level
        // grant on an existing profile, may open a new profile for it (K §3.1).
        if (! $entity->isCreator($user) && ! $this->hasAdminAccess($entity, $user)) {
            abort(403, 'Opening a profile requires ownership or an admin grant.');
        }

        $profile = TaxProfile::query()->create([
            ...$request->validated(),
            'is_open' => $request->boolean('is_open', true),
        ]);

        // The creating user holds the owner grant (K §3.1).
        $profile->grants()->create([
            'user_id' => $user->id,
            'grant_level' => GrantLevel::Owner->value,
        ]);

        return new TaxProfileResource($profile->load(['entity', 'taxYear']));
    }

    public function show(Request $request, string $taxProfile): TaxProfileResource
    {
        $profile = TaxProfile::query()
            ->visibleTo($request->user())
            ->with(['entity', 'taxYear'])
            ->findOrFail($taxProfile);

        return new TaxProfileResource($profile);
    }

    public function update(UpdateTaxProfileRequest $request, string $taxProfile): TaxProfileResource
    {
        $user = $request->user();

        $profile = TaxProfile::query()
            ->visibleTo($user)
            ->with(['entity', 'taxYear'])
            ->findOrFail($taxProfile);

        if (! $profile->grantLevelFor($user)?->atLeast(GrantLevel::Admin)) {
            abort(403, 'Writing a profile requires an admin or owner grant.');
        }

        $profile->update($request->validated());

        return new TaxProfileResource($profile->fresh(['entity', 'taxYear']));
    }

    public function destroy(Request $request, string $taxProfile): JsonResponse
    {
        $user = $request->user();

        $profile = TaxProfile::query()->visibleTo($user)->findOrFail($taxProfile);

        if ($profile->grantLevelFor($user) !== GrantLevel::Owner) {
            abort(403, 'Only the owner may delete a profile.');
        }

        $profile->delete();

        return response()->json(['message' => 'Deleted']);
    }

    private function hasAdminAccess(TaxEntity $entity, User $user): bool
    {
        return $entity->profiles()
            ->whereHas('grants', fn (Builder $g) => $g
                ->where('user_id', $user->id)
                ->whereIn('grant_level', [GrantLevel::Admin->value, GrantLevel::Owner->value]))
            ->exists();
    }
}
