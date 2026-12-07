<?php

declare(strict_types=1);

namespace MichaelFrank\OpenRouter\Tests\Unit;

use MichaelFrank\OpenRouter\Metadata\ResponseMetadata;
use MichaelFrank\OpenRouter\Responses\ChatCompletionResponse;
use PHPUnit\Framework\TestCase;

/**
 * Class ChatCompletionResponseTest
 *
 * Tests parsing and domain mapping of ChatCompletionResponse, including top-level service_tier.
 *
 * @package MichaelFrank\OpenRouter\Tests\Unit
 */
final class ChatCompletionResponseTest extends TestCase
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

    public function testParsesTopLevelServiceTierFromFixture(): void
    {
        $payload = $this->loadFixture('chat_completion_service_tier_flex.json');
        $metadata = new ResponseMetadata(requestId: 'gen-flex-123456');

        $response = ChatCompletionResponse::fromArray($payload, $metadata);

        $this->assertSame('gen-flex-123456', $response->id);
        $this->assertSame('flex', $response->serviceTier);
        $this->assertSame($metadata, $response->metadata);
        $this->assertNotNull($response->usage);
        // Strict domain mapping: top-level service_tier must not be synthesized into Usage
        $this->assertNull($response->usage->serviceTier);
    }

    public function testParsesNullServiceTierFromFixture(): void
    {
        $payload = $this->loadFixture('chat_completion_service_tier_null.json');

        $response = ChatCompletionResponse::fromArray($payload);

        $this->assertNull($response->serviceTier);
    }

    public function testParsesUnknownUpstreamServiceTierFromFixture(): void
    {
        $payload = $this->loadFixture('chat_completion_service_tier_unknown.json');

        $response = ChatCompletionResponse::fromArray($payload);

        $this->assertSame('dedicated_gpu', $response->serviceTier);
        $this->assertNull($response->usage);
    }

    public function testMissingServiceTierDefaultsToNullAndNonStringIsIgnored(): void
    {
        $responseMissing = ChatCompletionResponse::fromArray([
            'id' => 'gen-1',
            'object' => 'chat.completion',
            'created' => 1765000003,
            'model' => 'openai/gpt-5-mini',
            'choices' => [],
        ]);
        $this->assertNull($responseMissing->serviceTier);

        $responseInvalidType = ChatCompletionResponse::fromArray([
            'id' => 'gen-2',
            'object' => 'chat.completion',
            'created' => 1765000004,
            'model' => 'openai/gpt-5-mini',
            'service_tier' => 123,
            'choices' => [],
        ]);
        $this->assertNull($responseInvalidType->serviceTier);
    }

    public function testStrictDomainMappingPreservesDistinctTopLevelAndUsageServiceTier(): void
    {
        $response = ChatCompletionResponse::fromArray([
            'id' => 'gen-3',
            'object' => 'chat.completion',
            'created' => 1765000005,
            'model' => 'anthropic/claude-sonnet-4',
            'service_tier' => 'priority',
            'choices' => [],
            'usage' => [
                'prompt_tokens' => 5,
                'completion_tokens' => 5,
                'total_tokens' => 10,
                'service_tier' => 'standard',
            ],
        ]);

        $this->assertSame('priority', $response->serviceTier);
        $this->assertNotNull($response->usage);
        $this->assertSame('standard', $response->usage->serviceTier);
    }
}
