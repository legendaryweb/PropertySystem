<?php

namespace App\Infrastructure\Ai;

use App\Contracts\AiProviderInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OllamaProvider implements AiProviderInterface
{
    public function complete(AiRequest $request): AiResponse
    {
        $prompt = $this->buildPrompt($request);

        try {
            $response = Http::timeout((int) config('ai.ollama.timeout', 120))
                ->post($this->baseUrl().'/api/generate', [
                    'model' => config('ai.ollama.model', 'llama3.2'),
                    'prompt' => $prompt,
                    'stream' => false,
                    'format' => 'json',
                ]);

            if (! $response->successful()) {
                return $this->unavailableResponse('ollama_request_failed');
            }

            $body = $response->json();
            $text = $body['response'] ?? '';
            $data = json_decode($text, true);

            if (! is_array($data)) {
                $data = ['summary' => $text];
            }

            return new AiResponse(
                data: $data,
                confidence: $this->estimateConfidence($data),
                provider: $this->name(),
            );
        } catch (\Throwable $e) {
            Log::warning('Ollama provider failed', ['error' => $e->getMessage()]);

            return $this->unavailableResponse('ollama_error');
        }
    }

    public function isAvailable(): bool
    {
        try {
            return Http::timeout(3)->get($this->baseUrl())->successful();
        } catch (\Throwable) {
            return false;
        }
    }

    public function name(): string
    {
        return 'ollama';
    }

    private function baseUrl(): string
    {
        return rtrim(config('services.ollama.url', 'http://localhost:11434'), '/');
    }

    private function buildPrompt(AiRequest $request): string
    {
        $facts = json_encode($request->facts, JSON_THROW_ON_ERROR);
        $schema = json_encode($request->outputSchema, JSON_THROW_ON_ERROR);

        return "Task: {$request->task}\nFacts: {$facts}\nOutput: {$schema}\nRespond with valid JSON only.";
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function estimateConfidence(array $data): float
    {
        if (isset($data['confidence']) && is_numeric($data['confidence'])) {
            return max(0, min(1, (float) $data['confidence']));
        }

        return empty($data) ? 0.3 : 0.7;
    }

    private function unavailableResponse(string $reason): AiResponse
    {
        return new AiResponse(
            data: ['error' => $reason, 'available' => false],
            confidence: 0,
            provider: $this->name(),
        );
    }
}
