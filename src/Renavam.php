<?php

declare(strict_types=1);

namespace Capibr\Renavam;

use Capibr\Core\Contracts\AbstractValidatableDocument;
use Capibr\Core\Contracts\ReasonCode;
use Capibr\Core\Contracts\ValidationResult;
use Capibr\Core\Support\Random;

/**
 * Valida números de RENAVAM (Registro Nacional de Veículos Automotores):
 * 10 dígitos de base e 1 dígito verificador.
 *
 * Dígito verificador: soma ponderada da base (pesos 2, 3, 4, 5, 6, 7, 8, 9, 2, 3 do
 * último dígito da base para o primeiro), depois 11 menos a soma módulo 11; resultado
 * 10 ou 11 dá 0.
 *
 * O RENAVAM não tem máscara canônica: format() devolve os dígitos.
 *
 * Use como objeto (`(new Renavam($value))->validate()`, com listas de permissão e de bloqueio)
 * ou pelos atalhos estáticos, que espelham os auxiliares do TypeScript:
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
     * Pesos dos 10 dígitos de base, da esquerda para a direita (a base lida a partir do
     * último dígito recebe 2, 3, 4, 5, 6, 7, 8, 9, 2, 3).
     */
    private const WEIGHTS = [3, 2, 9, 8, 7, 6, 5, 4, 3, 2];

    /** Valida $value e devolve o resultado completo (valid, reason, normalized, meta). */
    public static function validateValue(string $value): ValidationResult
    {
        return (new self($value))->validate();
    }

    /** True quando $value é um RENAVAM válido, com ou sem separadores. */
    public static function isValidValue(string $value): bool
    {
        return (new self($value))->isValid();
    }

    /** O RENAVAM não tem máscara: devolve os dígitos de $value. */
    public static function formatValue(string $value): string
    {
        return (new self($value))->format();
    }

    /** Remove tudo o que não é dígito. */
    public static function stripValue(string $value): string
    {
        return (new self($value))->strip();
    }

    /**
     * Gera um RENAVAM válido (11 dígitos).
     *
     * @param bool|null $formatted O RENAVAM não tem máscara, então o número é o mesmo em
     *                             qualquer caso; mantido pela mesma assinatura dos outros documentos.
     * @return string Um número que sempre passa em {@see validate()}.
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

        if (strlen($digits) !== 11) {
            return ReasonCode::WrongLength;
        }

        // O cadastro nacional não atribui número formado por um só dígito repetido.
        if (self::isRepeated($digits)) {
            return ReasonCode::KnownInvalid;
        }

        return $digits[10] === (string) self::checkDigit($digits) ? null : ReasonCode::BadCheckDigit;
    }

    /** Dígito verificador dos 10 primeiros dígitos de $digits (a base); os seguintes são ignorados. */
    private static function checkDigit(string $digits): int
    {
        $sum = 0;
        for ($i = 0; $i < 10; $i++) {
            $sum += (ord($digits[$i]) - 48) * self::WEIGHTS[$i];
        }
        $dv = 11 - ($sum % 11);

        return $dv >= 10 ? 0 : $dv;
    }

    /** True quando todos os caracteres de $digits são iguais (000..., 111... e assim por diante). */
    private static function isRepeated(string $digits): bool
    {
        return count(array_unique(str_split($digits))) === 1;
    }
}
