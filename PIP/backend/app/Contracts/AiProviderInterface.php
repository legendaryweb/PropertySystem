<?php

namespace App\Contracts;

use App\Infrastructure\Ai\AiRequest;
use App\Infrastructure\Ai\AiResponse;

interface AiProviderInterface
{
    public function complete(AiRequest $request): AiResponse;

    public function isAvailable(): bool;

    public function name(): string;
}
