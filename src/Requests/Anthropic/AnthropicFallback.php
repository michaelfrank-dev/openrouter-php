<?php

declare(strict_types=1);

namespace MichaelFrank\OpenRouter\Requests\Anthropic;

use MichaelFrank\OpenRouter\Exceptions\ValidationException;

/**
 * Class AnthropicFallback
 *
 * Represents a single fallback model entry for OpenRouter's Anthropic Messages API.
 * Strictly serializes only the `model` key so forbidden per-fallback overrides cannot be sent.
 *
 * @see https://openrouter.ai/docs/api/reference/anthropic-messages/overview
 * @package MichaelFrank\OpenRouter\Requests\Anthropic
 */
final readonly class AnthropicFallback implements \JsonSerializable
{
    /**
     * AnthropicFallback constructor.
     *
     * @param string $model Non-empty OpenRouter model identifier.
     * @throws ValidationException When the model identifier is empty or whitespace-only.
     */
    public function __construct(public string $model)
    {
        if (trim($this->model) === '') {
            throw new ValidationException('Fallback model identifier cannot be empty.');
        }
    }

    /**
     * Creates an AnthropicFallback instance from a raw model string.
     *
     * @param string $model
     * @return self
     * @throws ValidationException
     */
    public static function fromString(string $model): self
    {
        return new self($model);
    }

    /**
     * Converts to the strict Anthropic fallback payload shape (`['model' => ...]`).
     *
     * @return array{model: string}
     */
    public function toArray(): array
    {
        return [
            'model' => $this->model,
        ];
    }

    /**
     * JSON serialization format.
     *
     * @return array{model: string}
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
