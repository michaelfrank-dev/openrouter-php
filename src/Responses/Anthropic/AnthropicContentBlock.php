<?php

declare(strict_types=1);

namespace MichaelFrank\OpenRouter\Responses\Anthropic;

/**
 * Class AnthropicContentBlock
 *
 * Represents a single content block in an Anthropic Messages API response (`text`, `thinking`, `tool_use`, etc.).
 *
 * @package MichaelFrank\OpenRouter\Responses\Anthropic
 */
final readonly class AnthropicContentBlock
{
    /**
     * AnthropicContentBlock constructor.
     *
     * @param string $type Content block type (e.g. 'text', 'thinking', 'tool_use').
     * @param string|null $text Text content when `type === 'text'`.
     * @param string|null $thinking Reasoning/thinking content when `type === 'thinking'`.
     * @param string|null $id Tool use identifier when `type === 'tool_use'`.
     * @param string|null $name Tool name when `type === 'tool_use'`.
     * @param array<string, mixed>|null $input Tool input payload when `type === 'tool_use'`.
     * @param array<string, mixed> $raw Raw block payload for forward compatibility with future block types.
     */
    public function __construct(
        public string $type,
        public ?string $text = null,
        public ?string $thinking = null,
        public ?string $id = null,
        public ?string $name = null,
        public ?array $input = null,
        public array $raw = [],
    ) {
    }

    /**
     * Builds an AnthropicContentBlock from raw API payload data.
     *
     * @param array<mixed> $data
     * @return self
     */
    public static function fromArray(array $data): self
    {
        $raw = [];
        foreach ($data as $key => $value) {
            $raw[(string)$key] = $value;
        }

        $type = $raw['type'] ?? null;
        $text = $raw['text'] ?? null;
        $thinking = $raw['thinking'] ?? null;
        $id = $raw['id'] ?? null;
        $name = $raw['name'] ?? null;

        $input = null;
        if (isset($raw['input']) && is_array($raw['input'])) {
            $input = [];
            foreach ($raw['input'] as $inputKey => $inputValue) {
                $input[(string)$inputKey] = $inputValue;
            }
        }

        return new self(
            type: is_string($type) ? $type : '',
            text: is_string($text) ? $text : null,
            thinking: is_string($thinking) ? $thinking : null,
            id: is_string($id) ? $id : null,
            name: is_string($name) ? $name : null,
            input: $input,
            raw: $raw,
        );
    }
}
