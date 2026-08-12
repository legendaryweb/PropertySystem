<?php

namespace App\Infrastructure\Ai;

use App\Contracts\AiProviderInterface;

class NullProvider implements AiProviderInterface
{
    public function complete(AiRequest $request): AiResponse
    {
        return new AiResponse(
            data: [
                'message' => 'AI unavailable',
                'task' => $request->task,
                'available' => false,
            ],
            confidence: 0,
            provider: $this->name(),
        );
    }

    public function isAvailable(): bool
    {
        return true;
    }

    public function name(): string
    {
        return 'null';
    }
}
