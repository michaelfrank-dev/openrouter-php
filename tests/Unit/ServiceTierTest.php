<?php

declare(strict_types=1);

namespace MichaelFrank\OpenRouter\Tests\Unit;

use MichaelFrank\OpenRouter\Exceptions\ValidationException;
use MichaelFrank\OpenRouter\Requests\ServiceTier;
use PHPUnit\Framework\TestCase;

/**
 * Class ServiceTierTest
 *
 * Tests the ServiceTier extensible wrapper value object.
 *
 * @package MichaelFrank\OpenRouter\Tests\Unit
 */
final class ServiceTierTest extends TestCase
{
    public function testKnownConstantsAndNamedConstructors(): void
    {
        $this->assertSame('default', ServiceTier::DEFAULT);
        $this->assertSame('flex', ServiceTier::FLEX);
        $this->assertSame('priority', ServiceTier::PRIORITY);
        $this->assertSame('fast', ServiceTier::FAST);
        $this->assertSame('ultrafast', ServiceTier::ULTRAFAST);

        $this->assertSame('default', ServiceTier::default()->value);
        $this->assertSame('flex', ServiceTier::flex()->value);
        $this->assertSame('priority', ServiceTier::priority()->value);
        $this->assertSame('fast', ServiceTier::fast()->value);
        $this->assertSame('ultrafast', ServiceTier::ultrafast()->value);
    }

    public function testFromStringSupportsCustomAndFutureTiers(): void
    {
        $tier = ServiceTier::fromString('custom_tier');

        $this->assertSame('custom_tier', $tier->value);
    }

    public function testEmptyStringThrowsValidationException(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Service tier cannot be empty.');

        new ServiceTier('');
    }

    public function testWhitespaceOnlyStringThrowsValidationException(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Service tier cannot be empty.');

        ServiceTier::fromString("  \t\n ");
    }
}
