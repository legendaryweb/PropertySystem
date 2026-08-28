<?php

namespace App\Services\Ingestion;

use App\Contracts\IngestionHandlerInterface;
use App\Contracts\OcrProviderInterface;
use App\Domain\Knowledge\DocumentType;
use App\Domain\Knowledge\ServiceIngestPolicy;
use App\Domain\Knowledge\SourceType;
use App\Domain\Knowledge\TimelineEventType;
use App\Domain\Knowledge\VerificationStatus;
use App\Jobs\IngestDocumentJob;
use App\Models\Document;
use App\Models\OcrCache;
use App\Models\User;
use App\Services\Ai\AiDecisionPipeline;
use App\Services\Knowledge\EvidenceService;
use App\Services\Knowledge\KnowledgeService;
use App\Services\Knowledge\TimelineService;
use Illuminate\Support\Facades\Storage;

class PdfDocumentHandler implements IngestionHandlerInterface
{
    public function __construct(
        private OcrProviderInterface $ocrProvider,
        private EvidenceService $evidenceService,
        private TimelineService $timelineService,
        private AiDecisionPipeline $aiPipeline,
        private KnowledgeService $knowledgeService,
    ) {}

    public function supports(string $type): bool
    {
        return in_array($type, ['pdf', 'document'], true);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function handle(array $payload, int $userId): array
    {
        $policy = new ServiceIngestPolicy(User::query()->whereKey($userId)->value('email'));

        $file = $payload['file'];
        $path = $file->store('documents', 'local');
        $checksum = hash_file('sha256', Storage::disk('local')->path($path));

        $document = Document::query()->create([
            'user_id' => $userId,
            'original_filename' => $file->getClientOriginalName(),
            'storage_path' => $path,
            'mime_type' => $file->getMimeType() ?? 'application/pdf',
            'checksum' => $checksum,
            'document_type' => isset($payload['document_type'])
                ? DocumentType::from($payload['document_type'])
                : DocumentType::Other,
            'ingested_at' => now(),
        ]);

        IngestDocumentJob::dispatch($document->id);

        $entityType = $payload['entity_type'] ?? 'document';
        $entityId = $payload['entity_id'] ?? $document->id;

        $evidence = $this->evidenceService->create($userId, [
            'source' => $document->original_filename,
            'source_type' => $policy->evidenceSourceType(SourceType::Document),
            'document_id' => $document->id,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'checksum' => $checksum,
            'confidence' => 0.8,
        ]);

        $this->timelineService->append(
            entityType: $entityType,
            entityId: $entityId,
            eventType: TimelineEventType::DocumentIngested,
            payload: ['document_id' => $document->id],
            createdBy: $userId,
        );

        $result = [
            'type' => 'pdf',
            'document_id' => $document->id,
            'evidence_id' => $evidence->id,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
        ];

        if ($policy->isHermes()) {
            $fact = $this->knowledgeService->createFact(
                userId: $userId,
                entityType: $entityType,
                entityId: (int) $entityId,
                factKey: 'document',
                factValue: [
                    'document_id' => $document->id,
                    'filename' => $document->original_filename,
                    'checksum' => $checksum,
                ],
                evidenceIds: [$evidence->id],
                confidence: 0.5,
                status: VerificationStatus::Unverified,
            );
            $result['fact_id'] = $fact->id;
            $result['verification_status'] = VerificationStatus::Unverified->value;
        }

        return $result;
    }

    public function processOcr(Document $document): string
    {
        $cached = OcrCache::query()->where('checksum', $document->checksum)->first();

        if ($cached !== null) {
            return $cached->text;
        }

        $text = $this->ocrProvider->extractText(Storage::disk('local')->path($document->storage_path));

        OcrCache::query()->create([
            'checksum' => $document->checksum,
            'provider' => $this->ocrProvider->name(),
            'text' => $text,
        ]);

        $document->update(['ocr_text' => ['text' => $text]]);

        return $text;
    }
}
