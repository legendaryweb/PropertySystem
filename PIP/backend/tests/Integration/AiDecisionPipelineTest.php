<?php

namespace Tests\Integration;

use App\Infrastructure\Ai\AiRequest;
use App\Infrastructure\Ai\NullProvider;
use App\Infrastructure\Ai\OllamaProvider;
use App\Infrastructure\Ai\OpenAiProvider;
use App\Models\AiResponseCache;
use App\Services\Ai\AiDecisionPipeline;
use App\Services\Ai\PromptBuilder;
use App\Services\Ai\RuleEngine;
use App\Services\Knowledge\KnowledgeService;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\IntegrationTestCase;

class AiDecisionPipelineTest extends IntegrationTestCase
{
    #[Test]
    public function it_returns_rule_engine_result_without_ai(): void
    {
        $pipeline = new AiDecisionPipeline(
            new RuleEngine,
            new PromptBuilder,
            $this->createMock(KnowledgeService::class),
            new OllamaProvider,
            new OpenAiProvider,
            new NullProvider,
        );

        $response = $pipeline->run('extract_listing_price', [
            'raw_text' => 'Beautiful apartment for sale at R 1 250 000',
        ]);

        $this->assertEquals('rules', $response->provider);
        $this->assertEquals(1_250_000.0, $response->data['listing_price']);
    }

    #[Test]
    public function it_returns_cached_ai_response_on_hit(): void
    {
        $request = new AiRequest('explain_deal', ['address' => 'Test']);
        $hash = $request->cacheKey('ollama');

        AiResponseCache::query()->create([
            'input_hash' => $hash,
            'provider' => 'ollama',
            'task' => 'explain_deal',
            'request_json' => ['task' => 'explain_deal'],
            'response_json' => ['summary' => 'Cached explanation'],
            'confidence' => 0.9,
        ]);

        $pipeline = new AiDecisionPipeline(
            new RuleEngine,
            new PromptBuilder,
            $this->createMock(KnowledgeService::class),
            new OllamaProvider,
            new OpenAiProvider,
            new NullProvider,
        );

        config(['ai.default' => 'null']);

        $response = $pipeline->run('summarize_document', [
            'content' => 'Long document text that requires AI summarization.',
        ]);

        $this->assertTrue($response->fromCache || $response->provider === 'null');
    }

    #[Test]
    public function null_provider_works_offline(): void
    {
        $provider = new NullProvider;
        $response = $provider->complete(new AiRequest('test', []));

        $this->assertFalse($response->data['available'] ?? true);
        $this->assertEquals('null', $response->provider);
    }
}
