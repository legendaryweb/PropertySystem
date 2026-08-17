<?php

namespace App\Services\Ai;

use App\Infrastructure\Ai\AiRequest;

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
