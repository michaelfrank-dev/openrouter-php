<?php

declare(strict_types=1);

namespace MichaelFrank\OpenRouter\Requests\Decisions;

use MichaelFrank\OpenRouter\Exceptions\ValidationException;

/**
 * Class EstimateScale
 *
 * String-tolerant wrapper for OpenRouter `extract_estimate` and `extract_forecast` distribution scales.
 *
 * @see https://openrouter.ai/docs/guides/features/decisions
 * @package MichaelFrank\OpenRouter\Requests\Decisions
 */
final readonly class EstimateScale
{
    public const LINEAR = 'linear';
    public const LOG = 'log';

    /**
     * EstimateScale constructor.
     *
     * @param string $value Scale identifier (e.g. 'linear', 'log').
     * @throws ValidationException When the provided scale is empty or whitespace-only.
     */
    public function __construct(public string $value)
    {
        if (trim($this->value) === '') {
            throw new ValidationException('Estimate scale cannot be empty.');
        }
    }

    /**
     * Creates an EstimateScale instance from a raw string value.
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
