<?php

declare(strict_types=1);

namespace MichaelFrank\OpenRouter\Responses;

use MichaelFrank\OpenRouter\Metadata\ResponseMetadata;

/**
 * Class ModelEndpointsResponse
 *
 * Holds the model record and its per-provider endpoints returned by GET /models/{author}/{slug}/endpoints.
 *
 * @package MichaelFrank\OpenRouter\Responses
 */
final readonly class ModelEndpointsResponse
{
    /**
     * ModelEndpointsResponse constructor.
     *
     * @param string $id
     * @param string $name
     * @param int|null $created
     * @param string|null $description
     * @param ModelArchitecture|null $architecture
     * @param array<ModelEndpoint> $endpoints
     * @param ResponseMetadata $metadata
     */
    public function __construct(
        public string $id,
        public string $name,
        public ?int $created,
        public ?string $description,
        public ?ModelArchitecture $architecture,
        public array $endpoints,
        public ResponseMetadata $metadata,
    ) {
    }

    /**
     * Factory to build ModelEndpointsResponse from payload array and metadata.
     *
     * @param array<string, mixed> $data
     * @param ResponseMetadata|null $metadata
     * @return self
     */
    public static function fromArray(array $data, ?ResponseMetadata $metadata = null): self
    {
        $payload = $data;
        if (isset($data['data']) && is_array($data['data'])) {
            $payload = [];
            foreach ($data['data'] as $key => $value) {
                $payload[(string) $key] = $value;
            }
        }

        $id = $payload['id'] ?? null;
        $name = $payload['name'] ?? null;
        $created = $payload['created'] ?? null;
        $description = $payload['description'] ?? null;

        $architecture = null;
        if (isset($payload['architecture']) && is_array($payload['architecture'])) {
            $archArray = [];
            foreach ($payload['architecture'] as $k => $v) {
                $archArray[(string) $k] = $v;
            }
            $architecture = ModelArchitecture::fromArray($archArray);
        }

        $endpoints = [];
        if (isset($payload['endpoints']) && is_array($payload['endpoints'])) {
            foreach ($payload['endpoints'] as $endpointData) {
                if (is_array($endpointData)) {
                    $endpointArray = [];
                    foreach ($endpointData as $k => $v) {
                        $endpointArray[(string) $k] = $v;
                    }
                    $endpoints[] = ModelEndpoint::fromArray($endpointArray);
                }
            }
        }

        return new self(
            id: is_string($id) ? $id : '',
            name: is_string($name) ? $name : '',
            created: is_numeric($created) ? (int) $created : null,
            description: is_string($description) ? $description : null,
            architecture: $architecture,
            endpoints: $endpoints,
            metadata: $metadata ?? new ResponseMetadata(),
        );
    }

    /**
     * Filters endpoints by exact service tier value (or null for standard/default endpoints).
     *
     * @param string|null $serviceTier Service tier identifier (e.g. 'flex', 'priority', 'ultrafast') or null.
     * @return array<ModelEndpoint>
     */
    public function findByServiceTier(?string $serviceTier): array
    {
        return array_values(array_filter(
            $this->endpoints,
            static fn (ModelEndpoint $endpoint): bool => $endpoint->serviceTier === $serviceTier
        ));
    }
}
