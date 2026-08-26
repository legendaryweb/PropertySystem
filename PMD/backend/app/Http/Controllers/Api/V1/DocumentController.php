<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Documents\DocumentKind;
use App\Domain\Documents\StatementProposalParser;
use App\Http\Controllers\Concerns\AuthorizesEntities;
use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\Evidence;
use App\Models\ProposedRecord;
use App\Services\TimelineRecorder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class DocumentController extends Controller
{
    use AuthorizesEntities;

    public function index(Request $request): JsonResponse
    {
        $entity = $this->entityVisibleTo($request->user(), $this->requireOwnershipEntityId($request));
        $rows = Document::query()
            ->where('ownership_entity_id', $entity->id)
            ->orderByDesc('created_at')
            ->get();

        return response()->json(['data' => $rows]);
    }

    public function store(Request $request, TimelineRecorder $timeline, StatementProposalParser $parser): JsonResponse
    {
        $data = $request->validate([
            'ownership_entity_id' => ['required', 'uuid'],
            'property_id' => ['nullable', 'uuid', 'exists:properties,id'],
            'lease_id' => ['nullable', 'uuid', 'exists:leases,id'],
            'bond_id' => ['nullable', 'uuid', 'exists:bonds,id'],
            'kind' => ['nullable', Rule::enum(DocumentKind::class)],
            'file' => ['required', 'file', 'max:20480'],
        ]);
        $entity = $this->entityWritableBy($request->user(), $data['ownership_entity_id']);
        $file = $request->file('file');
        abort_if($file === null, 422, 'A file is required.');
        $contents = (string) file_get_contents($file->getRealPath());
        $checksum = hash('sha256', $contents);
        $path = $file->store('pmd-documents');
        $row = Document::query()->create([
            'ownership_entity_id' => $entity->id,
            'property_id' => $data['property_id'] ?? null,
            'original_filename' => $file->getClientOriginalName(),
            'storage_path' => $path,
            'checksum' => $checksum,
            'kind' => $data['kind'] ?? null,
        ]);
        $timeline->record($entity->id, 'document', $row->id, 'created', [
            'checksum' => $checksum,
            'original_filename' => $row->original_filename,
        ]);

        $proposed = null;
        $text = $this->isPrintableText($contents) ? $contents : '';
        $extracted = $parser->parse($text, (string) ($data['kind'] ?? 'other'));
        if ($extracted !== null) {
            $payload = $extracted->payload;
            if (isset($data['lease_id'])) {
                $payload['lease_id'] = $data['lease_id'];
            }
            if (isset($data['bond_id'])) {
                $payload['bond_id'] = $data['bond_id'];
            }
            $proposed = ProposedRecord::query()->create([
                'ownership_entity_id' => $entity->id,
                'property_id' => $data['property_id'] ?? null,
                'entity' => $extracted->entity,
                'payload' => $payload,
                'status' => 'proposed',
                'source' => 'ocr',
            ]);
            $timeline->record($entity->id, 'proposed_record', $proposed->id, 'proposed', [
                'from_document_id' => $row->id,
                'wording' => $extracted->wording,
            ]);
        }

        return response()->json([
            'data' => [
                ...$row->toArray(),
                'proposed_record_id' => $proposed?->id,
            ],
        ], 201);
    }

    public function storeEvidence(Request $request, Document $document): JsonResponse
    {
        $entity = $this->entityWritableBy($request->user(), $document->ownership_entity_id);
        $data = $request->validate([
            'entity' => ['required', 'string', 'max:64'],
            'entity_id' => ['required', 'uuid'],
            'role' => ['nullable', 'string', 'max:64'],
        ]);
        $row = Evidence::query()->create([
            'ownership_entity_id' => $entity->id,
            'document_id' => $document->id,
            ...$data,
        ]);

        return response()->json(['data' => $row], 201);
    }

    public function destroy(Request $request, Document $document): JsonResponse
    {
        $this->entityWritableBy($request->user(), $document->ownership_entity_id);
        Storage::delete($document->storage_path);
        $document->delete();

        return response()->json(['message' => 'Deleted']);
    }

    private function isPrintableText(string $contents): bool
    {
        if ($contents === '' || str_starts_with($contents, '%PDF') || str_contains($contents, "\0")) {
            return false;
        }

        return preg_match('/^[\x09\x0A\x0D\x20-\x7E\xA0-\xFF]+$/u', $contents) === 1
            || mb_check_encoding($contents, 'UTF-8');
    }
}
