<?php

declare(strict_types=1);

namespace MichaelFrank\OpenRouter\Responses\Decisions;

use MichaelFrank\OpenRouter\Enums\DecisionAnswerType;
use MichaelFrank\OpenRouter\Exceptions\ApiResponseException;
use MichaelFrank\OpenRouter\Metadata\ResponseMetadata;
use MichaelFrank\OpenRouter\Support\PayloadNormalizer;

/**
 * Class DecisionsResponse
 *
 * Represents a typed response returned by the OpenRouter Decisions API (`POST /api/v1/decisions`).
 *
 * @see https://openrouter.ai/docs/guides/features/decisions
 * @package MichaelFrank\OpenRouter\Responses\Decisions
 */
final readonly class DecisionsResponse
{
    /**
     * DecisionsResponse constructor.
     *
     * @param string|null $id Unique generation ID (e.g. 'gen-dec-...').
     * @param string $model Model that served the request.
     * @param string|null $provider Upstream provider name that served the request.
     * @param array<string, DecisionAnswer> $answers Answers keyed by request question key.
     * @param DecisionUsage|null $usage Token usage, pass count, and cost metrics.
     * @param bool|null $truncated Whether the provider read only a prefix of the state (value questions).
     * @param string|null $stateText Evaluated state text indexed by extraction spans when returned.
     * @param list<DecisionAnnotation>|null $annotations Top-level web source citations when present.
     * @param ResponseMetadata $metadata HTTP response metadata and rate limit headers.
     */
    public function __construct(
        public ?string $id,
        public string $model,
        public ?string $provider,
        public array $answers,
        public ?DecisionUsage $usage,
        public ?bool $truncated,
        public ?string $stateText,
        public ?array $annotations,
        public ResponseMetadata $metadata,
    ) {
    }

    /**
     * Factory to build DecisionsResponse from decoded payload array and metadata.
     *
     * @param array<string, mixed> $data
     * @param ResponseMetadata|null $metadata
     * @return self
     */
    public static function fromArray(array $data, ?ResponseMetadata $metadata = null): self
    {
        $answers = [];
        if (isset($data['answers']) && is_array($data['answers'])) {
            foreach ($data['answers'] as $key => $answerPayload) {
                if (is_array($answerPayload)) {
                    $answers[(string) $key] = DecisionAnswer::fromArray($answerPayload);
                }
            }
        }

        $usageData = PayloadNormalizer::asStringKeyedArray($data['usage'] ?? null);

        $annotations = null;
        if (isset($data['annotations']) && is_array($data['annotations'])) {
            $annotations = [];
            foreach ($data['annotations'] as $annotationPayload) {
                if (is_array($annotationPayload)) {
                    $annotations[] = DecisionAnnotation::fromArray($annotationPayload);
                }
            }
        }

        $id = $data['id'] ?? null;
        $model = $data['model'] ?? null;
        $provider = $data['provider'] ?? null;
        $stateText = $data['state_text'] ?? null;

        return new self(
            id: is_string($id) ? $id : null,
            model: is_string($model) ? $model : '',
            provider: is_string($provider) ? $provider : null,
            answers: $answers,
            usage: $usageData !== null ? DecisionUsage::fromArray($usageData) : null,
            truncated: isset($data['truncated']) ? (bool) $data['truncated'] : null,
            stateText: is_string($stateText) ? $stateText : null,
            annotations: $annotations,
            metadata: $metadata ?? new ResponseMetadata(),
        );
    }

    /**
     * Retrieves an answer by question key, or null when missing.
     *
     * @param string $key
     * @return DecisionAnswer|null
     */
    public function getAnswer(string $key): ?DecisionAnswer
    {
        return $this->answers[$key] ?? null;
    }

    /**
     * Fail-closed answer accessor that throws if the answer is missing, refused, unknown, or of an unexpected type.
     *
     * @param string $key Question key to look up.
     * @param DecisionAnswerType|null $expectedType Optional expected answer type to enforce.
     * @return DecisionAnswer
     * @throws ApiResponseException When the question was not answered safely as expected.
     */
    public function requireAnswer(string $key, ?DecisionAnswerType $expectedType = null): DecisionAnswer
    {
        $answer = $this->answers[$key] ?? null;

        if ($answer === null) {
            throw new ApiResponseException(
                "Decision question \"{$key}\" is missing from response answers.",
                '',
                $this->metadata
            );
        }

        if ($answer->isRefusal()) {
            throw new ApiResponseException(
                "Decision question \"{$key}\" was refused by the provider.",
                self::encodeRawAnswer($answer->raw),
                $this->metadata
            );
        }

        if ($answer->type === DecisionAnswerType::Unknown) {
            throw new ApiResponseException(
                "Decision question \"{$key}\" returned an unrecognized answer type \"{$answer->rawType}\".",
                self::encodeRawAnswer($answer->raw),
                $this->metadata
            );
        }

        if ($expectedType !== null && $answer->type !== $expectedType) {
            throw new ApiResponseException(
                "Decision question \"{$key}\" returned type \"{$answer->type->value}\", expected \"{$expectedType->value}\".",
                self::encodeRawAnswer($answer->raw),
                $this->metadata
            );
        }

        return $answer;
    }

    /**
     * Encodes raw answer payload for exception diagnostics.
     *
     * @param array<string, mixed> $raw
     * @return string
     */
    private static function encodeRawAnswer(array $raw): string
    {
        try {
            return json_encode($raw, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return '';
        }
    }
}
