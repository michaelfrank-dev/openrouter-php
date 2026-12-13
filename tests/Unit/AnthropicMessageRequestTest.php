<?php

declare(strict_types=1);

namespace MichaelFrank\OpenRouter\Tests\Unit;

use MichaelFrank\OpenRouter\Exceptions\ValidationException;
use MichaelFrank\OpenRouter\Requests\Anthropic\AnthropicFallback;
use MichaelFrank\OpenRouter\Requests\Anthropic\AnthropicMessageRequest;
use MichaelFrank\OpenRouter\Requests\Messages\UserMessage;
use MichaelFrank\OpenRouter\Requests\ProviderPreferences;
use MichaelFrank\OpenRouter\Requests\ProviderRouting\ProviderSort;
use MichaelFrank\OpenRouter\Requests\Tools\OpenRouterWebSearchTool;
use PHPUnit\Framework\TestCase;

/**
 * Class AnthropicMessageRequestTest
 *
 * Tests serialization, immutability, mutual exclusivity, precedence, and validation rules for AnthropicMessageRequest.
 *
 * @package MichaelFrank\OpenRouter\Tests\Unit
 */
final class AnthropicMessageRequestTest extends TestCase
{
    public function testSerializesSingleModelWithFallbacks(): void
    {
        $request = (new AnthropicMessageRequest(
            model: 'anthropic/claude-sonnet-4',
            maxTokens: 256,
            messages: [new UserMessage('Hello')],
        ))->withFallbacks([
            new AnthropicFallback('anthropic/claude-haiku-4.5'),
            'openai/gpt-4o-mini',
        ]);

        $array = $request->toArray();

        $this->assertSame('anthropic/claude-sonnet-4', $array['model']);
        $this->assertSame(256, $array['max_tokens']);
        $this->assertSame([['role' => 'user', 'content' => 'Hello']], $array['messages']);
        $this->assertSame([
            ['model' => 'anthropic/claude-haiku-4.5'],
            ['model' => 'openai/gpt-4o-mini'],
        ], $array['fallbacks']);
        $this->assertArrayNotHasKey('models', $array);
        $this->assertArrayNotHasKey('stream', $array);
        $this->assertArrayNotHasKey('anthropic_version', $array);
        $this->assertSame($array, $request->jsonSerialize());
    }

    public function testAllowsMoreThanThreeFallbacksWithoutClientSideCap(): void
    {
        $request = (new AnthropicMessageRequest(
            model: 'anthropic/claude-sonnet-4',
            maxTokens: 64,
            messages: [['role' => 'user', 'content' => 'Hi']],
        ))->withFallbacks([
            'model/one',
            'model/two',
            'model/three',
            'model/four',
        ]);

        $array = $request->toArray();
        $this->assertIsArray($array['fallbacks']);
        $this->assertCount(4, $array['fallbacks']);
    }

    public function testFromModelsFactoryAndWithFallbackModels(): void
    {
        $request = AnthropicMessageRequest::fromModels(
            models: [2 => 'anthropic/claude-haiku-4.5', 5 => 'openai/gpt-4o-mini'],
            maxTokens: 128,
            messages: [new UserMessage('Ping')],
        );

        $this->assertSame('anthropic/claude-haiku-4.5', $request->model);
        $this->assertSame(['anthropic/claude-haiku-4.5', 'openai/gpt-4o-mini'], $request->models);

        $array = $request->toArray();
        $this->assertSame('anthropic/claude-haiku-4.5', $array['model']);
        $this->assertSame(['anthropic/claude-haiku-4.5', 'openai/gpt-4o-mini'], $array['models']);

        $withModels = (new AnthropicMessageRequest(
            model: 'anthropic/claude-sonnet-4',
            maxTokens: 128,
            messages: [new UserMessage('Ping')],
        ))->withFallbackModels(['openai/gpt-4o-mini']);

        $this->assertSame('anthropic/claude-sonnet-4', $withModels->toArray()['model']);
        $this->assertSame(['openai/gpt-4o-mini'], $withModels->toArray()['models']);
    }

    public function testImmutabilityOfWithHelpers(): void
    {
        $original = new AnthropicMessageRequest(
            model: 'anthropic/claude-sonnet-4',
            maxTokens: 100,
            messages: [new UserMessage('Hi')],
            system: 'Be brief.',
        );

        $withFallbacks = $original->withFallbacks(['openai/gpt-4o-mini']);
        $this->assertNull($original->fallbacks);
        $this->assertCount(1, $withFallbacks->fallbacks ?? []);
        $this->assertSame('Be brief.', $withFallbacks->system);

        $withStream = $withFallbacks->withStream(true);
        $this->assertFalse($withFallbacks->stream);
        $this->assertTrue($withStream->stream);
        $this->assertCount(1, $withStream->fallbacks ?? []);

        $withVersion = $withStream->withAnthropicVersion('2024-01-01');
        $this->assertSame('2023-06-01', $withStream->anthropicVersion);
        $this->assertSame('2024-01-01', $withVersion->anthropicVersion);
        $this->assertTrue($withVersion->stream);
        $this->assertCount(1, $withVersion->fallbacks ?? []);

        $withoutFallbacks = $withVersion->withoutFallbacks();
        $this->assertNull($withoutFallbacks->fallbacks);
        $this->assertSame('2024-01-01', $withoutFallbacks->anthropicVersion);

        $withModels = $withoutFallbacks->withFallbackModels(['google/gemini-2.5-flash']);
        $this->assertSame(['google/gemini-2.5-flash'], $withModels->models);
        $withoutModels = $withModels->withoutFallbackModels();
        $this->assertNull($withoutModels->models);
    }

    public function testSerializesOptionalFieldsAndExtraParametersPrecedence(): void
    {
        $request = new AnthropicMessageRequest(
            model: 'anthropic/claude-sonnet-4',
            maxTokens: 1024,
            messages: [new UserMessage('Solve x + 1 = 2')],
            system: [['type' => 'text', 'text' => 'You are a math tutor.']],
            stream: true,
            temperature: 0.3,
            topP: 0.9,
            topK: 40,
            stopSequences: ['DONE'],
            tools: [
                ['name' => 'calc', 'description' => 'Calculator', 'input_schema' => ['type' => 'object']],
                new OpenRouterWebSearchTool(maxResults: 2),
            ],
            toolChoice: ['type' => 'auto'],
            thinking: ['type' => 'enabled', 'budget_tokens' => 512],
            provider: new ProviderPreferences(sort: new ProviderSort(ProviderSort::PRICE)),
            metadata: ['user_id' => 'usr_1'],
            anthropicVersion: null,
            extraParameters: [
                'model' => 'hack/model',
                'max_tokens' => 99999,
                'fallbacks' => [['model' => 'hack/fb']],
                'models' => ['hack/models'],
                'custom_flag' => true,
            ],
        );

        $array = $request->toArray();

        $this->assertSame('anthropic/claude-sonnet-4', $array['model']);
        $this->assertSame(1024, $array['max_tokens']);
        $this->assertArrayNotHasKey('fallbacks', $array);
        $this->assertArrayNotHasKey('models', $array);
        $this->assertTrue($array['stream']);
        $this->assertSame([['type' => 'text', 'text' => 'You are a math tutor.']], $array['system']);
        $this->assertSame(0.3, $array['temperature']);
        $this->assertSame(0.9, $array['top_p']);
        $this->assertSame(40, $array['top_k']);
        $this->assertSame(['DONE'], $array['stop_sequences']);
        $this->assertIsArray($array['tools']);
        $this->assertCount(2, $array['tools']);
        $this->assertSame(['type' => 'auto'], $array['tool_choice']);
        $this->assertSame(['type' => 'enabled', 'budget_tokens' => 512], $array['thinking']);
        $this->assertSame(['sort' => 'price', 'data_collection' => 'allow'], $array['provider']);
        $this->assertSame(['user_id' => 'usr_1'], $array['metadata']);
        $this->assertTrue($array['custom_flag']);
        $this->assertNull($request->anthropicVersion);
    }

    public function testThrowsWhenFallbacksAndModelsAreBothProvided(): void
    {
        $this->expectException(ValidationException::class);

        new AnthropicMessageRequest(
            model: 'anthropic/claude-sonnet-4',
            maxTokens: 100,
            messages: [new UserMessage('Hi')],
            fallbacks: ['anthropic/claude-haiku-4.5'],
            models: ['openai/gpt-4o-mini'],
        );
    }

    public function testThrowsWhenFromModelsReceivesEmptyList(): void
    {
        $this->expectException(ValidationException::class);

        AnthropicMessageRequest::fromModels(
            models: [],
            maxTokens: 100,
            messages: [new UserMessage('Hi')],
        );
    }

    public function testThrowsWhenMaxTokensIsLessThanOne(): void
    {
        $this->expectException(ValidationException::class);

        new AnthropicMessageRequest(
            model: 'anthropic/claude-sonnet-4',
            maxTokens: 0,
            messages: [new UserMessage('Hi')],
        );
    }

    public function testThrowsWhenMessagesIsEmpty(): void
    {
        $this->expectException(ValidationException::class);

        new AnthropicMessageRequest(
            model: 'anthropic/claude-sonnet-4',
            maxTokens: 100,
            messages: [],
        );
    }

    public function testThrowsWhenModelIsEmptyOrWhitespace(): void
    {
        $this->expectException(ValidationException::class);

        new AnthropicMessageRequest(
            model: '  ',
            maxTokens: 100,
            messages: [new UserMessage('Hi')],
        );
    }

    public function testThrowsWhenAnthropicVersionIsEmptyString(): void
    {
        $this->expectException(ValidationException::class);

        new AnthropicMessageRequest(
            model: 'anthropic/claude-sonnet-4',
            maxTokens: 100,
            messages: [new UserMessage('Hi')],
            anthropicVersion: '   ',
        );
    }

    public function testThrowsWhenModelsListContainsEmptyString(): void
    {
        $this->expectException(ValidationException::class);

        AnthropicMessageRequest::fromModels(
            models: ['anthropic/claude-haiku-4.5', ''],
            maxTokens: 100,
            messages: [new UserMessage('Hi')],
        );
    }

    public function testThrowsWhenFallbackEntryHasInvalidType(): void
    {
        /** @var array<AnthropicFallback|string> $invalidFallbacks */
        $invalidFallbacks = json_decode('[123]', true, 512, JSON_THROW_ON_ERROR);

        $this->expectException(ValidationException::class);

        new AnthropicMessageRequest(
            model: 'anthropic/claude-sonnet-4',
            maxTokens: 100,
            messages: [new UserMessage('Hi')],
            fallbacks: $invalidFallbacks,
        );
    }
}
