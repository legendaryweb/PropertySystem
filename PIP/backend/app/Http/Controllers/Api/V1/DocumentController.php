<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\DocumentResource;
use App\Models\Document;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class DocumentController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        return DocumentResource::collection(
            $this->paginateOrAll(Document::query()->latest(), $request)
        );
    }

    public function show(Request $request, Document $document): DocumentResource
    {
        return new DocumentResource($document);
    }
}
