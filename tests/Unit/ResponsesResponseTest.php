<?php

declare(strict_types=1);

namespace MichaelFrank\OpenRouter\Tests\Unit;

use MichaelFrank\OpenRouter\Metadata\RateLimit;
use MichaelFrank\OpenRouter\Metadata\ResponseMetadata;
use MichaelFrank\OpenRouter\Responses\Responses\ResponsesResponse;
use PHPUnit\Framework\TestCase;

/**
 * Class ResponsesResponseTest
 *
 * Tests DTO mapping, forward-compatible raw preservation, usage nulls, and getOutputText() helper.
 *
 * @package MichaelFrank\OpenRouter\Tests\Unit
 */
final class ResponsesResponseTest extends TestCase
{
    public function testFromArrayParsesMinimalFixture(): void
    {
        $json = file_get_contents(__DIR__ . '/../Fixtures/responses_minimal.json');
        $this->assertIsString($json);
        $payload = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        $this->assertIsArray($payload);

        $metadata = new ResponseMetadata(
            requestId: 'req-min-1',
            rateLimit: new RateLimit(limit: 100, remaining: 99, resetAt: new \DateTimeImmutable('+10 seconds')),
        );

        $response = ResponsesResponse::fromArray($payload, $metadata);

        $this->assertSame('resp_min_001', $response->id);
        $this->assertSame('response', $response->object);
        $this->assertNull($response->createdAt);
        $this->assertNull($response->status);
        $this->assertSame('openai/gpt-4o-mini', $response->model);
        $this->assertNull($response->usage);
        $this->assertNull($response->error);
        $this->assertNull($response->incompleteDetails);
        $this->assertNull($response->serviceTier);
        $this->assertSame($metadata, $response->metadata);
        $this->assertCount(1, $response->output);
        $this->assertSame('Hello from Responses API!', $response->getOutputText());
    }

    public function testFromArrayParsesFullFixtureAndLastMessageOutputTextWins(): void
    {
        $json = file_get_contents(__DIR__ . '/../Fixtures/responses_full.json');
        $this->assertIsString($json);
        $payload = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        $this->assertIsArray($payload);

        $response = ResponsesResponse::fromArray($payload);

        $this->assertSame('resp_full_002', $response->id);
        $this->assertSame('response', $response->object);
        $this->assertSame(1750000123, $response->createdAt);
        $this->assertSame('completed', $response->status);
        $this->assertSame('anthropic/claude-sonnet-4', $response->model);
        $this->assertSame('priority', $response->serviceTier);
        $this->assertNull($response->error);
        $this->assertNull($response->incompleteDetails);

        $this->assertCount(4, $response->output);
        $this->assertSame('reasoning', $response->output[0]->type);
        $this->assertSame('rs_001', $response->output[0]->id);
        $this->assertIsArray($response->output[0]->raw['summary'] ?? null);

        $this->assertSame('function_call', $response->output[1]->type);
        $this->assertSame('get_weather', $response->output[1]->raw['name'] ?? null);
        $this->assertSame('call_weather_123', $response->output[1]->raw['call_id'] ?? null);

        $this->assertSame('The weather in Recife is sunny.', $response->getOutputText());

        $lastMessage = $response->output[3];
        $this->assertCount(3, $lastMessage->content);
        $this->assertSame('output_text', $lastMessage->content[0]->type);
        $this->assertCount(1, $lastMessage->content[0]->annotations ?? []);
        $this->assertSame('refusal', $lastMessage->content[1]->type);
        $this->assertNull($lastMessage->content[1]->text);

        $this->assertNotNull($response->usage);
        $this->assertSame(42, $response->usage->inputTokens);
        $this->assertSame(18, $response->usage->outputTokens);
        $this->assertSame(60, $response->usage->totalTokens);
        $this->assertSame(0.00045, $response->usage->cost);
        $this->assertSame(['cached_tokens' => 10], $response->usage->inputTokensDetails);
        $this->assertSame(['reasoning_tokens' => 5], $response->usage->outputTokensDetails);
    }

    public function testGetOutputTextReturnsNullWhenNoMessageOrNoOutputTextExists(): void
    {
        $noMessage = ResponsesResponse::fromArray([
            'id' => 'resp_1',
            'object' => 'response',
            'model' => 'openai/gpt-4o',
            'output' => [
                ['type' => 'function_call', 'name' => 'ping'],
            ],
        ]);
        $this->assertNull($noMessage->getOutputText());

        $noOutputTextPart = ResponsesResponse::fromArray([
            'id' => 'resp_2',
            'object' => 'response',
            'model' => 'openai/gpt-4o',
            'output' => [
                [
                    'type' => 'message',
                    'role' => 'assistant',
                    'content' => [
                        ['type' => 'refusal', 'refusal' => 'Cannot comply'],
                    ],
                ],
            ],
        ]);
        $this->assertNull($noOutputTextPart->getOutputText());
    }

    public function testPreservesNullUsageFieldsAndErrorIncompleteDetails(): void
    {
        $response = ResponsesResponse::fromArray([
            'id' => 'resp_err',
            'object' => 'response',
            'status' => 'incomplete',
            'model' => 'openai/gpt-4o',
            'output' => [],
            'usage' => [
                'input_tokens' => 15,
            ],
            'error' => ['code' => 'server_error', 'message' => 'Partial failure'],
            'incomplete_details' => ['reason' => 'max_output_tokens'],
        ]);

        $this->assertNotNull($response->usage);
        $this->assertSame(15, $response->usage->inputTokens);
        $this->assertNull($response->usage->outputTokens);
        $this->assertNull($response->usage->totalTokens);
        $this->assertNull($response->usage->cost);
        $this->assertNull($response->usage->inputTokensDetails);
        $this->assertNull($response->usage->outputTokensDetails);
        $this->assertSame(['code' => 'server_error', 'message' => 'Partial failure'], $response->error);
        $this->assertSame(['reason' => 'max_output_tokens'], $response->incompleteDetails);
    }
}
