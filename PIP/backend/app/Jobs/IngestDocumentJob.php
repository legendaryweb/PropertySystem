<?php

namespace App\Jobs;

use App\Models\Document;
use App\Services\Ingestion\PdfDocumentHandler;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class IngestDocumentJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public int $documentId,
    ) {}

    public function handle(PdfDocumentHandler $handler): void
    {
        $document = Document::query()->find($this->documentId);

        if ($document === null) {
            return;
        }

        $handler->processOcr($document);
    }
}
