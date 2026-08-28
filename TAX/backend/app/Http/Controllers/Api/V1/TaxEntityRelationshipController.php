<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Auth\GrantLevel;
use App\Exceptions\ScopeViolationException;
use App\Http\Controllers\Controller;
use App\Http\Requests\TaxEntityRelationship\StoreTaxEntityRelationshipRequest;
use App\Http\Resources\TaxEntityRelationshipResource;
use App\Models\TaxEntity;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TaxEntityRelationshipController extends Controller
{
    /**
     * Outgoing relationships (source = the entity): "what this entity holds or
     * benefits from" (K §2.3). Incoming links are read from the other entity.
     */
    public function index(Request $request, string $taxEntity): AnonymousResourceCollection
    {
        $entity = TaxEntity::query()
            ->visibleTo($request->user())
            ->findOrFail($taxEntity);

        return TaxEntityRelationshipResource::collection(
            $entity->sourceRelationships()->with('target')->get()
        );
    }

    public function store(StoreTaxEntityRelationshipRequest $request, string $taxEntity): TaxEntityRelationshipResource
    {
        $user = $request->user();

        $source = TaxEntity::query()->visibleTo($user)->findOrFail($taxEntity);
        // Invisible targets 404, not 403 (K §3.1 / D §6). A view-level grant
        // makes the target visible but still fails closed below when integrate
        // is missing (K §3.3 assertion 3).
        $target = TaxEntity::query()
            ->visibleTo($user)
            ->findOrFail($request->validated('target_entity_id'));

        // Cross-entity linking fails closed (K §3.3 assertion 3): the caller
        // must be able to reference *both* sides. A missing integrate-or-higher
        // grant on either is a 403, never a silently-omitted relationship that
        // would produce a plausible-looking wrong number.
        if (! $this->canReference($source, $user) || ! $this->canReference($target, $user)) {
            throw new ScopeViolationException('A grant on both entities is required to link them.');
        }

        $relationship = $source->sourceRelationships()->updateOrCreate(
            ['target_entity_id' => $target->id, 'type' => $request->validated('type')],
            [
                'share_count' => $request->validated('share_count'),
                'share_class' => $request->validated('share_class'),
            ],
        );

        return new TaxEntityRelationshipResource($relationship->load('target'));
    }

    public function destroy(Request $request, string $taxEntity, string $relationship): JsonResponse
    {
        $user = $request->user();

        $source = TaxEntity::query()->visibleTo($user)->findOrFail($taxEntity);

        if (! $this->canReference($source, $user)) {
            throw new ScopeViolationException('A grant on the source entity is required.');
        }

        $source->sourceRelationships()->findOrFail($relationship)->delete();

        return response()->json(['message' => 'Deleted']);
    }

    /**
     * A user may reference (integrate) an entity into a cross-entity structure
     * when they created it or hold an integrate-level-or-higher grant on one of
     * its profiles (K §3.2).
     */
    private function canReference(TaxEntity $entity, User $user): bool
    {
        if ($entity->isCreator($user)) {
            return true;
        }

        return $entity->profiles()
            ->whereHas('grants', fn (Builder $g) => $g
                ->where('user_id', $user->id)
                ->whereIn('grant_level', [
                    GrantLevel::Integrate->value,
                    GrantLevel::Admin->value,
                    GrantLevel::Owner->value,
                ]))
            ->exists();
    }
}
