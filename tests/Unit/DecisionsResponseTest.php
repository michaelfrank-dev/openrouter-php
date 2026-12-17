<?php

declare(strict_types=1);

namespace MichaelFrank\OpenRouter\Tests\Unit;

use MichaelFrank\OpenRouter\Enums\DecisionAnswerType;
use MichaelFrank\OpenRouter\Exceptions\ApiResponseException;
use MichaelFrank\OpenRouter\Metadata\RateLimit;
use MichaelFrank\OpenRouter\Metadata\ResponseMetadata;
use MichaelFrank\OpenRouter\Responses\Decisions\DecisionAnswer;
use MichaelFrank\OpenRouter\Responses\Decisions\DecisionTextSpan;
use MichaelFrank\OpenRouter\Responses\Decisions\DecisionsResponse;
use PHPUnit\Framework\TestCase;

/**
 * Class DecisionsResponseTest
 *
 * Tests DecisionsResponse, DecisionAnswer, sub-DTO parsing, Unknown fallback, and fail-closed accessors.
 *
 * @package MichaelFrank\OpenRouter\Tests\Unit
 */
final class DecisionsResponseTest extends TestCase
{
    public function testParsesJudgmentFixture(): void
    {
        $json = file_get_contents(__DIR__ . '/../Fixtures/decisions_judgment_full.json');
        $this->assertIsString($json);
        $payload = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        $this->assertIsArray($payload);

        $metadata = new ResponseMetadata(
            requestId: 'req-dec-1',
            rateLimit: new RateLimit(limit: 100, remaining: 99, resetAt: new \DateTimeImmutable('+10 seconds')),
        );

        /** @var array<string, mixed> $payload */
        $response = DecisionsResponse::fromArray($payload, $metadata);

        $this->assertSame('gen-dec-1791209504-cXRBLHSCBmsjQX93jkWe', $response->id);
        $this->assertSame('typesafe/jev-1.14', $response->model);
        $this->assertSame('TypeSafe', $response->provider);
        $this->assertSame($metadata, $response->metadata);

        $noul = $response->requireAnswer('is_churn_risk', DecisionAnswerType::Noul);
        $this->assertTrue($noul->isAnswered());
        $this->assertFalse($noul->isRefusal());
        $this->assertTrue($noul->isType(DecisionAnswerType::Noul));
        $this->assertSame(0.0412, $noul->noul);
        $this->assertSame(0.9588, $noul->confidence);
        $this->assertIsArray($noul->evidence);
        $this->assertCount(1, $noul->evidence);
        $this->assertArrayHasKey(0, $noul->evidence);
        $this->assertSame(0, $noul->evidence[0]->start);
        $this->assertSame(42, $noul->evidence[0]->end);
        $this->assertSame(0.91, $noul->evidence[0]->score);
        $this->assertCount(1, $noul->evidence[0]->sources);
        $this->assertSame(['messages', 0, 'content'], $noul->evidence[0]->sources[0]->path);
        $this->assertSame(0, $noul->evidence[0]->sources[0]->message);
        $this->assertSame(0, $noul->evidence[0]->sources[0]->block);
        $this->assertIsArray($noul->evidence[0]->nativeSources);
        $this->assertCount(1, $noul->evidence[0]->nativeSources);
        $this->assertNull($noul->evidence[0]->nativeSources[0]->block);
        $this->assertSame(['content'], $noul->evidence[0]->nativeSources[0]->path);

        $choice = $response->requireAnswer('department', DecisionAnswerType::Choice);
        $this->assertSame('billing', $choice->choice);
        $this->assertSame(['billing' => 0.9821, 'technical_support' => 0.0142, 'sales' => 0.0037], $choice->probabilities);

        $score = $response->requireAnswer('urgency', DecisionAnswerType::Score);
        $this->assertSame(1.84, $score->score);
        $this->assertSame([
            '0' => 'Low priority: general inquiry or cosmetic issue',
            '1' => 'Medium priority: normal workflow blocked but workaround exists',
            '2' => 'High priority: critical revenue or account access blocked',
        ], $score->legend);
        $this->assertSame([
            '0' => 0.01,
            '1' => 0.14,
            '2' => 0.85,
        ], $score->probabilities);

        $box = $response->requireAnswer('damage_area', DecisionAnswerType::Box);
        $this->assertNotNull($box->box);
        $this->assertSame(0.42, $box->box->top);
        $this->assertSame(0.68, $box->box->bottom);
        $this->assertSame(0.15, $box->box->left);
        $this->assertSame(0.48, $box->box->right);

        $this->assertNotNull($response->usage);
        $this->assertSame(128, $response->usage->inputTokens);
        $this->assertSame(0, $response->usage->outputTokens);
        $this->assertSame(0.0000384, $response->usage->cost);
        $this->assertFalse($response->usage->isByok);
        $this->assertSame(32, $response->usage->inputTokensDetails?->cachedTokens);
        $this->assertSame(0.0000384, $response->usage->costDetails?->upstreamInferenceCost);
    }

    public function testParsesMixedExtractionFixture(): void
    {
        $json = file_get_contents(__DIR__ . '/../Fixtures/decisions_extraction_mixed.json');
        $this->assertIsString($json);
        $payload = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        $this->assertIsArray($payload);

        /** @var array<string, mixed> $payload */
        $response = DecisionsResponse::fromArray($payload);

        $this->assertFalse($response->truncated);
        $this->assertStringStartsWith('Invoice INV-2291', (string) $response->stateText);

        $inv = $response->requireAnswer('invoice_number', DecisionAnswerType::ExtractText);
        $this->assertSame('INV-2291', $inv->value);
        $this->assertSame('INV-2291', $inv->guess);
        $this->assertNotNull($inv->span);
        $this->assertSame(8, $inv->span->start);
        $this->assertSame(16, $inv->span->end);
        $this->assertSame(0.001, $inv->pNull);
        $this->assertSame('state', $inv->source);
        $this->assertSame(0.998, $inv->spellConfidence);

        $total = $response->requireAnswer('total', DecisionAnswerType::ExtractNumber);
        $this->assertSame(1080, $total->value);
        $this->assertSame('USD', $total->unit);

        $contacts = $response->requireAnswer('contacts', DecisionAnswerType::MultiExtractText);
        $this->assertSame(['Dana Ruiz', 'Priya Shah', 'Acme Corp'], $contacts->value);
        $this->assertIsArray($contacts->spans);
        $this->assertCount(3, $contacts->spans);
        $this->assertSame(45, $contacts->spans[0]?->start);
        $this->assertNull($contacts->spans[1]);
        $this->assertSame(68, $contacts->spans[2]?->start);
        $this->assertSame([0.97, 0.96, 0.92], $contacts->confidences);

        $estimate = $response->requireAnswer('days_to_pay', DecisionAnswerType::ExtractEstimate);
        $this->assertSame(31.2, $estimate->mean);
        $this->assertSame(30.0, $estimate->median);
        $this->assertSame(15.0, $estimate->p10);
        $this->assertSame(45.0, $estimate->p90);
        $this->assertSame(0.02, $estimate->pBelow);
        $this->assertSame(0.05, $estimate->pAbove);
        $this->assertSame(['0.25' => 24.0, '0.75' => 36.0], $estimate->quantiles);

        $forecast = $response->requireAnswer('monthly_revenue', DecisionAnswerType::ExtractForecast);
        $this->assertSame([1000, 1200], $forecast->value);
        $steps = $forecast->steps;
        $this->assertIsArray($steps);
        $this->assertCount(2, $steps);
        $this->assertArrayHasKey(0, $steps);
        $this->assertSame(1000, $steps[0]->value);
        $this->assertSame(1010, $steps[0]->mean);
        $this->assertSame(0.01, $steps[0]->pBelow);
        $this->assertSame(['0.5' => 1000], $steps[0]->quantiles);

        $annotations = $response->annotations;
        $this->assertIsArray($annotations);
        $this->assertCount(1, $annotations);
        $this->assertArrayHasKey(0, $annotations);
        $this->assertSame('url_citation', $annotations[0]->type);
        $this->assertSame('https://example.com/invoice-policy', $annotations[0]->url);
        $this->assertSame('Invoice Policy', $annotations[0]->title);

        $this->assertNotNull($response->usage);
        $this->assertSame(110, $response->usage->stateTokens);
        $this->assertSame(64, $response->usage->imageTokens);
        $this->assertSame(46, $response->usage->schemaTokens);
        $this->assertSame(2, $response->usage->passes);
    }

    public function testRefusalUnknownAndFailClosedRequireAnswerBehavior(): void
    {
        $json = file_get_contents(__DIR__ . '/../Fixtures/decisions_refusal_and_unknown.json');
        $this->assertIsString($json);
        $payload = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        $this->assertIsArray($payload);

        $metadata = new ResponseMetadata(requestId: 'req-refusal');
        /** @var array<string, mixed> $payload */
        $response = DecisionsResponse::fromArray($payload, $metadata);

        $flagged = $response->getAnswer('flagged_question');
        $this->assertNotNull($flagged);
        $this->assertTrue($flagged->isRefusal());
        $this->assertFalse($flagged->isAnswered());

        $future = $response->getAnswer('future_question');
        $this->assertNotNull($future);
        $this->assertSame(DecisionAnswerType::Unknown, $future->type);
        $this->assertSame('quantum_verdict', $future->rawType);
        $this->assertFalse($future->isAnswered());
        $this->assertSame(0.77, $future->raw['score']);

        $this->assertNull($response->getAnswer('missing_question'));

        try {
            $response->requireAnswer('missing_question');
            $this->fail('Expected ApiResponseException for missing answer.');
        } catch (ApiResponseException $e) {
            $this->assertSame($metadata, $e->getMetadata());
        }

        try {
            $response->requireAnswer('flagged_question');
            $this->fail('Expected ApiResponseException for refused answer.');
        } catch (ApiResponseException $e) {
            $this->assertStringContainsString('refused', $e->getMessage());
        }

        try {
            $response->requireAnswer('future_question');
            $this->fail('Expected ApiResponseException for unknown answer type.');
        } catch (ApiResponseException $e) {
            $this->assertStringContainsString('quantum_verdict', $e->getMessage());
        }

        $this->expectException(ApiResponseException::class);
        $response->requireAnswer('safe_question', DecisionAnswerType::Choice);
    }

    public function testTextSpanFromArrayHandlesInvalidInput(): void
    {
        $this->assertNull(DecisionTextSpan::fromArray(['invalid']));
        $span = DecisionTextSpan::fromArray(['start' => 3, 'end' => 9]);
        $this->assertNotNull($span);
        $this->assertSame(3, $span->start);
        $this->assertSame(9, $span->end);
    }

    public function testDateQuantilesStructuredLegendAndEmptyEvidenceParsing(): void
    {
        $answer = DecisionAnswer::fromArray([
            'type' => 'extract_estimate',
            'value' => '2026-06-15',
            'quantiles' => ['2026-03-01', '2026-06-15', '2026-09-01'],
        ]);

        $this->assertSame(['2026-03-01', '2026-06-15', '2026-09-01'], $answer->quantiles);

        $forecast = DecisionAnswer::fromArray([
            'type' => 'extract_forecast',
            'value' => ['2026-04-01'],
            'steps' => [
                [
                    'value' => '2026-04-01',
                    'quantiles' => ['2026-03-15', '2026-04-01', '2026-04-15'],
                ],
            ],
        ]);
        $this->assertIsArray($forecast->steps);
        $this->assertSame(['2026-03-15', '2026-04-01', '2026-04-15'], $forecast->steps[0]->quantiles);

        $score = DecisionAnswer::fromArray([
            'type' => 'score',
            'score' => 0.75,
            'legend' => [
                '0' => ['label' => 'Low'],
                '1' => 'High',
            ],
            'evidence' => [],
        ]);
        $this->assertSame(['0' => ['label' => 'Low'], '1' => 'High'], $score->legend);
        $this->assertSame([], $score->evidence);
    }
}
