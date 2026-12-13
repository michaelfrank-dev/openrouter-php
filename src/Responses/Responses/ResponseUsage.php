<?php

declare(strict_types=1);

namespace MichaelFrank\OpenRouter\Responses\Responses;

/**
 * Class ResponseUsage
 *
 * Represents token usage and cost statistics returned by the Responses API.
 *
 * @package MichaelFrank\OpenRouter\Responses\Responses
 */
final readonly class ResponseUsage
{
    /**
     * ResponseUsage constructor.
     *
     * @param int|null $inputTokens Number of input tokens consumed.
     * @param int|null $outputTokens Number of output tokens generated.
     * @param int|null $totalTokens Total tokens consumed.
     * @param float|null $cost Request cost in credits/USD when reported by OpenRouter.
     * @param array<string, mixed>|null $inputTokensDetails Detailed input token breakdown.
     * @param array<string, mixed>|null $outputTokensDetails Detailed output token breakdown.
     */
    public function __construct(
        public ?int $inputTokens = null,
        public ?int $outputTokens = null,
        public ?int $totalTokens = null,
        public ?float $cost = null,
        public ?array $inputTokensDetails = null,
        public ?array $outputTokensDetails = null,
    ) {
    }

    /**
     * Builds a ResponseUsage instance from raw API payload data.
     *
     * @param array<mixed> $data
     * @return self
     */
    public static function fromArray(array $data): self
    {
        $inputTokens = $data['input_tokens'] ?? null;
        $outputTokens = $data['output_tokens'] ?? null;
        $totalTokens = $data['total_tokens'] ?? null;
        $cost = $data['cost'] ?? null;

        return new self(
            inputTokens: is_numeric($inputTokens) ? (int)$inputTokens : null,
            outputTokens: is_numeric($outputTokens) ? (int)$outputTokens : null,
            totalTokens: is_numeric($totalTokens) ? (int)$totalTokens : null,
            cost: is_numeric($cost) ? (float)$cost : null,
            inputTokensDetails: isset($data['input_tokens_details']) && is_array($data['input_tokens_details'])
                ? self::normalizeAssoc($data['input_tokens_details'])
                : null,
            outputTokensDetails: isset($data['output_tokens_details']) && is_array($data['output_tokens_details'])
                ? self::normalizeAssoc($data['output_tokens_details'])
                : null,
        );
    }

    /**
     * Normalizes an arbitrary array into a string-keyed associative array.
     *
     * @param array<mixed> $data
     * @return array<string, mixed>
     */
    private static function normalizeAssoc(array $data): array
    {
        $normalized = [];
        foreach ($data as $key => $value) {
            $normalized[(string)$key] = $value;
        }

        return $normalized;
    }
}
