<?php

namespace App\Services\Ai;

use App\Contracts\AiProviderInterface;
use App\Infrastructure\Ai\AiRequest;
use App\Infrastructure\Ai\AiResponse;
use App\Infrastructure\Ai\NullProvider;
use App\Infrastructure\Ai\OllamaProvider;
use App\Infrastructure\Ai\OpenAiProvider;
use App\Models\AiResponseCache;
use App\Services\Knowledge\KnowledgeService;

class AiDecisionPipeline
{
    public function __construct(
        private RuleEngine $ruleEngine,
        private PromptBuilder $promptBuilder,
        private KnowledgeService $knowledgeService,
        private OllamaProvider $ollamaProvider,
        private OpenAiProvider $openAiProvider,
        private NullProvider $nullProvider,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $facts
     */
    public function run(string $task, array $data, array $facts = [], int $userId = 0): AiResponse
    {
        $ruleResult = $this->ruleEngine->extract($task, $data);

        if ($ruleResult !== null) {
            return new AiResponse(
                data: $ruleResult,
                confidence: (float) ($ruleResult['confidence'] ?? 0.9),
                provider: 'rules',
            );
        }

        if (! $this->ruleEngine->needsAi($task, $data, $ruleResult)) {
            return new AiResponse(
                data: ['message' => 'No AI required', 'task' => $task],
                confidence: 1.0,
                provider: 'rules',
            );
        }

        $request = $this->promptBuilder->build($task, array_merge($facts, $data));
        $threshold = (float) config('ai.confidence_threshold', 0.75);

        foreach ([$this->defaultProvider(), $this->fallbackProvider()] as $provider) {
            if (! $provider->isAvailable()) {
                continue;
            }

            $cacheKey = $request->cacheKey($provider->name());
            $cached = AiResponseCache::query()->where('input_hash', $cacheKey)->first();

            if ($cached !== null) {
                return new AiResponse(
                    data: $cached->response_json,
                    confidence: (float) $cached->confidence,
                    provider: $cached->provider,
                    fromCache: true,
                );
            }

            $response = $provider->complete($request);

            if ($response->confidence >= $threshold || $provider->name() === 'openai') {
                $this->storeCache($cacheKey, $provider, $task, $request, $response);

                return $response;
            }
        }

        return $this->nullProvider->complete($request);
    }

    private function defaultProvider(): AiProviderInterface
    {
        return match (config('ai.default', 'ollama')) {
            'openai' => $this->openAiProvider,
            'null' => $this->nullProvider,
            default => $this->ollamaProvider,
        };
    }

    private function fallbackProvider(): AiProviderInterface
    {
        return match (config('ai.fallback', 'openai')) {
            'ollama' => $this->ollamaProvider,
            'null' => $this->nullProvider,
            default => $this->openAiProvider,
        };
    }

    private function storeCache(string $hash, AiProviderInterface $provider, string $task, AiRequest $request, AiResponse $response): void
    {
        AiResponseCache::query()->updateOrCreate(
            ['input_hash' => $hash],
            [
                'provider' => $provider->name(),
                'task' => $task,
                'request_json' => [
                    'task' => $request->task,
                    'facts' => $request->facts,
                    'output_schema' => $request->outputSchema,
                ],
                'response_json' => $response->data,
                'confidence' => $response->confidence,
            ],
        );
    }
}
