<?php

declare(strict_types=1);

namespace MichaelFrank\OpenRouter\Requests\Decisions;

use MichaelFrank\OpenRouter\Exceptions\ValidationException;

/**
 * Class DecisionQuestion
 *
 * Represents a typed judgment or value extraction question for the Decisions API.
 *
 * @see https://openrouter.ai/docs/guides/features/decisions
 * @package MichaelFrank\OpenRouter\Requests\Decisions
 */
final readonly class DecisionQuestion implements \JsonSerializable
{
    public DecisionQuestionType $type;

    /**
     * DecisionQuestion constructor.
     *
     * @param DecisionQuestionType|string $type Question type identifier.
     * @param string|array<int|string, mixed>|null $instructions Optional guidance (required for 'box' questions; string or structured array for judgments, string only for value questions).
     * @param array<int|string, mixed>|null $criteria Criteria map, ordered list, or extraction settings.
     * @throws ValidationException When a 'box' question omits instructions or a value question uses structured instructions.
     */
    public function __construct(
        DecisionQuestionType|string $type,
        public string|array|null $instructions = null,
        public ?array $criteria = null,
    ) {
        $this->type = is_string($type) ? DecisionQuestionType::fromString($type) : $type;

        $isEmptyInstructions = $this->instructions === null
            || (is_string($this->instructions) && trim($this->instructions) === '')
            || (is_array($this->instructions) && $this->instructions === []);

        if ($this->type->value === DecisionQuestionType::BOX && $isEmptyInstructions) {
            throw new ValidationException('Parameter "instructions" is required for "box" questions.');
        }

        if ($this->type->isValueQuestion() && is_array($this->instructions)) {
            throw new ValidationException('Value questions require string "instructions".');
        }
    }

    /**
     * Creates a binary evaluation ('noul') question.
     *
     * @param string|array<int|string, mixed>|null $instructions
     * @param string|array<int|string, mixed>|null $trueCriteria Optional guidance defining 'true'.
     * @param string|array<int|string, mixed>|null $falseCriteria Optional guidance defining 'false'.
     * @return self
     * @throws ValidationException
     */
    public static function noul(
        string|array|null $instructions = null,
        string|array|null $trueCriteria = null,
        string|array|null $falseCriteria = null,
    ): self {
        return self::buildBinaryQuestion(DecisionQuestionType::NOUL, $instructions, $trueCriteria, $falseCriteria);
    }

    /**
     * Creates a binary evaluation ('predicate') question (alias for 'noul').
     *
     * @param string|array<int|string, mixed>|null $instructions
     * @param string|array<int|string, mixed>|null $trueCriteria Optional guidance defining 'true'.
     * @param string|array<int|string, mixed>|null $falseCriteria Optional guidance defining 'false'.
     * @return self
     * @throws ValidationException
     */
    public static function predicate(
        string|array|null $instructions = null,
        string|array|null $trueCriteria = null,
        string|array|null $falseCriteria = null,
    ): self {
        return self::buildBinaryQuestion(DecisionQuestionType::PREDICATE, $instructions, $trueCriteria, $falseCriteria);
    }

    /**
     * Creates a multi-class classification ('choice') question.
     *
     * @param array<string, string|array<int|string, mixed>|null> $criteria Non-empty map of option keys to descriptions or structured guidance.
     * @param string|array<int|string, mixed>|null $instructions
     * @return self
     * @throws ValidationException
     */
    public static function choice(array $criteria, string|array|null $instructions = null): self
    {
        if ($criteria === []) {
            throw new ValidationException('Choice question "criteria" cannot be empty.');
        }

        $normalized = [];
        foreach ($criteria as $key => $description) {
            if (trim($key) === '') {
                throw new ValidationException('Choice question criteria keys must be non-empty strings.');
            }
            if (is_string($description) && trim($description) === '') {
                throw new ValidationException('Choice question criteria descriptions must be non-empty strings.');
            }
            if (is_array($description) && $description === []) {
                throw new ValidationException('Choice question structured criteria descriptions cannot be empty.');
            }
            $normalized[$key] = $description;
        }

        return new self(
            type: DecisionQuestionType::CHOICE,
            instructions: $instructions,
            criteria: $normalized,
        );
    }

    /**
     * Creates an ordered scale evaluation ('score') question.
     *
     * @param array<int, string|array<int|string, mixed>> $criteria Non-empty ordered list of level descriptions or structured guidance (0 to N-1).
     * @param string|array<int|string, mixed>|null $instructions
     * @return self
     * @throws ValidationException
     */
    public static function score(array $criteria, string|array|null $instructions = null): self
    {
        if ($criteria === []) {
            throw new ValidationException('Score question "criteria" cannot be empty.');
        }

        $normalized = [];
        foreach ($criteria as $description) {
            if (is_string($description) && trim($description) === '') {
                throw new ValidationException('Score question criteria entries must be non-empty strings.');
            }
            if (is_array($description) && $description === []) {
                throw new ValidationException('Score question structured criteria entries cannot be empty.');
            }
            $normalized[] = $description;
        }

        return new self(
            type: DecisionQuestionType::SCORE,
            instructions: $instructions,
            criteria: $normalized,
        );
    }

    /**
     * Creates a visual object localization ('box') question.
     *
     * @param string|array<int|string, mixed> $instructions Required description naming the target and its image.
     * @return self
     * @throws ValidationException
     */
    public static function box(string|array $instructions): self
    {
        return new self(
            type: DecisionQuestionType::BOX,
            instructions: $instructions,
        );
    }

    /**
     * Creates an 'extract_text' value question.
     *
     * @param string|null $instructions
     * @param string|null $unit
     * @param float|null $nullThreshold
     * @return self
     * @throws ValidationException
     */
    public static function extractText(
        ?string $instructions = null,
        ?string $unit = null,
        ?float $nullThreshold = null,
    ): self {
        return new self(
            type: DecisionQuestionType::EXTRACT_TEXT,
            instructions: $instructions,
            criteria: self::buildValueCriteria(unit: $unit, nullThreshold: $nullThreshold),
        );
    }

    /**
     * Creates an 'extract_number' value question.
     *
     * @param string|null $instructions
     * @param string|null $unit
     * @param bool|null $integer
     * @param int|null $decimals
     * @param float|null $nullThreshold
     * @return self
     * @throws ValidationException
     */
    public static function extractNumber(
        ?string $instructions = null,
        ?string $unit = null,
        ?bool $integer = null,
        ?int $decimals = null,
        ?float $nullThreshold = null,
    ): self {
        return new self(
            type: DecisionQuestionType::EXTRACT_NUMBER,
            instructions: $instructions,
            criteria: self::buildValueCriteria(
                unit: $unit,
                integer: $integer,
                decimals: $decimals,
                nullThreshold: $nullThreshold,
            ),
        );
    }

    /**
     * Creates an 'extract_date' value question.
     *
     * @param string|null $instructions
     * @param string|null $unit
     * @param float|null $nullThreshold
     * @return self
     * @throws ValidationException
     */
    public static function extractDate(
        ?string $instructions = null,
        ?string $unit = null,
        ?float $nullThreshold = null,
    ): self {
        return new self(
            type: DecisionQuestionType::EXTRACT_DATE,
            instructions: $instructions,
            criteria: self::buildValueCriteria(unit: $unit, nullThreshold: $nullThreshold),
        );
    }

    /**
     * Creates an 'extract_time' value question.
     *
     * @param string|null $instructions
     * @param string|null $unit
     * @param float|null $nullThreshold
     * @return self
     * @throws ValidationException
     */
    public static function extractTime(
        ?string $instructions = null,
        ?string $unit = null,
        ?float $nullThreshold = null,
    ): self {
        return new self(
            type: DecisionQuestionType::EXTRACT_TIME,
            instructions: $instructions,
            criteria: self::buildValueCriteria(unit: $unit, nullThreshold: $nullThreshold),
        );
    }

    /**
     * Creates an 'extract_datetime' value question.
     *
     * @param string|null $instructions
     * @param string|null $unit
     * @param float|null $nullThreshold
     * @return self
     * @throws ValidationException
     */
    public static function extractDatetime(
        ?string $instructions = null,
        ?string $unit = null,
        ?float $nullThreshold = null,
    ): self {
        return new self(
            type: DecisionQuestionType::EXTRACT_DATETIME,
            instructions: $instructions,
            criteria: self::buildValueCriteria(unit: $unit, nullThreshold: $nullThreshold),
        );
    }

    /**
     * Creates an 'extract_duration' value question.
     *
     * @param string|null $instructions
     * @param string|null $unit
     * @param bool|null $integer
     * @param int|null $decimals
     * @param float|null $nullThreshold
     * @return self
     * @throws ValidationException
     */
    public static function extractDuration(
        ?string $instructions = null,
        ?string $unit = null,
        ?bool $integer = null,
        ?int $decimals = null,
        ?float $nullThreshold = null,
    ): self {
        return new self(
            type: DecisionQuestionType::EXTRACT_DURATION,
            instructions: $instructions,
            criteria: self::buildValueCriteria(
                unit: $unit,
                integer: $integer,
                decimals: $decimals,
                nullThreshold: $nullThreshold,
            ),
        );
    }

    /**
     * Creates an 'extract_estimate' distribution question.
     *
     * @param int|float|string $min Lower bound of the distribution.
     * @param int|float|string $max Upper bound of the distribution.
     * @param string|null $instructions
     * @param int|float|string|null $step Optional increment spacing (> 0, or 'month'/'year' for date estimates).
     * @param EstimateScale|string|null $scale Optional scale ('linear' or 'log').
     * @param string|null $unit
     * @param float|null $nullThreshold
     * @return self
     * @throws ValidationException
     */
    public static function extractEstimate(
        int|float|string $min,
        int|float|string $max,
        ?string $instructions = null,
        int|float|string|null $step = null,
        EstimateScale|string|null $scale = null,
        ?string $unit = null,
        ?float $nullThreshold = null,
    ): self {
        return new self(
            type: DecisionQuestionType::EXTRACT_ESTIMATE,
            instructions: $instructions,
            criteria: self::buildValueCriteria(
                unit: $unit,
                nullThreshold: $nullThreshold,
                min: $min,
                max: $max,
                step: $step,
                scale: $scale,
            ),
        );
    }

    /**
     * Creates an 'extract_forecast' sequential distribution question.
     *
     * @param int|float|string $min Lower bound of the distribution.
     * @param int|float|string $max Upper bound of the distribution.
     * @param int $horizon Number of future steps (must be >= 1).
     * @param ForecastInterval|string $interval Time frequency/step size.
     * @param string|null $instructions
     * @param int|float|string|null $step Optional increment spacing (> 0, or 'month'/'year' for date forecasts).
     * @param EstimateScale|string|null $scale Optional scale ('linear' or 'log').
     * @param string|null $unit
     * @param float|null $nullThreshold
     * @return self
     * @throws ValidationException
     */
    public static function extractForecast(
        int|float|string $min,
        int|float|string $max,
        int $horizon,
        ForecastInterval|string $interval,
        ?string $instructions = null,
        int|float|string|null $step = null,
        EstimateScale|string|null $scale = null,
        ?string $unit = null,
        ?float $nullThreshold = null,
    ): self {
        if ($horizon < 1) {
            throw new ValidationException('Forecast horizon must be at least 1.');
        }

        return new self(
            type: DecisionQuestionType::EXTRACT_FORECAST,
            instructions: $instructions,
            criteria: self::buildValueCriteria(
                unit: $unit,
                nullThreshold: $nullThreshold,
                min: $min,
                max: $max,
                step: $step,
                scale: $scale,
                horizon: $horizon,
                interval: $interval,
            ),
        );
    }

    /**
     * Creates a 'multi_extract_text' list extraction question.
     *
     * @param string|null $instructions
     * @param string|null $unit
     * @param float|null $nullThreshold
     * @return self
     * @throws ValidationException
     */
    public static function multiExtractText(
        ?string $instructions = null,
        ?string $unit = null,
        ?float $nullThreshold = null,
    ): self {
        return new self(
            type: DecisionQuestionType::MULTI_EXTRACT_TEXT,
            instructions: $instructions,
            criteria: self::buildValueCriteria(unit: $unit, nullThreshold: $nullThreshold),
        );
    }

    /**
     * Creates a 'multi_extract_number' list extraction question.
     *
     * @param string|null $instructions
     * @param string|null $unit
     * @param bool|null $integer
     * @param int|null $decimals
     * @return self
     * @throws ValidationException
     */
    public static function multiExtractNumber(
        ?string $instructions = null,
        ?string $unit = null,
        ?bool $integer = null,
        ?int $decimals = null,
    ): self {
        return new self(
            type: DecisionQuestionType::MULTI_EXTRACT_NUMBER,
            instructions: $instructions,
            criteria: self::buildValueCriteria(unit: $unit, integer: $integer, decimals: $decimals),
        );
    }

    /**
     * Creates a 'multi_extract_date' list extraction question.
     *
     * @param string|null $instructions
     * @param string|null $unit
     * @return self
     * @throws ValidationException
     */
    public static function multiExtractDate(
        ?string $instructions = null,
        ?string $unit = null,
    ): self {
        return new self(
            type: DecisionQuestionType::MULTI_EXTRACT_DATE,
            instructions: $instructions,
            criteria: self::buildValueCriteria(unit: $unit),
        );
    }

    /**
     * Returns whether this question uses a known judgment primitive.
     *
     * @return bool
     */
    public function isJudgment(): bool
    {
        return $this->type->isJudgment();
    }

    /**
     * Returns whether this question uses a known value extraction primitive.
     *
     * @return bool
     */
    public function isValueQuestion(): bool
    {
        return $this->type->isValueQuestion();
    }

    /**
     * Serializes the question into OpenRouter payload format.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $payload = [
            'type' => $this->type->value,
        ];

        if ($this->instructions !== null && (!is_array($this->instructions) || $this->instructions !== [])) {
            $payload['instructions'] = $this->instructions;
        }

        if ($this->criteria !== null && $this->criteria !== []) {
            $payload['criteria'] = $this->criteria;
        }

        return $payload;
    }

    /**
     * JSON serialization format.
     *
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    /**
     * Builds binary question ('noul' or 'predicate') with optional true/false criteria.
     *
     * @param string $type
     * @param string|array<int|string, mixed>|null $instructions
     * @param string|array<int|string, mixed>|null $trueCriteria
     * @param string|array<int|string, mixed>|null $falseCriteria
     * @return self
     * @throws ValidationException
     */
    private static function buildBinaryQuestion(
        string $type,
        string|array|null $instructions,
        string|array|null $trueCriteria,
        string|array|null $falseCriteria,
    ): self {
        $criteria = [];
        if ($trueCriteria !== null) {
            $criteria['true'] = $trueCriteria;
        }
        if ($falseCriteria !== null) {
            $criteria['false'] = $falseCriteria;
        }

        return new self(
            type: $type,
            instructions: $instructions,
            criteria: $criteria !== [] ? $criteria : null,
        );
    }

    /**
     * Validates and filters value-question criteria keys.
     *
     * @param string|null $unit
     * @param bool|null $integer
     * @param int|null $decimals
     * @param float|null $nullThreshold
     * @param int|float|string|null $min
     * @param int|float|string|null $max
     * @param int|float|string|null $step
     * @param EstimateScale|string|null $scale
     * @param int|null $horizon
     * @param ForecastInterval|string|null $interval
     * @return array<string, mixed>|null
     * @throws ValidationException
     */
    private static function buildValueCriteria(
        ?string $unit = null,
        ?bool $integer = null,
        ?int $decimals = null,
        ?float $nullThreshold = null,
        int|float|string|null $min = null,
        int|float|string|null $max = null,
        int|float|string|null $step = null,
        EstimateScale|string|null $scale = null,
        ?int $horizon = null,
        ForecastInterval|string|null $interval = null,
    ): ?array {
        if ($decimals !== null && $decimals < 0) {
            throw new ValidationException('Parameter "decimals" cannot be negative.');
        }

        if ($nullThreshold !== null && ($nullThreshold < 0.0 || $nullThreshold > 1.0)) {
            throw new ValidationException('Parameter "nullThreshold" must be between 0.0 and 1.0.');
        }

        if ((is_int($step) || is_float($step)) && $step <= 0) {
            throw new ValidationException('Parameter "step" must be greater than 0.');
        }

        if (is_string($step) && trim($step) === '') {
            throw new ValidationException('Parameter "step" cannot be empty.');
        }

        $scaleObj = is_string($scale) ? EstimateScale::fromString($scale) : $scale;
        $intervalObj = is_string($interval) ? ForecastInterval::fromString($interval) : $interval;

        $candidates = [
            'min' => $min,
            'max' => $max,
            'horizon' => $horizon,
            'interval' => $intervalObj?->value,
            'step' => $step,
            'scale' => $scaleObj?->value,
            'unit' => $unit,
            'integer' => $integer,
            'decimals' => $decimals,
            'null_threshold' => $nullThreshold,
        ];

        $criteria = [];
        foreach ($candidates as $key => $value) {
            if ($value !== null) {
                $criteria[$key] = $value;
            }
        }

        return $criteria !== [] ? $criteria : null;
    }
}
