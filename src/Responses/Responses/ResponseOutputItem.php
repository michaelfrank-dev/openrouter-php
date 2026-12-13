<?php

declare(strict_types=1);

namespace MichaelFrank\OpenRouter\Responses\Responses;

/**
 * Class ResponseOutputItem
 *
 * Represents a single item in the Responses API `output` array (e.g. 'message', 'reasoning', 'function_call').
 *
 * @package MichaelFrank\OpenRouter\Responses\Responses
 */
final readonly class ResponseOutputItem
{
    /**
     * ResponseOutputItem constructor.
     *
     * @param string $type Output item type (e.g. 'message', 'reasoning', 'function_call').
     * @param string|null $id Item identifier.
     * @param string|null $status Item completion status.
     * @param string|null $role Message role (e.g. 'assistant') when applicable.
     * @param list<ResponseContentPart> $content Parsed content parts for message items.
     * @param array<string, mixed> $raw Raw item payload for forward-compatible inspection of non-message items.
     */
    public function __construct(
        public string $type,
        public ?string $id = null,
        public ?string $status = null,
        public ?string $role = null,
        public array $content = [],
        public array $raw = [],
    ) {
    }

    /**
     * Builds a ResponseOutputItem from raw API payload data.
     *
     * @param array<mixed> $data
     * @return self
     */
    public static function fromArray(array $data): self
    {
        $raw = [];
        foreach ($data as $key => $value) {
            $raw[(string)$key] = $value;
        }

        $type = $raw['type'] ?? null;
        $id = $raw['id'] ?? null;
        $status = $raw['status'] ?? null;
        $role = $raw['role'] ?? null;

        $content = [];
        if (isset($raw['content']) && is_array($raw['content'])) {
            foreach ($raw['content'] as $part) {
                if (is_array($part)) {
                    $content[] = ResponseContentPart::fromArray($part);
                }
            }
        }

        return new self(
            type: is_string($type) ? $type : '',
            id: is_string($id) ? $id : null,
            status: is_string($status) ? $status : null,
            role: is_string($role) ? $role : null,
            content: $content,
            raw: $raw,
        );
    }
}
