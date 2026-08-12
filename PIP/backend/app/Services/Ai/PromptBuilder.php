<?php

namespace App\Services\Ai;

use App\Contracts\AiProviderInterface;
use App\Infrastructure\Ai\AiRequest;
use App\Infrastructure\Ai\AiResponse;
use App\Infrastructure\Ai\NullProvider;
use App\Infrastructure\Ai\OllamaProvider;
use App\Infrastructure\Ai\OpenAiProvider;
use App\Models\AiResponseCache;

class PromptBuilder
{
    /**
     * @param  array<string, mixed>  $facts
     * @param  array<string, mixed>  $outputSchema
     */
    public function build(string $task, array $facts, array $outputSchema = []): AiRequest
    {
        return new AiRequest(
            task: $task,
            facts: $facts,
            outputSchema: $outputSchema ?: ['summary' => 'string', 'confidence' => 'number'],
        );
    }
}
