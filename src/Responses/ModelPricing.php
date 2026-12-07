<?php

declare(strict_types=1);

namespace MichaelFrank\OpenRouter\Responses;

/**
 * Class ModelPricing
 *
 * Cost definitions per category for a single model.
 *
 * @package MichaelFrank\OpenRouter\Responses
 */
final readonly class ModelPricing
{
    /**
     * ModelPricing constructor.
     *
     * @param string|null $prompt
     * @param string|null $completion
     * @param string|null $image
     * @param string|null $request
     * @param string|null $inputCacheRead
     * @param string|null $inputCacheWrite
     * @param string|null $webSearch
     * @param string|null $internalReasoning
     * @param float|null $discount
     */
    public function __construct(
        public ?string $prompt,
        public ?string $completion,
        public ?string $image,
        public ?string $request,
        public ?string $inputCacheRead = null,
        public ?string $inputCacheWrite = null,
        public ?string $webSearch = null,
        public ?string $internalReasoning = null,
        public ?float $discount = null,
    ) {
    }

    /**
     * Factory to build ModelPricing from payload array.
     *
     * @param array<string, mixed> $data
     * @return self
     */
    public static function fromArray(array $data): self
    {
        $prompt = $data['prompt'] ?? null;
        $completion = $data['completion'] ?? null;
        $image = $data['image'] ?? null;
        $request = $data['request'] ?? null;
        $inputCacheRead = $data['input_cache_read'] ?? null;
        $inputCacheWrite = $data['input_cache_write'] ?? null;
        $webSearch = $data['web_search'] ?? null;
        $internalReasoning = $data['internal_reasoning'] ?? null;
        $discount = $data['discount'] ?? null;

        return new self(
            prompt: is_string($prompt) ? $prompt : null,
            completion: is_string($completion) ? $completion : null,
            image: is_string($image) ? $image : null,
            request: is_string($request) ? $request : null,
            inputCacheRead: is_string($inputCacheRead) ? $inputCacheRead : null,
            inputCacheWrite: is_string($inputCacheWrite) ? $inputCacheWrite : null,
            webSearch: is_string($webSearch) ? $webSearch : null,
            internalReasoning: is_string($internalReasoning) ? $internalReasoning : null,
            discount: is_numeric($discount) ? (float) $discount : null,
        );
    }
}
