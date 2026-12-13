<?php

declare(strict_types=1);

namespace MichaelFrank\OpenRouter\Tests\Unit;

use MichaelFrank\OpenRouter\Exceptions\ValidationException;
use MichaelFrank\OpenRouter\Requests\Messages\UserMessage;
use MichaelFrank\OpenRouter\Requests\ProviderPreferences;
use MichaelFrank\OpenRouter\Requests\ProviderRouting\ProviderSort;
use MichaelFrank\OpenRouter\Requests\Reasoning\ReasoningConfig;
use MichaelFrank\OpenRouter\Requests\Reasoning\ReasoningEffort;
use MichaelFrank\OpenRouter\Requests\Responses\ResponsesRequest;
use MichaelFrank\OpenRouter\Requests\ServiceTier;
use MichaelFrank\OpenRouter\Requests\Tools\OpenRouterWebSearchTool;
use MichaelFrank\OpenRouter\Requests\Tools\ToolDefinition;
use PHPUnit\Framework\TestCase;

/**
 * Class ResponsesRequestTest
 *
 * Tests serialization, immutability, fallback routing, precedence, and validation rules for ResponsesRequest.
 *
 * @package MichaelFrank\OpenRouter\Tests\Unit
 */
final class ResponsesRequestTest extends TestCase
{
    public function testSerializesSingleModelAndStringInput(): void
    {
        $request = new ResponsesRequest(
            model: 'openai/gpt-4o-mini',
            input: 'Explain PHP 8.4 in one sentence.',
        );

        $array = $request->toArray();

        $this->assertSame([
            'model' => 'openai/gpt-4o-mini',
            'input' => 'Explain PHP 8.4 in one sentence.',
        ], $array);
        $this->assertSame($array, $request->jsonSerialize());
    }

    public function testFromModelsFactorySerializesModelsKeyWithoutModelKey(): void
    {
        $request = ResponsesRequest::fromModels(
            models: ['~anthropic/claude-sonnet-latest', 'openai/gpt-4o-mini'],
            input: 'Compare routing strategies.',
        );

        $this->assertNull($request->model);
        $this->assertSame(['~anthropic/claude-sonnet-latest', 'openai/gpt-4o-mini'], $request->models);

        $array = $request->toArray();

        $this->assertArrayNotHasKey('model', $array);
        $this->assertSame(['~anthropic/claude-sonnet-latest', 'openai/gpt-4o-mini'], $array['models'] ?? null);
        $this->assertSame('Compare routing strategies.', $array['input'] ?? null);
    }

    public function testSerializesPrimaryModelWithFallbackModels(): void
    {
        $viaConstructor = new ResponsesRequest(
            model: '~openai/gpt-sol-latest',
            input: 'Hi',
            models: ['~anthropic/claude-sonnet-latest', 'gryphe/mythomax-l2-13b'],
        );

        $viaHelper = (new ResponsesRequest(
            model: '~openai/gpt-sol-latest',
            input: 'Hi',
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

    public function testNormalizesNonSequentialModelsArrayKeysToList(): void
    {
        $request = ResponsesRequest::fromModels(
            models: [2 => 'a/1', 7 => 'b/2'],
            input: 'Hi',
        );

        $this->assertSame(['a/1', 'b/2'], $request->models);
        $this->assertSame(['a/1', 'b/2'], $request->toArray()['models'] ?? null);

        $json = json_encode($request, JSON_THROW_ON_ERROR);
        $this->assertStringContainsString('"models":["a\/1","b\/2"]', $json);
    }

    public function testEmptyFallbackModelsWithPrimaryModelOmitsModelsKey(): void
    {
        $request = new ResponsesRequest(
            model: 'openai/gpt-4o',
            input: 'Hi',
            models: [],
        );

        $array = $request->toArray();

        $this->assertSame('openai/gpt-4o', $array['model'] ?? null);
        $this->assertArrayNotHasKey('models', $array);
    }

    public function testImmutabilityOfWithHelpers(): void
    {
        $original = new ResponsesRequest(
            model: 'openai/gpt-4o',
            input: 'Hello',
            instructions: 'Be concise.',
            temperature: 0.4,
            serviceTier: ServiceTier::PRIORITY,
        );

        $withFallbacks = $original->withFallbackModels(['anthropic/claude-sonnet-latest']);
        $this->assertNotSame($original, $withFallbacks);
        $this->assertNull($original->models);
        $this->assertSame(['anthropic/claude-sonnet-latest'], $withFallbacks->models);
        $this->assertSame('Be concise.', $withFallbacks->instructions);

        $withStream = $withFallbacks->withStream(true);
        $this->assertNotSame($withFallbacks, $withStream);
        $this->assertFalse($withFallbacks->stream);
        $this->assertTrue($withStream->stream);
        $this->assertTrue($withStream->toArray()['stream'] ?? false);
        $this->assertSame(['anthropic/claude-sonnet-latest'], $withStream->models);

        $withoutFallbacks = $withStream->withoutFallbackModels();
        $this->assertNotSame($withStream, $withoutFallbacks);
        $this->assertNull($withoutFallbacks->models);
        $this->assertTrue($withoutFallbacks->stream);
        $this->assertSame(0.4, $withoutFallbacks->temperature);
        $this->assertSame(ServiceTier::PRIORITY, $withoutFallbacks->serviceTier?->value);
    }

    public function testExtraParametersHaveLowerPrecedenceThanTypedFields(): void
    {
        $request = new ResponsesRequest(
            model: 'openai/gpt-4o',
            input: 'Real input',
            models: ['anthropic/claude-sonnet-latest'],
            stream: false,
            temperature: 0.2,
            extraParameters: [
                'model' => 'hack/model',
                'models' => ['hack/fallback'],
                'input' => 'Hack input',
                'stream' => true,
                'temperature' => 1.9,
                'metadata' => ['trace_id' => 'abc-123'],
            ],
        );

        $array = $request->toArray();

        $this->assertSame('openai/gpt-4o', $array['model'] ?? null);
        $this->assertSame(['anthropic/claude-sonnet-latest'], $array['models'] ?? null);
        $this->assertSame('Real input', $array['input'] ?? null);
        $this->assertArrayNotHasKey('stream', $array);
        $this->assertSame(0.2, $array['temperature'] ?? null);
        $this->assertSame(['trace_id' => 'abc-123'], $array['metadata'] ?? null);

        $fromModels = ResponsesRequest::fromModels(
            models: ['anthropic/claude-sonnet-latest'],
            input: 'Real input',
            extraParameters: ['model' => 'hack/model'],
        );
        $this->assertArrayNotHasKey('model', $fromModels->toArray());
    }

    public function testSerializesFullOptionsAndOmitsEmptyArraysAndNulls(): void
    {
        $request = new ResponsesRequest(
            model: 'openai/gpt-4o',
            input: [
                new UserMessage('Check weather in Recife'),
                ['role' => 'user', 'content' => 'And summarize'],
            ],
            instructions: 'You are a helpful assistant.',
            stream: true,
            maxOutputTokens: 512,
            temperature: 0.7,
            topP: 0.95,
            tools: [
                new OpenRouterWebSearchTool(maxResults: 3),
                new ToolDefinition(name: 'get_weather', description: 'Gets weather', parameters: ['type' => 'object'], strict: true),
            ],
            toolChoice: 'auto',
            reasoning: ReasoningConfig::withEffort(ReasoningEffort::HIGH),
            text: ['format' => ['type' => 'json_object']],
            provider: new ProviderPreferences(sort: new ProviderSort(ProviderSort::LATENCY)),
            plugins: [],
            serviceTier: new ServiceTier(ServiceTier::FLEX),
            user: 'user-42',
        );

        $array = $request->toArray();

        $this->assertSame('openai/gpt-4o', $array['model']);
        $this->assertSame([
            ['role' => 'user', 'content' => 'Check weather in Recife'],
            ['role' => 'user', 'content' => 'And summarize'],
        ], $array['input']);
        $this->assertSame('You are a helpful assistant.', $array['instructions']);
        $this->assertTrue($array['stream']);
        $this->assertSame(512, $array['max_output_tokens']);
        $this->assertSame(0.7, $array['temperature']);
        $this->assertSame(0.95, $array['top_p']);
        $this->assertSame('auto', $array['tool_choice']);
        $this->assertSame(['effort' => 'high'], $array['reasoning']);
        $this->assertSame(['format' => ['type' => 'json_object']], $array['text']);
        $this->assertSame(['sort' => 'latency', 'data_collection' => 'allow'], $array['provider']);
        $this->assertArrayNotHasKey('plugins', $array);
        $this->assertSame('flex', $array['service_tier']);
        $this->assertSame('user-42', $array['user']);

        $tools = $array['tools'] ?? null;
        $this->assertIsArray($tools);
        $this->assertCount(2, $tools);

        $tool0 = $tools[0] ?? null;
        $this->assertIsArray($tool0);
        $this->assertSame('openrouter:web_search', $tool0['type'] ?? null);

        $tool1 = $tools[1] ?? null;
        $this->assertIsArray($tool1);
        $this->assertSame('function', $tool1['type'] ?? null);

        $tool1Function = $tool1['function'] ?? null;
        $this->assertIsArray($tool1Function);
        $this->assertSame('get_weather', $tool1Function['name'] ?? null);
    }

    public function testThrowsWhenBothModelAndModelsAreNull(): void
    {
        $this->expectException(ValidationException::class);

        new ResponsesRequest(model: null, input: 'Hi', models: null);
    }

    public function testThrowsWhenModelIsNullAndModelsIsEmpty(): void
    {
        $this->expectException(ValidationException::class);

        ResponsesRequest::fromModels(models: [], input: 'Hi');
    }

    public function testThrowsWhenModelStringIsEmpty(): void
    {
        $this->expectException(ValidationException::class);

        new ResponsesRequest(model: '', input: 'Hi');
    }

    public function testThrowsWhenModelStringIsWhitespace(): void
    {
        $this->expectException(ValidationException::class);

        new ResponsesRequest(model: '   ', input: 'Hi');
    }

    public function testThrowsWhenModelsListContainsEmptyOrWhitespaceEntry(): void
    {
        $this->expectException(ValidationException::class);

        ResponsesRequest::fromModels(models: ['openai/gpt-4o', '   '], input: 'Hi');
    }

    public function testThrowsWhenModelsListContainsNonStringEntry(): void
    {
        /** @var array<string> $invalid */
        $invalid = ['openai/gpt-4o', 42];

        $this->expectException(ValidationException::class);

        ResponsesRequest::fromModels(models: $invalid, input: 'Hi');
    }

    public function testThrowsWhenStringInputIsEmptyOrWhitespace(): void
    {
        $this->expectException(ValidationException::class);

        new ResponsesRequest(model: 'openai/gpt-4o', input: '   ');
    }

    public function testThrowsWhenArrayInputIsEmpty(): void
    {
        $this->expectException(ValidationException::class);

        new ResponsesRequest(model: 'openai/gpt-4o', input: []);
    }

    public function testThrowsWhenMaxOutputTokensIsLessThanOne(): void
    {
        $this->expectException(ValidationException::class);

        new ResponsesRequest(model: 'openai/gpt-4o', input: 'Hi', maxOutputTokens: 0);
    }

    public function testThrowsWhenWithoutFallbackModelsLeavesNoModel(): void
    {
        $request = ResponsesRequest::fromModels(models: ['openai/gpt-4o'], input: 'Hi');

        $this->expectException(ValidationException::class);
        $request->withoutFallbackModels();
    }

    public function testThrowsWhenStringServiceTierIsEmpty(): void
    {
        $this->expectException(ValidationException::class);

        new ResponsesRequest(model: 'openai/gpt-4o', input: 'Hi', serviceTier: '  ');
    }
}
