<?php

declare(strict_types=1);

namespace MichaelFrank\OpenRouter\Responses\Anthropic;

/**
 * Class AnthropicUsage
 *
 * Represents token usage and prompt cache counters returned by the Anthropic Messages API.
 *
 * @package MichaelFrank\OpenRouter\Responses\Anthropic
 */
final readonly class AnthropicUsage
{
    /**
     * AnthropicUsage constructor.
     *
     * @param int|null $inputTokens Number of input tokens consumed.
     * @param int|null $outputTokens Number of output tokens generated.
     * @param int|null $cacheCreationInputTokens Number of tokens written to prompt cache.
     * @param int|null $cacheReadInputTokens Number of tokens read from prompt cache.
     */
    public function __construct(
        public ?int $inputTokens = null,
        public ?int $outputTokens = null,
        public ?int $cacheCreationInputTokens = null,
        public ?int $cacheReadInputTokens = null,
    ) {
    }

    /**
     * Builds an AnthropicUsage instance from raw API payload data.
     *
     * @param array<mixed> $data
     * @return self
     */
    public static function fromArray(array $data): self
    {
        $inputTokens = $data['input_tokens'] ?? null;
        $outputTokens = $data['output_tokens'] ?? null;
        $cacheCreation = $data['cache_creation_input_tokens'] ?? null;
        $cacheRead = $data['cache_read_input_tokens'] ?? null;

        return new self(
            inputTokens: is_numeric($inputTokens) ? (int)$inputTokens : null,
            outputTokens: is_numeric($outputTokens) ? (int)$outputTokens : null,
            cacheCreationInputTokens: is_numeric($cacheCreation) ? (int)$cacheCreation : null,
            cacheReadInputTokens: is_numeric($cacheRead) ? (int)$cacheRead : null,
        );
    }
}
