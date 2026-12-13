<?php

declare(strict_types=1);

namespace MichaelFrank\OpenRouter\Http;

use MichaelFrank\OpenRouter\Exceptions\ApiResponseException;
use MichaelFrank\OpenRouter\Exceptions\NetworkException;
use MichaelFrank\OpenRouter\Metadata\ResponseMetadata;
use MichaelFrank\OpenRouter\Responses\Anthropic\AnthropicStreamEvent;

/**
 * Class AnthropicSseStreamParser
 *
 * Parses incoming Server-Sent Event payloads for OpenRouter's Anthropic Messages API.
 *
 * @package MichaelFrank\OpenRouter\Http
 */
final class AnthropicSseStreamParser
{
    /**
     * Parses the streaming SSE response, yielding AnthropicStreamEvent objects.
     *
     * @param \Psr\Http\Message\ResponseInterface $response
     * @return \Generator<int, AnthropicStreamEvent, mixed, null>
     * @throws NetworkException
     * @throws ApiResponseException
     */
    public function parse(\Psr\Http\Message\ResponseInterface $response): \Generator
    {
        $body = $response->getBody();
        $buffer = '';
        $metadata = ResponseMetadata::fromResponse($response);

        $contentType = strtolower($response->getHeaderLine('Content-Type'));
        $isJson = str_contains($contentType, 'application/json');

        if (!$isJson && !str_contains($contentType, 'event-stream')) {
            try {
                $peek = $body->read(1);
                if ($peek === '{' || $peek === '[') {
                    $isJson = true;
                }
                if ($peek !== '') {
                    $buffer .= $peek;
                }
            } catch (\Throwable) {
                // Ignore peek errors and proceed to streaming loop
            }
        }

        if ($isJson) {
            $bodyContent = $buffer . $body->getContents();
            try {
                $payload = json_decode($bodyContent, true, 512, JSON_THROW_ON_ERROR);
            } catch (\JsonException $e) {
                throw new ApiResponseException(
                    'Malformed JSON response: ' . $e->getMessage(),
                    $bodyContent,
                    $metadata,
                    $e
                );
            }

            if (is_array($payload) && array_key_exists('error', $payload) && $payload['error'] !== null) {
                throw new ApiResponseException(
                    $this->extractErrorMessage($payload['error'], 'Unknown API error'),
                    $bodyContent,
                    $metadata
                );
            }

            throw new ApiResponseException(
                'Expected event stream response (text/event-stream), but received application/json. The selected model or provider does not support streaming messages.',
                $bodyContent,
                $metadata
            );
        }

        $currentEventType = null;

        while (!$body->eof()) {
            try {
                $chunk = $body->read(4096);
            } catch (\Throwable $e) {
                throw new NetworkException(
                    'Network error reading Anthropic message stream: ' . $e->getMessage(),
                    $metadata,
                    $e
                );
            }

            if ($chunk === '') {
                usleep(1000);
                continue;
            }

            $buffer .= $chunk;

            while (($pos = strpos($buffer, "\n")) !== false) {
                $line = trim(substr($buffer, 0, $pos));
                $buffer = substr($buffer, $pos + 1);

                if ($line === '') {
                    $currentEventType = null;
                    continue;
                }

                if (str_starts_with($line, ':')) {
                    continue;
                }

                if (str_starts_with($line, 'event:')) {
                    $eventName = trim(substr($line, 6));
                    $currentEventType = $eventName !== '' ? $eventName : null;
                    continue;
                }

                if (!str_starts_with($line, 'data:')) {
                    continue;
                }

                $data = trim(substr($line, 5));
                if ($data === '[DONE]') {
                    return null;
                }

                $event = $this->parseDataLine($data, $metadata, $currentEventType);
                $currentEventType = null;
                if ($event !== null) {
                    yield $event;
                }
            }
        }

        $trailingLine = trim($buffer);
        if ($trailingLine !== '' && str_starts_with($trailingLine, 'data:')) {
            $data = trim(substr($trailingLine, 5));
            if ($data !== '[DONE]') {
                $event = $this->parseDataLine($data, $metadata, $currentEventType);
                if ($event !== null) {
                    yield $event;
                }
            }
        }

        return null;
    }

    /**
     * Decodes a single SSE `data:` JSON payload into an AnthropicStreamEvent.
     *
     * @param string $data
     * @param ResponseMetadata $metadata
     * @param string|null $currentEventType
     * @return AnthropicStreamEvent|null
     * @throws ApiResponseException
     */
    private function parseDataLine(string $data, ResponseMetadata $metadata, ?string $currentEventType): ?AnthropicStreamEvent
    {
        try {
            $payload = json_decode($data, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new ApiResponseException(
                'Malformed JSON chunk received in stream: ' . $e->getMessage(),
                $data,
                $metadata,
                $e
            );
        }

        if (!is_array($payload)) {
            return null;
        }

        if (!isset($payload['type']) && array_key_exists('error', $payload) && $payload['error'] !== null) {
            throw new ApiResponseException(
                $this->extractErrorMessage($payload['error'], 'Unknown stream error'),
                $data,
                $metadata
            );
        }

        return AnthropicStreamEvent::fromArray($payload, $metadata, $currentEventType);
    }

    /**
     * Extracts a human-readable error message from a raw API error value.
     *
     * @param mixed $errorObj
     * @param string $default
     * @return string
     */
    private function extractErrorMessage(mixed $errorObj, string $default): string
    {
        if (is_array($errorObj)) {
            $message = $errorObj['message'] ?? $errorObj['code'] ?? $default;
            return is_scalar($message) ? (string)$message : $default;
        }

        if (is_string($errorObj) && $errorObj !== '') {
            return $errorObj;
        }

        return $default;
    }
}
