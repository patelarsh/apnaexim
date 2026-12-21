<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Format-only validation for Indian business/trade identifiers.
 * Does NOT verify registration status with GSTN, DGFT, MCA, or Income Tax APIs.
 */
final class IndianIdentifierValidator
{
    public static function isValidPan(string $value): bool
    {
        return preg_match('/^[A-Z]{5}[0-9]{4}[A-Z]$/', strtoupper(trim($value))) === 1;
    }

    public static function isValidGstin(string $value): bool
    {
        $normalized = strtoupper(trim($value));

        return preg_match('/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/', $normalized) === 1;
    }

    public static function isValidIec(string $value): bool
    {
        // Post-GST IEC aligns with 10-character PAN format or legacy 10-digit numeric code.
        $normalized = strtoupper(trim($value));

        return preg_match('/^([0-9]{10}|[A-Z]{5}[0-9]{4}[A-Z])$/', $normalized) === 1;
    }

    public static function isValidCin(string $value): bool
    {
        return preg_match('/^[LU][0-9]{5}[A-Z]{2}[0-9]{4}[A-Z]{3}[0-9]{6}$/', strtoupper(trim($value))) === 1;
    }

    public static function isValidLlpin(string $value): bool
    {
        return preg_match('/^[A-Z]{3}-[0-9]{4}$/', strtoupper(trim($value))) === 1;
    }

    public static function isValidAdCode(string $value): bool
    {
        // Authorised Dealer code format: 7 or 14 alphanumeric/numeric bank branch identifier.
        return preg_match('/^[A-Z0-9]{7,14}$/', strtoupper(trim($value))) === 1;
    }

    public static function isValidSwift(string $value): bool
    {
        return preg_match('/^[A-Z]{4}[A-Z]{2}[A-Z0-9]{2}([A-Z0-9]{3})?$/', strtoupper(trim($value))) === 1;
    }
}
