<?php

declare(strict_types=1);

namespace MichaelFrank\OpenRouter\Enums;

/**
 * Enum DecisionAnswerType
 *
 * Represents the discriminated answer type returned by the OpenRouter Decisions API.
 *
 * @see https://openrouter.ai/docs/guides/features/decisions
 * @package MichaelFrank\OpenRouter\Enums
 */
enum DecisionAnswerType: string
{
    case Noul = 'noul';
    case Choice = 'choice';
    case Score = 'score';
    case Box = 'box';
    case Refusal = 'refusal';
    case ExtractText = 'extract_text';
    case ExtractNumber = 'extract_number';
    case ExtractDate = 'extract_date';
    case ExtractTime = 'extract_time';
    case ExtractDatetime = 'extract_datetime';
    case ExtractDuration = 'extract_duration';
    case ExtractEstimate = 'extract_estimate';
    case ExtractForecast = 'extract_forecast';
    case MultiExtractText = 'multi_extract_text';
    case MultiExtractNumber = 'multi_extract_number';
    case MultiExtractDate = 'multi_extract_date';
    case Unknown = 'unknown';

    /**
     * Safely maps a string value to a DecisionAnswerType case, defaulting to Unknown.
     *
     * @param string $value
     * @return self
     */
    public static function fromString(string $value): self
    {
        return self::tryFrom($value) ?? self::Unknown;
    }
}
