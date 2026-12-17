<?php

declare(strict_types=1);

namespace MichaelFrank\OpenRouter\Requests\Decisions;

use MichaelFrank\OpenRouter\Exceptions\ValidationException;

/**
 * Class DecisionAssetType
 *
 * String-tolerant wrapper for OpenRouter Decisions API asset types.
 *
 * @see https://openrouter.ai/docs/guides/features/decisions
 * @package MichaelFrank\OpenRouter\Requests\Decisions
 */
final readonly class DecisionAssetType
{
    public const IMAGE = 'image';
    public const DOCUMENT = 'document';

    /**
     * DecisionAssetType constructor.
     *
     * @param string $value Asset type identifier (e.g. 'image', 'document').
     * @throws ValidationException When the provided asset type is empty or whitespace-only.
     */
    public function __construct(public string $value)
    {
        if (trim($this->value) === '') {
            throw new ValidationException('Decision asset type cannot be empty.');
        }
    }

    /**
     * Creates a DecisionAssetType instance from a raw string value.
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
