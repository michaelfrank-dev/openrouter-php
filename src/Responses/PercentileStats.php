<?php

declare(strict_types=1);

namespace MichaelFrank\OpenRouter\Responses;

/**
 * Class PercentileStats
 *
 * Represents p50/p75/p90/p99 rolling performance percentiles for an endpoint.
 *
 * @package MichaelFrank\OpenRouter\Responses
 */
final readonly class PercentileStats
{
    /**
     * PercentileStats constructor.
     *
     * @param float|null $p50
     * @param float|null $p75
     * @param float|null $p90
     * @param float|null $p99
     */
    public function __construct(
        public ?float $p50 = null,
        public ?float $p75 = null,
        public ?float $p90 = null,
        public ?float $p99 = null,
    ) {
    }

    /**
     * Factory to build PercentileStats from payload array.
     *
     * @param array<string, mixed> $data
     * @return self
     */
    public static function fromArray(array $data): self
    {
        $p50 = $data['p50'] ?? null;
        $p75 = $data['p75'] ?? null;
        $p90 = $data['p90'] ?? null;
        $p99 = $data['p99'] ?? null;

        return new self(
            p50: is_numeric($p50) ? (float) $p50 : null,
            p75: is_numeric($p75) ? (float) $p75 : null,
            p90: is_numeric($p90) ? (float) $p90 : null,
            p99: is_numeric($p99) ? (float) $p99 : null,
        );
    }
}
