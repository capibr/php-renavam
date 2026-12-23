<p align="center"><img src="https://raw.githubusercontent.com/capibr/.github/main/assets/brand/logo.svg" width="72" alt="Capibr"></p>

# capibr/renavam

Validação e geração de RENAVAM (Registro Nacional de Veículos Automotores) para PHP.
Funciona offline: confere o tamanho (11 dígitos), as sequências reservadas (`11111111111`) e os
dígito verificador (módulo 11). A mesma API existe em TypeScript, no pacote
[`@capibr/renavam`](https://github.com/capibr/br/tree/main/packages/js/renavam).

**Documentação completa: [capibr.github.io/bibliotecas/renavam](https://capibr.github.io/bibliotecas/renavam)**

## Instalação

```sh
composer require capibr/renavam
```

PHP 8.3 ou mais recente. Sem dependências além de [`capibr/core`](../core).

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

Motivos de rejeição (`Capibr\Core\Contracts\ReasonCode`), na ordem em que são verificados (as listas vêm antes do cálculo):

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

[MIT](LICENSE)
