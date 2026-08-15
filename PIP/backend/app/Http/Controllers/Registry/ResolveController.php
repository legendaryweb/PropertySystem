<?php

namespace App\Http\Controllers\Registry;

use App\Contracts\RegistryResolver;
use App\Http\Controllers\Controller;
use App\Http\Requests\Registry\ResolveRequest;
use Illuminate\Http\JsonResponse;

/**
 * `POST /registry/resolve` — the registry's HTTP boundary (deliverable E §3.5).
 *
 * Accessed only over HTTP, never by direct SQL or a PIP-table foreign key, so it
 * can be promoted to its own database later with a connection/route change.
 */
class ResolveController extends Controller
{
    public function __construct(
        private RegistryResolver $registry,
    ) {}

    public function store(ResolveRequest $request): JsonResponse
    {
        $result = $this->registry->resolve($request->claims());

        return response()->json([
            'data' => [
                'property_uid' => $result['property_uid'],
                'matched' => $result['matched'],
                'resolved_by' => $result['resolved_by'],
            ],
        ]);
    }
}
