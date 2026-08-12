<?php

namespace App\Infrastructure\Ai;

use App\Contracts\AiProviderInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OpenAiProvider implements AiProviderInterface
{
    public function complete(AiRequest $request): AiResponse
    {
        $apiKey = config('services.openai.api_key');

        if (empty($apiKey)) {
            return $this->unavailableResponse('openai_not_configured');
        }

        try {
            $prompt = $this->buildPrompt($request);

            $response = Http::withToken($apiKey)
                ->timeout((int) config('ai.openai.timeout', 60))
                ->post('https://api.openai.com/v1/chat/completions', [
                    'model' => config('ai.openai.model', 'gpt-4o-mini'),
                    'messages' => [
                        ['role' => 'system', 'content' => $request->systemPrompt ?? 'Respond with valid JSON only.'],
                        ['role' => 'user', 'content' => $prompt],
                    ],
                    'response_format' => ['type' => 'json_object'],
                ]);

            if (! $response->successful()) {
                return $this->unavailableResponse('openai_request_failed');
            }

            $text = $response->json('choices.0.message.content', '{}');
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
            Log::warning('OpenAI provider failed', ['error' => $e->getMessage()]);

            return $this->unavailableResponse('openai_error');
        }
    }

    public function isAvailable(): bool
    {
        return ! empty(config('services.openai.api_key'));
    }

    public function name(): string
    {
        return 'openai';
    }

    private function buildPrompt(AiRequest $request): string
    {
        $facts = json_encode($request->facts, JSON_THROW_ON_ERROR);
        $schema = json_encode($request->outputSchema, JSON_THROW_ON_ERROR);

        return "Task: {$request->task}\nFacts: {$facts}\nOutput: {$schema}";
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function estimateConfidence(array $data): float
    {
        if (isset($data['confidence']) && is_numeric($data['confidence'])) {
            return max(0, min(1, (float) $data['confidence']));
        }

        return empty($data) ? 0.5 : 0.85;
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
