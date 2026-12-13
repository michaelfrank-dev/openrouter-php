<?php

declare(strict_types=1);

namespace MichaelFrank\OpenRouter\Tests\Unit;

use GuzzleHttp\Psr7\Response;
use GuzzleHttp\Psr7\Utils;
use MichaelFrank\OpenRouter\Exceptions\ApiResponseException;
use MichaelFrank\OpenRouter\Exceptions\NetworkException;
use MichaelFrank\OpenRouter\Http\ResponseSseStreamParser;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\StreamInterface;

/**
 * Class ResponseSseStreamParserTest
 *
 * Tests SSE event parsing, chunk boundary buffering, error handling, and forward compatibility.
 *
 * @package MichaelFrank\OpenRouter\Tests\Unit
 */
final class ResponseSseStreamParserTest extends TestCase
{
    public function testParsesFixtureStreamEventsIncludingUnknownAndCompleted(): void
    {
        $sse = file_get_contents(__DIR__ . '/../Fixtures/responses_stream.sse');
        $this->assertIsString($sse);

        $response = new Response(200, ['Content-Type' => 'text/event-stream'], Utils::streamFor($sse));
        $parser = new ResponseSseStreamParser();
        $events = iterator_to_array($parser->parse($response));

        $this->assertCount(5, $events);
        $this->assertSame('response.created', $events[0]->type);
        $this->assertSame(0, $events[0]->sequenceNumber);
        $this->assertNotNull($events[0]->response);
        $this->assertSame('in_progress', $events[0]->response->status);

        $this->assertSame('response.output_text.delta', $events[1]->type);
        $this->assertSame('Hello', $events[1]->delta);
        $this->assertSame(1, $events[1]->sequenceNumber);

        $this->assertSame('response.output_text.delta', $events[2]->type);
        $this->assertSame(' world!', $events[2]->delta);

        $this->assertSame('response.future_event', $events[3]->type);
        $this->assertSame('preserved', $events[3]->raw['custom_field'] ?? null);

        $this->assertSame('response.completed', $events[4]->type);
        $this->assertNotNull($events[4]->response);
        $this->assertSame('completed', $events[4]->response->status);
        $this->assertSame('Hello world!', $events[4]->response->getOutputText());
        $this->assertNotNull($events[4]->response->usage);
        $this->assertSame(12, $events[4]->response->usage->totalTokens);
    }

    public function testHandlesPartialLineChunkBoundariesAndTrailingDataWithoutNewline(): void
    {
        $sse = "event: response.output_text.delta\n"
            . "data: {\"type\":\"response.output_text.delta\",\"delta\":\"Hi\"}\n\n"
            . "event: response.incomplete\n"
            . "data: {\"response\":{\"id\":\"resp_inc\",\"object\":\"response\",\"status\":\"incomplete\",\"model\":\"openai/gpt-4o\",\"output\":[]}}";

        $stream = $this->createChunkedStream($sse, 7);
        $response = new Response(200, ['Content-Type' => 'text/event-stream'], $stream);

        $parser = new ResponseSseStreamParser();
        $events = iterator_to_array($parser->parse($response));

        $this->assertCount(2, $events);
        $this->assertSame('response.output_text.delta', $events[0]->type);
        $this->assertSame('Hi', $events[0]->delta);

        // Second event had no `type` in JSON so it falls back to `event: response.incomplete`
        $this->assertSame('response.incomplete', $events[1]->type);
        $this->assertNotNull($events[1]->response);
        $this->assertSame('incomplete', $events[1]->response->status);
    }

    public function testYieldsResponseFailedEventWithoutThrowing(): void
    {
        $sse = "event: response.failed\n"
            . "data: {\"type\":\"response.failed\",\"sequence_number\":2,\"response\":{\"id\":\"resp_f\",\"object\":\"response\",\"status\":\"failed\",\"model\":\"openai/gpt-4o\",\"output\":[],\"error\":{\"code\":\"rate_limit\",\"message\":\"Too many requests\"}}}\n\n"
            . "data: [DONE]\n";

        $response = new Response(200, ['Content-Type' => 'text/event-stream'], Utils::streamFor($sse));
        $events = iterator_to_array((new ResponseSseStreamParser())->parse($response));

        $this->assertCount(1, $events);
        $this->assertSame('response.failed', $events[0]->type);
        $this->assertSame(['code' => 'rate_limit', 'message' => 'Too many requests'], $events[0]->error);
        $this->assertNotNull($events[0]->response);
        $this->assertSame('failed', $events[0]->response->status);
    }

    public function testUntypedStreamErrorThrowsApiResponseException(): void
    {
        $sse = "data: " . json_encode(['error' => ['message' => 'Upstream timeout']], JSON_THROW_ON_ERROR) . "\n";
        $response = new Response(200, ['Content-Type' => 'text/event-stream'], Utils::streamFor($sse));

        $this->expectException(ApiResponseException::class);
        $this->expectExceptionMessage('Upstream timeout');

        iterator_to_array((new ResponseSseStreamParser())->parse($response));
    }

    public function testMalformedJsonChunkThrowsApiResponseException(): void
    {
        $sse = "data: {\"type\":\"response.output_text.delta\", broken\n";
        $response = new Response(200, ['Content-Type' => 'text/event-stream'], Utils::streamFor($sse));

        $this->expectException(ApiResponseException::class);
        $this->expectExceptionMessage('Malformed JSON chunk received in stream');

        iterator_to_array((new ResponseSseStreamParser())->parse($response));
    }

    public function testNonSseJsonResponseThrowsApiResponseException(): void
    {
        $payload = json_encode(['id' => 'resp_1', 'object' => 'response'], JSON_THROW_ON_ERROR);
        $response = new Response(200, ['Content-Type' => 'application/json'], Utils::streamFor($payload));

        $this->expectException(ApiResponseException::class);
        $this->expectExceptionMessage('does not support streaming responses');

        iterator_to_array((new ResponseSseStreamParser())->parse($response));
    }

    public function testNonSseJsonErrorResponseThrowsApiResponseException(): void
    {
        $payload = json_encode(['error' => ['message' => 'Invalid model']], JSON_THROW_ON_ERROR);
        $response = new Response(200, ['Content-Type' => 'application/json'], Utils::streamFor($payload));

        $this->expectException(ApiResponseException::class);
        $this->expectExceptionMessage('Invalid model');

        iterator_to_array((new ResponseSseStreamParser())->parse($response));
    }

    public function testStreamReadFailureThrowsNetworkException(): void
    {
        $stream = $this->createMock(StreamInterface::class);
        $stream->method('eof')->willReturn(false);
        $stream->method('read')->willThrowException(new \RuntimeException('Socket reset'));

        $response = new Response(200, ['Content-Type' => 'text/event-stream'], $stream);

        $this->expectException(NetworkException::class);
        $this->expectExceptionMessage('Network error reading response stream: Socket reset');

        iterator_to_array((new ResponseSseStreamParser())->parse($response));
    }

    public function testDetectsNonSseJsonViaPeekWithoutContentTypeHeader(): void
    {
        $payload = json_encode(['id' => 'resp_peek', 'object' => 'response'], JSON_THROW_ON_ERROR);
        $response = new Response(200, [], Utils::streamFor($payload));

        $this->expectException(ApiResponseException::class);
        $this->expectExceptionMessage('does not support streaming responses');

        iterator_to_array((new ResponseSseStreamParser())->parse($response));
    }

    public function testThrowsApiResponseExceptionOnMalformedPeekedJson(): void
    {
        $response = new Response(200, [], Utils::streamFor('{not-valid-json'));

        $this->expectException(ApiResponseException::class);
        $this->expectExceptionMessage('Malformed JSON response');

        iterator_to_array((new ResponseSseStreamParser())->parse($response));
    }

    public function testThrowsApiResponseExceptionOnStringStreamError(): void
    {
        $sse = "data: " . json_encode(['error' => 'String stream error'], JSON_THROW_ON_ERROR) . "\n";
        $response = new Response(200, ['Content-Type' => 'text/event-stream'], Utils::streamFor($sse));

        $this->expectException(ApiResponseException::class);
        $this->expectExceptionMessage('String stream error');

        iterator_to_array((new ResponseSseStreamParser())->parse($response));
    }

    public function testIgnoresNonDataSseFieldsAndNonArrayJsonPayloads(): void
    {
        $sse = "id: 42\n"
            . "retry: 1000\n"
            . "data: 123\n"
            . "data: {\"type\":\"response.output_text.delta\",\"delta\":\"OK\"}\n\n"
            . "data: [DONE]\n";

        $response = new Response(200, ['Content-Type' => 'text/event-stream'], Utils::streamFor($sse));
        $events = iterator_to_array((new ResponseSseStreamParser())->parse($response));

        $this->assertCount(1, $events);
        $this->assertSame('response.output_text.delta', $events[0]->type);
        $this->assertSame('OK', $events[0]->delta);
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
