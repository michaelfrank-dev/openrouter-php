<?php

declare(strict_types=1);

namespace MichaelFrank\OpenRouter\Responses\Decisions;

use MichaelFrank\OpenRouter\Responses\TokenDetails\PromptTokensDetails;
use MichaelFrank\OpenRouter\Responses\UsageCostDetails;
use MichaelFrank\OpenRouter\Support\PayloadNormalizer;

/**
 * Class DecisionUsage
 *
 * Represents token usage, pass counts, and billing statistics returned by the Decisions API.
 *
 * @package MichaelFrank\OpenRouter\Responses\Decisions
 */
final readonly class DecisionUsage
{
    /**
     * DecisionUsage constructor.
     *
     * @param int $inputTokens Number of input tokens consumed.
     * @param int $outputTokens Number of output tokens generated.
     * @param float|null $cost Exact credits charged for the request.
     * @param bool|null $isByok Whether the request used Bring Your Own Key billing.
     * @param UsageCostDetails|null $costDetails Upstream cost breakdown.
     * @param PromptTokensDetails|null $inputTokensDetails Detailed input token breakdown (e.g. cached tokens).
     * @param int|null $stateTokens Tokens consumed by the state payload (value questions).
     * @param int|null $imageTokens Tokens consumed by image/asset inputs.
     * @param int|null $schemaTokens Tokens consumed by question definitions/schemas.
     * @param int|null $passes Number of internal evaluation passes executed.
     */
    public function __construct(
        public int $inputTokens,
        public int $outputTokens,
        public ?float $cost = null,
        public ?bool $isByok = null,
        public ?UsageCostDetails $costDetails = null,
        public ?PromptTokensDetails $inputTokensDetails = null,
        public ?int $stateTokens = null,
        public ?int $imageTokens = null,
        public ?int $schemaTokens = null,
        public ?int $passes = null,
    ) {
    }

    /**
     * Factory to build DecisionUsage from payload array.
     *
     * @param array<string, mixed> $data
     * @return self
     */
    public static function fromArray(array $data): self
    {
        $inputTokens = $data['input_tokens'] ?? null;
        $outputTokens = $data['output_tokens'] ?? null;
        $cost = $data['cost'] ?? null;
        $stateTokens = $data['state_tokens'] ?? null;
        $imageTokens = $data['image_tokens'] ?? null;
        $schemaTokens = $data['schema_tokens'] ?? null;
        $passes = $data['passes'] ?? null;

        $costDetailsData = PayloadNormalizer::asStringKeyedArray($data['cost_details'] ?? null);
        $inputDetailsData = PayloadNormalizer::asStringKeyedArray($data['input_tokens_details'] ?? null);

        return new self(
            inputTokens: is_numeric($inputTokens) ? (int) $inputTokens : 0,
            outputTokens: is_numeric($outputTokens) ? (int) $outputTokens : 0,
            cost: is_numeric($cost) ? (float) $cost : null,
            isByok: isset($data['is_byok']) ? (bool) $data['is_byok'] : null,
            costDetails: $costDetailsData !== null ? UsageCostDetails::fromArray($costDetailsData) : null,
            inputTokensDetails: $inputDetailsData !== null ? PromptTokensDetails::fromArray($inputDetailsData) : null,
            stateTokens: is_numeric($stateTokens) ? (int) $stateTokens : null,
            imageTokens: is_numeric($imageTokens) ? (int) $imageTokens : null,
            schemaTokens: is_numeric($schemaTokens) ? (int) $schemaTokens : null,
            passes: is_numeric($passes) ? (int) $passes : null,
        );
    }
}
