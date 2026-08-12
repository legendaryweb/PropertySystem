<?php

namespace App\Actions;

use App\Models\Deal;
use App\Models\Property;
use App\Services\Deal\DealEngineService;

class RunDealPipelineAction
{
    public function __construct(
        private DealEngineService $dealEngineService,
    ) {}

    public function execute(Property $property, int $userId): Deal
    {
        return $this->dealEngineService->runPipelineForProperty($property, $userId);
    }
}
