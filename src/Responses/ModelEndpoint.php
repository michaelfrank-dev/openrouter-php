<?php

declare(strict_types=1);

namespace MichaelFrank\OpenRouter\Responses;

/**
 * Class ModelEndpoint
 *
 * Represents a single provider deployment endpoint and service tier for a model.
 *
 * @package MichaelFrank\OpenRouter\Responses
 */
final readonly class ModelEndpoint
{
    /**
     * ModelEndpoint constructor.
     *
     * @param string $name
     * @param string $providerName
     * @param string|null $modelId
     * @param string|null $modelName
     * @param string|null $tag
     * @param string|null $serviceTier
     * @param int|null $contextLength
     * @param int|null $maxCompletionTokens
     * @param int|null $maxPromptTokens
     * @param string|null $quantization
     * @param ModelPricing|null $pricing
     * @param array<string> $supportedParameters
     * @param int|null $status
     * @param float|null $uptimeLast30m
     * @param float|null $uptimeLast5m
     * @param float|null $uptimeLast1d
     * @param bool|null $supportsImplicitCaching
     * @param PercentileStats|null $latencyLast30m
     * @param PercentileStats|null $throughputLast30m
     */
    public function __construct(
        public string $name,
        public string $providerName,
        public ?string $modelId = null,
        public ?string $modelName = null,
        public ?string $tag = null,
        public ?string $serviceTier = null,
        public ?int $contextLength = null,
        public ?int $maxCompletionTokens = null,
        public ?int $maxPromptTokens = null,
        public ?string $quantization = null,
        public ?ModelPricing $pricing = null,
        public array $supportedParameters = [],
        public ?int $status = null,
        public ?float $uptimeLast30m = null,
        public ?float $uptimeLast5m = null,
        public ?float $uptimeLast1d = null,
        public ?bool $supportsImplicitCaching = null,
        public ?PercentileStats $latencyLast30m = null,
        public ?PercentileStats $throughputLast30m = null,
    ) {
    }

    /**
     * Factory to build ModelEndpoint from payload array.
     *
     * @param array<string, mixed> $data
     * @return self
     */
    public static function fromArray(array $data): self
    {
        $name = $data['name'] ?? null;
        $providerName = $data['provider_name'] ?? null;
        $modelId = $data['model_id'] ?? null;
        $modelName = $data['model_name'] ?? null;
        $tag = $data['tag'] ?? null;
        $serviceTier = $data['service_tier'] ?? null;
        $contextLength = $data['context_length'] ?? null;
        $maxCompletionTokens = $data['max_completion_tokens'] ?? null;
        $maxPromptTokens = $data['max_prompt_tokens'] ?? null;
        $quantization = $data['quantization'] ?? null;
        $status = $data['status'] ?? null;
        $uptimeLast30m = $data['uptime_last_30m'] ?? null;
        $uptimeLast5m = $data['uptime_last_5m'] ?? null;
        $uptimeLast1d = $data['uptime_last_1d'] ?? null;
        $supportsImplicitCaching = $data['supports_implicit_caching'] ?? null;

        $supportedParameters = [];
        if (isset($data['supported_parameters']) && is_array($data['supported_parameters'])) {
            foreach ($data['supported_parameters'] as $param) {
                if (is_string($param)) {
                    $supportedParameters[] = $param;
                }
            }
        }

        $pricing = self::parseStringKeyedArray($data['pricing'] ?? null);
        $latency = self::parseStringKeyedArray($data['latency_last_30m'] ?? null);
        $throughput = self::parseStringKeyedArray($data['throughput_last_30m'] ?? null);

        return new self(
            name: is_string($name) ? $name : '',
            providerName: is_string($providerName) ? $providerName : '',
            modelId: is_string($modelId) ? $modelId : null,
            modelName: is_string($modelName) ? $modelName : null,
            tag: is_string($tag) ? $tag : null,
            serviceTier: is_string($serviceTier) ? $serviceTier : null,
            contextLength: is_numeric($contextLength) ? (int) $contextLength : null,
            maxCompletionTokens: is_numeric($maxCompletionTokens) ? (int) $maxCompletionTokens : null,
            maxPromptTokens: is_numeric($maxPromptTokens) ? (int) $maxPromptTokens : null,
            quantization: is_string($quantization) ? $quantization : null,
            pricing: $pricing !== null ? ModelPricing::fromArray($pricing) : null,
            supportedParameters: $supportedParameters,
            status: is_numeric($status) ? (int) $status : null,
            uptimeLast30m: is_numeric($uptimeLast30m) ? (float) $uptimeLast30m : null,
            uptimeLast5m: is_numeric($uptimeLast5m) ? (float) $uptimeLast5m : null,
            uptimeLast1d: is_numeric($uptimeLast1d) ? (float) $uptimeLast1d : null,
            supportsImplicitCaching: is_bool($supportsImplicitCaching) ? $supportsImplicitCaching : null,
            latencyLast30m: $latency !== null ? PercentileStats::fromArray($latency) : null,
            throughputLast30m: $throughput !== null ? PercentileStats::fromArray($throughput) : null,
        );
    }

    /**
     * Normalizes an arbitrary value into a string-keyed array when valid.
     *
     * @param mixed $value
     * @return array<string, mixed>|null
     */
    private static function parseStringKeyedArray(mixed $value): ?array
    {
        if (!is_array($value)) {
            return null;
        }

        $result = [];
        foreach ($value as $k => $v) {
            $result[(string) $k] = $v;
        }

        return $result;
    }
}
