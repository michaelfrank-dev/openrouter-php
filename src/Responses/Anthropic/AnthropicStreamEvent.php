<?php

declare(strict_types=1);

namespace MichaelFrank\OpenRouter\Responses\Anthropic;

use MichaelFrank\OpenRouter\Metadata\ResponseMetadata;

/**
 * Class AnthropicStreamEvent
 *
 * Represents a single Server-Sent Event yielded by OpenRouter's Anthropic Messages API stream.
 *
 * @package MichaelFrank\OpenRouter\Responses\Anthropic
 */
final readonly class AnthropicStreamEvent
{
    /**
     * AnthropicStreamEvent constructor.
     *
     * @param string $type Event type (`message_start`, `content_block_start`, `content_block_delta`, `content_block_stop`, `message_delta`, `message_stop`, `ping`, `error`, or future event types).
     * @param int|null $index Content block index for block-scoped events.
     * @param AnthropicMessageResponse|null $message Initial message object on `message_start`.
     * @param AnthropicContentBlock|null $contentBlock Initial content block on `content_block_start`.
     * @param array<string, mixed>|null $delta Raw delta object on `content_block_delta` or `message_delta`.
     * @param string|null $textDelta Incremental text delta when `$delta['type'] === 'text_delta'`.
     * @param string|null $thinkingDelta Incremental thinking delta when `$delta['type'] === 'thinking_delta'`.
     * @param AnthropicUsage|null $usage Usage counters emitted on `message_start` or `message_delta`.
     * @param array<string, mixed>|null $error Error payload when `type === 'error'`.
     * @param array<string, mixed> $raw Raw event payload for forward compatibility.
     * @param ResponseMetadata $metadata HTTP response metadata.
     */
    public function __construct(
        public string $type,
        public ?int $index,
        public ?AnthropicMessageResponse $message,
        public ?AnthropicContentBlock $contentBlock,
        public ?array $delta,
        public ?string $textDelta,
        public ?string $thinkingDelta,
        public ?AnthropicUsage $usage,
        public ?array $error,
        public array $raw,
        public ResponseMetadata $metadata,
    ) {
    }

    /**
     * Builds an AnthropicStreamEvent from a decoded SSE event payload.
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
        $indexValue = $raw['index'] ?? null;

        $message = null;
        if (isset($raw['message']) && is_array($raw['message'])) {
            $message = AnthropicMessageResponse::fromArray($raw['message'], $resolvedMetadata);
        }

        $contentBlock = null;
        if (isset($raw['content_block']) && is_array($raw['content_block'])) {
            $contentBlock = AnthropicContentBlock::fromArray($raw['content_block']);
        }

        $delta = null;
        $textDelta = null;
        $thinkingDelta = null;
        if (isset($raw['delta']) && is_array($raw['delta'])) {
            $delta = self::normalizeAssoc($raw['delta']);
            $deltaType = $delta['type'] ?? null;
            if (($deltaType === 'text_delta' || $deltaType === null) && isset($delta['text']) && is_string($delta['text'])) {
                $textDelta = $delta['text'];
            }
            if (($deltaType === 'thinking_delta' || $deltaType === null) && isset($delta['thinking']) && is_string($delta['thinking'])) {
                $thinkingDelta = $delta['thinking'];
            }
        }

        $usage = null;
        if (isset($raw['usage']) && is_array($raw['usage'])) {
            $usage = AnthropicUsage::fromArray($raw['usage']);
        } elseif ($message !== null && $message->usage !== null) {
            $usage = $message->usage;
        }

        $error = null;
        if (isset($raw['error']) && is_array($raw['error'])) {
            $error = self::normalizeAssoc($raw['error']);
        }

        return new self(
            type: is_string($typeValue) ? $typeValue : '',
            index: is_numeric($indexValue) ? (int)$indexValue : null,
            message: $message,
            contentBlock: $contentBlock,
            delta: $delta,
            textDelta: $textDelta,
            thinkingDelta: $thinkingDelta,
            usage: $usage,
            error: $error,
            raw: $raw,
            metadata: $resolvedMetadata,
        );
    }

    /**
     * Normalizes an arbitrary array into a string-keyed associative array.
     *
     * @param array<mixed> $data
     * @return array<string, mixed>
     */
    private static function normalizeAssoc(array $data): array
    {
        $normalized = [];
        foreach ($data as $key => $value) {
            $normalized[(string)$key] = $value;
        }

        return $normalized;
    }
}
