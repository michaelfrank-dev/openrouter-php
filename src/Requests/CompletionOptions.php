<?php

declare(strict_types=1);

namespace MichaelFrank\OpenRouter\Requests;

use MichaelFrank\OpenRouter\Enums\Verbosity;
use MichaelFrank\OpenRouter\Requests\ProviderRouting\SearchContextSize;
use MichaelFrank\OpenRouter\Requests\ProviderRouting\WebSearchEngine;
use MichaelFrank\OpenRouter\Requests\ProviderRouting\WebSearchOptions;
use MichaelFrank\OpenRouter\Requests\ProviderRouting\XSearchFilter;
use MichaelFrank\OpenRouter\Requests\Reasoning\ReasoningConfig;
use MichaelFrank\OpenRouter\Requests\Reasoning\ReasoningContext;
use MichaelFrank\OpenRouter\Requests\Reasoning\ReasoningEffort;
use MichaelFrank\OpenRouter\Requests\Reasoning\ReasoningMode;
use MichaelFrank\OpenRouter\Requests\ResponseFormat\JsonSchemaResponseFormat;
use MichaelFrank\OpenRouter\Requests\ResponseFormat\ResponseFormat;
use MichaelFrank\OpenRouter\Requests\Tools\OpenRouterWebSearchTool;
use MichaelFrank\OpenRouter\Requests\Tools\ServerTool;
use MichaelFrank\OpenRouter\Requests\Tools\ToolDefinition;
use MichaelFrank\OpenRouter\Support\PayloadNormalizer;

/**
 * Class CompletionOptions
 *
 * Configures additional generation parameters for chat completions.
 * This class is strictly immutable.
 *
 * @package MichaelFrank\OpenRouter\Requests
 */
final class CompletionOptions implements \JsonSerializable
{
    public readonly ?ServiceTier $serviceTier;

    /**
     * CompletionOptions constructor.
     *
     * @param float|null $temperature
     * @param float|null $topP
     * @param float|null $topK
     * @param float|null $minP
     * @param float|null $topA
     * @param int|null $seed
     * @param int|null $maxTokens
     * @param array<string>|null $stop
     * @param float|null $repetitionPenalty
     * @param float|null $presencePenalty
     * @param float|null $frequencyPenalty
     * @param array<ServerTool|ToolDefinition>|null $tools
     * @param string|array<string, mixed>|null $toolChoice
     * @param bool $parallelToolCalls
     * @param ProviderPreferences|null $provider
     * @param string|null $route
     * @param array<string>|null $transforms
     * @param array<string|array<string, mixed>>|null $plugins
     * @param WebSearchOptions|null $webSearchOptions
     * @param XSearchFilter|null $xSearchFilter
     * @param bool $stream
     * @param ResponseFormat|null $responseFormat
     * @param Verbosity|null $verbosity
     * @param bool $includeReasoning Deprecated: use $reasoning instead.
     * @param bool|null $responseHealing
     * @param array<string, float>|null $logitBias
     * @param array<string, mixed>|null $prediction
     * @param bool|null $logprobs
     * @param int|null $topLogprobs
     * @param string|null $user
     * @param ReasoningConfig|null $reasoning Unified reasoning tokens configuration.
     * @param array<string, mixed> $extraParameters Arbitrary/beta parameters merged directly into payload.
     * @param ServiceTier|string|null $serviceTier Explicit OpenRouter service tier selection.
     * @throws \MichaelFrank\OpenRouter\Exceptions\ValidationException When a string service tier is empty.
     */
    public function __construct(
        public readonly ?float $temperature = null,
        public readonly ?float $topP = null,
        public readonly ?float $topK = null,
        public readonly ?float $minP = null,
        public readonly ?float $topA = null,
        public readonly ?int $seed = null,
        public readonly ?int $maxTokens = null,
        public readonly ?array $stop = null,
        public readonly ?float $repetitionPenalty = null,
        public readonly ?float $presencePenalty = null,
        public readonly ?float $frequencyPenalty = null,
        public readonly ?array $tools = null,
        public readonly string|array|null $toolChoice = null,
        public readonly bool $parallelToolCalls = true,
        public readonly ?ProviderPreferences $provider = null,
        public readonly ?string $route = null,
        public readonly ?array $transforms = null,
        public readonly ?array $plugins = null,
        public readonly ?WebSearchOptions $webSearchOptions = null,
        public readonly ?XSearchFilter $xSearchFilter = null,
        public readonly bool $stream = false,
        public readonly ?ResponseFormat $responseFormat = null,
        public readonly ?Verbosity $verbosity = null,
        public readonly bool $includeReasoning = false,
        public readonly ?bool $responseHealing = null,
        public readonly ?array $logitBias = null,
        public readonly ?array $prediction = null,
        public readonly ?bool $logprobs = null,
        public readonly ?int $topLogprobs = null,
        public readonly ?string $user = null,
        public readonly ?ReasoningConfig $reasoning = null,
        public readonly array $extraParameters = [],
        ServiceTier|string|null $serviceTier = null,
    ) {
        $this->serviceTier = is_string($serviceTier) ? ServiceTier::fromString($serviceTier) : $serviceTier;
    }

    /**
     * Helper to load options from raw associative array.
     *
     * @param array<string, mixed> $data
     * @return self
     */
    public static function fromArray(array $data): self
    {
        $temperature = $data['temperature'] ?? null;
        $topP = $data['top_p'] ?? null;
        $topK = $data['top_k'] ?? null;
        $minP = $data['min_p'] ?? null;
        $topA = $data['top_a'] ?? null;
        $seed = $data['seed'] ?? null;
        $maxTokens = $data['max_tokens'] ?? null;
        $repetitionPenalty = $data['repetition_penalty'] ?? null;
        $presencePenalty = $data['presence_penalty'] ?? null;
        $frequencyPenalty = $data['frequency_penalty'] ?? null;
        $stream = (bool)($data['stream'] ?? false);
        $verbosity = $data['verbosity'] ?? null;
        $route = $data['route'] ?? null;
        $user = $data['user'] ?? null;
        $logprobs = $data['logprobs'] ?? null;
        $topLogprobs = $data['top_logprobs'] ?? null;
        $responseHealing = $data['response_healing'] ?? null;
        $parallelToolCalls = (bool)($data['parallel_tool_calls'] ?? true);
        $includeReasoning = (bool)($data['include_reasoning'] ?? false);

        $stop = null;
        if (isset($data['stop']) && is_array($data['stop'])) {
            $stop = [];
            foreach ($data['stop'] as $s) {
                if (is_string($s)) {
                    $stop[] = $s;
                }
            }
        }

        $tools = null;
        if (isset($data['tools']) && is_array($data['tools'])) {
            $tools = [];
            foreach ($data['tools'] as $tool) {
                if ($tool instanceof ServerTool || $tool instanceof ToolDefinition) {
                    $tools[] = $tool;
                }
            }
        }

        $toolChoice = null;
        if (isset($data['tool_choice'])) {
            $rawToolChoice = $data['tool_choice'];
            if (is_string($rawToolChoice)) {
                $toolChoice = $rawToolChoice;
            } elseif (is_array($rawToolChoice)) {
                $choiceArr = [];
                foreach ($rawToolChoice as $k => $v) {
                    if (is_string($k)) {
                        $choiceArr[$k] = $v;
                    }
                }
                $toolChoice = $choiceArr;
            }
        }

        $logitBias = null;
        if (isset($data['logit_bias']) && is_array($data['logit_bias'])) {
            $logitBias = [];
            foreach ($data['logit_bias'] as $k => $v) {
                if (is_string($k) && is_numeric($v)) {
                    $logitBias[$k] = (float)$v;
                }
            }
        }

        $prediction = null;
        if (isset($data['prediction']) && is_array($data['prediction'])) {
            $prediction = [];
            foreach ($data['prediction'] as $k => $v) {
                if (is_string($k)) {
                    $prediction[$k] = $v;
                }
            }
        }

        $transforms = null;
        if (isset($data['transforms']) && is_array($data['transforms'])) {
            $transforms = [];
            foreach ($data['transforms'] as $t) {
                if (is_string($t)) {
                    $transforms[] = $t;
                }
            }
        }

        $plugins = null;
        if (isset($data['plugins']) && is_array($data['plugins'])) {
            $plugins = [];
            foreach ($data['plugins'] as $p) {
                if (is_string($p)) {
                    $plugins[] = $p;
                } else {
                    $normalizedPlugin = PayloadNormalizer::asStringKeyedArray($p);
                    if ($normalizedPlugin !== null) {
                        $plugins[] = $normalizedPlugin;
                    }
                }
            }
        }

        $webSearchOptions = null;
        if (isset($data['web_search_options'])) {
            if ($data['web_search_options'] instanceof WebSearchOptions) {
                $webSearchOptions = $data['web_search_options'];
            } elseif (is_array($data['web_search_options'])) {
                $rawSize = $data['web_search_options']['search_context_size'] ?? null;
                $searchContextSize = null;
                if ($rawSize instanceof SearchContextSize) {
                    $searchContextSize = $rawSize;
                } elseif (is_string($rawSize)) {
                    $searchContextSize = SearchContextSize::fromString($rawSize);
                }
                $webSearchOptions = new WebSearchOptions($searchContextSize);
            }
        }

        $xSearchFilter = null;
        if (isset($data['x_search_filter'])) {
            if ($data['x_search_filter'] instanceof XSearchFilter) {
                $xSearchFilter = $data['x_search_filter'];
            } elseif (is_array($data['x_search_filter'])) {
                $rawFilter = $data['x_search_filter'];
                $fromDate = $rawFilter['from_date'] ?? null;
                $toDate = $rawFilter['to_date'] ?? null;
                $enableImage = $rawFilter['enable_image_understanding'] ?? null;
                $enableVideo = $rawFilter['enable_video_understanding'] ?? null;

                $xSearchFilter = new XSearchFilter(
                    allowedXHandles: PayloadNormalizer::asStringList($rawFilter['allowed_x_handles'] ?? null),
                    excludedXHandles: PayloadNormalizer::asStringList($rawFilter['excluded_x_handles'] ?? null),
                    fromDate: is_string($fromDate) ? $fromDate : null,
                    toDate: is_string($toDate) ? $toDate : null,
                    enableImageUnderstanding: is_bool($enableImage) ? $enableImage : null,
                    enableVideoUnderstanding: is_bool($enableVideo) ? $enableVideo : null,
                );
            }
        }

        $reasoning = null;
        if (isset($data['reasoning'])) {
            if ($data['reasoning'] instanceof ReasoningConfig) {
                $reasoning = $data['reasoning'];
            } else {
                $reasoningData = PayloadNormalizer::asStringKeyedArray($data['reasoning']);
                if ($reasoningData !== null) {
                    $reasoning = ReasoningConfig::fromArray($reasoningData);
                }
            }
        }

        $serviceTier = null;
        if (isset($data['service_tier'])) {
            if ($data['service_tier'] instanceof ServiceTier) {
                $serviceTier = $data['service_tier'];
            } elseif (is_string($data['service_tier']) && trim($data['service_tier']) !== '') {
                $serviceTier = ServiceTier::fromString($data['service_tier']);
            }
        }

        $knownKeys = [
            'temperature',
            'top_p',
            'top_k',
            'min_p',
            'top_a',
            'seed',
            'max_tokens',
            'repetition_penalty',
            'presence_penalty',
            'frequency_penalty',
            'stream',
            'verbosity',
            'route',
            'user',
            'logprobs',
            'top_logprobs',
            'response_healing',
            'parallel_tool_calls',
            'include_reasoning',
            'stop',
            'tools',
            'tool_choice',
            'logit_bias',
            'prediction',
            'transforms',
            'plugins',
            'web_search_options',
            'x_search_filter',
            'provider',
            'response_format',
            'reasoning',
            'service_tier',
        ];

        $extraParameters = [];
        foreach ($data as $k => $v) {
            if (!in_array($k, $knownKeys, true)) {
                $extraParameters[$k] = $v;
            }
        }

        return new self(
            temperature: is_numeric($temperature) ? (float)$temperature : null,
            topP: is_numeric($topP) ? (float)$topP : null,
            topK: is_numeric($topK) ? (float)$topK : null,
            minP: is_numeric($minP) ? (float)$minP : null,
            topA: is_numeric($topA) ? (float)$topA : null,
            seed: is_numeric($seed) ? (int)$seed : null,
            maxTokens: is_numeric($maxTokens) ? (int)$maxTokens : null,
            stop: $stop,
            repetitionPenalty: is_numeric($repetitionPenalty) ? (float)$repetitionPenalty : null,
            presencePenalty: is_numeric($presencePenalty) ? (float)$presencePenalty : null,
            frequencyPenalty: is_numeric($frequencyPenalty) ? (float)$frequencyPenalty : null,
            tools: $tools,
            toolChoice: $toolChoice,
            parallelToolCalls: $parallelToolCalls,
            provider: isset($data['provider']) && $data['provider'] instanceof ProviderPreferences ? $data['provider'] : null,
            route: is_string($route) ? $route : null,
            transforms: $transforms,
            plugins: $plugins,
            webSearchOptions: $webSearchOptions,
            xSearchFilter: $xSearchFilter,
            stream: $stream,
            responseFormat: isset($data['response_format']) && $data['response_format'] instanceof ResponseFormat ? $data['response_format'] : null,
            verbosity: is_string($verbosity) ? Verbosity::fromString($verbosity) : null,
            includeReasoning: $includeReasoning,
            responseHealing: $responseHealing !== null ? (bool)$responseHealing : null,
            logitBias: $logitBias,
            prediction: $prediction,
            logprobs: $logprobs !== null ? (bool)$logprobs : null,
            topLogprobs: is_numeric($topLogprobs) ? (int)$topLogprobs : null,
            user: is_string($user) ? $user : null,
            reasoning: $reasoning,
            extraParameters: $extraParameters,
            serviceTier: $serviceTier,
        );
    }

    /**
     * Returns a new instance with the stream flag updated.
     *
     * @param bool $stream
     * @return self
     */
    public function withStream(bool $stream = true): self
    {
        return new self(
            temperature: $this->temperature,
            topP: $this->topP,
            topK: $this->topK,
            minP: $this->minP,
            topA: $this->topA,
            seed: $this->seed,
            maxTokens: $this->maxTokens,
            stop: $this->stop,
            repetitionPenalty: $this->repetitionPenalty,
            presencePenalty: $this->presencePenalty,
            frequencyPenalty: $this->frequencyPenalty,
            tools: $this->tools,
            toolChoice: $this->toolChoice,
            parallelToolCalls: $this->parallelToolCalls,
            provider: $this->provider,
            route: $this->route,
            transforms: $this->transforms,
            plugins: $this->plugins,
            webSearchOptions: $this->webSearchOptions,
            xSearchFilter: $this->xSearchFilter,
            stream: $stream,
            responseFormat: $this->responseFormat,
            verbosity: $this->verbosity,
            includeReasoning: $this->includeReasoning,
            responseHealing: $this->responseHealing,
            logitBias: $this->logitBias,
            prediction: $this->prediction,
            logprobs: $this->logprobs,
            topLogprobs: $this->topLogprobs,
            user: $this->user,
            reasoning: $this->reasoning,
            extraParameters: $this->extraParameters,
            serviceTier: $this->serviceTier,
        );
    }

    /**
     * Returns a new instance with a structured output configuration schema.
     *
     * @param string $name
     * @param array<string, mixed> $schema
     * @param bool $strict
     * @return self
     */
    public function withStructuredOutput(string $name, array $schema, bool $strict = true): self
    {
        return new self(
            temperature: $this->temperature,
            topP: $this->topP,
            topK: $this->topK,
            minP: $this->minP,
            topA: $this->topA,
            seed: $this->seed,
            maxTokens: $this->maxTokens,
            stop: $this->stop,
            repetitionPenalty: $this->repetitionPenalty,
            presencePenalty: $this->presencePenalty,
            frequencyPenalty: $this->frequencyPenalty,
            tools: $this->tools,
            toolChoice: $this->toolChoice,
            parallelToolCalls: $this->parallelToolCalls,
            provider: $this->provider,
            route: $this->route,
            transforms: $this->transforms,
            plugins: $this->plugins,
            webSearchOptions: $this->webSearchOptions,
            xSearchFilter: $this->xSearchFilter,
            stream: $this->stream,
            responseFormat: new JsonSchemaResponseFormat($name, $schema, $strict),
            verbosity: $this->verbosity,
            includeReasoning: $this->includeReasoning,
            responseHealing: $this->responseHealing,
            logitBias: $this->logitBias,
            prediction: $this->prediction,
            logprobs: $this->logprobs,
            topLogprobs: $this->topLogprobs,
            user: $this->user,
            reasoning: $this->reasoning,
            extraParameters: $this->extraParameters,
            serviceTier: $this->serviceTier,
        );
    }

    /**
     * Returns a new instance with web search enabled.
     *
     * @deprecated Use the openrouter:web_search server tool instead.
     * @param int $maxResults
     * @param string|null $searchPrompt
     * @return self
     */
    public function withWebSearch(int $maxResults = 5, ?string $searchPrompt = null): self
    {
        $currentTools = $this->tools ?? [];
        $currentTools[] = new OpenRouterWebSearchTool(maxResults: $maxResults);

        return new self(
            temperature: $this->temperature,
            topP: $this->topP,
            topK: $this->topK,
            minP: $this->minP,
            topA: $this->topA,
            seed: $this->seed,
            maxTokens: $this->maxTokens,
            stop: $this->stop,
            repetitionPenalty: $this->repetitionPenalty,
            presencePenalty: $this->presencePenalty,
            frequencyPenalty: $this->frequencyPenalty,
            tools: $currentTools,
            toolChoice: $this->toolChoice,
            parallelToolCalls: $this->parallelToolCalls,
            provider: $this->provider,
            route: $this->route,
            transforms: $this->transforms,
            plugins: $this->plugins,
            webSearchOptions: $this->webSearchOptions,
            xSearchFilter: $this->xSearchFilter,
            stream: $this->stream,
            responseFormat: $this->responseFormat,
            verbosity: $this->verbosity,
            includeReasoning: $this->includeReasoning,
            responseHealing: $this->responseHealing,
            logitBias: $this->logitBias,
            prediction: $this->prediction,
            logprobs: $this->logprobs,
            topLogprobs: $this->topLogprobs,
            user: $this->user,
            reasoning: $this->reasoning,
            extraParameters: $this->extraParameters,
            serviceTier: $this->serviceTier,
        );
    }

    /**
     * Returns a new instance with response healing enabled.
     *
     * @deprecated Use the openrouter:response_healing server tool instead.
     * @return self
     */
    public function withResponseHealing(): self
    {
        return new self(
            temperature: $this->temperature,
            topP: $this->topP,
            topK: $this->topK,
            minP: $this->minP,
            topA: $this->topA,
            seed: $this->seed,
            maxTokens: $this->maxTokens,
            stop: $this->stop,
            repetitionPenalty: $this->repetitionPenalty,
            presencePenalty: $this->presencePenalty,
            frequencyPenalty: $this->frequencyPenalty,
            tools: $this->tools,
            toolChoice: $this->toolChoice,
            parallelToolCalls: $this->parallelToolCalls,
            provider: $this->provider,
            route: $this->route,
            transforms: $this->transforms,
            plugins: $this->plugins,
            webSearchOptions: $this->webSearchOptions,
            xSearchFilter: $this->xSearchFilter,
            stream: $this->stream,
            responseFormat: $this->responseFormat,
            verbosity: $this->verbosity,
            includeReasoning: $this->includeReasoning,
            responseHealing: true,
            logitBias: $this->logitBias,
            prediction: $this->prediction,
            logprobs: $this->logprobs,
            topLogprobs: $this->topLogprobs,
            user: $this->user,
            reasoning: $this->reasoning,
            extraParameters: $this->extraParameters,
            serviceTier: $this->serviceTier,
        );
    }

    /**
     * Returns a new instance with provider preferences updated.
     *
     * @param ProviderPreferences $preferences
     * @return self
     */
    public function withProviderPreferences(ProviderPreferences $preferences): self
    {
        return new self(
            temperature: $this->temperature,
            topP: $this->topP,
            topK: $this->topK,
            minP: $this->minP,
            topA: $this->topA,
            seed: $this->seed,
            maxTokens: $this->maxTokens,
            stop: $this->stop,
            repetitionPenalty: $this->repetitionPenalty,
            presencePenalty: $this->presencePenalty,
            frequencyPenalty: $this->frequencyPenalty,
            tools: $this->tools,
            toolChoice: $this->toolChoice,
            parallelToolCalls: $this->parallelToolCalls,
            provider: $preferences,
            route: $this->route,
            transforms: $this->transforms,
            plugins: $this->plugins,
            webSearchOptions: $this->webSearchOptions,
            xSearchFilter: $this->xSearchFilter,
            stream: $this->stream,
            responseFormat: $this->responseFormat,
            verbosity: $this->verbosity,
            includeReasoning: $this->includeReasoning,
            responseHealing: $this->responseHealing,
            logitBias: $this->logitBias,
            prediction: $this->prediction,
            logprobs: $this->logprobs,
            topLogprobs: $this->topLogprobs,
            user: $this->user,
            reasoning: $this->reasoning,
            extraParameters: $this->extraParameters,
            serviceTier: $this->serviceTier,
        );
    }

    /**
     * Returns a new instance with web search options configured.
     *
     * @param WebSearchOptions $webSearchOptions
     * @return self
     */
    public function withWebSearchOptions(WebSearchOptions $webSearchOptions): self
    {
        return new self(
            temperature: $this->temperature,
            topP: $this->topP,
            topK: $this->topK,
            minP: $this->minP,
            topA: $this->topA,
            seed: $this->seed,
            maxTokens: $this->maxTokens,
            stop: $this->stop,
            repetitionPenalty: $this->repetitionPenalty,
            presencePenalty: $this->presencePenalty,
            frequencyPenalty: $this->frequencyPenalty,
            tools: $this->tools,
            toolChoice: $this->toolChoice,
            parallelToolCalls: $this->parallelToolCalls,
            provider: $this->provider,
            route: $this->route,
            transforms: $this->transforms,
            plugins: $this->plugins,
            webSearchOptions: $webSearchOptions,
            xSearchFilter: $this->xSearchFilter,
            stream: $this->stream,
            responseFormat: $this->responseFormat,
            verbosity: $this->verbosity,
            includeReasoning: $this->includeReasoning,
            responseHealing: $this->responseHealing,
            logitBias: $this->logitBias,
            prediction: $this->prediction,
            logprobs: $this->logprobs,
            topLogprobs: $this->topLogprobs,
            user: $this->user,
            reasoning: $this->reasoning,
            extraParameters: $this->extraParameters,
            serviceTier: $this->serviceTier,
        );
    }

    /**
     * Returns a new instance with X search filter configured.
     *
     * @param XSearchFilter $xSearchFilter
     * @return self
     */
    public function withXSearchFilter(XSearchFilter $xSearchFilter): self
    {
        return new self(
            temperature: $this->temperature,
            topP: $this->topP,
            topK: $this->topK,
            minP: $this->minP,
            topA: $this->topA,
            seed: $this->seed,
            maxTokens: $this->maxTokens,
            stop: $this->stop,
            repetitionPenalty: $this->repetitionPenalty,
            presencePenalty: $this->presencePenalty,
            frequencyPenalty: $this->frequencyPenalty,
            tools: $this->tools,
            toolChoice: $this->toolChoice,
            parallelToolCalls: $this->parallelToolCalls,
            provider: $this->provider,
            route: $this->route,
            transforms: $this->transforms,
            plugins: $this->plugins,
            webSearchOptions: $this->webSearchOptions,
            xSearchFilter: $xSearchFilter,
            stream: $this->stream,
            responseFormat: $this->responseFormat,
            verbosity: $this->verbosity,
            includeReasoning: $this->includeReasoning,
            responseHealing: $this->responseHealing,
            logitBias: $this->logitBias,
            prediction: $this->prediction,
            logprobs: $this->logprobs,
            topLogprobs: $this->topLogprobs,
            user: $this->user,
            reasoning: $this->reasoning,
            extraParameters: $this->extraParameters,
            serviceTier: $this->serviceTier,
        );
    }

    /**
     * Returns a new instance with plugins configured.
     *
     * @param array<string|array<string, mixed>> $plugins
     * @return self
     */
    public function withPlugins(array $plugins): self
    {
        return new self(
            temperature: $this->temperature,
            topP: $this->topP,
            topK: $this->topK,
            minP: $this->minP,
            topA: $this->topA,
            seed: $this->seed,
            maxTokens: $this->maxTokens,
            stop: $this->stop,
            repetitionPenalty: $this->repetitionPenalty,
            presencePenalty: $this->presencePenalty,
            frequencyPenalty: $this->frequencyPenalty,
            tools: $this->tools,
            toolChoice: $this->toolChoice,
            parallelToolCalls: $this->parallelToolCalls,
            provider: $this->provider,
            route: $this->route,
            transforms: $this->transforms,
            plugins: $plugins,
            webSearchOptions: $this->webSearchOptions,
            xSearchFilter: $this->xSearchFilter,
            stream: $this->stream,
            responseFormat: $this->responseFormat,
            verbosity: $this->verbosity,
            includeReasoning: $this->includeReasoning,
            responseHealing: $this->responseHealing,
            logitBias: $this->logitBias,
            prediction: $this->prediction,
            logprobs: $this->logprobs,
            topLogprobs: $this->topLogprobs,
            user: $this->user,
            reasoning: $this->reasoning,
            extraParameters: $this->extraParameters,
            serviceTier: $this->serviceTier,
        );
    }

    /**
     * Returns a new instance with reasoning configuration updated.
     *
     * @param ReasoningConfig|null $reasoning
     * @return self
     */
    public function withReasoning(?ReasoningConfig $reasoning): self
    {
        return new self(
            temperature: $this->temperature,
            topP: $this->topP,
            topK: $this->topK,
            minP: $this->minP,
            topA: $this->topA,
            seed: $this->seed,
            maxTokens: $this->maxTokens,
            stop: $this->stop,
            repetitionPenalty: $this->repetitionPenalty,
            presencePenalty: $this->presencePenalty,
            frequencyPenalty: $this->frequencyPenalty,
            tools: $this->tools,
            toolChoice: $this->toolChoice,
            parallelToolCalls: $this->parallelToolCalls,
            provider: $this->provider,
            route: $this->route,
            transforms: $this->transforms,
            plugins: $this->plugins,
            webSearchOptions: $this->webSearchOptions,
            xSearchFilter: $this->xSearchFilter,
            stream: $this->stream,
            responseFormat: $this->responseFormat,
            verbosity: $this->verbosity,
            includeReasoning: $this->includeReasoning,
            responseHealing: $this->responseHealing,
            logitBias: $this->logitBias,
            prediction: $this->prediction,
            logprobs: $this->logprobs,
            topLogprobs: $this->topLogprobs,
            user: $this->user,
            reasoning: $reasoning,
            extraParameters: $this->extraParameters,
            serviceTier: $this->serviceTier,
        );
    }

    /**
     * Returns a new instance configured with reasoning effort level.
     *
     * @param ReasoningEffort|string $effort
     * @param bool|null $exclude
     * @param ReasoningContext|string|null $context
     * @param ReasoningMode|string|null $mode
     * @return self
     */
    public function withReasoningEffort(
        ReasoningEffort|string $effort,
        ?bool $exclude = null,
        ReasoningContext|string|null $context = null,
        ReasoningMode|string|null $mode = null,
    ): self {
        return $this->withReasoning(
            ReasoningConfig::withEffort(
                effort: $effort,
                exclude: $exclude,
                context: $context,
                mode: $mode
            )
        );
    }

    /**
     * Returns a new instance configured with token-budget reasoning.
     *
     * @param int $maxTokens
     * @param bool|null $exclude
     * @param ReasoningContext|string|null $context
     * @param ReasoningMode|string|null $mode
     * @return self
     */
    public function withReasoningTokens(
        int $maxTokens,
        ?bool $exclude = null,
        ReasoningContext|string|null $context = null,
        ReasoningMode|string|null $mode = null,
    ): self {
        return $this->withReasoning(
            ReasoningConfig::withMaxTokens(
                maxTokens: $maxTokens,
                exclude: $exclude,
                context: $context,
                mode: $mode
            )
        );
    }

    /**
     * Returns a new instance with reasoning configuration removed.
     *
     * @return self
     */
    public function withoutReasoning(): self
    {
        return $this->withReasoning(null);
    }

    /**
     * Returns a new instance with a single extra body parameter added.
     *
     * @param string $key Parameter name.
     * @param mixed $value Parameter value.
     * @return self
     */
    public function withExtraParameter(string $key, mixed $value): self
    {
        $parameters = $this->extraParameters;
        $parameters[$key] = $value;

        return $this->withExtraParameters($parameters);
    }

    /**
     * Returns a new instance with multiple extra body parameters merged.
     *
     * @param array<string, mixed> $parameters Extra arbitrary parameters.
     * @return self
     */
    public function withExtraParameters(array $parameters): self
    {
        $merged = array_merge($this->extraParameters, $parameters);

        return new self(
            temperature: $this->temperature,
            topP: $this->topP,
            topK: $this->topK,
            minP: $this->minP,
            topA: $this->topA,
            seed: $this->seed,
            maxTokens: $this->maxTokens,
            stop: $this->stop,
            repetitionPenalty: $this->repetitionPenalty,
            presencePenalty: $this->presencePenalty,
            frequencyPenalty: $this->frequencyPenalty,
            tools: $this->tools,
            toolChoice: $this->toolChoice,
            parallelToolCalls: $this->parallelToolCalls,
            provider: $this->provider,
            route: $this->route,
            transforms: $this->transforms,
            plugins: $this->plugins,
            webSearchOptions: $this->webSearchOptions,
            xSearchFilter: $this->xSearchFilter,
            stream: $this->stream,
            responseFormat: $this->responseFormat,
            verbosity: $this->verbosity,
            includeReasoning: $this->includeReasoning,
            responseHealing: $this->responseHealing,
            logitBias: $this->logitBias,
            prediction: $this->prediction,
            logprobs: $this->logprobs,
            topLogprobs: $this->topLogprobs,
            user: $this->user,
            reasoning: $this->reasoning,
            extraParameters: $merged,
            serviceTier: $this->serviceTier,
        );
    }

    /**
     * Returns a new instance with the service tier updated.
     *
     * @param ServiceTier|string|null $serviceTier
     * @return self
     * @throws \MichaelFrank\OpenRouter\Exceptions\ValidationException When a string service tier is empty.
     */
    public function withServiceTier(ServiceTier|string|null $serviceTier): self
    {
        return new self(
            temperature: $this->temperature,
            topP: $this->topP,
            topK: $this->topK,
            minP: $this->minP,
            topA: $this->topA,
            seed: $this->seed,
            maxTokens: $this->maxTokens,
            stop: $this->stop,
            repetitionPenalty: $this->repetitionPenalty,
            presencePenalty: $this->presencePenalty,
            frequencyPenalty: $this->frequencyPenalty,
            tools: $this->tools,
            toolChoice: $this->toolChoice,
            parallelToolCalls: $this->parallelToolCalls,
            provider: $this->provider,
            route: $this->route,
            transforms: $this->transforms,
            plugins: $this->plugins,
            webSearchOptions: $this->webSearchOptions,
            xSearchFilter: $this->xSearchFilter,
            stream: $this->stream,
            responseFormat: $this->responseFormat,
            verbosity: $this->verbosity,
            includeReasoning: $this->includeReasoning,
            responseHealing: $this->responseHealing,
            logitBias: $this->logitBias,
            prediction: $this->prediction,
            logprobs: $this->logprobs,
            topLogprobs: $this->topLogprobs,
            user: $this->user,
            reasoning: $this->reasoning,
            extraParameters: $this->extraParameters,
            serviceTier: $serviceTier,
        );
    }

    /**
     * Returns a new instance with the service tier removed.
     *
     * @return self
     */
    public function withoutServiceTier(): self
    {
        return $this->withServiceTier(null);
    }

    /**
     * Converts properties to serializable array following endpoint schemas.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $data = $this->extraParameters;

        $fields = [
            'temperature' => $this->temperature,
            'top_p' => $this->topP,
            'top_k' => $this->topK,
            'min_p' => $this->minP,
            'top_a' => $this->topA,
            'seed' => $this->seed,
            'max_tokens' => $this->maxTokens,
            'stop' => $this->stop,
            'repetition_penalty' => $this->repetitionPenalty,
            'presence_penalty' => $this->presencePenalty,
            'frequency_penalty' => $this->frequencyPenalty,
            'tool_choice' => $this->toolChoice,
            'parallel_tool_calls' => $this->parallelToolCalls,
            'provider' => $this->provider?->toArray(),
            'route' => $this->route,
            'transforms' => $this->transforms,
            'plugins' => $this->plugins,
            'web_search_options' => $this->webSearchOptions?->toArray(),
            'x_search_filter' => $this->xSearchFilter?->toArray(),
            'stream' => $this->stream,
            'response_format' => $this->responseFormat?->toArray(),
            'verbosity' => $this->verbosity?->value,
            'include_reasoning' => $this->reasoning !== null ? null : ($this->includeReasoning ? true : null),
            'reasoning' => $this->reasoning?->toArray(),
            'response_healing' => $this->responseHealing,
            'logit_bias' => $this->logitBias,
            'prediction' => $this->prediction,
            'logprobs' => $this->logprobs,
            'top_logprobs' => $this->topLogprobs,
            'user' => $this->user,
            'service_tier' => $this->serviceTier?->value,
        ];

        foreach ($fields as $key => $val) {
            if ($val !== null) {
                if (is_array($val) && $val === []) {
                    continue;
                }
                $data[$key] = $val;
            }
        }

        if ($this->tools !== null && $this->tools !== []) {
            $data['tools'] = array_map(
                static fn(ServerTool|ToolDefinition $tool): array => $tool->toArray(),
                $this->tools
            );
        }

        return $data;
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
