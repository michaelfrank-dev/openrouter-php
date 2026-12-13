<?php

declare(strict_types=1);

namespace MichaelFrank\OpenRouter\Tests\Unit;

use MichaelFrank\OpenRouter\Exceptions\ValidationException;
use MichaelFrank\OpenRouter\Requests\Anthropic\AnthropicFallback;
use PHPUnit\Framework\TestCase;

/**
 * Class AnthropicFallbackTest
 *
 * Tests validation and strict single-key serialization for AnthropicFallback.
 *
 * @package MichaelFrank\OpenRouter\Tests\Unit
 */
final class AnthropicFallbackTest extends TestCase
{
    public function testSerializesOnlyModelKey(): void
    {
        $fallback = new AnthropicFallback('anthropic/claude-haiku-4.5');
        $fromString = AnthropicFallback::fromString('anthropic/claude-haiku-4.5');

        $this->assertSame(['model' => 'anthropic/claude-haiku-4.5'], $fallback->toArray());
        $this->assertSame(['model' => 'anthropic/claude-haiku-4.5'], $fallback->jsonSerialize());
        $this->assertSame($fallback->toArray(), $fromString->toArray());
        $this->assertSame('{"model":"anthropic\/claude-haiku-4.5"}', json_encode($fallback, JSON_THROW_ON_ERROR));
    }

    public function testThrowsWhenModelIsEmpty(): void
    {
        $this->expectException(ValidationException::class);

        new AnthropicFallback('');
    }

    public function testThrowsWhenModelIsWhitespace(): void
    {
        $this->expectException(ValidationException::class);

        AnthropicFallback::fromString('   ');
    }
}
