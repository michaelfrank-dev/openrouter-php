<?php

declare(strict_types=1);

namespace MichaelFrank\OpenRouter\Support;

/**
 * Class PayloadNormalizer
 *
 * Internal helper for safe normalization of dynamic JSON-decoded payloads.
 *
 * @package MichaelFrank\OpenRouter\Support
 */
final class PayloadNormalizer
{
    /**
     * Converts an arbitrary array value into an associative array with string keys.
     *
     * Returns null when the input is not an array.
     *
     * @param mixed $value
     * @return array<string, mixed>|null
     */
    public static function asStringKeyedArray(mixed $value): ?array
    {
        if (!is_array($value)) {
            return null;
        }

        $result = [];
        foreach ($value as $key => $item) {
            $result[(string) $key] = $item;
        }

        return $result;
    }

    /**
     * Extracts a list of strings from an array, discarding non-string entries.
     *
     * Returns null when the input is not an array.
     *
     * @param mixed $value
     * @return list<string>|null
     */
    public static function asStringList(mixed $value): ?array
    {
        if (!is_array($value)) {
            return null;
        }

        $result = [];
        foreach ($value as $item) {
            if (is_string($item)) {
                $result[] = $item;
            }
        }

        return $result;
    }

    /**
     * Extracts a list of strings from scalar entries in an array, discarding non-scalars.
     *
     * Returns null when the input is not an array.
     *
     * @param mixed $value
     * @return list<string>|null
     */
    public static function asScalarStringList(mixed $value): ?array
    {
        if (!is_array($value)) {
            return null;
        }

        $result = [];
        foreach ($value as $item) {
            if (is_scalar($item)) {
                $result[] = (string) $item;
            }
        }

        return $result;
    }

    /**
     * Converts an array of numeric counters into a string-keyed integer map.
     *
     * Returns null when the input is not an array.
     *
     * @param mixed $value
     * @return array<string, int>|null
     */
    public static function asStringIntArray(mixed $value): ?array
    {
        if (!is_array($value)) {
            return null;
        }

        $result = [];
        foreach ($value as $key => $item) {
            if (is_numeric($item)) {
                $result[(string) $key] = (int) $item;
            }
        }

        return $result;
    }

    /**
     * Returns the first numeric value for the given candidate keys as float, or null.
     *
     * @param array<string, mixed> $data
     * @param list<string> $keys
     * @return float|null
     */
    public static function firstNumericFloat(array $data, array $keys): ?float
    {
        foreach ($keys as $key) {
            if (isset($data[$key]) && is_numeric($data[$key])) {
                return (float) $data[$key];
            }
        }

        return null;
    }

    /**
     * Extracts a human-readable error message from a decoded API error payload.
     *
     * @param mixed $errorObj
     * @param string $default
     * @return string
     */
    public static function extractErrorMessage(mixed $errorObj, string $default): string
    {
        if (is_array($errorObj)) {
            $message = $errorObj['message'] ?? $errorObj['code'] ?? $default;

            return is_scalar($message) ? (string) $message : $default;
        }

        if (is_string($errorObj) && $errorObj !== '') {
            return $errorObj;
        }

        return $default;
    }
}
