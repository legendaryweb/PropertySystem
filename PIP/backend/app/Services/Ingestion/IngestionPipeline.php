<?php

namespace App\Services\Ingestion;

use App\Contracts\IngestionHandlerInterface;
use App\Jobs\IndexEntityJob;
use InvalidArgumentException;

class IngestionPipeline
{
    /** @var array<int, IngestionHandlerInterface> */
    private array $handlers;

    public function __construct(
        ManualNoteHandler $manualNoteHandler,
        PropertyListingHandler $propertyListingHandler,
        PdfDocumentHandler $pdfDocumentHandler,
    ) {
        $this->handlers = [
            $manualNoteHandler,
            $propertyListingHandler,
            $pdfDocumentHandler,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function ingest(string $type, array $payload, int $userId): array
    {
        foreach ($this->handlers as $handler) {
            if ($handler->supports($type)) {
                $result = $handler->handle($payload, $userId);

                if (! empty($result['entity_type']) && ! empty($result['entity_id'])) {
                    IndexEntityJob::dispatch($result['entity_type'], (int) $result['entity_id']);
                }

                return $result;
            }
        }

        throw new InvalidArgumentException("Unsupported ingestion type: {$type}");
    }
}
