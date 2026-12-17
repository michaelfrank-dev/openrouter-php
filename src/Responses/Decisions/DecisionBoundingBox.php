<?php

declare(strict_types=1);

namespace MichaelFrank\OpenRouter\Responses\Decisions;

/**
 * Class DecisionBoundingBox
 *
 * Represents normalized image bounding-box coordinates returned by a 'box' decision question.
 *
 * @package MichaelFrank\OpenRouter\Responses\Decisions
 */
final readonly class DecisionBoundingBox
{
    /**
     * DecisionBoundingBox constructor.
     *
     * @param float $top Top edge fraction (0.0 to 1.0).
     * @param float $bottom Bottom edge fraction (0.0 to 1.0).
     * @param float $left Left edge fraction (0.0 to 1.0).
     * @param float $right Right edge fraction (0.0 to 1.0).
     */
    public function __construct(
        public float $top,
        public float $bottom,
        public float $left,
        public float $right,
    ) {
    }

    /**
     * Factory to build DecisionBoundingBox from payload array.
     *
     * @param array<string, mixed> $data
     * @return self
     */
    public static function fromArray(array $data): self
    {
        $top = $data['top'] ?? null;
        $bottom = $data['bottom'] ?? null;
        $left = $data['left'] ?? null;
        $right = $data['right'] ?? null;

        return new self(
            top: is_numeric($top) ? (float) $top : 0.0,
            bottom: is_numeric($bottom) ? (float) $bottom : 0.0,
            left: is_numeric($left) ? (float) $left : 0.0,
            right: is_numeric($right) ? (float) $right : 0.0,
        );
    }
}
