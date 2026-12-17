<?php

declare(strict_types=1);

namespace MichaelFrank\OpenRouter\Tests\Unit;

use MichaelFrank\OpenRouter\Exceptions\ValidationException;
use MichaelFrank\OpenRouter\Requests\Decisions\DecisionQuestion;
use MichaelFrank\OpenRouter\Requests\Decisions\DecisionQuestionType;
use MichaelFrank\OpenRouter\Requests\Decisions\EstimateScale;
use MichaelFrank\OpenRouter\Requests\Decisions\ForecastInterval;
use PHPUnit\Framework\TestCase;

/**
 * Class DecisionQuestionTest
 *
 * Tests DecisionQuestion factories, wrapper types, serialization, and client-side validations.
 *
 * @package MichaelFrank\OpenRouter\Tests\Unit
 */
final class DecisionQuestionTest extends TestCase
{
    public function testJudgmentQuestionsSerializeExpectedPayloads(): void
    {
        $noul = DecisionQuestion::noul('Is this spam?');
        $this->assertTrue($noul->isJudgment());
        $this->assertFalse($noul->isValueQuestion());
        $this->assertSame([
            'type' => 'noul',
            'instructions' => 'Is this spam?',
        ], $noul->toArray());

        $predicate = DecisionQuestion::predicate(
            instructions: 'Meets quality?',
            trueCriteria: 'Cites primary sources.',
            falseCriteria: 'Contains speculation.',
        );
        $this->assertSame([
            'type' => 'predicate',
            'instructions' => 'Meets quality?',
            'criteria' => [
                'true' => 'Cites primary sources.',
                'false' => 'Contains speculation.',
            ],
        ], $predicate->jsonSerialize());

        $choice = DecisionQuestion::choice(
            criteria: [
                'billing' => 'Payment or invoice issues.',
                'support' => 'General technical help.',
            ],
            instructions: 'Route ticket.',
        );
        $this->assertSame([
            'type' => 'choice',
            'instructions' => 'Route ticket.',
            'criteria' => [
                'billing' => 'Payment or invoice issues.',
                'support' => 'General technical help.',
            ],
        ], $choice->toArray());

        $score = DecisionQuestion::score(
            criteria: [
                10 => 'Low risk',
                20 => 'High risk',
            ],
            instructions: 'Assess risk.',
        );
        $this->assertSame([
            'type' => 'score',
            'instructions' => 'Assess risk.',
            'criteria' => ['Low risk', 'High risk'],
        ], $score->toArray());

        $box = DecisionQuestion::box('Locate the front bumper dent.');
        $this->assertSame([
            'type' => 'box',
            'instructions' => 'Locate the front bumper dent.',
        ], $box->toArray());
    }

    public function testValueQuestionsSerializeExpectedCriteriaAndOmitNulls(): void
    {
        $text = DecisionQuestion::extractText('Invoice number', unit: null, nullThreshold: 0.25);
        $this->assertFalse($text->isJudgment());
        $this->assertTrue($text->isValueQuestion());
        $this->assertSame([
            'type' => 'extract_text',
            'instructions' => 'Invoice number',
            'criteria' => ['null_threshold' => 0.25],
        ], $text->toArray());

        $number = DecisionQuestion::extractNumber(
            instructions: 'Total amount',
            unit: 'USD',
            integer: false,
            decimals: 2,
            nullThreshold: 0.5,
        );
        $this->assertSame([
            'type' => 'extract_number',
            'instructions' => 'Total amount',
            'criteria' => [
                'unit' => 'USD',
                'integer' => false,
                'decimals' => 2,
                'null_threshold' => 0.5,
            ],
        ], $number->toArray());

        $this->assertSame(['type' => 'extract_date'], DecisionQuestion::extractDate()->toArray());
        $this->assertSame(['type' => 'extract_time'], DecisionQuestion::extractTime()->toArray());
        $this->assertSame(['type' => 'extract_datetime'], DecisionQuestion::extractDatetime()->toArray());

        $duration = DecisionQuestion::extractDuration('Turnaround', unit: 'day', integer: true, decimals: 0);
        $this->assertSame([
            'type' => 'extract_duration',
            'instructions' => 'Turnaround',
            'criteria' => ['unit' => 'day', 'integer' => true, 'decimals' => 0],
        ], $duration->toArray());

        $estimate = DecisionQuestion::extractEstimate(
            min: 0,
            max: 120,
            instructions: 'Delivery days',
            step: 5,
            scale: EstimateScale::LINEAR,
            unit: 'day',
            nullThreshold: 0.1,
        );
        $this->assertSame([
            'type' => 'extract_estimate',
            'instructions' => 'Delivery days',
            'criteria' => [
                'min' => 0,
                'max' => 120,
                'step' => 5,
                'scale' => 'linear',
                'unit' => 'day',
                'null_threshold' => 0.1,
            ],
        ], $estimate->toArray());

        $dateEstimate = DecisionQuestion::extractEstimate(
            min: '2026-01-01',
            max: '2026-12-31',
            instructions: 'Expected close date',
            step: 'month',
        );
        $this->assertSame([
            'type' => 'extract_estimate',
            'instructions' => 'Expected close date',
            'criteria' => [
                'min' => '2026-01-01',
                'max' => '2026-12-31',
                'step' => 'month',
            ],
        ], $dateEstimate->toArray());

        $forecast = DecisionQuestion::extractForecast(
            min: 100,
            max: 5000,
            horizon: 6,
            interval: ForecastInterval::MONTH,
            instructions: 'Monthly revenue',
            step: 50,
            scale: new EstimateScale(EstimateScale::LOG),
            unit: 'USD',
        );
        $this->assertSame([
            'type' => 'extract_forecast',
            'instructions' => 'Monthly revenue',
            'criteria' => [
                'min' => 100,
                'max' => 5000,
                'horizon' => 6,
                'interval' => 'month',
                'step' => 50,
                'scale' => 'log',
                'unit' => 'USD',
            ],
        ], $forecast->toArray());

        $this->assertSame(
            ['type' => 'multi_extract_text', 'criteria' => ['unit' => 'name']],
            DecisionQuestion::multiExtractText(unit: 'name')->toArray(),
        );
        $this->assertSame(
            ['type' => 'multi_extract_number', 'criteria' => ['integer' => true]],
            DecisionQuestion::multiExtractNumber(integer: true)->toArray(),
        );
        $this->assertSame(
            ['type' => 'multi_extract_date'],
            DecisionQuestion::multiExtractDate()->toArray(),
        );
    }

    public function testUnknownCustomQuestionTypePassesThroughForForwardCompatibility(): void
    {
        $custom = new DecisionQuestion(
            type: new DecisionQuestionType('custom_future_metric'),
            instructions: 'Evaluate custom metric',
            criteria: ['alpha' => 1],
        );

        $this->assertFalse($custom->isJudgment());
        $this->assertFalse($custom->isValueQuestion());
        $this->assertSame([
            'type' => 'custom_future_metric',
            'instructions' => 'Evaluate custom metric',
            'criteria' => ['alpha' => 1],
        ], $custom->toArray());
    }

    public function testEmptyQuestionTypeThrowsValidationException(): void
    {
        $this->expectException(ValidationException::class);
        new DecisionQuestionType('   ');
    }

    public function testBoxWithoutInstructionsThrowsValidationException(): void
    {
        $this->expectException(ValidationException::class);
        new DecisionQuestion(DecisionQuestionType::BOX, instructions: '   ');
    }

    public function testChoiceWithEmptyCriteriaThrowsValidationException(): void
    {
        $this->expectException(ValidationException::class);
        DecisionQuestion::choice([]);
    }

    public function testChoiceWithEmptyKeyOrDescriptionThrowsValidationException(): void
    {
        try {
            DecisionQuestion::choice([' ' => 'Valid']);
            $this->fail('Expected ValidationException for empty key.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('keys must be non-empty strings', $e->getMessage());
        }

        $this->expectException(ValidationException::class);
        DecisionQuestion::choice(['valid' => '   ']);
    }

    public function testScoreWithEmptyCriteriaOrBlankEntryThrowsValidationException(): void
    {
        try {
            DecisionQuestion::score([]);
            $this->fail('Expected ValidationException for empty score criteria.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('cannot be empty', $e->getMessage());
        }

        $this->expectException(ValidationException::class);
        DecisionQuestion::score(['Low', ' ']);
    }

    public function testForecastWithInvalidHorizonThrowsValidationException(): void
    {
        $this->expectException(ValidationException::class);
        DecisionQuestion::extractForecast(0, 100, 0, ForecastInterval::DAY);
    }

    public function testNegativeDecimalsOrOutOfRangeNullThresholdThrowsValidationException(): void
    {
        try {
            DecisionQuestion::extractNumber(decimals: -1);
            $this->fail('Expected ValidationException for negative decimals.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('cannot be negative', $e->getMessage());
        }

        $this->expectException(ValidationException::class);
        DecisionQuestion::extractText(nullThreshold: 1.2);
    }

    public function testWrapperEmptyValuesThrowValidationException(): void
    {
        try {
            ForecastInterval::fromString('');
            $this->fail('Expected ValidationException for empty ForecastInterval.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('Forecast interval cannot be empty', $e->getMessage());
        }

        $this->expectException(ValidationException::class);
        EstimateScale::fromString('  ');
    }

    public function testStructuredJudgmentGuidanceAndStepValidation(): void
    {
        $structuredNoul = DecisionQuestion::noul(
            instructions: ['rule' => 'Must include signature'],
            trueCriteria: ['condition' => 'Signed'],
            falseCriteria: ['condition' => 'Unsigned'],
        );
        $this->assertSame([
            'type' => 'noul',
            'instructions' => ['rule' => 'Must include signature'],
            'criteria' => [
                'true' => ['condition' => 'Signed'],
                'false' => ['condition' => 'Unsigned'],
            ],
        ], $structuredNoul->toArray());

        $structuredChoice = DecisionQuestion::choice(
            criteria: [
                'approved' => ['summary' => 'Meets SLA'],
                'rejected' => null,
            ],
            instructions: ['context' => 'Evaluate SLA'],
        );
        $this->assertSame([
            'type' => 'choice',
            'instructions' => ['context' => 'Evaluate SLA'],
            'criteria' => [
                'approved' => ['summary' => 'Meets SLA'],
                'rejected' => null,
            ],
        ], $structuredChoice->toArray());

        $structuredScore = DecisionQuestion::score(
            criteria: [['level' => 'low'], ['level' => 'high']],
            instructions: ['rubric' => 'v2'],
        );
        $this->assertSame([
            'type' => 'score',
            'instructions' => ['rubric' => 'v2'],
            'criteria' => [['level' => 'low'], ['level' => 'high']],
        ], $structuredScore->toArray());

        $structuredBox = DecisionQuestion::box(['target' => 'seal', 'image' => 'front']);
        $this->assertSame([
            'type' => 'box',
            'instructions' => ['target' => 'seal', 'image' => 'front'],
        ], $structuredBox->toArray());

        try {
            new DecisionQuestion(DecisionQuestionType::EXTRACT_TEXT, instructions: ['not' => 'allowed']);
            $this->fail('Expected ValidationException for structured instructions on value question.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('string "instructions"', $e->getMessage());
        }

        try {
            DecisionQuestion::extractEstimate(0, 100, step: 0);
            $this->fail('Expected ValidationException for zero step.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('greater than 0', $e->getMessage());
        }

        try {
            DecisionQuestion::extractEstimate('2026-01-01', '2026-12-31', step: '  ');
            $this->fail('Expected ValidationException for blank step.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('step', $e->getMessage());
        }

        try {
            DecisionQuestion::choice(['ok' => []]);
            $this->fail('Expected ValidationException for empty structured choice criteria.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('cannot be empty', $e->getMessage());
        }

        $this->expectException(ValidationException::class);
        DecisionQuestion::score([[]]);
    }
}
