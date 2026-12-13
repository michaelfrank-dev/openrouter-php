<?php

declare(strict_types=1);

namespace MichaelFrank\OpenRouter\Responses\Anthropic;

use MichaelFrank\OpenRouter\Metadata\ResponseMetadata;

/**
 * Class AnthropicMessageResponse
 *
 * Represents a message response returned by OpenRouter's Anthropic Messages API (`POST /api/v1/messages`).
 *
 * @package MichaelFrank\OpenRouter\Responses\Anthropic
 */
final readonly class AnthropicMessageResponse
{
    /**
     * AnthropicMessageResponse constructor.
     *
     * @param string $id Unique message identifier.
     * @param string $type Object type (typically 'message').
     * @param string $role Conversational role (typically 'assistant').
     * @param string $model Model that actually served the request.
     * @param list<AnthropicContentBlock> $content Ordered list of generated content blocks.
     * @param string|null $stopReason Reason generation stopped (e.g. 'end_turn', 'max_tokens', 'tool_use').
     * @param string|null $stopSequence Matched custom stop sequence, if any.
     * @param AnthropicUsage|null $usage Token usage statistics.
     * @param ResponseMetadata $metadata HTTP response metadata and rate limit headers.
     */
    public function __construct(
        public string $id,
        public string $type,
        public string $role,
        public string $model,
        public array $content,
        public ?string $stopReason,
        public ?string $stopSequence,
        public ?AnthropicUsage $usage,
        public ResponseMetadata $metadata,
    ) {
    }

    /**
     * Builds an AnthropicMessageResponse from a decoded API payload array.
     *
     * @param array<mixed> $data
     * @param ResponseMetadata|null $metadata
     * @return self
     */
    public static function fromArray(array $data, ?ResponseMetadata $metadata = null): self
    {
        $content = [];
        if (isset($data['content']) && is_array($data['content'])) {
            foreach ($data['content'] as $block) {
                if (is_array($block)) {
                    $content[] = AnthropicContentBlock::fromArray($block);
                }
            }
        }

        $id = $data['id'] ?? null;
        $type = $data['type'] ?? null;
        $role = $data['role'] ?? null;
        $model = $data['model'] ?? null;
        $stopReason = $data['stop_reason'] ?? null;
        $stopSequence = $data['stop_sequence'] ?? null;

        return new self(
            id: is_string($id) ? $id : '',
            type: is_string($type) ? $type : '',
            role: is_string($role) ? $role : '',
            model: is_string($model) ? $model : '',
            content: $content,
            stopReason: is_string($stopReason) ? $stopReason : null,
            stopSequence: is_string($stopSequence) ? $stopSequence : null,
            usage: isset($data['usage']) && is_array($data['usage'])
                ? AnthropicUsage::fromArray($data['usage'])
                : null,
            metadata: $metadata ?? new ResponseMetadata(),
        );
    }

    /**
     * Extracts and concatenates all text content blocks (`type === 'text'`).
     *
     * Returns null when no text content block is present.
     *
     * @return string|null
     */
    public function getText(): ?string
    {
        $buffer = '';
        $hasText = false;

        foreach ($this->content as $block) {
            if ($block->type === 'text' && $block->text !== null) {
                $buffer .= $block->text;
                $hasText = true;
            }
        }

        return $hasText ? $buffer : null;
    }
}
