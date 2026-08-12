<?php

namespace App\Infrastructure\Ai;

final readonly class AiResponse
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function __construct(
        public array $data,
        public float $confidence,
        public string $provider,
        public bool $fromCache = false,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'data' => $this->data,
            'confidence' => round($this->confidence, 4),
            'provider' => $this->provider,
            'from_cache' => $this->fromCache,
        ];
    }
}
