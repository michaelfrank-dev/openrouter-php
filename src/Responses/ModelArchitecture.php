<?php

declare(strict_types=1);

namespace MichaelFrank\OpenRouter\Responses;

/**
 * Class ModelArchitecture
 *
 * Represents tokenizer, modality, and instruct format metadata for a model.
 *
 * @package MichaelFrank\OpenRouter\Responses
 */
final readonly class ModelArchitecture
{
    /**
     * ModelArchitecture constructor.
     *
     * @param string|null $tokenizer
     * @param string|null $instructType
     * @param string|null $modality
     * @param array<string> $inputModalities
     * @param array<string> $outputModalities
     */
    public function __construct(
        public ?string $tokenizer = null,
        public ?string $instructType = null,
        public ?string $modality = null,
        public array $inputModalities = [],
        public array $outputModalities = [],
    ) {
    }

    /**
     * Factory to build ModelArchitecture from payload array.
     *
     * @param array<string, mixed> $data
     * @return self
     */
    public static function fromArray(array $data): self
    {
        $tokenizer = $data['tokenizer'] ?? null;
        $instructType = $data['instruct_type'] ?? null;
        $modality = $data['modality'] ?? null;

        $inputModalities = [];
        if (isset($data['input_modalities']) && is_array($data['input_modalities'])) {
            foreach ($data['input_modalities'] as $item) {
                if (is_string($item)) {
                    $inputModalities[] = $item;
                }
            }
        }

        $outputModalities = [];
        if (isset($data['output_modalities']) && is_array($data['output_modalities'])) {
            foreach ($data['output_modalities'] as $item) {
                if (is_string($item)) {
                    $outputModalities[] = $item;
                }
            }
        }

        return new self(
            tokenizer: is_string($tokenizer) ? $tokenizer : null,
            instructType: is_string($instructType) ? $instructType : null,
            modality: is_string($modality) ? $modality : null,
            inputModalities: $inputModalities,
            outputModalities: $outputModalities,
        );
    }
}
