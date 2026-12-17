<?php

declare(strict_types=1);

namespace MichaelFrank\OpenRouter\Requests\Decisions;

use MichaelFrank\OpenRouter\Exceptions\ValidationException;
use MichaelFrank\OpenRouter\Requests\ProviderPreferences;

/**
 * Class DecisionsRequest
 *
 * Represents a request payload for the OpenRouter Decisions API (`POST /api/v1/decisions`).
 *
 * @see https://openrouter.ai/docs/guides/features/decisions
 * @package MichaelFrank\OpenRouter\Requests\Decisions
 */
final readonly class DecisionsRequest implements \JsonSerializable
{
    private const MAX_TRACKING_ID_LENGTH = 256;
    private const DISALLOWED_VALUE_STATE_PART_TYPES = [
        'image_url',
        'input_audio',
        'video_url',
        'file',
    ];

    /**
     * Normalized state payload (string, JSON object/array, or null when omitted).
     *
     * @var string|array<int|string, mixed>|null
     */
    public string|array|null $state;

    /**
     * Validated question map keyed by question name.
     *
     * @var array<string, DecisionQuestion>
     */
    public array $questions;

    /**
     * Validated asset map keyed by asset reference name.
     *
     * @var array<string, DecisionAsset>|null
     */
    public ?array $assets;

    /**
     * Normalized reference date in YYYY-MM-DD format.
     */
    public ?string $referenceDate;

    /**
     * DecisionsRequest constructor.
     *
     * @param string $model Decision model slug (e.g. 'typesafe/jev-1.14', 'liquid/d1.2').
     * @param array<string, DecisionQuestion> $questions Non-empty map of question keys to DecisionQuestion VOs.
     * @param string|array<int|string, mixed>|null $state Application state (required unless all questions are value questions and assets are provided).
     * @param array<string, DecisionAsset>|null $assets Optional files keyed by reference string.
     * @param string|\DateTimeInterface|null $referenceDate Optional YYYY-MM-DD anchor date for date extractions.
     * @param ProviderPreferences|null $provider Optional provider routing preferences and provider options.
     * @param string|null $sessionId Optional session grouping identifier (max 256 chars).
     * @param DecisionTrace|array<string, mixed>|null $trace Optional observability trace metadata.
     * @param string|null $user Optional end-user identifier (max 256 chars).
     * @param array<string, mixed> $extraParameters Additional arbitrary parameters (lower precedence than typed fields).
     * @throws ValidationException
     */
    public function __construct(
        public string $model,
        array $questions,
        string|array|null $state = null,
        ?array $assets = null,
        string|\DateTimeInterface|null $referenceDate = null,
        public ?ProviderPreferences $provider = null,
        public ?string $sessionId = null,
        public DecisionTrace|array|null $trace = null,
        public ?string $user = null,
        public array $extraParameters = [],
    ) {
        if (trim($this->model) === '') {
            throw new ValidationException('Decision model identifier cannot be empty.');
        }

        $this->questions = self::validateQuestions($questions);
        $this->assets = $assets !== null ? self::validateAssets($assets) : null;
        $this->referenceDate = self::normalizeReferenceDate($referenceDate);

        self::validateTrackingIdentifier($this->sessionId, 'sessionId');
        self::validateTrackingIdentifier($this->user, 'user');

        $this->state = self::validateState($state, $this->questions, $this->assets);
    }

    /**
     * Returns a new instance with updated assets.
     *
     * @param array<string, DecisionAsset>|null $assets
     * @return self
     * @throws ValidationException
     */
    public function withAssets(?array $assets): self
    {
        return new self(
            model: $this->model,
            questions: $this->questions,
            state: $this->state,
            assets: $assets,
            referenceDate: $this->referenceDate,
            provider: $this->provider,
            sessionId: $this->sessionId,
            trace: $this->trace,
            user: $this->user,
            extraParameters: $this->extraParameters,
        );
    }

    /**
     * Returns a new instance with an updated reference date.
     *
     * @param string|\DateTimeInterface|null $referenceDate
     * @return self
     * @throws ValidationException
     */
    public function withReferenceDate(string|\DateTimeInterface|null $referenceDate): self
    {
        return new self(
            model: $this->model,
            questions: $this->questions,
            state: $this->state,
            assets: $this->assets,
            referenceDate: $referenceDate,
            provider: $this->provider,
            sessionId: $this->sessionId,
            trace: $this->trace,
            user: $this->user,
            extraParameters: $this->extraParameters,
        );
    }

    /**
     * Returns a new instance with updated provider preferences.
     *
     * @param ProviderPreferences|null $provider
     * @return self
     * @throws ValidationException
     */
    public function withProvider(?ProviderPreferences $provider): self
    {
        return new self(
            model: $this->model,
            questions: $this->questions,
            state: $this->state,
            assets: $this->assets,
            referenceDate: $this->referenceDate,
            provider: $provider,
            sessionId: $this->sessionId,
            trace: $this->trace,
            user: $this->user,
            extraParameters: $this->extraParameters,
        );
    }

    /**
     * Returns a new instance with an updated session ID.
     *
     * @param string|null $sessionId
     * @return self
     * @throws ValidationException
     */
    public function withSessionId(?string $sessionId): self
    {
        return new self(
            model: $this->model,
            questions: $this->questions,
            state: $this->state,
            assets: $this->assets,
            referenceDate: $this->referenceDate,
            provider: $this->provider,
            sessionId: $sessionId,
            trace: $this->trace,
            user: $this->user,
            extraParameters: $this->extraParameters,
        );
    }

    /**
     * Returns a new instance with updated trace metadata.
     *
     * @param DecisionTrace|array<string, mixed>|null $trace
     * @return self
     * @throws ValidationException
     */
    public function withTrace(DecisionTrace|array|null $trace): self
    {
        return new self(
            model: $this->model,
            questions: $this->questions,
            state: $this->state,
            assets: $this->assets,
            referenceDate: $this->referenceDate,
            provider: $this->provider,
            sessionId: $this->sessionId,
            trace: $trace,
            user: $this->user,
            extraParameters: $this->extraParameters,
        );
    }

    /**
     * Returns a new instance with an updated user identifier.
     *
     * @param string|null $user
     * @return self
     * @throws ValidationException
     */
    public function withUser(?string $user): self
    {
        return new self(
            model: $this->model,
            questions: $this->questions,
            state: $this->state,
            assets: $this->assets,
            referenceDate: $this->referenceDate,
            provider: $this->provider,
            sessionId: $this->sessionId,
            trace: $this->trace,
            user: $user,
            extraParameters: $this->extraParameters,
        );
    }

    /**
     * Serializes the request into OpenRouter payload format.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $payload = $this->extraParameters;
        $payload['model'] = $this->model;

        if ($this->state !== null && $this->state !== '' && $this->state !== []) {
            $payload['state'] = is_array($this->state)
                ? self::normalizeStateArray($this->state)
                : $this->state;
        } else {
            unset($payload['state']);
        }

        $questions = [];
        foreach ($this->questions as $key => $question) {
            $questions[$key] = $question->toArray();
        }
        $payload['questions'] = $questions;

        if ($this->assets !== null && $this->assets !== []) {
            $assets = [];
            foreach ($this->assets as $key => $asset) {
                $assets[$key] = $asset->toArray();
            }
            $payload['assets'] = $assets;
        }

        $trace = $this->trace instanceof DecisionTrace ? $this->trace->toArray() : $this->trace;

        $optionalFields = [
            'reference_date' => $this->referenceDate,
            'provider' => $this->provider?->toArray(),
            'session_id' => $this->sessionId,
            'trace' => $trace,
            'user' => $this->user,
        ];

        foreach ($optionalFields as $key => $value) {
            if ($value === null || (is_array($value) && $value === [])) {
                continue;
            }
            $payload[$key] = $value;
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

    /**
     * Validates the questions map.
     *
     * @param array<mixed> $questions
     * @return array<string, DecisionQuestion>
     * @throws ValidationException
     */
    private static function validateQuestions(array $questions): array
    {
        if ($questions === []) {
            throw new ValidationException('Decision "questions" map cannot be empty.');
        }

        $validated = [];
        foreach ($questions as $key => $question) {
            if (!is_string($key) || trim($key) === '') {
                throw new ValidationException('Decision question keys must be non-empty strings.');
            }

            if (!$question instanceof DecisionQuestion) {
                throw new ValidationException(
                    "Question \"{$key}\" must be an instance of " . DecisionQuestion::class
                );
            }

            $validated[$key] = $question;
        }

        return $validated;
    }

    /**
     * Validates the optional assets map.
     *
     * @param array<mixed> $assets
     * @return array<string, DecisionAsset>
     * @throws ValidationException
     */
    private static function validateAssets(array $assets): array
    {
        $validated = [];
        foreach ($assets as $key => $asset) {
            if (!is_string($key) || trim($key) === '') {
                throw new ValidationException('Decision asset keys must be non-empty strings.');
            }

            if (!$asset instanceof DecisionAsset) {
                throw new ValidationException(
                    "Asset \"{$key}\" must be an instance of " . DecisionAsset::class
                );
            }

            $validated[$key] = $asset;
        }

        return $validated;
    }

    /**
     * Validates and normalizes the reference_date field to YYYY-MM-DD.
     *
     * @param string|\DateTimeInterface|null $referenceDate
     * @return string|null
     * @throws ValidationException
     */
    private static function normalizeReferenceDate(string|\DateTimeInterface|null $referenceDate): ?string
    {
        if ($referenceDate === null) {
            return null;
        }

        if ($referenceDate instanceof \DateTimeInterface) {
            return $referenceDate->format('Y-m-d');
        }

        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $referenceDate, $matches) !== 1) {
            throw new ValidationException('Parameter "referenceDate" must use YYYY-MM-DD format.');
        }

        if (!checkdate((int) $matches[2], (int) $matches[3], (int) $matches[1])) {
            throw new ValidationException('Parameter "referenceDate" is not a valid calendar date.');
        }

        return $referenceDate;
    }

    /**
     * Validates session_id / user length limits.
     *
     * @param string|null $value
     * @param string $field
     * @return void
     * @throws ValidationException
     */
    private static function validateTrackingIdentifier(?string $value, string $field): void
    {
        if ($value === null) {
            return;
        }

        if (trim($value) === '') {
            throw new ValidationException("Parameter \"{$field}\" cannot be empty when specified.");
        }

        if (strlen($value) > self::MAX_TRACKING_ID_LENGTH) {
            throw new ValidationException(
                "Parameter \"{$field}\" cannot exceed " . self::MAX_TRACKING_ID_LENGTH . ' characters.'
            );
        }
    }

    /**
     * Validates state presence and multimodal restrictions against the configured questions and assets.
     *
     * @param string|array<int|string, mixed>|null $state
     * @param array<string, DecisionQuestion> $questions
     * @param array<string, DecisionAsset>|null $assets
     * @return string|array<int|string, mixed>|null
     * @throws ValidationException
     */
    private static function validateState(
        string|array|null $state,
        array $questions,
        ?array $assets,
    ): string|array|null {
        $isStateEmpty = $state === null
            || (is_string($state) && trim($state) === '')
            || (is_array($state) && $state === []);

        $hasValueQuestion = false;
        $allKnownValueQuestions = true;
        foreach ($questions as $question) {
            if ($question->isValueQuestion()) {
                $hasValueQuestion = true;
            } else {
                $allKnownValueQuestions = false;
            }
        }

        $hasAssets = $assets !== null && $assets !== [];

        if ($isStateEmpty) {
            if ($allKnownValueQuestions && $hasAssets) {
                return null;
            }

            throw new ValidationException(
                'Parameter "state" is required unless every question is a value question and "assets" is provided.'
            );
        }

        if ($hasValueQuestion && is_array($state)) {
            $normalized = self::normalizeStateArray($state);
            if (self::containsInlineMediaPart($normalized)) {
                throw new ValidationException(
                    'Value questions do not accept inline multimodal state parts; provide media via "assets" instead.'
                );
            }
        }

        return $state;
    }

    /**
     * Checks whether a normalized state array contains inline multimodal content parts.
     *
     * @param array<int|string, mixed> $state
     * @return bool
     */
    private static function containsInlineMediaPart(array $state): bool
    {
        if (isset($state['type']) && is_string($state['type']) && in_array($state['type'], self::DISALLOWED_VALUE_STATE_PART_TYPES, true)) {
            return true;
        }

        foreach ($state as $item) {
            if (is_array($item) && self::containsInlineMediaPart($item)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Normalizes an arbitrary nested state array, resolving toArray() / JsonSerializable objects.
     *
     * @param array<int|string, mixed> $state
     * @return array<int|string, mixed>
     */
    private static function normalizeStateArray(array $state): array
    {
        $normalized = [];
        foreach ($state as $key => $value) {
            $normalized[$key] = self::normalizeValue($value);
        }

        return $normalized;
    }

    /**
     * Normalizes a single nested value for JSON serialization.
     *
     * @param mixed $value
     * @return mixed
     */
    private static function normalizeValue(mixed $value): mixed
    {
        if (is_object($value)) {
            $toArrayCallback = [$value, 'toArray'];
            if (is_callable($toArrayCallback)) {
                return $toArrayCallback();
            }

            if ($value instanceof \JsonSerializable) {
                return $value->jsonSerialize();
            }

            return $value;
        }

        if (is_array($value)) {
            $result = [];
            foreach ($value as $k => $v) {
                $result[$k] = self::normalizeValue($v);
            }

            return $result;
        }

        return $value;
    }
}
