<?php

declare(strict_types=1);

namespace MichaelFrank\OpenRouter\Tests\Unit;

use MichaelFrank\OpenRouter\Requests\ModelListQuery;
use MichaelFrank\OpenRouter\Requests\ModelListSort;
use PHPUnit\Framework\TestCase;

/**
 * Class ModelListQueryTest
 *
 * Tests serialization of ModelListQuery filter and sort options.
 *
 * @package MichaelFrank\OpenRouter\Tests\Unit
 */
final class ModelListQueryTest extends TestCase
{
    public function testSerializesDecisionsDiscoveryParameters(): void
    {
        $query = new ModelListQuery(
            sort: ModelListSort::fromString(ModelListSort::TOP_WEEKLY),
            category: 'classification',
            outputModalities: 'decisions',
            supportedParameters: 'tools',
            search: 'jev',
            cursor: 'next-1',
            inputModalities: 'image',
            endpoints: '/api/alpha/extractions',
        );

        $this->assertSame([
            'sort' => 'top-weekly',
            'category' => 'classification',
            'output_modalities' => 'decisions',
            'supported_parameters' => 'tools',
            'search' => 'jev',
            'cursor' => 'next-1',
            'input_modalities' => 'image',
            'endpoints' => '/api/alpha/extractions',
        ], $query->jsonSerialize());
    }
}
