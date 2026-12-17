<?php

declare(strict_types=1);

namespace MichaelFrank\OpenRouter\Responses\Decisions;

use MichaelFrank\OpenRouter\Enums\DecisionAnswerType;
use MichaelFrank\OpenRouter\Support\PayloadNormalizer;

/**
 * Class DecisionAnswer
 *
 * Represents a typed judgment, value extraction, or refusal answer returned by the Decisions API.
 *
 * @package MichaelFrank\OpenRouter\Responses\Decisions
 */
final readonly class DecisionAnswer
{
    /**
     * DecisionAnswer constructor.
     *
     * @param DecisionAnswerType $type Discriminated answer type enum (falls back to Unknown).
     * @param string $rawType Original raw type string returned by the API.
     * @param float|null $noul Probability (0.0 to 1.0) for 'noul'/'predicate' answers.
     * @param string|null $choice Winning option key for 'choice' answers.
     * @param float|null $score Continuous interpolated score for 'score' answers.
     * @param array<int|string, float>|null $probabilities Per-option or per-level probability map.
     * @param array<int|string, string|array<int|string, mixed>>|null $legend Index-to-criteria legend map for 'score' answers.
     * @param DecisionBoundingBox|null $box Localized bounding box for 'box' answers.
     * @param float|null $confidence Confidence score for the answer.
     * @param string|int|float|list<string|int|float|null>|null $value Extracted scalar, list, or forecast step values.
     * @param string|int|float|list<string|int|float|null>|null $guess Unnormalized guess value(s).
     * @param string|null $unit Unit associated with the extracted value.
     * @param DecisionTextSpan|null $span Character offset span in state text for scalar extractions.
     * @param list<DecisionTextSpan|null>|null $spans Character offset spans for list extractions (null when an item has no text offset).
     * @param list<float>|null $confidences Per-item confidence scores for list extractions.
     * @param float|null $pNull Probability that the field value is null/missing.
     * @param string|null $source Source reference context for the extracted value.
     * @param float|null $spellConfidence OCR/spelling confidence score.
     * @param int|float|string|list<int|float|string|null>|null $mean Distribution mean (scalar for estimate, list for forecast).
     * @param int|float|string|list<int|float|string|null>|null $median Distribution median (scalar for estimate, list for forecast).
     * @param int|float|string|list<int|float|string|null>|null $p10 10th percentile (scalar for estimate, list for forecast).
     * @param int|float|string|list<int|float|string|null>|null $p90 90th percentile (scalar for estimate, list for forecast).
     * @param float|null $pBelow Probability mass below `min`.
     * @param float|null $pAbove Probability mass above `max`.
     * @param array<int|string, int|float|string>|null $quantiles Extended percentile map or list when requested.
     * @param list<DecisionForecastStep>|null $steps Per-step forecast estimates for `extract_forecast`.
     * @param array<string, mixed> $raw Raw answer payload for forward compatibility.
     * @param list<DecisionEvidence>|null $evidence Optional supporting excerpts for `noul`, `choice`, or `score` answers.
     */
    public function __construct(
        public DecisionAnswerType $type,
        public string $rawType = '',
        public ?float $noul = null,
        public ?string $choice = null,
        public ?float $score = null,
        public ?array $probabilities = null,
        public ?array $legend = null,
        public ?DecisionBoundingBox $box = null,
        public ?float $confidence = null,
        public string|int|float|array|null $value = null,
        public string|int|float|array|null $guess = null,
        public ?string $unit = null,
        public ?DecisionTextSpan $span = null,
        public ?array $spans = null,
        public ?array $confidences = null,
        public ?float $pNull = null,
        public ?string $source = null,
        public ?float $spellConfidence = null,
        public int|float|string|array|null $mean = null,
        public int|float|string|array|null $median = null,
        public int|float|string|array|null $p10 = null,
        public int|float|string|array|null $p90 = null,
        public ?float $pBelow = null,
        public ?float $pAbove = null,
        public ?array $quantiles = null,
        public ?array $steps = null,
        public array $raw = [],
        public ?array $evidence = null,
    ) {
    }

    /**
     * Factory to build DecisionAnswer from payload array.
     *
     * @param array<mixed> $data
     * @return self
     */
    public static function fromArray(array $data): self
    {
        $raw = PayloadNormalizer::asStringKeyedArray($data) ?? [];
        $rawType = isset($raw['type']) && is_string($raw['type']) ? $raw['type'] : '';
        $type = $rawType !== '' ? DecisionAnswerType::fromString($rawType) : DecisionAnswerType::Unknown;

        $boxData = PayloadNormalizer::asStringKeyedArray($raw['box'] ?? null);

        $span = null;
        if (isset($raw['span']) && is_array($raw['span'])) {
            $span = DecisionTextSpan::fromArray($raw['span']);
        }

        $spans = null;
        if (isset($raw['spans']) && is_array($raw['spans'])) {
            $spans = [];
            foreach ($raw['spans'] as $spanEntry) {
                if ($spanEntry === null) {
                    $spans[] = null;
                } elseif (is_array($spanEntry)) {
                    $spans[] = DecisionTextSpan::fromArray($spanEntry);
                }
            }
        }

        $confidences = null;
        if (isset($raw['confidences']) && is_array($raw['confidences'])) {
            $confidences = [];
            foreach ($raw['confidences'] as $conf) {
                if (is_numeric($conf)) {
                    $confidences[] = (float) $conf;
                }
            }
        }

        $steps = null;
        if (isset($raw['steps']) && is_array($raw['steps'])) {
            $steps = [];
            foreach ($raw['steps'] as $stepEntry) {
                if (is_array($stepEntry)) {
                    $steps[] = DecisionForecastStep::fromArray($stepEntry);
                }
            }
        }

        $evidence = null;
        if (isset($raw['evidence']) && is_array($raw['evidence'])) {
            $evidence = [];
            foreach ($raw['evidence'] as $evidenceEntry) {
                if (is_array($evidenceEntry)) {
                    $evidence[] = DecisionEvidence::fromArray($evidenceEntry);
                }
            }
        }

        return new self(
            type: $type,
            rawType: $rawType,
            noul: self::asFloat($raw['noul'] ?? null),
            choice: isset($raw['choice']) && is_string($raw['choice']) ? $raw['choice'] : null,
            score: self::asFloat($raw['score'] ?? null),
            probabilities: self::asFloatMap($raw['probabilities'] ?? null),
            legend: self::asLegendMap($raw['legend'] ?? null),
            box: $boxData !== null ? DecisionBoundingBox::fromArray($boxData) : null,
            confidence: self::asFloat($raw['confidence'] ?? null),
            value: self::asScalarOrList($raw['value'] ?? null),
            guess: self::asScalarOrList($raw['guess'] ?? null),
            unit: isset($raw['unit']) && is_string($raw['unit']) ? $raw['unit'] : null,
            span: $span,
            spans: $spans,
            confidences: $confidences,
            pNull: self::asFloat($raw['p_null'] ?? null),
            source: isset($raw['source']) && is_string($raw['source']) ? $raw['source'] : null,
            spellConfidence: self::asFloat($raw['spell_confidence'] ?? null),
            mean: self::asScalarOrList($raw['mean'] ?? null),
            median: self::asScalarOrList($raw['median'] ?? null),
            p10: self::asScalarOrList($raw['p10'] ?? null),
            p90: self::asScalarOrList($raw['p90'] ?? null),
            pBelow: self::asFloat($raw['p_below'] ?? null),
            pAbove: self::asFloat($raw['p_above'] ?? null),
            quantiles: self::asQuantiles($raw['quantiles'] ?? null),
            steps: $steps,
            raw: $raw,
            evidence: $evidence,
        );
    }

    /**
     * Returns whether the provider refused to answer this question.
     *
     * @return bool
     */
    public function isRefusal(): bool
    {
        return $this->type === DecisionAnswerType::Refusal;
    }

    /**
     * Returns whether this answer carries a valid, non-refused, recognized response type.
     *
     * @return bool
     */
    public function isAnswered(): bool
    {
        return $this->type !== DecisionAnswerType::Refusal && $this->type !== DecisionAnswerType::Unknown;
    }

    /**
     * Returns whether this answer matches the given DecisionAnswerType.
     *
     * @param DecisionAnswerType $type
     * @return bool
     */
    public function isType(DecisionAnswerType $type): bool
    {
        return $this->type === $type;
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
     * Converts an array into a string-keyed float map.
     *
     * @param mixed $value
     * @return array<int|string, float>|null
     */
    private static function asFloatMap(mixed $value): ?array
    {
        if (!is_array($value)) {
            return null;
        }

        $result = [];
        foreach ($value as $key => $item) {
            if (is_numeric($item)) {
                $result[(string) $key] = (float) $item;
            }
        }

        return $result;
    }

    /**
     * Converts an array into a score legend map supporting scalar and structured criteria entries.
     *
     * @param mixed $value
     * @return array<int|string, string|array<int|string, mixed>>|null
     */
    private static function asLegendMap(mixed $value): ?array
    {
        if (!is_array($value)) {
            return null;
        }

        $result = [];
        foreach ($value as $key => $item) {
            if (is_scalar($item)) {
                $result[(string) $key] = (string) $item;
            } elseif (is_array($item)) {
                $result[(string) $key] = $item;
            }
        }

        return $result;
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

    /**
     * Normalizes scalar or list-of-scalar values for extracted fields and distribution summaries.
     *
     * @param mixed $value
     * @return string|int|float|list<string|int|float|null>|null
     */
    private static function asScalarOrList(mixed $value): string|int|float|array|null
    {
        if (is_string($value) || is_int($value) || is_float($value)) {
            return $value;
        }

        if (!is_array($value)) {
            return null;
        }

        $list = [];
        foreach ($value as $item) {
            if ($item === null || is_string($item) || is_int($item) || is_float($item)) {
                $list[] = $item;
            }
        }

        return $list;
    }
}
