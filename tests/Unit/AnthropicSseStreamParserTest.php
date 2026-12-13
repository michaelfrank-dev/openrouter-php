<?php

declare(strict_types=1);

namespace MichaelFrank\OpenRouter\Tests\Unit;

use GuzzleHttp\Psr7\Response;
use GuzzleHttp\Psr7\Utils;
use MichaelFrank\OpenRouter\Exceptions\ApiResponseException;
use MichaelFrank\OpenRouter\Exceptions\NetworkException;
use MichaelFrank\OpenRouter\Http\AnthropicSseStreamParser;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\StreamInterface;

/**
 * Class AnthropicSseStreamParserTest
 *
 * Tests Anthropic SSE event parsing, chunk boundaries, error handling, and forward compatibility.
 *
 * @package MichaelFrank\OpenRouter\Tests\Unit
 */
final class AnthropicSseStreamParserTest extends TestCase
{
    public function testParsesFullFixtureStreamSequence(): void
    {
        $sse = file_get_contents(__DIR__ . '/../Fixtures/anthropic_message_stream.sse');
        $this->assertIsString($sse);

        $response = new Response(200, ['Content-Type' => 'text/event-stream'], Utils::streamFor($sse));
        $events = iterator_to_array((new AnthropicSseStreamParser())->parse($response));

        $this->assertCount(12, $events);
        $this->assertSame('message_start', $events[0]->type);
        $this->assertNotNull($events[0]->message);
        $this->assertSame('anthropic/claude-haiku-4.5', $events[0]->message->model);
        $this->assertSame(15, $events[0]->usage?->inputTokens);

        $this->assertSame('content_block_start', $events[1]->type);
        $this->assertSame(0, $events[1]->index);
        $this->assertSame('thinking', $events[1]->contentBlock?->type);

        $this->assertSame('content_block_delta', $events[2]->type);
        $this->assertSame('Planning greeting.', $events[2]->thinkingDelta);
        $this->assertNull($events[2]->textDelta);

        $this->assertSame('content_block_delta', $events[5]->type);
        $this->assertSame('Oi', $events[5]->textDelta);
        $this->assertSame('content_block_delta', $events[6]->type);
        $this->assertSame('!', $events[6]->textDelta);

        $this->assertSame('ping', $events[8]->type);
        $this->assertSame('future_event', $events[9]->type);
        $this->assertSame('preserved', $events[9]->raw['custom'] ?? null);

        $this->assertSame('message_delta', $events[10]->type);
        $this->assertSame('end_turn', $events[10]->delta['stop_reason'] ?? null);
        $this->assertSame(7, $events[10]->usage?->outputTokens);
        $this->assertSame('message_stop', $events[11]->type);
    }

    public function testParsesTrailingMessageStopAndPartialChunkBoundaries(): void
    {
        $sse = "event: content_block_delta\n"
            . "data: {\"index\":0,\"delta\":{\"type\":\"text_delta\",\"text\":\"Hello\"}}\n\n"
            . "event: message_stop\n"
            . "data: {\"type\":\"message_stop\"}";

        $stream = $this->createChunkedStream($sse, 9);
        $response = new Response(200, ['Content-Type' => 'text/event-stream'], $stream);

        $events = iterator_to_array((new AnthropicSseStreamParser())->parse($response));

        $this->assertCount(2, $events);
        // Falls back to `event: content_block_delta` when JSON has no `type`
        $this->assertSame('content_block_delta', $events[0]->type);
        $this->assertSame('Hello', $events[0]->textDelta);
        $this->assertSame('message_stop', $events[1]->type);
    }

    public function testYieldsTypedMidStreamErrorEventAndStopsAtDone(): void
    {
        $sse = "event: error\n"
            . "data: {\"type\":\"error\",\"error\":{\"type\":\"overloaded_error\",\"message\":\"Overloaded\"}}\n\n"
            . "data: [DONE]\n"
            . "data: {\"type\":\"message_stop\"}\n";

        $response = new Response(200, ['Content-Type' => 'text/event-stream'], Utils::streamFor($sse));
        $events = iterator_to_array((new AnthropicSseStreamParser())->parse($response));

        $this->assertCount(1, $events);
        $this->assertSame('error', $events[0]->type);
        $this->assertSame(['type' => 'overloaded_error', 'message' => 'Overloaded'], $events[0]->error);
    }

    public function testThrowsApiResponseExceptionOnUntypedStreamError(): void
    {
        $sse = "data: " . json_encode(['error' => ['message' => 'Rate limited']], JSON_THROW_ON_ERROR) . "\n";
        $response = new Response(200, ['Content-Type' => 'text/event-stream'], Utils::streamFor($sse));

        $this->expectException(ApiResponseException::class);
        $this->expectExceptionMessage('Rate limited');

        iterator_to_array((new AnthropicSseStreamParser())->parse($response));
    }

    public function testThrowsApiResponseExceptionOnStringStreamError(): void
    {
        $sse = "data: " . json_encode(['error' => 'String stream error'], JSON_THROW_ON_ERROR) . "\n";
        $response = new Response(200, ['Content-Type' => 'text/event-stream'], Utils::streamFor($sse));

        $this->expectException(ApiResponseException::class);
        $this->expectExceptionMessage('String stream error');

        iterator_to_array((new AnthropicSseStreamParser())->parse($response));
    }

    public function testThrowsApiResponseExceptionOnMalformedJsonChunk(): void
    {
        $sse = "data: {\"type\":\"message_start\", invalid\n";
        $response = new Response(200, ['Content-Type' => 'text/event-stream'], Utils::streamFor($sse));

        $this->expectException(ApiResponseException::class);
        $this->expectExceptionMessage('Malformed JSON chunk received in stream');

        iterator_to_array((new AnthropicSseStreamParser())->parse($response));
    }

    public function testDetectsNonSseJsonResponseAndErrorViaHeaderAndPeek(): void
    {
        $jsonResp = new Response(
            200,
            ['Content-Type' => 'application/json'],
            Utils::streamFor(json_encode(['id' => 'msg_1', 'type' => 'message'], JSON_THROW_ON_ERROR))
        );

        try {
            iterator_to_array((new AnthropicSseStreamParser())->parse($jsonResp));
            $this->fail('Expected ApiResponseException for application/json response.');
        } catch (ApiResponseException $e) {
            $this->assertStringContainsString('does not support streaming messages', $e->getMessage());
        }

        $peekedErrorResp = new Response(
            200,
            [],
            Utils::streamFor(json_encode(['error' => ['message' => 'Unsupported model']], JSON_THROW_ON_ERROR))
        );

        try {
            iterator_to_array((new AnthropicSseStreamParser())->parse($peekedErrorResp));
            $this->fail('Expected ApiResponseException for peeked JSON error.');
        } catch (ApiResponseException $e) {
            $this->assertSame('Unsupported model', $e->getMessage());
        }

        $malformedPeek = new Response(200, [], Utils::streamFor('{bad-json'));
        $this->expectException(ApiResponseException::class);
        $this->expectExceptionMessage('Malformed JSON response');
        iterator_to_array((new AnthropicSseStreamParser())->parse($malformedPeek));
    }

    public function testIgnoresNonDataFieldsAndNonArrayPayloads(): void
    {
        $sse = "id: 9\n"
            . "retry: 500\n"
            . "data: 42\n"
            . "data: {\"type\":\"ping\"}\n";

        $response = new Response(200, ['Content-Type' => 'text/event-stream'], Utils::streamFor($sse));
        $events = iterator_to_array((new AnthropicSseStreamParser())->parse($response));

        $this->assertCount(1, $events);
        $this->assertSame('ping', $events[0]->type);
    }

    public function testThrowsNetworkExceptionOnStreamReadError(): void
    {
        $stream = $this->createMock(StreamInterface::class);
        $stream->method('eof')->willReturn(false);
        $stream->method('read')->willThrowException(new \RuntimeException('Connection dropped'));

        $response = new Response(200, ['Content-Type' => 'text/event-stream'], $stream);

        $this->expectException(NetworkException::class);
        $this->expectExceptionMessage('Network error reading Anthropic message stream: Connection dropped');

        iterator_to_array((new AnthropicSseStreamParser())->parse($response));
    }

    private function createChunkedStream(string $content, int $chunkSize): StreamInterface
    {
        $offset = 0;
        $length = strlen($content);

        $stream = $this->createMock(StreamInterface::class);
        $stream->method('eof')->willReturnCallback(static function () use (&$offset, $length): bool {
            return $offset >= $length;
        });
        $stream->method('read')->willReturnCallback(static function (int $requested) use ($content, &$offset, $length, $chunkSize): string {
            if ($offset >= $length) {
                return '';
            }
            $size = min($chunkSize, $requested, $length - $offset);
            $slice = substr($content, $offset, $size);
            $offset += $size;
            return $slice;
        });

        return $stream;
    }
}
