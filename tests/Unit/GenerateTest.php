<?php

declare(strict_types=1);

use Capibr\Core\Support\Random;
use Capibr\Renavam\Renavam;

/**
 * Makes Random::randomInt() return $numbers in order, then fall back to random_int().
 * Returns the list of [min, max] ranges it was asked for.
 *
 * @param list<int> $numbers
 * @return ArrayObject<int, array{int, int}>
 */
function renavamDraw(array $numbers): ArrayObject
{
    /** @var ArrayObject<int, array{int, int}> $calls */
    $calls = new ArrayObject();
    Random::useSource(function (int $min, int $max) use ($numbers, $calls): int {
        $i = count($calls);
        $calls->append([$min, $max]);

        return $numbers[$i] ?? random_int($min, $max);
    });

    return $calls;
}

/**
 * The digits of $value as numbers.
 *
 * @return list<int>
 */
function renavamDigits(string $value): array
{
    return array_map('intval', str_split($value));
}

afterEach(function () {
    Random::useSource(null);
});

describe('Renavam::generate()', function () {
    it('generates valid numbers (1000 samples)', function () {
        for ($i = 0; $i < 1000; $i++) {
            $value = Renavam::generate();
            expect($value)->toMatch('/^\d{11}$/')
                ->and(Renavam::validateValue($value)->reason)->toBeNull();
        }
    });

    it('returns the same digits when asked for the formatted form (no mask)', function () {
        renavamDraw(renavamDigits('6039090855'));
        expect(Renavam::generate(true))->toBe('60390908553');

        renavamDraw(renavamDigits('6039090855'));
        expect(Renavam::generate(false))->toBe('60390908553');
    });

    it('builds the check digit from the random base', function () {
        $calls = renavamDraw(renavamDigits('6039090855'));

        expect(Renavam::generate())->toBe('60390908553')
            ->and($calls->getArrayCopy())->toBe(array_fill(0, 10, [0, 9]));
    });

    it('turns a check digit of 10 or 11 into 0', function () {
        renavamDraw(renavamDigits('0010000001'));
        expect(Renavam::generate())->toBe('00100000010');

        renavamDraw(renavamDigits('0000000006'));
        expect(Renavam::generate())->toBe('00000000060');
    });

    it('draws again when the base is one digit repeated ten times', function () {
        $calls = renavamDraw([...array_fill(0, 10, 4), ...renavamDigits('6039090855')]);

        expect(Renavam::generate())->toBe('60390908553')
            ->and(count($calls))->toBe(20);
    });

    it('keeps a base where only some digits repeat', function () {
        $calls = renavamDraw(renavamDigits('0000000001'));

        expect(Renavam::generate())->toBe('00000000019')
            ->and(count($calls))->toBe(10);
    });
});
