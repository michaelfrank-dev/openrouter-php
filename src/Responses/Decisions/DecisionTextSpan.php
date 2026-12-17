<?php

declare(strict_types=1);

namespace MichaelFrank\OpenRouter\Responses\Decisions;

/**
 * Class DecisionTextSpan
 *
 * Represents a half-open [start, end) Unicode code point span in state text.
 *
 * @package MichaelFrank\OpenRouter\Responses\Decisions
 */
final readonly class DecisionTextSpan
{
    /**
     * DecisionTextSpan constructor.
     *
     * @param int $start Start offset (inclusive).
     * @param int $end End offset (exclusive).
     */
    public function __construct(
        public int $start,
        public int $end,
    ) {
    }

    /**
     * Builds a DecisionTextSpan from a 2-element list `[start, end]` or associative array.
     *
     * @param array<int|string, mixed> $data
     * @return self|null
     */
    public static function fromArray(array $data): ?self
    {
        $start = $data[0] ?? $data['start'] ?? null;
        $end = $data[1] ?? $data['end'] ?? null;

        if (!is_numeric($start) || !is_numeric($end)) {
            return null;
        }

        return new self(
            start: (int) $start,
            end: (int) $end,
        );
    }
}
