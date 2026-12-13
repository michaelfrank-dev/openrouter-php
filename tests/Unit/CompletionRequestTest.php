<?php

declare(strict_types=1);

namespace MichaelFrank\OpenRouter\Tests\Unit;

use MichaelFrank\OpenRouter\Exceptions\ValidationException;
use MichaelFrank\OpenRouter\Requests\CompletionOptions;
use MichaelFrank\OpenRouter\Requests\CompletionRequest;
use MichaelFrank\OpenRouter\Requests\Messages\UserMessage;
use PHPUnit\Framework\TestCase;

/**
 * Class CompletionRequestTest
 *
 * Tests serialization, immutability, precedence, and validation rules for CompletionRequest.
 *
 * @package MichaelFrank\OpenRouter\Tests\Unit
 */
final class CompletionRequestTest extends TestCase
{
    public function testSerializesSingleModelString(): void
    {
        $request = new CompletionRequest(
            model: 'openai/gpt-4o',
            messages: [new UserMessage('Hi')],
        );

        $array = $request->toArray();

        $this->assertSame('openai/gpt-4o', $array['model'] ?? null);
        $this->assertArrayNotHasKey('models', $array);
        $this->assertArrayHasKey('messages', $array);
        $this->assertSame($array, $request->jsonSerialize());
    }

    public function testSerializesLegacyModelArrayAsModelsKey(): void
    {
        $request = new CompletionRequest(
            model: ['~openai/gpt-mini-latest', '~anthropic/claude-haiku-latest'],
            messages: [new UserMessage('Hi')],
        );

        $array = $request->toArray();

        $this->assertArrayNotHasKey('model', $array);
        $this->assertSame(
            ['~openai/gpt-mini-latest', '~anthropic/claude-haiku-latest'],
            $array['models'] ?? null
        );
        $this->assertSame($array, $request->jsonSerialize());
    }

    public function testFromModelsFactorySerializesModelsKey(): void
    {
        $request = CompletionRequest::fromModels(
            models: ['~anthropic/claude-sonnet-latest', 'gryphe/mythomax-l2-13b'],
            messages: [new UserMessage('What is the meaning of life?')],
        );

        $this->assertNull($request->model);
        $this->assertSame(['~anthropic/claude-sonnet-latest', 'gryphe/mythomax-l2-13b'], $request->models);

        $array = $request->toArray();

        $this->assertArrayNotHasKey('model', $array);
        $this->assertSame(
            ['~anthropic/claude-sonnet-latest', 'gryphe/mythomax-l2-13b'],
            $array['models'] ?? null
        );
    }

    public function testSerializesPrimaryModelWithFallbackModels(): void
    {
        $viaConstructor = new CompletionRequest(
            model: '~openai/gpt-sol-latest',
            messages: [new UserMessage('Hi')],
            models: ['~anthropic/claude-sonnet-latest', 'gryphe/mythomax-l2-13b'],
        );

        $viaHelper = (new CompletionRequest(
            model: '~openai/gpt-sol-latest',
            messages: [new UserMessage('Hi')],
        ))->withFallbackModels(['~anthropic/claude-sonnet-latest', 'gryphe/mythomax-l2-13b']);

        foreach ([$viaConstructor, $viaHelper] as $request) {
            $array = $request->toArray();
            $this->assertSame('~openai/gpt-sol-latest', $array['model'] ?? null);
            $this->assertSame(
                ['~anthropic/claude-sonnet-latest', 'gryphe/mythomax-l2-13b'],
                $array['models'] ?? null
            );
        }
    }

    public function testNormalizesNonSequentialArrayKeysToJsonList(): void
    {
        $legacyRequest = new CompletionRequest(
            model: [2 => 'a/1', 5 => 'b/2'],
            messages: [new UserMessage('Hi')],
        );

        $modelsRequest = CompletionRequest::fromModels(
            models: [2 => 'a/1', 5 => 'b/2'],
            messages: [new UserMessage('Hi')],
        );

        foreach ([$legacyRequest, $modelsRequest] as $request) {
            $this->assertSame(['a/1', 'b/2'], $request->toArray()['models'] ?? null);
            $json = json_encode($request, JSON_THROW_ON_ERROR);
            $this->assertStringContainsString('"models":["a\/1","b\/2"]', $json);
        }
    }

    public function testEmptyFallbackModelsWithPrimaryModelOmitsModelsKey(): void
    {
        $request = new CompletionRequest(
            model: 'openai/gpt-4o',
            messages: [new UserMessage('Hi')],
            models: [],
        );

        $array = $request->toArray();

        $this->assertSame('openai/gpt-4o', $array['model'] ?? null);
        $this->assertArrayNotHasKey('models', $array);
    }

    public function testImmutabilityOfWithHelpers(): void
    {
        $original = new CompletionRequest(
            model: 'openai/gpt-4o',
            messages: [new UserMessage('Hi')],
        );

        $withFallbacks = $original->withFallbackModels(['anthropic/claude-sonnet-latest']);
        $this->assertNotSame($original, $withFallbacks);
        $this->assertNull($original->models);
        $this->assertSame(['anthropic/claude-sonnet-latest'], $withFallbacks->models);

        $withStream = $withFallbacks->withOptions($withFallbacks->options->withStream(true));
        $this->assertNotSame($withFallbacks, $withStream);
        $this->assertFalse($withFallbacks->options->stream);
        $this->assertTrue($withStream->options->stream);
        $this->assertSame('openai/gpt-4o', $withStream->model);
        $this->assertSame(['anthropic/claude-sonnet-latest'], $withStream->models);

        $withoutFallbacks = $withStream->withoutFallbackModels();
        $this->assertNotSame($withStream, $withoutFallbacks);
        $this->assertNull($withoutFallbacks->models);
        $this->assertTrue($withoutFallbacks->options->stream);
    }

    public function testExtraParametersCannotOverwriteTypedCompletionRequestFields(): void
    {
        $options = (new CompletionOptions())->withExtraParameters([
            'model' => 'hack/model',
            'models' => ['hack/fallback'],
            'messages' => [],
            'custom_key' => 1,
        ]);

        $request = new CompletionRequest(
            model: 'openai/gpt-4o',
            messages: [new UserMessage('Original')],
            options: $options,
            models: ['anthropic/claude-sonnet-latest'],
        );

        $array = $request->toArray();

        $this->assertSame('openai/gpt-4o', $array['model'] ?? null);
        $this->assertSame(['anthropic/claude-sonnet-latest'], $array['models'] ?? null);
        $messages = $array['messages'] ?? null;
        $this->assertIsArray($messages);
        $this->assertCount(1, $messages);
        $this->assertSame(1, $array['custom_key'] ?? null);

        // extraParameters['models'] still passes through when CompletionRequest only specifies string $model and $models === null
        $extraOnlyRequest = new CompletionRequest(
            model: 'openai/gpt-4o',
            messages: [new UserMessage('Original')],
            options: (new CompletionOptions())->withExtraParameters(['models' => ['extra/fallback']]),
        );

        $extraOnlyArray = $extraOnlyRequest->toArray();
        $this->assertSame('openai/gpt-4o', $extraOnlyArray['model'] ?? null);
        $this->assertSame(['extra/fallback'], $extraOnlyArray['models'] ?? null);
    }

    public function testThrowsWhenBothModelAndModelsAreNull(): void
    {
        $this->expectException(ValidationException::class);

        new CompletionRequest(
            model: null,
            messages: [new UserMessage('Hi')],
            models: null,
        );
    }

    public function testThrowsWhenModelIsNullAndModelsIsEmpty(): void
    {
        $this->expectException(ValidationException::class);

        CompletionRequest::fromModels(
            models: [],
            messages: [new UserMessage('Hi')],
        );
    }

    public function testThrowsWhenModelStringIsEmpty(): void
    {
        $this->expectException(ValidationException::class);

        new CompletionRequest(
            model: '',
            messages: [new UserMessage('Hi')],
        );
    }

    public function testThrowsWhenModelStringIsWhitespace(): void
    {
        $this->expectException(ValidationException::class);

        new CompletionRequest(
            model: '   ',
            messages: [new UserMessage('Hi')],
        );
    }

    public function testThrowsWhenModelArrayIsEmpty(): void
    {
        $this->expectException(ValidationException::class);

        new CompletionRequest(
            model: [],
            messages: [new UserMessage('Hi')],
        );
    }

    public function testThrowsWhenModelArrayAndModelsAreBothProvided(): void
    {
        $this->expectException(ValidationException::class);

        new CompletionRequest(
            model: ['a/1'],
            messages: [new UserMessage('Hi')],
            models: ['b/2'],
        );
    }

    public function testThrowsWhenWithFallbackModelsCalledOnLegacyArrayModelRequest(): void
    {
        $request = new CompletionRequest(
            model: ['a/1', 'b/2'],
            messages: [new UserMessage('Hi')],
        );

        $this->expectException(ValidationException::class);
        $request->withFallbackModels(['c/3']);
    }

    public function testThrowsWhenWithoutFallbackModelsLeavesNoModel(): void
    {
        $request = CompletionRequest::fromModels(
            models: ['a/1'],
            messages: [new UserMessage('Hi')],
        );

        $this->expectException(ValidationException::class);
        $request->withoutFallbackModels();
    }

    public function testThrowsWhenModelArrayContainsEmptyOrWhitespaceEntry(): void
    {
        $this->expectException(ValidationException::class);

        new CompletionRequest(
            model: ['a/1', '   '],
            messages: [new UserMessage('Hi')],
        );
    }

    public function testThrowsWhenModelsListContainsEmptyEntry(): void
    {
        $this->expectException(ValidationException::class);

        CompletionRequest::fromModels(
            models: ['a/1', ''],
            messages: [new UserMessage('Hi')],
        );
    }

    public function testThrowsWhenModelArrayContainsNonStringEntry(): void
    {
        /** @var array<string> $invalidList */
        $invalidList = ['a/1', 123];

        $this->expectException(ValidationException::class);

        new CompletionRequest(
            model: $invalidList,
            messages: [new UserMessage('Hi')],
        );
    }

    public function testThrowsWhenModelsListContainsNonStringEntry(): void
    {
        /** @var array<string> $invalidList */
        $invalidList = ['a/1', null];

        $this->expectException(ValidationException::class);

        CompletionRequest::fromModels(
            models: $invalidList,
            messages: [new UserMessage('Hi')],
        );
    }
}
