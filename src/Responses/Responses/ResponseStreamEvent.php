<?php

declare(strict_types=1);

namespace MichaelFrank\OpenRouter\Responses\Responses;

use MichaelFrank\OpenRouter\Metadata\ResponseMetadata;

/**
 * Class ResponseStreamEvent
 *
 * Represents a single Server-Sent Event yielded by the OpenRouter Responses API stream.
 *
 * @package MichaelFrank\OpenRouter\Responses\Responses
 */
final readonly class ResponseStreamEvent
{
    /**
     * ResponseStreamEvent constructor.
     *
     * @param string $type Event type (e.g. 'response.output_text.delta', 'response.completed', 'response.failed').
     * @param string|null $delta Incremental text delta when present.
     * @param ResponsesResponse|null $response Embedded response snapshot (e.g. on 'response.created' or 'response.completed').
     * @param array<string, mixed>|null $error Error payload on failure events.
     * @param int|null $sequenceNumber Monotonic stream event sequence number.
     * @param array<string, mixed> $raw Raw event payload for forward compatibility with future event types.
     * @param ResponseMetadata $metadata HTTP response metadata.
     */
    public function __construct(
        public string $type,
        public ?string $delta,
        public ?ResponsesResponse $response,
        public ?array $error,
        public ?int $sequenceNumber,
        public array $raw,
        public ResponseMetadata $metadata,
    ) {
    }

    /**
     * Builds a ResponseStreamEvent from a decoded SSE event payload.
     *
     * @param array<mixed> $data
     * @param ResponseMetadata|null $metadata
     * @param string|null $eventType Optional SSE `event:` header fallback when `type` is absent in JSON.
     * @return self
     */
    public static function fromArray(array $data, ?ResponseMetadata $metadata = null, ?string $eventType = null): self
    {
        $raw = [];
        foreach ($data as $key => $value) {
            $raw[(string)$key] = $value;
        }

        $resolvedMetadata = $metadata ?? new ResponseMetadata();
        $typeValue = $raw['type'] ?? $eventType;
        $deltaValue = $raw['delta'] ?? null;
        $sequenceNumber = $raw['sequence_number'] ?? null;

        $response = null;
        if (isset($raw['response']) && is_array($raw['response'])) {
            $response = ResponsesResponse::fromArray($raw['response'], $resolvedMetadata);
        }

        $error = null;
        if (isset($raw['error']) && is_array($raw['error'])) {
            foreach ($raw['error'] as $errKey => $errValue) {
                $error[(string)$errKey] = $errValue;
            }
        } elseif ($response !== null && $response->error !== null) {
            $error = $response->error;
        }

        return new self(
            type: is_string($typeValue) ? $typeValue : '',
            delta: is_string($deltaValue) ? $deltaValue : null,
            response: $response,
            error: $error,
            sequenceNumber: is_numeric($sequenceNumber) ? (int)$sequenceNumber : null,
            raw: $raw,
            metadata: $resolvedMetadata,
        );
    }
}
