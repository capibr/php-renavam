<?php

declare(strict_types=1);

use Capibr\Core\Contracts\DocumentMeta;
use Capibr\Renavam\Renavam;

/*
 * Cross-language parity: spec/renavam.json at the repository root is read by this file
 * and by packages/js/renavam/tests/parity.test.ts. Add or change cases only in that JSON.
 */

/**
 * Walks up from $start to the nearest spec/$file, so the test works from any copy of the
 * package (Infection runs it from a temporary directory).
 */
function renavamSpecPath(string $start, string $file): string
{
    $dir = $start;
    while (!is_file($dir . '/spec/' . $file)) {
        $parent = dirname($dir);
        if ($parent === $dir) {
            throw new RuntimeException("spec/{$file} not found above {$start}");
        }
        $dir = $parent;
    }

    return $dir . '/spec/' . $file;
}

/**
 * @var array{
 *     document: string,
 *     cases: list<array{
 *         input: string,
 *         valid: bool,
 *         reason?: string,
 *         normalized?: string,
 *         formatted?: string,
 *         meta?: array<string, string|bool|null>|null,
 *     }>,
 * } $spec
 */
$spec = json_decode((string) file_get_contents(renavamSpecPath(__DIR__, 'renavam.json')), true, 512, JSON_THROW_ON_ERROR);

describe('Parity: spec/renavam.json, same answers in PHP and TypeScript', function () use ($spec) {
    it('is the RENAVAM spec', function () use ($spec) {
        expect($spec['document'])->toBe('renavam')
            ->and($spec['cases'])->not->toBeEmpty();
    });

    foreach ($spec['cases'] as $i => $case) {
        $verb = $case['valid'] ? 'accepts' : 'rejects';
        // The case number keeps names unique: Pest drops punctuation, so two inputs
        // that differ only in separators would otherwise collide.
        $name = sprintf('case %d %s %s', $i, $verb, json_encode($case['input'], JSON_THROW_ON_ERROR));

        it($name, function () use ($case) {
            $result = Renavam::validateValue($case['input']);

            expect($result->valid)->toBe($case['valid'])
                ->and($result->reason?->value)->toBe($case['reason'] ?? null);
            if (array_key_exists('normalized', $case)) {
                expect($result->normalized)->toBe($case['normalized'])
                    ->and(Renavam::stripValue($case['input']))->toBe($case['normalized']);
            }
            if (array_key_exists('formatted', $case)) {
                expect(Renavam::formatValue($case['input']))->toBe($case['formatted']);
            }
            if (!$case['valid']) {
                expect($result->meta)->toBeNull();
            } elseif (array_key_exists('meta', $case)) {
                // A field the spec leaves out is expected to be null.
                $expected = $case['meta'] === null ? null : new DocumentMeta(...$case['meta']);
                expect($result->meta)->toEqual($expected);
            }
        });
    }
});
