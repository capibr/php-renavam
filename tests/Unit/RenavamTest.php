<?php

declare(strict_types=1);

use Capibr\Core\Contracts\ReasonCode;
use Capibr\Core\Exceptions\ValidationException;
use Capibr\Renavam\Renavam;

describe(Renavam::class, function () {

    // Ported from identum's RenavamValidation tests.
    it('validates RENAVAM (masked and unmasked) as true', function () {
        expect((new Renavam('60390908553'))->isValid())->toBeTrue()
            ->and((new Renavam('34118026873'))->isValid())->toBeTrue()
            ->and((new Renavam('44666210669'))->isValid())->toBeTrue()
            ->and((new Renavam(' 6039 0908-553 '))->isValid())->toBeTrue()
            ->and((new Renavam('34.118.026-873'))->isValid())->toBeTrue();
    });

    it('rejects wrong check digit (DV mismatch)', function () {
        expect((new Renavam('60390908550'))->isValid())->toBeFalse()
            ->and((new Renavam('34118026870'))->isValid())->toBeFalse();
    });

    it('rejects wrong length and repeated sequences', function () {
        expect((new Renavam('6039090855'))->isValid())->toBeFalse()
            ->and((new Renavam('603909085530'))->isValid())->toBeFalse()
            ->and((new Renavam('00000000000'))->isValid())->toBeFalse()
            ->and((new Renavam('11111111111'))->isValid())->toBeFalse();
    });

    it('ignores non-digit characters before validating', function () {
        expect((new Renavam('341.180.268-73'))->isValid())->toBeTrue()
            ->and((new Renavam("  341 180..268-73 \n\t"))->isValid())->toBeTrue()
            ->and((new Renavam('34118026873'))->isValid())->toBeTrue();
    });

    it('supports allowList() and denyList() with validateOrFail()', function () {
        $allowed = (new Renavam('12345678901'))->allowList(['12345678901']);
        expect($allowed->isValid())->toBeTrue();
        $allowed->validateOrFail();

        $denied = (new Renavam('60390908553'))->denyList(['60390908553']);
        expect($denied->isValid())->toBeFalse()
            ->and(fn () => $denied->validateOrFail())->toThrow(ValidationException::class, 'renavam: denied');
    });

    it('turns a check digit of 10 or more into 0', function () {
        expect((new Renavam('00100000010'))->isValid())->toBeTrue();
    });

    it('validates diverse RENAVAMs to kill weight mutations', function () {
        expect((new Renavam('10000000008'))->isValid())->toBeTrue()
            ->and((new Renavam('10876543210'))->isValid())->toBeTrue()
            ->and((new Renavam('11753086420'))->isValid())->toBeTrue()
            ->and((new Renavam('12629629637'))->isValid())->toBeTrue();
    });

    // Capibr tests.
    it('gives each base position its weight (3, 2, 9, 8, 7, 6, 5, 4, 3, 2 from the left)', function () {
        // A single 1 in each position: the sum is the weight, the digit is 11 - weight.
        $expected = ['8', '9', '2', '3', '4', '5', '6', '7', '8', '9'];
        for ($i = 0; $i < 10; $i++) {
            $base = str_repeat('0', $i) . '1' . str_repeat('0', 9 - $i);
            expect((new Renavam($base . $expected[$i]))->validate()->reason)->toBeNull();
        }
    });

    it('turns 11 minus the remainder into 0 when it is 10 or 11', function () {
        // 0010000001: sum 9 + 2 = 11, remainder 0, 11 - 0 = 11.
        expect((new Renavam('00100000010'))->validate()->reason)->toBeNull()
            ->and((new Renavam('00100000011'))->validate()->reason)->toBe(ReasonCode::BadCheckDigit)
            // 0000000006: sum 12, remainder 1, 11 - 1 = 10.
            ->and((new Renavam('00000000060'))->validate()->reason)->toBeNull()
            ->and((new Renavam('00000000061'))->validate()->reason)->toBe(ReasonCode::BadCheckDigit)
            // 0000000005: sum 10, remainder 10, 11 - 10 = 1 (kept).
            ->and((new Renavam('00000000051'))->validate()->reason)->toBeNull();
    });

    it('rejects every other check digit for a base', function () {
        foreach (['6039090855', '0010000001', '0000000006'] as $base) {
            $valid = [];
            for ($dv = 0; $dv <= 9; $dv++) {
                if ((new Renavam($base . $dv))->isValid()) {
                    $valid[] = $dv;
                }
            }
            expect($valid)->toHaveCount(1);
        }
    });

    it('rejects every all-same-digit sequence with known_invalid', function () {
        for ($d = 0; $d <= 9; $d++) {
            expect((new Renavam(str_repeat((string) $d, 11)))->validate()->reason)->toBe(ReasonCode::KnownInvalid);
        }
    });

    it('keeps a value where only some digits repeat', function () {
        expect((new Renavam('00000000019'))->validate()->reason)->toBeNull()
            ->and((new Renavam('11111111112'))->validate()->reason)->toBe(ReasonCode::BadCheckDigit);
    });

    it('checks the length before the repeated digits', function () {
        expect((new Renavam('1111111111'))->validate()->reason)->toBe(ReasonCode::WrongLength)
            ->and((new Renavam('111111111111'))->validate()->reason)->toBe(ReasonCode::WrongLength)
            ->and((new Renavam(''))->validate()->reason)->toBe(ReasonCode::WrongLength);
    });

    it('needs the 11 digits: a 9-digit RENAVAM without its leading zeros is wrong_length', function () {
        expect((new Renavam('390908550'))->validate()->reason)->toBe(ReasonCode::WrongLength)
            ->and((new Renavam('00390908550'))->validate()->reason)->toBeNull();
    });

    it('removes every character that is not a digit, ASCII or not', function () {
        expect((new Renavam('RENAVAM 603.909.085-53'))->strip())->toBe('60390908553')
            ->and((new Renavam('60390908553é'))->validate()->reason)->toBeNull()
            ->and((new Renavam("\u{0662}\u{FF12}60390908553"))->strip())->toBe('60390908553');
    });

    it('validate() returns a rich result with null metadata', function () {
        $valid = (new Renavam('6039090855-3'))->validate();
        expect($valid->valid)->toBeTrue()
            ->and($valid->reason)->toBeNull()
            ->and($valid->normalized)->toBe('60390908553')
            ->and($valid->meta)->toBeNull();

        $invalid = (new Renavam('6039090855-0'))->validate();
        expect($invalid->valid)->toBeFalse()
            ->and($invalid->reason)->toBe(ReasonCode::BadCheckDigit)
            ->and($invalid->normalized)->toBe('60390908550')
            ->and($invalid->meta)->toBeNull();
    });

    it('allowList()/denyList() match regardless of formatting', function () {
        expect((new Renavam('60390908550'))->allowList(['6039090855-0'])->isValid())->toBeTrue()
            ->and((new Renavam('6039090855-3'))->denyList(['60390908553'])->validate()->reason)->toBe(ReasonCode::Denied);
    });

    it('allowList() takes precedence over denyList()', function () {
        expect((new Renavam('60390908553'))->allowList(['60390908553'])->denyList(['60390908553'])->isValid())->toBeTrue();
    });

    it('validateOrFail() throws with structured context', function () {
        try {
            (new Renavam('6039090855-0'))->validateOrFail();
            $this->fail('validateOrFail() did not throw');
        } catch (ValidationException $e) {
            expect($e->document)->toBe('renavam')
                ->and($e->reason)->toBe(ReasonCode::BadCheckDigit)
                ->and($e->normalized)->toBe('60390908550');
        }
    });

    it('exposes the raw value via raw()', function () {
        expect((new Renavam(' 6039090855-3 '))->raw())->toBe(' 6039090855-3 ');
    });

    it('format() has no mask: returns the digits', function () {
        expect((new Renavam('6039090855-3'))->format())->toBe('60390908553')
            ->and((new Renavam('6039'))->format())->toBe('6039');
    });

    it('answers a 1 MB input in linear time', function () {
        $mb = 1024 * 1024;
        foreach ([str_repeat('1', $mb), str_repeat('a', $mb), str_repeat('1.', $mb / 2)] as $value) {
            $renavam = (new Renavam($value))->denyList(['0'])->allowList(['1']);
            $result = $renavam->validate();
            expect($result->valid)->toBeFalse()
                ->and($renavam->format())->toBe($result->normalized);
        }
    });

    it('offers static shortcuts that mirror the TypeScript helpers', function () {
        expect(Renavam::isValidValue('6039090855-3'))->toBeTrue()
            ->and(Renavam::isValidValue('6039090855-0'))->toBeFalse()
            ->and(Renavam::validateValue('111.111.111-11')->reason)->toBe(ReasonCode::KnownInvalid)
            ->and(Renavam::validateValue('6039090855-3')->normalized)->toBe('60390908553')
            ->and(Renavam::formatValue('6039090855-3'))->toBe('60390908553')
            ->and(Renavam::stripValue('  6039090855-3 '))->toBe('60390908553');
    });
});
