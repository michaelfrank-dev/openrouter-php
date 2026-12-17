<?php

declare(strict_types=1);

namespace MichaelFrank\OpenRouter\Responses\Decisions;

use MichaelFrank\OpenRouter\Support\PayloadNormalizer;

/**
 * Class DecisionEvidenceSource
 *
 * Represents a localized source text range inside a Decisions API evidence excerpt.
 *
 * @see https://openrouter.ai/docs/guides/features/decisions-schema
 * @package MichaelFrank\OpenRouter\Responses\Decisions
 */
final readonly class DecisionEvidenceSource
{
    /**
     * DecisionEvidenceSource constructor.
     *
     * @param int $start Start offset (inclusive) in the original source text.
     * @param int $end End offset (exclusive) in the original source text.
     * @param list<string|int>|null $path Path segments from state or message to the source text.
     * @param int|null $message Zero-based message index in the input when applicable.
     * @param int|null $block Zero-based content block index within the message when applicable.
     */
    public function __construct(
        public int $start,
        public int $end,
        public ?array $path = null,
        public ?int $message = null,
        public ?int $block = null,
    ) {
    }

    /**
     * Factory to build DecisionEvidenceSource from payload array.
     *
     * @param array<mixed> $data
     * @return self
     */
    public static function fromArray(array $data): self
    {
        $raw = PayloadNormalizer::asStringKeyedArray($data) ?? [];
        $start = $raw['start'] ?? null;
        $end = $raw['end'] ?? null;
        $message = $raw['message'] ?? null;
        $block = $raw['block'] ?? null;

        $path = null;
        if (isset($raw['path']) && is_array($raw['path'])) {
            $path = [];
            foreach ($raw['path'] as $segment) {
                if (is_string($segment) || is_int($segment)) {
                    $path[] = $segment;
                }
            }
        }

        return new self(
            start: is_numeric($start) ? (int) $start : 0,
            end: is_numeric($end) ? (int) $end : 0,
            path: $path,
            message: is_numeric($message) ? (int) $message : null,
            block: is_numeric($block) ? (int) $block : null,
        );
    }
}
