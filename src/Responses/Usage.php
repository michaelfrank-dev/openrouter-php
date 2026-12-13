<?php

declare(strict_types=1);

namespace MichaelFrank\OpenRouter\Responses;

use MichaelFrank\OpenRouter\Responses\TokenDetails\CompletionTokensDetails;
use MichaelFrank\OpenRouter\Responses\TokenDetails\PromptTokensDetails;
use MichaelFrank\OpenRouter\Support\PayloadNormalizer;

/**
 * Class Usage
 *
 * Detailed consumption statistics of the request.
 *
 * @package MichaelFrank\OpenRouter\Responses
 */
final readonly class Usage
{
    /**
     * Usage constructor.
     *
     * @param int $promptTokens
     * @param int $completionTokens
     * @param int $totalTokens
     * @param PromptTokensDetails|null $promptTokensDetails
     * @param CompletionTokensDetails|null $completionTokensDetails
     * @param float|null $cost
     * @param bool|null $isByok
     * @param UsageCostDetails|null $costDetails
     * @param ServerToolUse|null $serverToolUse
     * @param string|null $serviceTier
     */
    public function __construct(
        public int $promptTokens,
        public int $completionTokens,
        public int $totalTokens,
        public ?PromptTokensDetails $promptTokensDetails,
        public ?CompletionTokensDetails $completionTokensDetails,
        public ?float $cost,
        public ?bool $isByok,
        public ?UsageCostDetails $costDetails,
        public ?ServerToolUse $serverToolUse,
        public ?string $serviceTier = null,
    ) {
    }

    /**
     * Factory to build Usage from payload array.
     *
     * @param array<string, mixed> $data
     * @return self
     */
    public static function fromArray(array $data): self
    {
        $prompt = $data['prompt_tokens'] ?? null;
        $completion = $data['completion_tokens'] ?? null;
        $total = $data['total_tokens'] ?? null;
        $cost = $data['cost'] ?? null;
        $serviceTier = $data['service_tier'] ?? null;

        $promptTokensDetailsData = PayloadNormalizer::asStringKeyedArray($data['prompt_tokens_details'] ?? null);
        $completionTokensDetailsData = PayloadNormalizer::asStringKeyedArray($data['completion_tokens_details'] ?? null);
        $costDetailsData = PayloadNormalizer::asStringKeyedArray($data['cost_details'] ?? null);
        $serverToolUseData = PayloadNormalizer::asStringKeyedArray($data['server_tool_use'] ?? null);

        return new self(
            promptTokens: is_numeric($prompt) ? (int)$prompt : 0,
            completionTokens: is_numeric($completion) ? (int)$completion : 0,
            totalTokens: is_numeric($total) ? (int)$total : 0,
            promptTokensDetails: $promptTokensDetailsData !== null
                ? PromptTokensDetails::fromArray($promptTokensDetailsData)
                : null,
            completionTokensDetails: $completionTokensDetailsData !== null
                ? CompletionTokensDetails::fromArray($completionTokensDetailsData)
                : null,
            cost: is_numeric($cost) ? (float)$cost : null,
            isByok: isset($data['is_byok']) ? (bool)$data['is_byok'] : null,
            costDetails: $costDetailsData !== null
                ? UsageCostDetails::fromArray($costDetailsData)
                : null,
            serverToolUse: $serverToolUseData !== null
                ? ServerToolUse::fromArray($serverToolUseData)
                : null,
            serviceTier: is_string($serviceTier) ? $serviceTier : null
        );
    }
}
