<?php

declare(strict_types=1);

namespace MichaelFrank\OpenRouter\Requests\Responses;

use MichaelFrank\OpenRouter\Exceptions\ValidationException;
use MichaelFrank\OpenRouter\Requests\ProviderPreferences;
use MichaelFrank\OpenRouter\Requests\Reasoning\ReasoningConfig;
use MichaelFrank\OpenRouter\Requests\ServiceTier;
use MichaelFrank\OpenRouter\Requests\Tools\ServerTool;
use MichaelFrank\OpenRouter\Requests\Tools\ToolDefinition;

/**
 * Class ResponsesRequest
 *
 * Represents a stateless request payload for the OpenRouter Responses API (`POST /api/v1/responses`).
 *
 * @see https://openrouter.ai/docs/api/reference/responses/overview
 * @package MichaelFrank\OpenRouter\Requests\Responses
 */
final readonly class ResponsesRequest implements \JsonSerializable
{
    /**
     * Primary model identifier, if specified.
     */
    public ?string $model;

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
     * Text prompt or structured list of input items.
     *
     * @var string|array<int|string, mixed>
     */
    public string|array $input;

    /**
     * Explicit OpenRouter service tier selection.
     */
    public ?ServiceTier $serviceTier;

    /**
     * ResponsesRequest constructor.
     *
     * @param string|null $model Primary model identifier.
     * @param string|array<int|string, mixed> $input Input text or structured list of input items.
     * @param array<string>|null $models Ordered list of fallback model IDs (standalone when $model is null, or fallbacks after primary $model). OpenRouter currently enforces a server-side maximum of 3 items.
     * @param string|null $instructions System instructions prepended to the model context.
     * @param bool $stream Whether to stream response events via SSE.
     * @param int|null $maxOutputTokens Upper bound for generated output tokens (must be >= 1 when set).
     * @param float|null $temperature Sampling temperature.
     * @param float|null $topP Nucleus sampling probability threshold.
     * @param array<ServerTool|ToolDefinition>|null $tools Server-side or client-side tool definitions.
     * @param string|array<string, mixed>|null $toolChoice Tool selection strategy.
     * @param ReasoningConfig|null $reasoning Unified reasoning configuration.
     * @param array<string, mixed>|null $text Text/structured output configuration (e.g., `['format' => [...]]`).
     * @param ProviderPreferences|null $provider Provider routing preferences.
     * @param array<string|array<string, mixed>>|null $plugins Plugins configuration.
     * @param ServiceTier|string|null $serviceTier Explicit OpenRouter service tier selection.
     * @param string|null $user End-user identifier for abuse tracking and sticky routing.
     * @param array<string, mixed> $extraParameters Additional arbitrary parameters (lower precedence than typed fields).
     * @throws ValidationException
     */
    public function __construct(
        ?string $model,
        string|array $input,
        ?array $models = null,
        public ?string $instructions = null,
        public bool $stream = false,
        public ?int $maxOutputTokens = null,
        public ?float $temperature = null,
        public ?float $topP = null,
        public ?array $tools = null,
        public string|array|null $toolChoice = null,
        public ?ReasoningConfig $reasoning = null,
        public ?array $text = null,
        public ?ProviderPreferences $provider = null,
        public ?array $plugins = null,
        ServiceTier|string|null $serviceTier = null,
        public ?string $user = null,
        public array $extraParameters = [],
    ) {
        if ($model !== null && trim($model) === '') {
            throw new ValidationException('Model identifier cannot be empty.');
        }

        $this->model = $model;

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

        if ((is_string($input) && trim($input) === '') || (is_array($input) && $input === [])) {
            throw new ValidationException('Input cannot be empty.');
        }

        $this->input = $input;

        if ($maxOutputTokens !== null && $maxOutputTokens < 1) {
            throw new ValidationException('Parameter "maxOutputTokens" must be at least 1.');
        }

        $this->serviceTier = is_string($serviceTier) ? ServiceTier::fromString($serviceTier) : $serviceTier;
    }

    /**
     * Creates a ResponsesRequest configured with an ordered list of fallback models.
     *
     * Note: OpenRouter currently enforces a server-side maximum of 3 items in `models`
     * and requires valid catalog model IDs.
     *
     * @param array<string> $models Ordered list of model IDs to try in priority order.
     * @param string|array<int|string, mixed> $input Input text or structured list of input items.
     * @param string|null $instructions
     * @param bool $stream
     * @param int|null $maxOutputTokens
     * @param float|null $temperature
     * @param float|null $topP
     * @param array<ServerTool|ToolDefinition>|null $tools
     * @param string|array<string, mixed>|null $toolChoice
     * @param ReasoningConfig|null $reasoning
     * @param array<string, mixed>|null $text
     * @param ProviderPreferences|null $provider
     * @param array<string|array<string, mixed>>|null $plugins
     * @param ServiceTier|string|null $serviceTier
     * @param string|null $user
     * @param array<string, mixed> $extraParameters
     * @return self
     * @throws ValidationException
     */
    public static function fromModels(
        array $models,
        string|array $input,
        ?string $instructions = null,
        bool $stream = false,
        ?int $maxOutputTokens = null,
        ?float $temperature = null,
        ?float $topP = null,
        ?array $tools = null,
        string|array|null $toolChoice = null,
        ?ReasoningConfig $reasoning = null,
        ?array $text = null,
        ?ProviderPreferences $provider = null,
        ?array $plugins = null,
        ServiceTier|string|null $serviceTier = null,
        ?string $user = null,
        array $extraParameters = [],
    ): self {
        return new self(
            model: null,
            input: $input,
            models: $models,
            instructions: $instructions,
            stream: $stream,
            maxOutputTokens: $maxOutputTokens,
            temperature: $temperature,
            topP: $topP,
            tools: $tools,
            toolChoice: $toolChoice,
            reasoning: $reasoning,
            text: $text,
            provider: $provider,
            plugins: $plugins,
            serviceTier: $serviceTier,
            user: $user,
            extraParameters: $extraParameters,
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
        return $this->cloneWith(models: $models, stream: $this->stream);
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
     * Returns a new instance with the stream flag updated.
     *
     * @param bool $stream
     * @return self
     * @throws ValidationException
     */
    public function withStream(bool $stream = true): self
    {
        return $this->cloneWith(models: $this->models, stream: $stream);
    }

    /**
     * Clones the request preserving all fields except explicitly overridden ones.
     *
     * @param array<string>|null $models
     * @param bool $stream
     * @return self
     * @throws ValidationException
     */
    private function cloneWith(?array $models, bool $stream): self
    {
        return new self(
            model: $this->model,
            input: $this->input,
            models: $models,
            instructions: $this->instructions,
            stream: $stream,
            maxOutputTokens: $this->maxOutputTokens,
            temperature: $this->temperature,
            topP: $this->topP,
            tools: $this->tools,
            toolChoice: $this->toolChoice,
            reasoning: $this->reasoning,
            text: $this->text,
            provider: $this->provider,
            plugins: $this->plugins,
            serviceTier: $this->serviceTier,
            user: $this->user,
            extraParameters: $this->extraParameters,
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
     * Normalizes input value (string or array possibly containing serializable objects).
     *
     * @param string|array<int|string, mixed> $input
     * @return string|array<int|string, mixed>
     */
    private static function normalizeInput(string|array $input): string|array
    {
        if (is_string($input)) {
            return $input;
        }

        $normalized = [];
        foreach ($input as $key => $item) {
            $normalized[$key] = self::normalizeValue($item);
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

        if ($this->model !== null) {
            $payload['model'] = $this->model;
        } else {
            unset($payload['model']);
        }

        if ($this->models !== null && $this->models !== []) {
            $payload['models'] = $this->models;
        }

        $payload['input'] = self::normalizeInput($this->input);

        if ($this->stream) {
            $payload['stream'] = true;
        } else {
            unset($payload['stream']);
        }

        $optionalFields = [
            'instructions' => $this->instructions,
            'max_output_tokens' => $this->maxOutputTokens,
            'temperature' => $this->temperature,
            'top_p' => $this->topP,
            'tool_choice' => $this->toolChoice,
            'reasoning' => $this->reasoning?->toArray(),
            'text' => $this->text,
            'provider' => $this->provider?->toArray(),
            'plugins' => $this->plugins,
            'service_tier' => $this->serviceTier?->value,
            'user' => $this->user,
        ];

        foreach ($optionalFields as $key => $val) {
            if ($val === null || (is_array($val) && $val === [])) {
                continue;
            }
            $payload[$key] = $val;
        }

        if ($this->tools !== null && $this->tools !== []) {
            $payload['tools'] = array_values(array_map(
                static fn(ServerTool|ToolDefinition $tool): array => $tool->toArray(),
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
