<?php

declare(strict_types=1);

namespace MichaelFrank\OpenRouter\Responses\Decisions;

use MichaelFrank\OpenRouter\Support\PayloadNormalizer;

/**
 * Class DecisionEvidence
 *
 * Represents a supporting excerpt returned on a `noul`, `choice`, or `score` answer.
 *
 * @see https://openrouter.ai/docs/guides/features/decisions-schema
 * @package MichaelFrank\OpenRouter\Responses\Decisions
 */
final readonly class DecisionEvidence
{
    /**
     * DecisionEvidence constructor.
     *
     * @param int $start Start offset in the provider's formatted input.
     * @param int $end End offset in the provider's formatted input.
     * @param string $text Supporting excerpt text.
     * @param float $score Relevance/confidence score for the excerpt.
     * @param list<DecisionEvidenceSource> $sources Localized source ranges in the original input.
     * @param list<DecisionNativeEvidenceSource>|null $nativeSources Optional LangSmith-native references.
     */
    public function __construct(
        public int $start,
        public int $end,
        public string $text,
        public float $score,
        public array $sources = [],
        public ?array $nativeSources = null,
    ) {
    }

    /**
     * Factory to build DecisionEvidence from payload array.
     *
     * @param array<mixed> $data
     * @return self
     */
    public static function fromArray(array $data): self
    {
        $raw = PayloadNormalizer::asStringKeyedArray($data) ?? [];
        $start = $raw['start'] ?? null;
        $end = $raw['end'] ?? null;
        $text = $raw['text'] ?? null;
        $score = $raw['score'] ?? null;

        $sources = [];
        if (isset($raw['sources']) && is_array($raw['sources'])) {
            foreach ($raw['sources'] as $sourceEntry) {
                if (is_array($sourceEntry)) {
                    $sources[] = DecisionEvidenceSource::fromArray($sourceEntry);
                }
            }
        }

        $nativeSources = null;
        if (isset($raw['native_sources']) && is_array($raw['native_sources'])) {
            $nativeSources = [];
            foreach ($raw['native_sources'] as $nativeEntry) {
                if (is_array($nativeEntry)) {
                    $nativeSources[] = DecisionNativeEvidenceSource::fromArray($nativeEntry);
                }
            }
        }

        return new self(
            start: is_numeric($start) ? (int) $start : 0,
            end: is_numeric($end) ? (int) $end : 0,
            text: is_string($text) ? $text : '',
            score: is_numeric($score) ? (float) $score : 0.0,
            sources: $sources,
            nativeSources: $nativeSources,
        );
    }
}
