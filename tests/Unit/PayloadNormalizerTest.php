<?php

declare(strict_types=1);

namespace MichaelFrank\OpenRouter\Tests\Unit;

use MichaelFrank\OpenRouter\Support\PayloadNormalizer;
use PHPUnit\Framework\TestCase;

final class PayloadNormalizerTest extends TestCase
{
    public function testAsStringKeyedArray(): void
    {
        $this->assertNull(PayloadNormalizer::asStringKeyedArray('not-an-array'));
        $this->assertNull(PayloadNormalizer::asStringKeyedArray(null));
        $this->assertSame(
            ['0' => 'zero', 'foo' => 'bar'],
            PayloadNormalizer::asStringKeyedArray([0 => 'zero', 'foo' => 'bar'])
        );
    }

    public function testAsStringList(): void
    {
        $this->assertNull(PayloadNormalizer::asStringList(123));
        $this->assertSame(
            ['a', 'b'],
            PayloadNormalizer::asStringList(['a', 123, ['nested'], null, 'b'])
        );
    }

    public function testAsScalarStringList(): void
    {
        $this->assertNull(PayloadNormalizer::asScalarStringList(null));
        $this->assertSame(
            ['1K', '2', '1'],
            PayloadNormalizer::asScalarStringList(['1K', 2, true, ['nested'], new \stdClass(), null])
        );
    }

    public function testAsStringIntArray(): void
    {
        $this->assertNull(PayloadNormalizer::asStringIntArray('invalid'));
        $this->assertSame(
            ['prompt_tokens' => 10, 'total_tokens' => 25],
            PayloadNormalizer::asStringIntArray([
                'prompt_tokens' => 10,
                'total_tokens' => '25',
                'bad' => 'abc',
            ])
        );
    }

    public function testFirstNumericFloat(): void
    {
        $data = [
            'a' => 'invalid',
            'b' => '12.5',
            'c' => 99,
        ];

        $this->assertSame(12.5, PayloadNormalizer::firstNumericFloat($data, ['missing', 'a', 'b', 'c']));
        $this->assertNull(PayloadNormalizer::firstNumericFloat($data, ['missing', 'a']));
    }

    public function testExtractErrorMessage(): void
    {
        $this->assertSame('Rate limited', PayloadNormalizer::extractErrorMessage(['message' => 'Rate limited'], 'Default'));
        $this->assertSame('429', PayloadNormalizer::extractErrorMessage(['code' => 429], 'Default'));
        $this->assertSame('Default', PayloadNormalizer::extractErrorMessage(['message' => ['nested']], 'Default'));
        $this->assertSame('Raw error', PayloadNormalizer::extractErrorMessage('Raw error', 'Default'));
        $this->assertSame('Default', PayloadNormalizer::extractErrorMessage('', 'Default'));
        $this->assertSame('Default', PayloadNormalizer::extractErrorMessage(123, 'Default'));
    }
}
