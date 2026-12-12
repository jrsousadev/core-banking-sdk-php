<?php

declare(strict_types=1);

namespace CoreBanking\Internal;

/**
 * JSON canônico usado na assinatura de webhooks, byte a byte igual ao que o
 * servidor gera em JavaScript:
 *
 *     const { signature, ...rest } = payload;
 *     JSON.stringify(sortObjectKeys(rest));   // sortObjectKeys = Object.keys(o).sort() recursivo
 *
 * Detalhes do JavaScript reproduzidos aqui:
 * - objetos decodificados como stdClass, para `{}` continuar `{}` (e não `[]`);
 * - chaves ordenadas por unidade de código UTF-16 (o `.sort()` do JS), não por byte;
 * - chaves que são índice de array ("0", "1", ... até 4294967294) saem primeiro,
 *   em ordem numérica — é a ordem de enumeração de propriedades do JS;
 * - chave `__proto__` é descartada (o `sortObjectKeys` a atribui com `obj[k] = v`,
 *   o que troca o protótipo em vez de criar a propriedade);
 * - números no formato do `Number.prototype.toString` (1 e não 1.0; 1e+21; 1e-7);
 *   inteiros acima de 2^53 passam por double, como no JS;
 * - strings sem escapar `/` nem não-ASCII (inclusive U+2028/U+2029); controles
 *   como `\n`, `\t` ou `\u001f` (hex minúsculo).
 *
 * @internal
 */
final class CanonicalJson
{
    private const STRING_FLAGS = JSON_UNESCAPED_SLASHES
        | JSON_UNESCAPED_UNICODE
        | JSON_UNESCAPED_LINE_TERMINATORS
        | JSON_THROW_ON_ERROR;

    /** Number.MAX_SAFE_INTEGER (2^53 - 1). */
    private const MAX_SAFE_INTEGER = 9007199254740991;

    /** Maior índice de array do JS (2^32 - 2), como texto. */
    private const MAX_ARRAY_INDEX = '4294967294';

    /**
     * String canônica que é assinada: remove a chave de topo `signature` e
     * serializa o restante.
     *
     * @param string|array<mixed>|object $payload corpo cru (recomendado) ou já decodificado
     *
     * @throws \JsonException             se o corpo cru não for JSON válido
     * @throws \InvalidArgumentException  se o payload não for um objeto JSON
     */
    public static function forSignature(string|array|object $payload): string
    {
        if (\is_string($payload)) {
            $payload = json_decode($payload, false, 512, JSON_THROW_ON_ERROR);
        }
        if ($payload instanceof \JsonSerializable) {
            $payload = $payload->jsonSerialize();
        }

        if (\is_object($payload)) {
            $properties = get_object_vars($payload);
        } elseif (\is_array($payload) && ($payload === [] || !array_is_list($payload))) {
            $properties = $payload;
        } else {
            throw new \InvalidArgumentException('O payload do webhook deve ser um objeto JSON.');
        }

        $entries = [];
        foreach ($properties as $key => $value) {
            $key = (string) $key;
            if ($key === 'signature') {
                continue;
            }
            $entries[] = [$key, $value];
        }

        return self::encodeEntries($entries);
    }

    /** Serializa qualquer valor decodificado no formato do JSON.stringify. */
    public static function encode(mixed $value): string
    {
        if ($value === null) {
            return 'null';
        }
        if (\is_bool($value)) {
            return $value ? 'true' : 'false';
        }
        if (\is_int($value)) {
            return self::encodeInt($value);
        }
        if (\is_float($value)) {
            return self::encodeFloat($value);
        }
        if (\is_string($value)) {
            return self::encodeString($value);
        }
        if (\is_array($value)) {
            if (array_is_list($value)) {
                return '[' . implode(',', array_map([self::class, 'encode'], $value)) . ']';
            }

            return self::encodeEntries(self::entries($value));
        }
        if ($value instanceof \JsonSerializable) {
            return self::encode($value->jsonSerialize());
        }
        if (\is_object($value)) {
            return self::encodeEntries(self::entries(get_object_vars($value)));
        }

        throw new \InvalidArgumentException('Tipo não suportado no payload do webhook: ' . get_debug_type($value));
    }

    /**
     * @param array<int|string, mixed> $properties
     *
     * @return list<array{0: string, 1: mixed}>
     */
    private static function entries(array $properties): array
    {
        $entries = [];
        foreach ($properties as $key => $value) {
            $entries[] = [(string) $key, $value];
        }

        return $entries;
    }

    /**
     * Ordena e serializa as propriedades de um objeto como o JS faria.
     *
     * @param list<array{0: string, 1: mixed}> $entries
     */
    private static function encodeEntries(array $entries): string
    {
        $indexKeys = [];
        $otherKeys = [];
        foreach ($entries as $entry) {
            if ($entry[0] === '__proto__') {
                continue;
            }
            if (self::isArrayIndex($entry[0])) {
                $indexKeys[] = $entry;
            } else {
                $otherKeys[] = $entry;
            }
        }

        // Índices: ordem numérica (sem zeros à esquerda, o tamanho decide primeiro).
        usort($indexKeys, static fn (array $a, array $b): int => (\strlen($a[0]) <=> \strlen($b[0])) ?: strcmp($a[0], $b[0]));
        // Demais chaves: ordem de unidades de código UTF-16, como o Array.prototype.sort.
        usort($otherKeys, static fn (array $a, array $b): int => strcmp(self::utf16SortKey($a[0]), self::utf16SortKey($b[0])));

        $parts = [];
        foreach ([...$indexKeys, ...$otherKeys] as [$key, $value]) {
            $parts[] = self::encodeString($key) . ':' . self::encode($value);
        }

        return '{' . implode(',', $parts) . '}';
    }

    /** "0".."4294967294" sem zeros à esquerda: o JS enumera essas chaves primeiro. */
    private static function isArrayIndex(string $key): bool
    {
        if (preg_match('/^(?:0|[1-9][0-9]{0,9})$/D', $key) !== 1) {
            return false;
        }

        return \strlen($key) < 10 || strcmp($key, self::MAX_ARRAY_INDEX) <= 0;
    }

    /**
     * Chave de ordenação equivalente à ordem UTF-16 do JS.
     *
     * Em UTF-8, a ordem por byte é a ordem por code point; ela só difere da
     * ordem UTF-16 quando um caractere fora do BMP (4 bytes, surrogates
     * D800–DFFF no JS) é comparado com um de U+E000–U+FFFF. Prefixar os bytes
     * líderes F0–F4 com "\xED\xFF" põe esses caracteres entre U+D7FF (ED 9F BF)
     * e U+E000 (EE 80 80), exatamente onde os surrogates ficam.
     */
    private static function utf16SortKey(string $key): string
    {
        return preg_replace('/[\xF0-\xF4]/', "\xED\xFF" . '$0', $key) ?? $key;
    }

    private static function encodeString(string $value): string
    {
        return json_encode($value, self::STRING_FLAGS);
    }

    private static function encodeInt(int $value): string
    {
        if ($value > self::MAX_SAFE_INTEGER || $value < -self::MAX_SAFE_INTEGER) {
            // No JS esse número já é um double: arredonda e escreve como tal.
            return self::encodeFloat((float) $value);
        }

        return (string) $value;
    }

    /** Implementa Number::toString (ECMA-262) com a menor representação que volta ao mesmo double. */
    private static function encodeFloat(float $value): string
    {
        if (is_nan($value) || is_infinite($value)) {
            return 'null'; // JSON.stringify(Infinity) === "null"
        }
        if ($value == 0.0) {
            return '0'; // inclui -0
        }

        $negative = $value < 0;
        $abs = abs($value);

        $repr = '';
        for ($precision = 0; $precision <= 16; ++$precision) {
            $repr = str_replace(',', '.', sprintf('%.' . $precision . 'e', $abs));
            if ((float) $repr === $abs) {
                break;
            }
        }

        if (preg_match('/^(\d)(?:\.(\d+))?e([+-]?\d+)$/iD', $repr, $match) !== 1) {
            throw new \LogicException('Não foi possível formatar o número ' . $repr);
        }

        $digits = rtrim($match[1] . ($match[2] ?? ''), '0');
        if ($digits === '') {
            $digits = '0';
        }
        $k = \strlen($digits);          // quantidade de dígitos significativos
        $n = (int) $match[3] + 1;       // posição do ponto decimal

        if ($k <= $n && $n <= 21) {
            $out = $digits . str_repeat('0', $n - $k);
        } elseif (0 < $n && $n <= 21) {
            $out = substr($digits, 0, $n) . '.' . substr($digits, $n);
        } elseif (-6 < $n && $n <= 0) {
            $out = '0.' . str_repeat('0', -$n) . $digits;
        } else {
            $exponent = $n - 1;
            $mantissa = $k === 1 ? $digits : $digits[0] . '.' . substr($digits, 1);
            $out = $mantissa . 'e' . ($exponent < 0 ? '-' : '+') . abs($exponent);
        }

        return ($negative ? '-' : '') . $out;
    }
}
