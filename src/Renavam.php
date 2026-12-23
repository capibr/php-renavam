<?php

declare(strict_types=1);

namespace Capibr\Renavam;

use Capibr\Core\Contracts\AbstractValidatableDocument;
use Capibr\Core\Contracts\ReasonCode;
use Capibr\Core\Contracts\ValidationResult;
use Capibr\Core\Support\Random;

/**
 * Validates Brazilian RENAVAM (Registro Nacional de Veículos Automotores) numbers:
 * 10 base digits and 1 check digit.
 *
 * Check digit: weighted sum of the base (weights 2, 3, 4, 5, 6, 7, 8, 9, 2, 3 from the
 * last base digit to the first), then 11 minus the sum modulo 11; a result of 10 or 11
 * gives 0.
 *
 * The RENAVAM has no canonical mask: format() returns the digits.
 *
 * Use it as an object (`(new Renavam($value))->validate()`, with allow and deny lists)
 * or through the static shortcuts, which mirror the TypeScript helpers:
 *
 * | PHP                             | TypeScript    |
 * | ------------------------------- | ------------- |
 * | `Renavam::validateValue($v)`    | `validate(v)` |
 * | `Renavam::isValidValue($v)`     | `isValid(v)`  |
 * | `Renavam::formatValue($v)`      | `format(v)`   |
 * | `Renavam::stripValue($v)`       | `strip(v)`    |
 * | `Renavam::generate($formatted)` | `generate(f)` |
 *
 * @api
 */
final class Renavam extends AbstractValidatableDocument
{
    /**
     * Weights of the 10 base digits, left to right (the base read from its last digit takes
     * 2, 3, 4, 5, 6, 7, 8, 9, 2, 3).
     */
    private const WEIGHTS = [3, 2, 9, 8, 7, 6, 5, 4, 3, 2];

    /** Validates $value and returns the rich result (valid, reason, normalized, meta). */
    public static function validateValue(string $value): ValidationResult
    {
        return (new self($value))->validate();
    }

    /** True when $value is a valid RENAVAM, with or without separators. */
    public static function isValidValue(string $value): bool
    {
        return (new self($value))->isValid();
    }

    /** The RENAVAM has no mask: returns the digits of $value. */
    public static function formatValue(string $value): string
    {
        return (new self($value))->format();
    }

    /** Removes everything that is not a digit. */
    public static function stripValue(string $value): string
    {
        return (new self($value))->strip();
    }

    /**
     * Generates a valid RENAVAM (11 digits).
     *
     * @param bool|null $formatted The RENAVAM has no mask, so the number is the same either way;
     *                             kept for the same signature as the other documents.
     * @return string A number that always passes {@see validate()}.
     */
    public static function generate(?bool $formatted = null): string
    {
        do {
            $base = Random::randomDigits(10);
        } while (self::isRepeated($base));

        return $base . self::checkDigit($base);
    }

    protected function documentName(): string
    {
        return 'renavam';
    }

    protected function doValidate(): ?ReasonCode
    {
        $digits = $this->sanitize($this->raw());

        // A RENAVAM has exactly 11 digits.
        if (strlen($digits) !== 11) {
            return ReasonCode::WrongLength;
        }

        // The national registry does not assign a number made of one digit repeated.
        if (self::isRepeated($digits)) {
            return ReasonCode::KnownInvalid;
        }

        return $digits[10] === (string) self::checkDigit($digits) ? null : ReasonCode::BadCheckDigit;
    }

    /** Check digit of the first 10 digits of $digits (the base); any later digit is ignored. */
    private static function checkDigit(string $digits): int
    {
        $sum = 0;
        for ($i = 0; $i < 10; $i++) {
            $sum += (ord($digits[$i]) - 48) * self::WEIGHTS[$i];
        }
        $dv = 11 - ($sum % 11);

        return $dv >= 10 ? 0 : $dv;
    }

    /** True when every character of $digits is the same (000..., 111..., and so on). */
    private static function isRepeated(string $digits): bool
    {
        return count(array_unique(str_split($digits))) === 1;
    }
}
