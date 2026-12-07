<?php

declare(strict_types=1);

namespace MichaelFrank\OpenRouter\Tests\Unit;

use MichaelFrank\OpenRouter\Metadata\ResponseMetadata;
use MichaelFrank\OpenRouter\Responses\ModelArchitecture;
use MichaelFrank\OpenRouter\Responses\ModelEndpoint;
use MichaelFrank\OpenRouter\Responses\ModelEndpointsResponse;
use MichaelFrank\OpenRouter\Responses\ModelPricing;
use MichaelFrank\OpenRouter\Responses\PercentileStats;
use PHPUnit\Framework\TestCase;

/**
 * Class ModelEndpointsResponseTest
 *
 * Tests parsing and domain mapping of ModelEndpointsResponse and related DTOs.
 *
 * @package MichaelFrank\OpenRouter\Tests\Unit
 */
final class ModelEndpointsResponseTest extends TestCase
{
    /**
     * @return array<string, mixed>
     */
    private function loadFixture(string $filename): array
    {
        $path = dirname(__DIR__) . '/Fixtures/' . $filename;
        $contents = file_get_contents($path);
        $this->assertIsString($contents);

        $decoded = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
        $this->assertIsArray($decoded);

        $result = [];
        foreach ($decoded as $key => $value) {
            $result[(string) $key] = $value;
        }

        return $result;
    }

    public function testParsesWrappedResponseWithServiceTiersAndMetrics(): void
    {
        $payload = $this->loadFixture('model_endpoints_service_tiers.json');
        $metadata = new ResponseMetadata(requestId: 'req-ep-001');

        $response = ModelEndpointsResponse::fromArray($payload, $metadata);

        $this->assertSame('openai/gpt-6.2-sol', $response->id);
        $this->assertSame('OpenAI: GPT-6.2 Sol', $response->name);
        $this->assertSame(1763337600, $response->created);
        $this->assertSame('High-speed model with multiple service tiers.', $response->description);
        $this->assertSame($metadata, $response->metadata);

        $this->assertInstanceOf(ModelArchitecture::class, $response->architecture);
        $this->assertSame('GPT', $response->architecture->tokenizer);
        $this->assertNull($response->architecture->instructType);
        $this->assertSame('text+image+file->text', $response->architecture->modality);
        $this->assertSame(['file', 'image', 'text'], $response->architecture->inputModalities);
        $this->assertSame(['text'], $response->architecture->outputModalities);

        $this->assertCount(3, $response->endpoints);

        $standard = $response->endpoints[0];
        $this->assertInstanceOf(ModelEndpoint::class, $standard);
        $this->assertSame('Google', $standard->providerName);
        $this->assertSame('google-vertex/global', $standard->tag);
        $this->assertNull($standard->serviceTier);
        $this->assertSame(1050000, $standard->contextLength);
        $this->assertSame(128000, $standard->maxCompletionTokens);
        $this->assertNull($standard->maxPromptTokens);
        $this->assertFalse($standard->supportsImplicitCaching);
        $this->assertInstanceOf(PercentileStats::class, $standard->latencyLast30m);
        $this->assertSame(0.42, $standard->latencyLast30m->p50);
        $this->assertSame(0.91, $standard->latencyLast30m->p90);
        $this->assertInstanceOf(PercentileStats::class, $standard->throughputLast30m);
        $this->assertSame(115.5, $standard->throughputLast30m->p50);
        $this->assertSame(160.0, $standard->throughputLast30m->p99);

        $priority = $response->endpoints[1];
        $this->assertSame('OpenAI', $priority->providerName);
        $this->assertSame('openai/fast', $priority->tag);
        $this->assertSame('priority', $priority->serviceTier);
        $this->assertSame(922000, $priority->maxPromptTokens);
        $this->assertNull($priority->uptimeLast5m);
        $this->assertNull($priority->latencyLast30m);
        $this->assertInstanceOf(ModelPricing::class, $priority->pricing);
        $this->assertSame('0.000004', $priority->pricing->prompt);
        $this->assertSame('0.00002', $priority->pricing->completion);
        $this->assertSame('0.01', $priority->pricing->webSearch);
        $this->assertSame('0.0000002', $priority->pricing->inputCacheRead);
        $this->assertSame('0.000005', $priority->pricing->inputCacheWrite);
        $this->assertSame('0.00002', $priority->pricing->internalReasoning);
        $this->assertSame(0.0, $priority->pricing->discount);

        $ultrafast = $response->endpoints[2];
        $this->assertSame('openai/ultrafast', $ultrafast->tag);
        $this->assertSame('ultrafast', $ultrafast->serviceTier);
        $this->assertTrue($ultrafast->supportsImplicitCaching);

        // Filtering helper
        $priorityMatches = $response->findByServiceTier('priority');
        $this->assertCount(1, $priorityMatches);
        $this->assertSame('openai/fast', $priorityMatches[0]->tag);

        $defaultMatches = $response->findByServiceTier(null);
        $this->assertCount(1, $defaultMatches);
        $this->assertSame('google-vertex/global', $defaultMatches[0]->tag);
    }

    public function testParsesUnwrappedMinimalPayloadGracefully(): void
    {
        $payload = $this->loadFixture('model_endpoints_minimal.json');

        $response = ModelEndpointsResponse::fromArray($payload);

        $this->assertSame('meta-llama/llama-3.3-70b-instruct', $response->id);
        $this->assertSame('Meta: Llama 3.3 70B Instruct', $response->name);
        $this->assertNull($response->created);
        $this->assertNull($response->description);
        $this->assertNull($response->architecture);
        $this->assertCount(1, $response->endpoints);

        $ep = $response->endpoints[0];
        $this->assertSame('DeepInfra', $ep->providerName);
        $this->assertSame('deepinfra/turbo', $ep->tag);
        $this->assertNull($ep->serviceTier);
        $this->assertSame('fp8', $ep->quantization);
        $this->assertSame(131072, $ep->contextLength);
        $this->assertSame(100.0, $ep->uptimeLast30m);
        $this->assertSame(['tools', 'structured_outputs'], $ep->supportedParameters);
        $this->assertNull($ep->maxCompletionTokens);
        $this->assertNull($ep->supportsImplicitCaching);
    }

    public function testModelPricingPreservesBackwardsCompatibility(): void
    {
        $legacy = new ModelPricing('0.001', '0.002', null, '0.01');

        $this->assertSame('0.001', $legacy->prompt);
        $this->assertSame('0.002', $legacy->completion);
        $this->assertNull($legacy->image);
        $this->assertSame('0.01', $legacy->request);
        $this->assertNull($legacy->inputCacheRead);
        $this->assertNull($legacy->inputCacheWrite);
        $this->assertNull($legacy->webSearch);
        $this->assertNull($legacy->internalReasoning);
        $this->assertNull($legacy->discount);
    }
}
