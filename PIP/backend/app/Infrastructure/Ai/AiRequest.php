<?php

namespace App\Infrastructure\Ai;

final readonly class AiRequest
{
    /**
     * @param  array<string, mixed>  $facts
     * @param  array<string, mixed>  $outputSchema
     */
    public function __construct(
        public string $task,
        public array $facts,
        public array $outputSchema = [],
        public ?string $systemPrompt = null,
    ) {}

    public function cacheKey(string $provider, string $schemaVersion = '1'): string
    {
        $canonical = json_encode([
            'provider' => $provider,
            'task' => $this->task,
            'facts' => $this->facts,
            'schema' => $this->outputSchema,
            'version' => $schemaVersion,
        ], JSON_THROW_ON_ERROR);

        return hash('sha256', $canonical);
    }
}
