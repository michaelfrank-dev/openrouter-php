<?php

declare(strict_types=1);

namespace MichaelFrank\OpenRouter\Responses\Streaming;

use MichaelFrank\OpenRouter\Metadata\RateLimit;
use MichaelFrank\OpenRouter\Metadata\ResponseMetadata;
use MichaelFrank\OpenRouter\Responses\Usage;
use MichaelFrank\OpenRouter\Support\PayloadNormalizer;

/**
 * Class CompletionStreamChunk
 *
 * Represents an individual chunk packet yielded by streaming response endpoints.
 *
 * @package MichaelFrank\OpenRouter\Responses\Streaming
 */
final readonly class CompletionStreamChunk
{
    /**
     * CompletionStreamChunk constructor.
     *
     * @param string|null $id
     * @param string|null $object
     * @param int|null $created
     * @param string|null $model
     * @param array<CompletionChoiceChunk> $choices
     * @param ResponseMetadata $metadata
     * @param Usage|null $usage
     * @param string|null $serviceTier
     */
    public function __construct(
        public ?string $id,
        public ?string $object,
        public ?int $created,
        public ?string $model,
        public array $choices,
        public ResponseMetadata $metadata,
        public ?Usage $usage = null,
        public ?string $serviceTier = null,
    ) {
    }

    /**
     * Factory to build CompletionStreamChunk from payload array.
     *
     * @param array<string, mixed> $data
     * @param ResponseMetadata|null $metadata
     * @return self
     */
    public static function fromArray(array $data, ?ResponseMetadata $metadata = null): self
    {
        $choices = [];
        if (isset($data['choices']) && is_array($data['choices'])) {
            foreach ($data['choices'] as $choice) {
                $choiceData = PayloadNormalizer::asStringKeyedArray($choice);
                if ($choiceData !== null) {
                    $choices[] = CompletionChoiceChunk::fromArray($choiceData);
                }
            }
        }

        $usageData = PayloadNormalizer::asStringKeyedArray($data['usage'] ?? null);
        $id = $data['id'] ?? null;
        $object = $data['object'] ?? null;
        $created = $data['created'] ?? null;
        $model = $data['model'] ?? null;
        $serviceTier = $data['service_tier'] ?? null;

        return new self(
            id: is_string($id) ? $id : null,
            object: is_string($object) ? $object : null,
            created: is_numeric($created) ? (int)$created : null,
            model: is_string($model) ? $model : null,
            choices: $choices,
            metadata: $metadata ?? new ResponseMetadata(),
            usage: $usageData !== null ? Usage::fromArray($usageData) : null,
            serviceTier: is_string($serviceTier) ? $serviceTier : null,
        );
    }

    /**
     * Helper to retrieve the first choice chunk generated, if any.
     *
     * @return CompletionChoiceChunk|null
     */
    public function getFirstChoice(): ?CompletionChoiceChunk
    {
        return $this->choices[0] ?? null;
    }
}
