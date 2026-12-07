<?php

declare(strict_types=1);

namespace MichaelFrank\OpenRouter\Requests;

use MichaelFrank\OpenRouter\Exceptions\ValidationException;

/**
 * Class ServiceTier
 *
 * String-tolerant wrapper for OpenRouter service tier selection.
 *
 * @see https://openrouter.ai/docs/guides/features/service-tiers
 * @package MichaelFrank\OpenRouter\Requests
 */
final readonly class ServiceTier
{
    public const DEFAULT = 'default';
    public const FLEX = 'flex';
    public const PRIORITY = 'priority';
    public const FAST = 'fast';
    public const ULTRAFAST = 'ultrafast';

    /**
     * ServiceTier constructor.
     *
     * @param string $value Service tier identifier (e.g. 'default', 'flex', 'priority', 'fast', 'ultrafast').
     * @throws ValidationException When the provided service tier is empty or whitespace-only.
     */
    public function __construct(public string $value)
    {
        if (trim($this->value) === '') {
            throw new ValidationException('Service tier cannot be empty.');
        }
    }

    /**
     * Creates a ServiceTier instance from a raw string value.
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
     * Standard capacity tier ('default').
     *
     * @return self
     */
    public static function default(): self
    {
        return new self(self::DEFAULT);
    }

    /**
     * Lower-price, lower-priority capacity tier ('flex').
     *
     * @return self
     */
    public static function flex(): self
    {
        return new self(self::FLEX);
    }

    /**
     * Priority processing capacity tier ('priority').
     *
     * @return self
     */
    public static function priority(): self
    {
        return new self(self::PRIORITY);
    }

    /**
     * Alias for priority processing capacity tier ('fast').
     *
     * @return self
     */
    public static function fast(): self
    {
        return new self(self::FAST);
    }

    /**
     * Ultrafast processing capacity tier ('ultrafast').
     *
     * @return self
     */
    public static function ultrafast(): self
    {
        return new self(self::ULTRAFAST);
    }
}
