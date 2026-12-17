<?php

declare(strict_types=1);

namespace MichaelFrank\OpenRouter\Requests\Decisions;

use MichaelFrank\OpenRouter\Exceptions\ValidationException;

/**
 * Class DecisionAsset
 *
 * Represents a base64-encoded image or document asset referenced in a Decisions API request.
 *
 * @see https://openrouter.ai/docs/guides/features/decisions
 * @package MichaelFrank\OpenRouter\Requests\Decisions
 */
final readonly class DecisionAsset implements \JsonSerializable
{
    public DecisionAssetFormat $format;
    public ?DecisionAssetType $type;

    /**
     * DecisionAsset constructor.
     *
     * @param DecisionAssetFormat|string $format Asset format ('png', 'jpg', 'jpeg', 'webp', 'pdf').
     * @param string $dataBase64 Standard padded base64-encoded payload without data URI prefix or whitespace.
     * @param DecisionAssetType|string|null $type Optional asset category ('image' or 'document').
     * @throws ValidationException When base64 data is empty, contains whitespace, or includes a data URI prefix.
     */
    public function __construct(
        DecisionAssetFormat|string $format,
        public string $dataBase64,
        DecisionAssetType|string|null $type = null,
    ) {
        $this->format = is_string($format) ? DecisionAssetFormat::fromString($format) : $format;
        $this->type = is_string($type) ? DecisionAssetType::fromString($type) : $type;

        if ($this->dataBase64 === '') {
            throw new ValidationException('Decision asset data_base64 cannot be empty.');
        }

        if (str_starts_with(strtolower($this->dataBase64), 'data:')) {
            throw new ValidationException('Decision asset data_base64 must not include a data URI prefix.');
        }

        if (preg_match('/\s/', $this->dataBase64) === 1) {
            throw new ValidationException('Decision asset data_base64 must not contain whitespace.');
        }

        if (preg_match('/^(?:[A-Za-z0-9+\/]{4})*(?:[A-Za-z0-9+\/]{2}==|[A-Za-z0-9+\/]{3}=)?$/', $this->dataBase64) !== 1) {
            throw new ValidationException('Decision asset data_base64 must be valid standard padded base64.');
        }
    }

    /**
     * Creates an image asset.
     *
     * @param string $dataBase64 Standard padded base64-encoded image payload.
     * @param DecisionAssetFormat|string $format Image format (defaults to 'png').
     * @return self
     * @throws ValidationException
     */
    public static function image(
        string $dataBase64,
        DecisionAssetFormat|string $format = DecisionAssetFormat::PNG,
    ): self {
        return new self(
            format: $format,
            dataBase64: $dataBase64,
            type: DecisionAssetType::IMAGE,
        );
    }

    /**
     * Creates a document asset (e.g. PDF).
     *
     * @param string $dataBase64 Standard padded base64-encoded document payload.
     * @param DecisionAssetFormat|string $format Document format (defaults to 'pdf').
     * @return self
     * @throws ValidationException
     */
    public static function document(
        string $dataBase64,
        DecisionAssetFormat|string $format = DecisionAssetFormat::PDF,
    ): self {
        return new self(
            format: $format,
            dataBase64: $dataBase64,
            type: DecisionAssetType::DOCUMENT,
        );
    }

    /**
     * Serializes the asset into OpenRouter payload format.
     *
     * @return array<string, string>
     */
    public function toArray(): array
    {
        $payload = [];

        if ($this->type !== null) {
            $payload['type'] = $this->type->value;
        }

        $payload['format'] = $this->format->value;
        $payload['data_base64'] = $this->dataBase64;

        return $payload;
    }

    /**
     * JSON serialization format.
     *
     * @return array<string, string>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
