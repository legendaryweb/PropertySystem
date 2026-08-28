<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Concerns\AuthorizesTaxProfiles;
use App\Http\Controllers\Controller;
use App\Http\Requests\TaxDocument\StoreTaxDocumentRequest;
use App\Http\Requests\TaxDocument\UpdateTaxDocumentRequest;
use App\Http\Resources\TaxDocumentResource;
use App\Models\TaxDocument;
use App\Services\SlipIntakeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TaxDocumentController extends Controller
{
    use AuthorizesTaxProfiles;

    public function __construct(private readonly SlipIntakeService $intake) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $profileId = $request->query('tax_profile_id');
        $query = TaxDocument::query()->visibleTo($request->user())->with('slipItems')->latest();

        if (is_string($profileId) && $profileId !== '') {
            $this->profileVisibleTo($request->user(), $profileId);
            $query->where('tax_profile_id', $profileId);
        }

        return TaxDocumentResource::collection($this->paginateOrAll($query, $request));
    }

    public function store(StoreTaxDocumentRequest $request): JsonResponse
    {
        $user = $request->user();
        $profile = $this->profileWritableBy($user, $request->validated('tax_profile_id'));
        $file = $request->file('file');
        $contents = (string) $file->get();
        $checksum = hash('sha256', $contents);
        $path = 'tax-documents/'.$profile->id.'/'.$checksum;

        Storage::disk('local')->put($path, $contents);

        $document = TaxDocument::query()->create([
            'tax_profile_id' => $profile->id,
            'original_filename' => $file->getClientOriginalName(),
            'mime' => $file->getMimeType() ?: 'application/octet-stream',
            'byte_size' => strlen($contents),
            'checksum_sha256' => $checksum,
            'storage_path' => $path,
            'created_by' => $user->id,
        ]);

        $this->intake->extractFromStoredOriginal($document);

        return (new TaxDocumentResource($document->fresh(['slipItems'])))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, string $taxDocument): TaxDocumentResource
    {
        $document = TaxDocument::query()->visibleTo($request->user())->with('slipItems')->findOrFail($taxDocument);

        return new TaxDocumentResource($document);
    }

    public function original(Request $request, string $taxDocument): StreamedResponse
    {
        $document = TaxDocument::query()->visibleTo($request->user())->findOrFail($taxDocument);

        return Storage::disk('local')->download(
            $document->storage_path,
            $document->original_filename,
        );
    }

    public function extract(Request $request, string $taxDocument): TaxDocumentResource
    {
        $user = $request->user();
        $document = TaxDocument::query()->visibleTo($user)->findOrFail($taxDocument);
        $this->profileWritableBy($user, $document->tax_profile_id);
        $this->intake->extractFromStoredOriginal($document);

        return new TaxDocumentResource($document->fresh(['slipItems']));
    }

    public function update(UpdateTaxDocumentRequest $request, string $taxDocument): TaxDocumentResource
    {
        $user = $request->user();
        $document = TaxDocument::query()->visibleTo($user)->findOrFail($taxDocument);
        $this->profileWritableBy($user, $document->tax_profile_id);
        $updated = $this->intake->applyReview($document, $request->validated());

        return new TaxDocumentResource($updated);
    }

    public function confirm(Request $request, string $taxDocument): TaxDocumentResource
    {
        $user = $request->user();
        $document = TaxDocument::query()->visibleTo($user)->findOrFail($taxDocument);
        $this->profileWritableBy($user, $document->tax_profile_id);
        $confirmed = $this->intake->confirm($document, $user);

        return new TaxDocumentResource($confirmed);
    }

    public function destroy(Request $request, string $taxDocument): JsonResponse
    {
        $user = $request->user();
        $document = TaxDocument::query()->visibleTo($user)->findOrFail($taxDocument);
        $this->profileWritableBy($user, $document->tax_profile_id);

        Storage::disk('local')->delete($document->storage_path);
        $document->delete();

        return response()->json(['message' => 'Deleted']);
    }
}
