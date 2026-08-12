<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\DocumentResource;
use App\Jobs\IndexEntityJob;
use App\Models\Document;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class DocumentController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        return DocumentResource::collection(
            Document::query()->where('user_id', $request->user()->id)->latest()->get()
        );
    }

    public function show(Request $request, Document $document): DocumentResource
    {
        abort_if($document->user_id !== $request->user()->id, 403);

        return new DocumentResource($document);
    }
}
