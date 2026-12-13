<?php

declare(strict_types=1);

namespace MichaelFrank\OpenRouter\Requests\Anthropic;

use MichaelFrank\OpenRouter\Exceptions\ValidationException;
use MichaelFrank\OpenRouter\Requests\Messages\MessageInterface;
use MichaelFrank\OpenRouter\Requests\ProviderPreferences;
use MichaelFrank\OpenRouter\Requests\Tools\ServerTool;
use MichaelFrank\OpenRouter\Requests\Tools\ToolDefinition;

/**
 * Class AnthropicMessageRequest
 *
 * Represents a request payload for OpenRouter's Anthropic Messages API (`POST /api/v1/messages`).
 *
 * @see https://openrouter.ai/docs/api/reference/anthropic-messages/overview
 * @package MichaelFrank\OpenRouter\Requests\Anthropic
 */
final readonly class AnthropicMessageRequest implements \JsonSerializable
{
    /**
     * Primary model identifier (always required by OpenRouter's Anthropic Messages API schema).
     */
    public string $model;

    /**
     * Ordered list of fallback model objects (`[{ "model": "..." }]`).
     *
     * Note: OpenRouter currently enforces a server-side maximum of 3 items in `fallbacks`
     * and rejects `fallbacks` + `models` combined with HTTP 400.
     *
     * @var list<AnthropicFallback>|null
     */
    public ?array $fallbacks;

    /**
     * Ordered list of model IDs for OpenRouter routing (mutually exclusive with `$fallbacks`).
     *
     * Note: OpenRouter currently enforces a server-side maximum of 3 items in `models`.
     *
     * @var list<string>|null
     */
    public ?array $models;

    /**
     * AnthropicMessageRequest constructor.
     *
     * @param string $model Primary model identifier (required by OpenRouter's Anthropic Messages API schema).
     * @param int $maxTokens Maximum number of tokens to generate before stopping (must be >= 1).
     * @param array<int, MessageInterface|array<string, mixed>> $messages Non-empty list of conversation messages.
     * @param string|array<int, array<string, mixed>>|null $system System prompt string or content block array.
     * @param array<AnthropicFallback|string>|null $fallbacks Ordered fallback models (mutually exclusive with `$models`). Server-side limit: 3 items.
     * @param array<string>|null $models Ordered model list (mutually exclusive with `$fallbacks`). Server-side limit: 3 items.
     * @param bool $stream Whether to stream SSE events.
     * @param float|null $temperature Sampling temperature.
     * @param float|null $topP Nucleus sampling probability threshold.
     * @param int|null $topK Top-K sampling cutoff.
     * @param array<string>|null $stopSequences Custom stop sequences.
     * @param array<int, array<string, mixed>|ServerTool|ToolDefinition>|null $tools Tool definitions (Anthropic schema arrays or SDK tool VOs).
     * @param string|array<string, mixed>|null $toolChoice Tool selection strategy.
     * @param array<string, mixed>|null $thinking Extended thinking configuration (e.g. `['type' => 'enabled', 'budget_tokens' => 1024]`).
     * @param ProviderPreferences|null $provider OpenRouter provider routing preferences.
     * @param array<string, mixed>|null $metadata Request metadata object (e.g. `['user_id' => '...']`).
     * @param string|null $anthropicVersion Optional `anthropic-version` HTTP header (defaults to `'2023-06-01'`). Not serialized in JSON body.
     * @param array<string, mixed> $extraParameters Additional arbitrary parameters (lower precedence than typed fields).
     * @throws ValidationException
     */
    public function __construct(
        string $model,
        public int $maxTokens,
        public array $messages,
        public string|array|null $system = null,
        ?array $fallbacks = null,
        ?array $models = null,
        public bool $stream = false,
        public ?float $temperature = null,
        public ?float $topP = null,
        public ?int $topK = null,
        public ?array $stopSequences = null,
        public ?array $tools = null,
        public string|array|null $toolChoice = null,
        public ?array $thinking = null,
        public ?ProviderPreferences $provider = null,
        public ?array $metadata = null,
        public ?string $anthropicVersion = '2023-06-01',
        public array $extraParameters = [],
    ) {
        if (trim($model) === '') {
            throw new ValidationException('Model identifier cannot be empty.');
        }

        if ($this->maxTokens < 1) {
            throw new ValidationException('Parameter "maxTokens" must be at least 1.');
        }

        if ($this->messages === []) {
            throw new ValidationException('Messages list cannot be empty.');
        }

        if ($this->anthropicVersion !== null && trim($this->anthropicVersion) === '') {
            throw new ValidationException('Parameter "anthropicVersion" cannot be empty when specified.');
        }

        $this->model = $model;
        $this->fallbacks = $fallbacks !== null ? self::normalizeFallbacks($fallbacks) : null;
        $this->models = $models !== null ? self::normalizeModelList($models) : null;

        $hasFallbacks = $this->fallbacks !== null && $this->fallbacks !== [];
        $hasModels = $this->models !== null && $this->models !== [];

        if ($hasFallbacks && $hasModels) {
            throw new ValidationException('Parameters "fallbacks" and "models" are mutually exclusive.');
        }
    }

    /**
     * Creates an AnthropicMessageRequest configured with an ordered `models` list.
     *
     * Note: OpenRouter currently enforces a server-side maximum of 3 items in `models`.
     *
     * @param array<string> $models
     * @param int $maxTokens
     * @param array<int, MessageInterface|array<string, mixed>> $messages
     * @param string|array<int, array<string, mixed>>|null $system
     * @param bool $stream
     * @param float|null $temperature
     * @param float|null $topP
     * @param int|null $topK
     * @param array<string>|null $stopSequences
     * @param array<int, array<string, mixed>|ServerTool|ToolDefinition>|null $tools
     * @param string|array<string, mixed>|null $toolChoice
     * @param array<string, mixed>|null $thinking
     * @param ProviderPreferences|null $provider
     * @param array<string, mixed>|null $metadata
     * @param string|null $anthropicVersion
     * @param array<string, mixed> $extraParameters
     * @return self
     * @throws ValidationException
     */
    public static function fromModels(
        array $models,
        int $maxTokens,
        array $messages,
        string|array|null $system = null,
        bool $stream = false,
        ?float $temperature = null,
        ?float $topP = null,
        ?int $topK = null,
        ?array $stopSequences = null,
        ?array $tools = null,
        string|array|null $toolChoice = null,
        ?array $thinking = null,
        ?ProviderPreferences $provider = null,
        ?array $metadata = null,
        ?string $anthropicVersion = '2023-06-01',
        array $extraParameters = [],
    ): self {
        $normalizedModels = self::normalizeModelList($models);
        if ($normalizedModels === []) {
            throw new ValidationException('Models list cannot be empty.');
        }

        return new self(
            model: $normalizedModels[0],
            maxTokens: $maxTokens,
            messages: $messages,
            system: $system,
            fallbacks: null,
            models: $normalizedModels,
            stream: $stream,
            temperature: $temperature,
            topP: $topP,
            topK: $topK,
            stopSequences: $stopSequences,
            tools: $tools,
            toolChoice: $toolChoice,
            thinking: $thinking,
            provider: $provider,
            metadata: $metadata,
            anthropicVersion: $anthropicVersion,
            extraParameters: $extraParameters,
        );
    }

    /**
     * Returns a new instance with the Anthropic `fallbacks` list updated.
     *
     * Note: OpenRouter currently enforces a server-side maximum of 3 items in `fallbacks`.
     *
     * @param array<AnthropicFallback|string>|null $fallbacks
     * @return self
     * @throws ValidationException
     */
    public function withFallbacks(?array $fallbacks): self
    {
        return $this->cloneWith($fallbacks, $this->models, $this->stream, $this->anthropicVersion);
    }

    /**
     * Returns a new instance with the Anthropic `fallbacks` list cleared.
     *
     * @return self
     * @throws ValidationException
     */
    public function withoutFallbacks(): self
    {
        return $this->withFallbacks(null);
    }

    /**
     * Returns a new instance with the OpenRouter `models` fallback list updated.
     *
     * Note: OpenRouter currently enforces a server-side maximum of 3 items in `models`.
     *
     * @param array<string>|null $models
     * @return self
     * @throws ValidationException
     */
    public function withFallbackModels(?array $models): self
    {
        return $this->cloneWith($this->fallbacks, $models, $this->stream, $this->anthropicVersion);
    }

    /**
     * Returns a new instance with the OpenRouter `models` list cleared.
     *
     * @return self
     * @throws ValidationException
     */
    public function withoutFallbackModels(): self
    {
        return $this->withFallbackModels(null);
    }

    /**
     * Returns a new instance with the stream flag updated.
     *
     * @param bool $stream
     * @return self
     * @throws ValidationException
     */
    public function withStream(bool $stream = true): self
    {
        return $this->cloneWith($this->fallbacks, $this->models, $stream, $this->anthropicVersion);
    }

    /**
     * Returns a new instance with the `anthropic-version` HTTP header value updated.
     *
     * @param string|null $anthropicVersion
     * @return self
     * @throws ValidationException
     */
    public function withAnthropicVersion(?string $anthropicVersion): self
    {
        return $this->cloneWith($this->fallbacks, $this->models, $this->stream, $anthropicVersion);
    }

    /**
     * Clones the request with updated routing, streaming, or version parameters.
     *
     * @param array<AnthropicFallback|string>|null $fallbacks
     * @param array<string>|null $models
     * @param bool $stream
     * @param string|null $anthropicVersion
     * @return self
     * @throws ValidationException
     */
    private function cloneWith(
        ?array $fallbacks,
        ?array $models,
        bool $stream,
        ?string $anthropicVersion,
    ): self {
        return new self(
            model: $this->model,
            maxTokens: $this->maxTokens,
            messages: $this->messages,
            system: $this->system,
            fallbacks: $fallbacks,
            models: $models,
            stream: $stream,
            temperature: $this->temperature,
            topP: $this->topP,
            topK: $this->topK,
            stopSequences: $this->stopSequences,
            tools: $this->tools,
            toolChoice: $this->toolChoice,
            thinking: $this->thinking,
            provider: $this->provider,
            metadata: $this->metadata,
            anthropicVersion: $anthropicVersion,
            extraParameters: $this->extraParameters,
        );
    }

    /**
     * Validates and normalizes Anthropic fallback entries.
     *
     * @param array<mixed> $fallbacks
     * @return list<AnthropicFallback>
     * @throws ValidationException
     */
    private static function normalizeFallbacks(array $fallbacks): array
    {
        $normalized = [];
        foreach ($fallbacks as $entry) {
            if ($entry instanceof AnthropicFallback) {
                $normalized[] = $entry;
            } elseif (is_string($entry)) {
                $normalized[] = AnthropicFallback::fromString($entry);
            } else {
                throw new ValidationException(
                    'Each fallback entry must be an AnthropicFallback instance or a non-empty model string.'
                );
            }
        }

        return $normalized;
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
     * Normalizes an arbitrary nested value by calling toArray() or jsonSerialize() when available.
     *
     * @param mixed $value
     * @return mixed
     */
    private static function normalizeValue(mixed $value): mixed
    {
        if (is_object($value)) {
            $toArrayCallback = [$value, 'toArray'];
            if (is_callable($toArrayCallback)) {
                return $toArrayCallback();
            }

            if ($value instanceof \JsonSerializable) {
                return $value->jsonSerialize();
            }

            return $value;
        }

        if (is_array($value)) {
            $result = [];
            foreach ($value as $k => $v) {
                $result[$k] = self::normalizeValue($v);
            }

            return $result;
        }

        return $value;
    }

    /**
     * Converts request properties to serializable payload array.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $payload = $this->extraParameters;
        $payload['model'] = $this->model;

        $payload['max_tokens'] = $this->maxTokens;
        $payload['messages'] = array_values(array_map(
            static fn(mixed $message): mixed => self::normalizeValue($message),
            $this->messages
        ));

        if ($this->fallbacks !== null && $this->fallbacks !== []) {
            $payload['fallbacks'] = array_map(
                static fn(AnthropicFallback $fallback): array => $fallback->toArray(),
                $this->fallbacks
            );
        } else {
            unset($payload['fallbacks']);
        }

        if ($this->models !== null && $this->models !== []) {
            $payload['models'] = $this->models;
        } else {
            unset($payload['models']);
        }

        if ($this->stream) {
            $payload['stream'] = true;
        } else {
            unset($payload['stream']);
        }

        $optionalFields = [
            'system' => $this->system,
            'temperature' => $this->temperature,
            'top_p' => $this->topP,
            'top_k' => $this->topK,
            'stop_sequences' => $this->stopSequences,
            'tool_choice' => $this->toolChoice,
            'thinking' => $this->thinking,
            'provider' => $this->provider?->toArray(),
            'metadata' => $this->metadata,
        ];

        foreach ($optionalFields as $key => $val) {
            if ($val === null || (is_array($val) && $val === [])) {
                continue;
            }
            $payload[$key] = $val;
        }

        if ($this->tools !== null && $this->tools !== []) {
            $payload['tools'] = array_values(array_map(
                static fn(mixed $tool): mixed => self::normalizeValue($tool),
                $this->tools
            ));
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
}
