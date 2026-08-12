<?php

namespace App\Jobs;

use App\Services\Deal\DealEngineService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class RunDealScanJob implements ShouldQueue
{
    use Queueable;

    public function handle(DealEngineService $dealEngineService): void
    {
        $dealEngineService->runDailyScan();
    }
}
