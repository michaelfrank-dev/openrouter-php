<?php

declare(strict_types=1);

namespace MichaelFrank\OpenRouter\Responses\Responses;

/**
 * Class ResponseContentPart
 *
 * Represents a single content part within a Responses API output message item.
 *
 * @package MichaelFrank\OpenRouter\Responses\Responses
 */
final readonly class ResponseContentPart
{
    /**
     * ResponseContentPart constructor.
     *
     * @param string $type Content part type (e.g. 'output_text', 'refusal').
     * @param string|null $text Text content when present.
     * @param list<mixed>|null $annotations Optional citations/annotations list.
     * @param array<string, mixed> $raw Raw part payload for forward compatibility.
     */
    public function __construct(
        public string $type,
        public ?string $text = null,
        public ?array $annotations = null,
        public array $raw = [],
    ) {
    }

    /**
     * Builds a ResponseContentPart from raw API payload data.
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
        $annotations = null;
        if (isset($raw['annotations']) && is_array($raw['annotations'])) {
            $annotations = array_values($raw['annotations']);
        }

        return new self(
            type: is_string($type) ? $type : '',
            text: is_string($text) ? $text : null,
            annotations: $annotations,
            raw: $raw,
        );
    }
}
