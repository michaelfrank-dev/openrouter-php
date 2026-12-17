<?php

declare(strict_types=1);

namespace MichaelFrank\OpenRouter\Responses\Decisions;

use MichaelFrank\OpenRouter\Support\PayloadNormalizer;

/**
 * Class DecisionAnnotation
 *
 * Represents a top-level source citation annotation returned by the Decisions API.
 *
 * @package MichaelFrank\OpenRouter\Responses\Decisions
 */
final readonly class DecisionAnnotation
{
    /**
     * DecisionAnnotation constructor.
     *
     * @param string $type Annotation type (e.g. 'url_citation').
     * @param string|null $url Citation URL when present.
     * @param string|null $title Citation title when present.
     * @param string|null $content Citation excerpt content when present.
     * @param array<string, mixed> $raw Raw annotation payload for forward compatibility.
     */
    public function __construct(
        public string $type,
        public ?string $url = null,
        public ?string $title = null,
        public ?string $content = null,
        public array $raw = [],
    ) {
    }

    /**
     * Factory to build DecisionAnnotation from payload array.
     *
     * @param array<mixed> $data
     * @return self
     */
    public static function fromArray(array $data): self
    {
        $raw = PayloadNormalizer::asStringKeyedArray($data) ?? [];
        $type = $raw['type'] ?? null;

        $citation = PayloadNormalizer::asStringKeyedArray($raw['url_citation'] ?? null) ?? $raw;
        $url = $citation['url'] ?? null;
        $title = $citation['title'] ?? null;
        $content = $citation['content'] ?? null;

        return new self(
            type: is_string($type) ? $type : '',
            url: is_string($url) ? $url : null,
            title: is_string($title) ? $title : null,
            content: is_string($content) ? $content : null,
            raw: $raw,
        );
    }
}
