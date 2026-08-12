<?php

namespace App\Jobs;

use App\Services\EntitySearchService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class IndexEntityJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $entityType,
        public int $entityId,
    ) {}

    public function handle(EntitySearchService $searchService): void
    {
        $searchService->index($this->entityType, $this->entityId);
    }
}
