<?php

declare(strict_types=1);

namespace MichaelFrank\OpenRouter\Tests\Unit;

use MichaelFrank\OpenRouter\Metadata\RateLimit;
use MichaelFrank\OpenRouter\Metadata\ResponseMetadata;
use MichaelFrank\OpenRouter\Responses\Anthropic\AnthropicMessageResponse;
use PHPUnit\Framework\TestCase;

/**
 * Class AnthropicMessageResponseTest
 *
 * Tests DTO mapping, content block parsing, getText(), usage counters, and metadata attachment.
 *
 * @package MichaelFrank\OpenRouter\Tests\Unit
 */
final class AnthropicMessageResponseTest extends TestCase
{
    public function testFromArrayParsesMinimalFixture(): void
    {
        $json = file_get_contents(__DIR__ . '/../Fixtures/anthropic_message_minimal.json');
        $this->assertIsString($json);
        $payload = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        $this->assertIsArray($payload);

        $metadata = new ResponseMetadata(
            requestId: 'gen-anth-min-1',
            rateLimit: new RateLimit(limit: 50, remaining: 49, resetAt: null),
        );

        $response = AnthropicMessageResponse::fromArray($payload, $metadata);

        $this->assertSame('msg_min_001', $response->id);
        $this->assertSame('message', $response->type);
        $this->assertSame('assistant', $response->role);
        $this->assertSame('anthropic/claude-haiku-4.5', $response->model);
        $this->assertSame('end_turn', $response->stopReason);
        $this->assertNull($response->stopSequence);
        $this->assertNull($response->usage);
        $this->assertSame($metadata, $response->metadata);
        $this->assertCount(1, $response->content);
        $this->assertSame('Hello from Anthropic API!', $response->getText());
    }

    public function testFromArrayParsesFullFixtureWithThinkingToolUseUnknownAndCacheUsage(): void
    {
        $json = file_get_contents(__DIR__ . '/../Fixtures/anthropic_message_full.json');
        $this->assertIsString($json);
        $payload = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        $this->assertIsArray($payload);

        $response = AnthropicMessageResponse::fromArray($payload);

        $this->assertSame('msg_full_002', $response->id);
        $this->assertSame('anthropic/claude-sonnet-4', $response->model);
        $this->assertSame('tool_use', $response->stopReason);
        $this->assertSame("\n\nHuman:", $response->stopSequence);
        $this->assertCount(5, $response->content);

        $thinking = $response->content[0];
        $this->assertSame('thinking', $thinking->type);
        $this->assertSame('The user wants the weather in Recife. I should call get_weather.', $thinking->thinking);
        $this->assertSame('sig_abc_123', $thinking->raw['signature'] ?? null);

        $toolUse = $response->content[1];
        $this->assertSame('tool_use', $toolUse->type);
        $this->assertSame('toolu_01ABC', $toolUse->id);
        $this->assertSame('get_weather', $toolUse->name);
        $this->assertSame(['city' => 'Recife'], $toolUse->input);

        $unknown = $response->content[3];
        $this->assertSame('future_block', $unknown->type);
        $this->assertSame(['experimental' => true], $unknown->raw['payload'] ?? null);

        $this->assertSame('Checking Recife weather... It is sunny.', $response->getText());

        $this->assertNotNull($response->usage);
        $this->assertSame(120, $response->usage->inputTokens);
        $this->assertSame(45, $response->usage->outputTokens);
        $this->assertSame(20, $response->usage->cacheCreationInputTokens);
        $this->assertSame(80, $response->usage->cacheReadInputTokens);
    }

    public function testGetTextReturnsNullWhenNoTextBlocksExist(): void
    {
        $response = AnthropicMessageResponse::fromArray([
            'id' => 'msg_no_text',
            'type' => 'message',
            'role' => 'assistant',
            'model' => 'anthropic/claude-sonnet-4',
            'content' => [
                ['type' => 'thinking', 'thinking' => 'Hidden reasoning'],
                ['type' => 'tool_use', 'id' => 'toolu_1', 'name' => 'ping', 'input' => []],
            ],
            'usage' => [
                'input_tokens' => 10,
            ],
        ]);

        $this->assertNull($response->getText());
        $this->assertNotNull($response->usage);
        $this->assertSame(10, $response->usage->inputTokens);
        $this->assertNull($response->usage->outputTokens);
        $this->assertNull($response->usage->cacheCreationInputTokens);
        $this->assertNull($response->usage->cacheReadInputTokens);
    }
}
