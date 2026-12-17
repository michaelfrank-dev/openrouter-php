<?php

declare(strict_types=1);

namespace MichaelFrank\OpenRouter\Requests\Decisions;

use MichaelFrank\OpenRouter\Exceptions\ValidationException;

/**
 * Class DecisionQuestionType
 *
 * String-tolerant wrapper for OpenRouter Decisions API question types.
 *
 * @see https://openrouter.ai/docs/guides/features/decisions
 * @package MichaelFrank\OpenRouter\Requests\Decisions
 */
final readonly class DecisionQuestionType
{
    public const NOUL = 'noul';
    public const PREDICATE = 'predicate';
    public const CHOICE = 'choice';
    public const SCORE = 'score';
    public const BOX = 'box';
    public const EXTRACT_TEXT = 'extract_text';
    public const EXTRACT_NUMBER = 'extract_number';
    public const EXTRACT_DATE = 'extract_date';
    public const EXTRACT_TIME = 'extract_time';
    public const EXTRACT_DATETIME = 'extract_datetime';
    public const EXTRACT_DURATION = 'extract_duration';
    public const EXTRACT_ESTIMATE = 'extract_estimate';
    public const EXTRACT_FORECAST = 'extract_forecast';
    public const MULTI_EXTRACT_TEXT = 'multi_extract_text';
    public const MULTI_EXTRACT_NUMBER = 'multi_extract_number';
    public const MULTI_EXTRACT_DATE = 'multi_extract_date';

    private const JUDGMENT_TYPES = [
        self::NOUL,
        self::PREDICATE,
        self::CHOICE,
        self::SCORE,
        self::BOX,
    ];

    private const VALUE_TYPES = [
        self::EXTRACT_TEXT,
        self::EXTRACT_NUMBER,
        self::EXTRACT_DATE,
        self::EXTRACT_TIME,
        self::EXTRACT_DATETIME,
        self::EXTRACT_DURATION,
        self::EXTRACT_ESTIMATE,
        self::EXTRACT_FORECAST,
        self::MULTI_EXTRACT_TEXT,
        self::MULTI_EXTRACT_NUMBER,
        self::MULTI_EXTRACT_DATE,
    ];

    /**
     * DecisionQuestionType constructor.
     *
     * @param string $value Question type identifier (e.g. 'noul', 'choice', 'extract_text').
     * @throws ValidationException When the provided question type is empty or whitespace-only.
     */
    public function __construct(public string $value)
    {
        if (trim($this->value) === '') {
            throw new ValidationException('Decision question type cannot be empty.');
        }
    }

    /**
     * Creates a DecisionQuestionType instance from a raw string value.
     *
     * @param string $value
     * @return self
     * @throws ValidationException
     */
    public static function fromString(string $value): self
    {
        return new self($value);
    }

    /**
     * Returns whether this type is a known judgment primitive.
     *
     * @return bool
     */
    public function isJudgment(): bool
    {
        return in_array($this->value, self::JUDGMENT_TYPES, true);
    }

    /**
     * Returns whether this type is a known value extraction question.
     *
     * @return bool
     */
    public function isValueQuestion(): bool
    {
        return in_array($this->value, self::VALUE_TYPES, true);
    }
}
