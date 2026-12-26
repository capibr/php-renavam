<p align="center">
  <a href="https://capibr.github.io/bibliotecas/renavam"><img src="https://raw.githubusercontent.com/capibr/.github/main/assets/brand/logo.svg" width="96" alt="Capi, a capivara da Capibr"></a>
</p>

<h1 align="center">capibr/renavam</h1>

<p align="center">
  <strong>Validação e geração de RENAVAM para PHP.</strong><br>
  Offline, sem dependências de terceiros e com a mesma API em TypeScript, Python e Java.
</p>

<p align="center">
  <a href="https://packagist.org/packages/capibr/renavam"><img src="https://img.shields.io/packagist/v/capibr/renavam?style=flat-square&color=1F9D55&label=packagist" alt="Versão no Packagist"></a>
  <a href="https://github.com/capibr/br/actions/workflows/ci.yml"><img src="https://img.shields.io/github/actions/workflow/status/capibr/br/ci.yml?branch=main&style=flat-square&label=CI" alt="CI"></a>
  <a href="https://github.com/capibr/br/actions/workflows/ci.yml"><img src="https://img.shields.io/badge/cobertura-100%25-1F9D55?style=flat-square" alt="Cobertura 100%"></a>
  <a href="https://www.php.net"><img src="https://img.shields.io/packagist/dependency-v/capibr/renavam/php?style=flat-square&color=15402A&label=php" alt="PHP"></a>
  <a href="https://github.com/capibr/br/blob/main/packages/php/renavam/LICENSE"><img src="https://img.shields.io/badge/licen%C3%A7a-MIT-0E2A1B?style=flat-square" alt="Licença MIT"></a>
</p>

<p align="center">
  <a href="https://capibr.github.io/bibliotecas/renavam"><b>Documentação</b></a> ·
  <a href="https://capibr.github.io/ferramentas/#renavam">Testar no navegador</a> ·
  <a href="https://github.com/capibr/br/tree/main/packages/js/renavam">TypeScript</a> ·
  <a href="https://github.com/capibr/br/tree/main/packages/python/renavam">Python</a> ·
  <a href="https://github.com/capibr/br/tree/main/packages/java/renavam">Java</a>
</p>

<br>

Confere o tamanho (11 dígitos), as sequências reservadas (`11111111111`) e o dígito verificador
(módulo 11).

## Instalação

```sh
composer require capibr/renavam
```

PHP 8.3 ou mais recente. Sem dependências além de
[`capibr/core`](https://github.com/capibr/br/tree/main/packages/php/core).

## Uso

Atalhos estáticos, os mesmos helpers do pacote TypeScript com o sufixo `Value`:

```php
use Capibr\Renavam\Renavam;

Renavam::isValidValue('60390908553');    // true
Renavam::isValidValue('60390908550');    // false
Renavam::stripValue('6039090855-3');   // '60390908553'
Renavam::formatValue('6039090855-3');  // '60390908553' (o RENAVAM não tem máscara)
Renavam::generate();                     // um RENAVAM válido

$result = Renavam::validateValue('60390908550');
$result->valid;          // false
$result->reason?->value; // 'bad_check_digit'
$result->normalized;     // '60390908550'
```

Com o objeto você tem listas de permissão e de bloqueio e a versão que lança exceção:

```php
use Capibr\Renavam\Renavam;
use Capibr\Core\Exceptions\ValidationException;

(new Renavam('60390908553'))->denyList(['6039090855-3'])->validate()->reason; // ReasonCode::Denied
(new Renavam('11111111111'))->allowList(['11111111111'])->isValid();            // true

try {
    (new Renavam('11111111111'))->validateOrFail();
} catch (ValidationException $e) {
    $e->reason; // ReasonCode::KnownInvalid
}
```

As listas comparam só os dígitos: `'6039090855-3'` e `'60390908553'` são o mesmo valor. A lista
de permissão vence tudo, inclusive o dígito verificador.

## API

| PHP                          | TypeScript       | O que faz                                                                          |
| ---------------------------- | ---------------- | ---------------------------------------------------------------------------------- |
| `Renavam::isValidValue($v)`  | `isValid(v)`     | `true` quando é um RENAVAM válido, com ou sem separadores                          |
| `Renavam::validateValue($v)` | `validate(v)`    | `ValidationResult` com `valid`, `reason`, `normalized` e `meta` (sempre `null`)    |
| `Renavam::formatValue($v)`   | `format(v)`      | O RENAVAM não tem máscara: devolve só os dígitos                                   |
| `Renavam::stripValue($v)`    | `strip(v)`       | Tira tudo o que não é dígito                                                       |
| `Renavam::generate($f)`      | `generate(f)`    | Um RENAVAM válido e aleatório, para dados de teste                                 |
| `new Renavam($v)`            | `new Renavam(v)` | Mesmo comportamento, com `allowList()`, `denyList()`, `validateOrFail()` e `raw()` |

### Motivos de rejeição

Os valores de `Capibr\Core\Contracts\ReasonCode`, na ordem em que são verificados (as listas vêm
antes do cálculo):

| `reason`          | Quando                                                   |
| ----------------- | -------------------------------------------------------- |
| `denied`          | O valor está na lista de bloqueio                        |
| `wrong_length`    | Não sobram 11 dígitos depois de tirar o resto            |
| `known_invalid`   | Os 11 dígitos são iguais (`00000000000` a `99999999999`) |
| `bad_check_digit` | O dígito verificador não bate                            |

O dígito verificador sai dos 10 primeiros dígitos: a soma com pesos 2, 3, 4, 5, 6, 7, 8, 9, 2 e 3,
do décimo dígito para o primeiro; o dígito é 11 menos o resto da divisão por 11, e um resultado
de 10 ou 11 vira 0. Um RENAVAM do formato antigo, de 9 dígitos, entra com dois zeros à esquerda
(`00` + os 9 dígitos); sem eles, o motivo é `wrong_length`.

`generate()` serve para dados de teste: os números passam na validação, mas são aleatórios e
podem coincidir com o RENAVAM de um veículo real.

## Licença

[MIT](https://github.com/capibr/br/blob/main/packages/php/renavam/LICENSE) · Parte da
[Capibr](https://github.com/capibr), ferramentas abertas para o que só existe no Brasil.
