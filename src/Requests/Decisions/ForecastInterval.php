<?php

declare(strict_types=1);

namespace MichaelFrank\OpenRouter\Requests\Decisions;

use MichaelFrank\OpenRouter\Exceptions\ValidationException;

/**
 * Class ForecastInterval
 *
 * String-tolerant wrapper for OpenRouter `extract_forecast` interval granularity.
 *
 * @see https://openrouter.ai/docs/guides/features/decisions
 * @package MichaelFrank\OpenRouter\Requests\Decisions
 */
final readonly class ForecastInterval
{
    public const STEP = 'step';
    public const MINUTE = 'minute';
    public const HOUR = 'hour';
    public const DAY = 'day';
    public const WEEK = 'week';
    public const MONTH = 'month';
    public const QUARTER = 'quarter';
    public const YEAR = 'year';

    /**
     * ForecastInterval constructor.
     *
     * @param string $value Interval identifier (e.g. 'day', 'week', 'month').
     * @throws ValidationException When the provided interval is empty or whitespace-only.
     */
    public function __construct(public string $value)
    {
        if (trim($this->value) === '') {
            throw new ValidationException('Forecast interval cannot be empty.');
        }
    }

    /**
     * Creates a ForecastInterval instance from a raw string value.
     *
     * @param string $value
     * @return self
     * @throws ValidationException
     */
    public static function fromString(string $value): self
    {
        return new self($value);
    }
}
