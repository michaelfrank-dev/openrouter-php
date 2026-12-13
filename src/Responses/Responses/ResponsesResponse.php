<?php

declare(strict_types=1);

namespace MichaelFrank\OpenRouter\Responses\Responses;

use MichaelFrank\OpenRouter\Metadata\ResponseMetadata;

/**
 * Class ResponsesResponse
 *
 * Represents a response returned by the OpenRouter Responses API (`POST /api/v1/responses`).
 *
 * @package MichaelFrank\OpenRouter\Responses\Responses
 */
final readonly class ResponsesResponse
{
    /**
     * ResponsesResponse constructor.
     *
     * @param string $id Unique response identifier.
     * @param string $object Object type (typically 'response').
     * @param int|null $createdAt Unix timestamp when the response was created.
     * @param string|null $status Response lifecycle status (e.g. 'completed', 'failed', 'incomplete').
     * @param string $model Model that actually served and billed the request.
     * @param list<ResponseOutputItem> $output Generated output items.
     * @param ResponseUsage|null $usage Token usage and cost details.
     * @param array<string, mixed>|null $error Error payload when the response failed.
     * @param array<string, mixed>|null $incompleteDetails Reason details when the response is incomplete.
     * @param string|null $serviceTier Effective service tier used for the request.
     * @param ResponseMetadata $metadata HTTP response metadata and rate limit headers.
     */
    public function __construct(
        public string $id,
        public string $object,
        public ?int $createdAt,
        public ?string $status,
        public string $model,
        public array $output,
        public ?ResponseUsage $usage,
        public ?array $error,
        public ?array $incompleteDetails,
        public ?string $serviceTier,
        public ResponseMetadata $metadata,
    ) {
    }

    /**
     * Builds a ResponsesResponse from a decoded API payload array.
     *
     * @param array<mixed> $data
     * @param ResponseMetadata|null $metadata
     * @return self
     */
    public static function fromArray(array $data, ?ResponseMetadata $metadata = null): self
    {
        $output = [];
        if (isset($data['output']) && is_array($data['output'])) {
            foreach ($data['output'] as $item) {
                if (is_array($item)) {
                    $output[] = ResponseOutputItem::fromArray($item);
                }
            }
        }

        $id = $data['id'] ?? null;
        $object = $data['object'] ?? null;
        $createdAt = $data['created_at'] ?? null;
        $status = $data['status'] ?? null;
        $model = $data['model'] ?? null;
        $serviceTier = $data['service_tier'] ?? null;

        return new self(
            id: is_string($id) ? $id : '',
            object: is_string($object) ? $object : '',
            createdAt: is_numeric($createdAt) ? (int)$createdAt : null,
            status: is_string($status) ? $status : null,
            model: is_string($model) ? $model : '',
            output: $output,
            usage: isset($data['usage']) && is_array($data['usage'])
                ? ResponseUsage::fromArray($data['usage'])
                : null,
            error: isset($data['error']) && is_array($data['error'])
                ? self::normalizeAssoc($data['error'])
                : null,
            incompleteDetails: isset($data['incomplete_details']) && is_array($data['incomplete_details'])
                ? self::normalizeAssoc($data['incomplete_details'])
                : null,
            serviceTier: is_string($serviceTier) ? $serviceTier : null,
            metadata: $metadata ?? new ResponseMetadata(),
        );
    }

    /**
     * Extracts and concatenates text from the last 'message' output item's 'output_text' parts.
     *
     * Returns null when no message output item or no 'output_text' content part is present.
     *
     * @return string|null
     */
    public function getOutputText(): ?string
    {
        foreach (array_reverse($this->output) as $item) {
            if ($item->type !== 'message') {
                continue;
            }

            $buffer = '';
            $hasOutputText = false;

            foreach ($item->content as $part) {
                if ($part->type === 'output_text' && $part->text !== null) {
                    $buffer .= $part->text;
                    $hasOutputText = true;
                }
            }

            if ($hasOutputText) {
                return $buffer;
            }
        }

        return null;
    }

    /**
     * Normalizes an arbitrary array into a string-keyed associative array.
     *
     * @param array<mixed> $data
     * @return array<string, mixed>
     */
    private static function normalizeAssoc(array $data): array
    {
        $normalized = [];
        foreach ($data as $key => $value) {
            $normalized[(string)$key] = $value;
        }

        return $normalized;
    }
}
