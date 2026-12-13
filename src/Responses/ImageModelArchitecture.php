<?php

declare(strict_types=1);

namespace MichaelFrank\OpenRouter\Responses;

use MichaelFrank\OpenRouter\Support\PayloadNormalizer;

/**
 * Class ImageModelArchitecture
 *
 * Holds input and output modalities for an image model.
 *
 * @package MichaelFrank\OpenRouter\Responses
 */
final readonly class ImageModelArchitecture
{
    /**
     * ImageModelArchitecture constructor.
     *
     * @param array<string> $inputModalities Supported input modalities
     * @param array<string> $outputModalities Supported output modalities
     */
    public function __construct(
        public array $inputModalities,
        public array $outputModalities,
    ) {
    }

    /**
     * Factory to build ImageModelArchitecture from a payload array.
     *
     * @param array<string, mixed> $data
     * @return self
     */
    public static function fromArray(array $data): self
    {
        $inputs = PayloadNormalizer::asScalarStringList($data['input_modalities'] ?? null) ?? [];
        $outputs = PayloadNormalizer::asScalarStringList($data['output_modalities'] ?? null) ?? [];

        return new self(
            inputModalities: $inputs,
            outputModalities: $outputs
        );
    }
}
