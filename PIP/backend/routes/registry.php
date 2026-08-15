<?php

use App\Http\Controllers\Registry\ResolveController;
use Illuminate\Support\Facades\Route;

// The property registry is its own component (deliverable E §3.5). It is mounted
// outside PIP's `/api/v1` surface so the boundary is visible: PIP and PMD both
// call it, and neither owns it. Machine clients need `registry:resolve` (D §4.2);
// session-authenticated humans are not ability-scoped.
Route::middleware(['auth:sanctum', 'abilities:registry:resolve'])->post('/resolve', [ResolveController::class, 'store']);
