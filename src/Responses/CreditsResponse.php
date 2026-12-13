<?php

declare(strict_types=1);

namespace MichaelFrank\OpenRouter\Responses;

use MichaelFrank\OpenRouter\Metadata\ResponseMetadata;
use MichaelFrank\OpenRouter\Support\PayloadNormalizer;

/**
 * Class CreditsResponse
 *
 * Holds token credit and usage balances. All numerical fields are nullable.
 *
 * @package MichaelFrank\OpenRouter\Responses
 */
final readonly class CreditsResponse
{
    /**
     * CreditsResponse constructor.
     *
     * @param float|null $creditsPurchased
     * @param float|null $creditsUsed
     * @param float|null $creditsRemaining
     * @param ResponseMetadata $metadata
     */
    public function __construct(
        public ?float $creditsPurchased,
        public ?float $creditsUsed,
        public ?float $creditsRemaining,
        public ResponseMetadata $metadata,
    ) {
    }

    /**
     * Factory to build CreditsResponse from payload array and metadata.
     *
     * @param array<string, mixed> $data
     * @param ResponseMetadata|null $metadata
     * @return self
     */
    public static function fromArray(array $data, ?ResponseMetadata $metadata = null): self
    {
        $nestedData = PayloadNormalizer::asStringKeyedArray($data['data'] ?? null) ?? $data;

        $purchased = PayloadNormalizer::firstNumericFloat(
            $nestedData,
            ['credits_purchased', 'total_credits', 'total_limit', 'limit']
        );
        $used = PayloadNormalizer::firstNumericFloat(
            $nestedData,
            ['credits_used', 'total_usage', 'usage']
        );
        $remaining = PayloadNormalizer::firstNumericFloat(
            $nestedData,
            ['credits_remaining', 'total_remaining', 'limit_remaining']
        );

        if ($remaining === null && $purchased !== null && $used !== null) {
            $remaining = $purchased - $used;
        }

        return new self(
            creditsPurchased: $purchased,
            creditsUsed: $used,
            creditsRemaining: $remaining,
            metadata: $metadata ?? new ResponseMetadata()
        );
    }
}
