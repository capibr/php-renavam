<?php

declare(strict_types=1);

use Capibr\Core\Contracts\DocumentMeta;
use Capibr\Renavam\Renavam;

/*
 * Paridade entre linguagens: spec/renavam.json, na raiz do repositório, é lido por este
 * arquivo, por packages/js/renavam/tests/parity.test.ts e pelos testes de paridade de Python
 * e Java. Inclua ou altere casos só nesse JSON.
 */

/**
 * Sobe a partir de $start até o spec/$file mais próximo, para o teste funcionar em
 * qualquer cópia do pacote (o Infection o roda a partir de um diretório temporário).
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
        // O número do caso mantém os nomes únicos: o Pest descarta a pontuação, então duas
        // entradas que só diferem nos separadores colidiriam.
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
                // Um campo que o spec omite deve ser null.
                $expected = $case['meta'] === null ? null : new DocumentMeta(...$case['meta']);
                expect($result->meta)->toEqual($expected);
            }
        });
    }
});
