<?php

declare(strict_types=1);

namespace MichaelFrank\OpenRouter\Tests\Unit;

use MichaelFrank\OpenRouter\Exceptions\ValidationException;
use MichaelFrank\OpenRouter\Requests\Decisions\DecisionAsset;
use MichaelFrank\OpenRouter\Requests\Decisions\DecisionAssetFormat;
use MichaelFrank\OpenRouter\Requests\Decisions\DecisionAssetType;
use MichaelFrank\OpenRouter\Requests\Decisions\DecisionQuestion;
use MichaelFrank\OpenRouter\Requests\Decisions\DecisionsRequest;
use MichaelFrank\OpenRouter\Requests\Decisions\DecisionTrace;
use MichaelFrank\OpenRouter\Requests\Messages\ContentPart\ImageContentPart;
use MichaelFrank\OpenRouter\Requests\Messages\ContentPart\TextContentPart;
use MichaelFrank\OpenRouter\Requests\ProviderPreferences;
use PHPUnit\Framework\TestCase;

/**
 * Class DecisionsRequestTest
 *
 * Tests DecisionsRequest, DecisionAsset, DecisionTrace serialization, immutability, and validations.
 *
 * @package MichaelFrank\OpenRouter\Tests\Unit
 */
final class DecisionsRequestTest extends TestCase
{
    public function testFullRequestSerializationAndImmutability(): void
    {
        $asset = DecisionAsset::image('iVBORw0KGgoAAAANSUhEUgAAAAEAAAAB', DecisionAssetFormat::PNG);
        $trace = new DecisionTrace(
            traceId: 'trace-123',
            traceName: 'invoice-triage',
            spanName: 'decisions-call',
            generationName: 'extract-fields',
            parentSpanId: 'parent-1',
            custom: ['environment' => 'prod'],
        );

        $provider = (new ProviderPreferences(only: ['cloudflare']))
            ->withOptions(['cloudflare' => ['include_quantiles' => true]]);

        $request = new DecisionsRequest(
            model: 'liquid/d1.2',
            questions: [
                'is_valid' => DecisionQuestion::noul('Is the invoice valid?'),
                'total' => DecisionQuestion::extractNumber('Total amount', unit: 'USD', decimals: 2),
            ],
            state: 'Invoice INV-100 on receipt_front',
            assets: ['receipt_front' => $asset],
            referenceDate: new \DateTimeImmutable('2026-09-02'),
            provider: $provider,
            sessionId: 'session-abc',
            trace: $trace,
            user: 'user-42',
            extraParameters: [
                'model' => 'ignored-override',
                'custom_flag' => true,
            ],
        );

        $payload = $request->jsonSerialize();

        $this->assertSame('liquid/d1.2', $payload['model']);
        $this->assertSame('Invoice INV-100 on receipt_front', $payload['state']);
        $this->assertTrue($payload['custom_flag']);
        $this->assertSame('2026-09-02', $payload['reference_date']);
        $this->assertSame('session-abc', $payload['session_id']);
        $this->assertSame('user-42', $payload['user']);
        $this->assertSame([
            'environment' => 'prod',
            'trace_id' => 'trace-123',
            'trace_name' => 'invoice-triage',
            'span_name' => 'decisions-call',
            'generation_name' => 'extract-fields',
            'parent_span_id' => 'parent-1',
        ], $payload['trace']);
        $this->assertSame([
            'receipt_front' => [
                'type' => 'image',
                'format' => 'png',
                'data_base64' => 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAAB',
            ],
        ], $payload['assets']);

        $this->assertIsArray($payload['provider']);
        $this->assertSame(['cloudflare'], $payload['provider']['only']);
        $this->assertSame(['cloudflare' => ['include_quantiles' => true]], $payload['provider']['options']);

        $updated = $request
            ->withAssets(null)
            ->withReferenceDate('2026-10-01')
            ->withProvider(null)
            ->withSessionId('session-xyz')
            ->withTrace(['trace_id' => 'raw-trace'])
            ->withUser('user-99');

        $this->assertNotSame($request, $updated);
        $this->assertSame('session-abc', $request->sessionId);
        $this->assertSame('session-xyz', $updated->sessionId);
        $this->assertSame('2026-10-01', $updated->referenceDate);
        $this->assertSame('user-99', $updated->user);
        $this->assertNull($updated->assets);
        $this->assertNull($updated->provider);
    }

    public function testValueOnlyRequestAllowsOmittedStateWhenAssetsProvided(): void
    {
        $pdf = DecisionAsset::document('JVBERi0xLjQK');
        $request = new DecisionsRequest(
            model: 'scaledown/extract',
            questions: [
                'total' => DecisionQuestion::extractNumber('Total amount'),
            ],
            state: null,
            assets: ['invoice_pdf' => $pdf],
        );

        $payload = $request->toArray();

        $this->assertArrayNotHasKey('state', $payload);
        $this->assertArrayHasKey('assets', $payload);
        $this->assertSame([
            'invoice_pdf' => [
                'type' => 'document',
                'format' => 'pdf',
                'data_base64' => 'JVBERi0xLjQK',
            ],
        ], $payload['assets']);
    }

    public function testMultimodalContentPartsNormalizeInJudgmentState(): void
    {
        $request = new DecisionsRequest(
            model: 'typesafe/jev-1.14',
            questions: [
                'damage' => DecisionQuestion::box('Locate the bumper dent.'),
            ],
            state: [
                new TextContentPart('Vehicle inspection photo:'),
                new ImageContentPart('https://example.com/car.jpg'),
            ],
        );

        $payload = $request->toArray();

        $this->assertSame([
            ['type' => 'text', 'text' => 'Vehicle inspection photo:'],
            ['type' => 'image_url', 'image_url' => ['url' => 'https://example.com/car.jpg']],
        ], $payload['state']);
    }

    public function testRejectsInlineMultimodalPartWhenValueQuestionIsPresent(): void
    {
        $this->expectException(ValidationException::class);

        new DecisionsRequest(
            model: 'liquid/d1.2',
            questions: [
                'amount' => DecisionQuestion::extractNumber('Amount'),
            ],
            state: [
                'Check image:',
                new ImageContentPart('https://example.com/receipt.jpg'),
            ],
        );
    }

    public function testRejectsOmittedStateForJudgmentQuestions(): void
    {
        $this->expectException(ValidationException::class);

        new DecisionsRequest(
            model: 'typesafe/jev-1.14',
            questions: [
                'ok' => DecisionQuestion::noul('Is it valid?'),
            ],
            state: null,
            assets: ['img' => DecisionAsset::image('AAAA')],
        );
    }

    public function testRejectsInvalidModelQuestionsAndAssets(): void
    {
        try {
            new DecisionsRequest('', ['ok' => DecisionQuestion::noul()], state: 'text');
            $this->fail('Expected ValidationException for empty model.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('model identifier cannot be empty', strtolower($e->getMessage()));
        }

        try {
            new DecisionsRequest('liquid/d1.2', [], state: 'text');
            $this->fail('Expected ValidationException for empty questions.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('questions', $e->getMessage());
        }

        try {
            new DecisionsRequest('liquid/d1.2', ['' => DecisionQuestion::noul()], state: 'text');
            $this->fail('Expected ValidationException for empty question key.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('question keys must be non-empty', $e->getMessage());
        }

        try {
            /** @psalm-suppress InvalidArgument */
            // @phpstan-ignore-next-line Intentional invalid runtime value test
            new DecisionsRequest('liquid/d1.2', ['q' => 'not-a-question'], state: 'text');
            $this->fail('Expected ValidationException for invalid question instance.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString(DecisionQuestion::class, $e->getMessage());
        }

        try {
            new DecisionsRequest('liquid/d1.2', ['q' => DecisionQuestion::noul()], state: 'text', assets: ['' => DecisionAsset::image('AAAA')]);
            $this->fail('Expected ValidationException for empty asset key.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('asset keys must be non-empty', $e->getMessage());
        }

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage(DecisionAsset::class);
        /** @psalm-suppress InvalidArgument */
        // @phpstan-ignore-next-line Intentional invalid runtime value test
        new DecisionsRequest('liquid/d1.2', ['q' => DecisionQuestion::noul()], state: 'text', assets: ['a' => 'invalid']);
    }

    public function testAssetValidationsRejectDataUriWhitespaceAndEmptyPayloads(): void
    {
        try {
            new DecisionAsset(DecisionAssetFormat::PNG, '');
            $this->fail('Expected ValidationException for empty base64.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('cannot be empty', $e->getMessage());
        }

        try {
            new DecisionAsset(DecisionAssetFormat::PNG, 'data:image/png;base64,AAAA');
            $this->fail('Expected ValidationException for data URI prefix.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('data URI prefix', $e->getMessage());
        }

        try {
            new DecisionAsset(DecisionAssetFormat::PNG, "AAAA\nBBBB");
            $this->fail('Expected ValidationException for whitespace in base64.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('whitespace', $e->getMessage());
        }

        try {
            new DecisionAsset(DecisionAssetFormat::PNG, 'not-valid-base64!');
            $this->fail('Expected ValidationException for non-standard base64.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('standard padded base64', $e->getMessage());
        }

        try {
            new DecisionAsset(DecisionAssetFormat::PNG, 'AAA');
            $this->fail('Expected ValidationException for unpadded base64.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('standard padded base64', $e->getMessage());
        }

        try {
            DecisionAssetFormat::fromString('');
            $this->fail('Expected ValidationException for empty format.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('format cannot be empty', $e->getMessage());
        }

        $this->expectException(ValidationException::class);
        DecisionAssetType::fromString('');
    }

    public function testReferenceDateAndTrackingIdentifiersValidation(): void
    {
        try {
            new DecisionsRequest('liquid/d1.2', ['q' => DecisionQuestion::noul()], state: 'x', referenceDate: '2026/09/02');
            $this->fail('Expected ValidationException for invalid referenceDate format.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('YYYY-MM-DD', $e->getMessage());
        }

        try {
            new DecisionsRequest('liquid/d1.2', ['q' => DecisionQuestion::noul()], state: 'x', referenceDate: '2026-02-30');
            $this->fail('Expected ValidationException for invalid calendar date.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('valid calendar date', $e->getMessage());
        }

        try {
            new DecisionsRequest('liquid/d1.2', ['q' => DecisionQuestion::noul()], state: 'x', sessionId: '  ');
            $this->fail('Expected ValidationException for blank sessionId.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('sessionId', $e->getMessage());
        }

        $this->expectException(ValidationException::class);
        new DecisionsRequest('liquid/d1.2', ['q' => DecisionQuestion::noul()], state: 'x', user: str_repeat('a', 257));
    }
}
