<?php

declare(strict_types=1);

namespace MichaelFrank\OpenRouter\Requests\Decisions;

/**
 * Class DecisionTrace
 *
 * Configures observability trace metadata for Decisions API requests.
 *
 * @see https://openrouter.ai/docs/guides/features/decisions-schema
 * @package MichaelFrank\OpenRouter\Requests\Decisions
 */
final readonly class DecisionTrace implements \JsonSerializable
{
    /**
     * DecisionTrace constructor.
     *
     * @param string|null $traceId Unique trace identifier.
     * @param string|null $traceName Human-readable trace name.
     * @param string|null $spanName Span name for observability grouping.
     * @param string|null $generationName Generation label for this call.
     * @param string|null $parentSpanId Parent span identifier.
     * @param array<string, mixed> $custom Additional custom trace metadata passed to broadcast destinations.
     */
    public function __construct(
        public ?string $traceId = null,
        public ?string $traceName = null,
        public ?string $spanName = null,
        public ?string $generationName = null,
        public ?string $parentSpanId = null,
        public array $custom = [],
    ) {
    }

    /**
     * Serializes trace fields into snake_case payload keys.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $payload = $this->custom;

        $known = [
            'trace_id' => $this->traceId,
            'trace_name' => $this->traceName,
            'span_name' => $this->spanName,
            'generation_name' => $this->generationName,
            'parent_span_id' => $this->parentSpanId,
        ];

        foreach ($known as $key => $value) {
            if ($value !== null) {
                $payload[$key] = $value;
            }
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
