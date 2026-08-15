<?php

use App\Http\Controllers\Registry\ResolveController;
use Illuminate\Support\Facades\Route;

// The property registry is its own component (deliverable E §3.5). It is mounted
// outside PIP's `/api/v1` surface so the boundary is visible: PIP and PMD both
// call it, and neither owns it. Ability gating (`registry:resolve`) lands in
// Phase 3.2; for now `auth:sanctum` is the only requirement.
Route::middleware('auth:sanctum')->post('/resolve', [ResolveController::class, 'store']);
