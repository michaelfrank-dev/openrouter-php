<?php

declare(strict_types=1);

namespace MichaelFrank\OpenRouter\Responses\Decisions;

use MichaelFrank\OpenRouter\Support\PayloadNormalizer;

/**
 * Class DecisionForecastStep
 *
 * Represents a single forecasted step distribution inside an `extract_forecast` answer.
 *
 * @package MichaelFrank\OpenRouter\Responses\Decisions
 */
final readonly class DecisionForecastStep
{
    /**
     * DecisionForecastStep constructor.
     *
     * @param int|float|string|null $value Point estimate value for this step.
     * @param int|float|string|null $guess Unnormalized guess for this step.
     * @param int|float|string|null $mean Mean of the step distribution.
     * @param int|float|string|null $median Median of the step distribution.
     * @param int|float|string|null $p10 10th percentile of the step distribution.
     * @param int|float|string|null $p90 90th percentile of the step distribution.
     * @param float|null $pBelow Probability mass below `min`.
     * @param float|null $pAbove Probability mass above `max`.
     * @param array<int|string, int|float|string>|null $quantiles Extended percentile map or list when requested.
     * @param float|null $pNull Probability that the step value is null.
     * @param float|null $confidence Confidence score for this step.
     * @param string|null $source Source reference context.
     * @param float|null $spellConfidence OCR/spelling confidence score.
     * @param array<string, mixed> $raw Raw step payload for forward compatibility.
     */
    public function __construct(
        public int|float|string|null $value = null,
        public int|float|string|null $guess = null,
        public int|float|string|null $mean = null,
        public int|float|string|null $median = null,
        public int|float|string|null $p10 = null,
        public int|float|string|null $p90 = null,
        public ?float $pBelow = null,
        public ?float $pAbove = null,
        public ?array $quantiles = null,
        public ?float $pNull = null,
        public ?float $confidence = null,
        public ?string $source = null,
        public ?float $spellConfidence = null,
        public array $raw = [],
    ) {
    }

    /**
     * Factory to build DecisionForecastStep from payload array.
     *
     * @param array<mixed> $data
     * @return self
     */
    public static function fromArray(array $data): self
    {
        $raw = PayloadNormalizer::asStringKeyedArray($data) ?? [];

        return new self(
            value: self::asScalarValue($raw['value'] ?? null),
            guess: self::asScalarValue($raw['guess'] ?? null),
            mean: self::asScalarValue($raw['mean'] ?? null),
            median: self::asScalarValue($raw['median'] ?? null),
            p10: self::asScalarValue($raw['p10'] ?? null),
            p90: self::asScalarValue($raw['p90'] ?? null),
            pBelow: self::asFloat($raw['p_below'] ?? null),
            pAbove: self::asFloat($raw['p_above'] ?? null),
            quantiles: self::asQuantiles($raw['quantiles'] ?? null),
            pNull: self::asFloat($raw['p_null'] ?? null),
            confidence: self::asFloat($raw['confidence'] ?? null),
            source: isset($raw['source']) && is_string($raw['source']) ? $raw['source'] : null,
            spellConfidence: self::asFloat($raw['spell_confidence'] ?? null),
            raw: $raw,
        );
    }

    /**
     * Normalizes a scalar value (int, float, or string), returning null otherwise.
     *
     * @param mixed $value
     * @return int|float|string|null
     */
    private static function asScalarValue(mixed $value): int|float|string|null
    {
        if (is_int($value) || is_float($value) || is_string($value)) {
            return $value;
        }

        return null;
    }

    /**
     * Converts a numeric value to float or returns null.
     *
     * @param mixed $value
     * @return float|null
     */
    private static function asFloat(mixed $value): ?float
    {
        return is_numeric($value) ? (float) $value : null;
    }

    /**
     * Normalizes an extended quantile list or map preserving numeric and ISO date string entries.
     *
     * @param mixed $value
     * @return array<int|string, int|float|string>|null
     */
    private static function asQuantiles(mixed $value): ?array
    {
        if (!is_array($value)) {
            return null;
        }

        $result = [];
        foreach ($value as $key => $item) {
            if (is_int($item) || is_float($item) || is_string($item)) {
                $result[$key] = $item;
            }
        }

        return $result;
    }
}
