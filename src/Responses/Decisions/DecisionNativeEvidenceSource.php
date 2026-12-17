<?php

declare(strict_types=1);

namespace MichaelFrank\OpenRouter\Responses\Decisions;

use MichaelFrank\OpenRouter\Support\PayloadNormalizer;

/**
 * Class DecisionNativeEvidenceSource
 *
 * Represents a LangSmith-native evidence reference before path normalization.
 *
 * @see https://openrouter.ai/docs/guides/features/decisions-schema
 * @package MichaelFrank\OpenRouter\Responses\Decisions
 */
final readonly class DecisionNativeEvidenceSource
{
    /**
     * DecisionNativeEvidenceSource constructor.
     *
     * @param int $message Zero-based message index in the input.
     * @param int|null $block Zero-based content block index, or null for plain text.
     * @param list<string|int>|null $path Optional path segments inside the message or block.
     * @param int|null $start Optional local start offset (inclusive).
     * @param int|null $end Optional local end offset (exclusive).
     */
    public function __construct(
        public int $message,
        public ?int $block = null,
        public ?array $path = null,
        public ?int $start = null,
        public ?int $end = null,
    ) {
    }

    /**
     * Factory to build DecisionNativeEvidenceSource from payload array.
     *
     * @param array<mixed> $data
     * @return self
     */
    public static function fromArray(array $data): self
    {
        $raw = PayloadNormalizer::asStringKeyedArray($data) ?? [];
        $message = $raw['message'] ?? null;
        $block = $raw['block'] ?? null;
        $start = $raw['start'] ?? null;
        $end = $raw['end'] ?? null;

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
            message: is_numeric($message) ? (int) $message : 0,
            block: is_numeric($block) ? (int) $block : null,
            path: $path,
            start: is_numeric($start) ? (int) $start : null,
            end: is_numeric($end) ? (int) $end : null,
        );
    }
}
