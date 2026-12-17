<?php

declare(strict_types=1);

namespace MichaelFrank\OpenRouter\Requests\Decisions;

use MichaelFrank\OpenRouter\Exceptions\ValidationException;

/**
 * Class DecisionAssetFormat
 *
 * String-tolerant wrapper for OpenRouter Decisions API asset formats.
 *
 * @see https://openrouter.ai/docs/guides/features/decisions
 * @package MichaelFrank\OpenRouter\Requests\Decisions
 */
final readonly class DecisionAssetFormat
{
    public const PNG = 'png';
    public const JPG = 'jpg';
    public const JPEG = 'jpeg';
    public const WEBP = 'webp';
    public const PDF = 'pdf';

    /**
     * DecisionAssetFormat constructor.
     *
     * @param string $value Asset format identifier (e.g. 'png', 'jpeg', 'webp', 'pdf').
     * @throws ValidationException When the provided asset format is empty or whitespace-only.
     */
    public function __construct(public string $value)
    {
        if (trim($this->value) === '') {
            throw new ValidationException('Decision asset format cannot be empty.');
        }
    }

    /**
     * Creates a DecisionAssetFormat instance from a raw string value.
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
