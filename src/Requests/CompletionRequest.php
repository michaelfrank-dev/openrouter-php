<?php

declare(strict_types=1);

namespace MichaelFrank\OpenRouter\Requests;

use MichaelFrank\OpenRouter\Exceptions\ValidationException;
use MichaelFrank\OpenRouter\Requests\Messages\MessageInterface;

/**
 * Class CompletionRequest
 *
 * Represents a complete request structure for chat completions.
 *
 * @package MichaelFrank\OpenRouter\Requests
 */
final readonly class CompletionRequest implements \JsonSerializable
{
    /**
     * Primary model ID, or ordered list of model IDs for fallback routing (legacy shorthand).
     *
     * @var string|list<string>|null
     */
    public string|array|null $model;

    /**
     * Ordered list of model IDs for fallback routing.
     *
     * Note: OpenRouter currently enforces a server-side maximum of 3 items in `models`
     * and requires valid catalog model IDs.
     *
     * @var list<string>|null
     */
    public ?array $models;

    /**
     * CompletionRequest constructor.
     *
     * @param string|array<string>|null $model Primary model ID, or ordered list of model IDs for fallback routing (legacy shorthand).
     * @param array<MessageInterface> $messages
     * @param CompletionOptions $options
     * @param array<string>|null $models Ordered list of model IDs for fallback routing (standalone when $model is null, or fallbacks after primary $model). OpenRouter currently enforces a server-side limit of 3 items and valid catalog IDs.
     * @throws ValidationException
     */
    public function __construct(
        string|array|null $model,
        public array $messages,
        public CompletionOptions $options = new CompletionOptions(),
        ?array $models = null,
    ) {
        if (is_array($model) && $models !== null) {
            throw new ValidationException(
                'Cannot pass an array to "model" when "models" is also provided. Use a primary model string with "models", or pass the full list via "models" / CompletionRequest::fromModels().'
            );
        }

        if (is_string($model)) {
            if (trim($model) === '') {
                throw new ValidationException('Model identifier cannot be empty.');
            }
            $this->model = $model;
        } elseif (is_array($model)) {
            if ($model === []) {
                throw new ValidationException('Models list cannot be empty.');
            }
            $this->model = self::normalizeModelList($model);
        } else {
            $this->model = null;
        }

        if ($models !== null) {
            $normalizedModels = self::normalizeModelList($models);
            if ($this->model === null && $normalizedModels === []) {
                throw new ValidationException('At least one model must be provided via "model" or "models".');
            }
            $this->models = $normalizedModels;
        } else {
            if ($this->model === null) {
                throw new ValidationException('At least one model must be provided via "model" or "models".');
            }
            $this->models = null;
        }
    }

    /**
     * Creates a CompletionRequest configured with an ordered list of fallback models.
     *
     * Note: OpenRouter currently enforces a server-side maximum of 3 items in `models`
     * and requires valid catalog model IDs.
     *
     * @param array<string> $models Ordered list of model IDs to try in priority order.
     * @param array<MessageInterface> $messages
     * @param CompletionOptions $options
     * @return self
     * @throws ValidationException
     */
    public static function fromModels(
        array $models,
        array $messages,
        CompletionOptions $options = new CompletionOptions(),
    ): self {
        return new self(
            model: null,
            messages: $messages,
            options: $options,
            models: $models,
        );
    }

    /**
     * Returns a new instance with the fallback models list updated.
     *
     * Note: OpenRouter currently enforces a server-side maximum of 3 items in `models`
     * and requires valid catalog model IDs.
     *
     * @param array<string>|null $models
     * @return self
     * @throws ValidationException
     */
    public function withFallbackModels(?array $models): self
    {
        return new self(
            model: $this->model,
            messages: $this->messages,
            options: $this->options,
            models: $models,
        );
    }

    /**
     * Returns a new instance with the fallback models list cleared.
     *
     * @return self
     * @throws ValidationException
     */
    public function withoutFallbackModels(): self
    {
        return $this->withFallbackModels(null);
    }

    /**
     * Returns a new instance with the completion options replaced.
     *
     * @param CompletionOptions $options
     * @return self
     * @throws ValidationException
     */
    public function withOptions(CompletionOptions $options): self
    {
        return new self(
            model: $this->model,
            messages: $this->messages,
            options: $options,
            models: $this->models,
        );
    }

    /**
     * Validates and normalizes a model list into sequential string keys.
     *
     * @param array<mixed> $models
     * @return list<string>
     * @throws ValidationException
     */
    private static function normalizeModelList(array $models): array
    {
        $normalized = [];
        foreach ($models as $entry) {
            if (!is_string($entry) || trim($entry) === '') {
                throw new ValidationException('Each model identifier in the models list must be a non-empty string.');
            }
            $normalized[] = $entry;
        }

        return $normalized;
    }

    /**
     * Converts to payload array.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $payload = [];

        if (is_string($this->model)) {
            $payload['model'] = $this->model;
        } elseif (is_array($this->model)) {
            $payload['models'] = $this->model;
        }

        if ($this->models !== null && $this->models !== []) {
            $payload['models'] = $this->models;
        }

        $payload['messages'] = array_map(
            static fn(MessageInterface $m): array => $m->toArray(),
            $this->messages
        );

        return array_merge($payload, array_diff_key($this->options->toArray(), $payload));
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
}
