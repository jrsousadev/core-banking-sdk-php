<?php

declare(strict_types=1);

namespace CoreBanking\Http;

use CoreBanking\Exception\ConnectionError;

/**
 * Transporte padrão, baseado na extensão cURL.
 *
 * - Verifica o certificado TLS (peer e host) e não segue redirecionamentos.
 * - Remove o `Expect: 100-continue` que o cURL adiciona em corpos grandes.
 * - Não registra nada em log: headers (incluindo Authorization) nunca saem daqui.
 */
final class CurlTransport implements HttpTransport
{
    /** Código CURLE_OPERATION_TIMEDOUT da libcurl. */
    private const CURLE_TIMEOUT = 28;

    /** Tempo máximo só para estabelecer a conexão, em segundos. */
    private const MAX_CONNECT_TIMEOUT = 10.0;

    public function __construct()
    {
        if (!\function_exists('curl_init')) {
            throw new \LogicException('A extensão cURL (ext-curl) é obrigatória para o SDK.');
        }
    }

    public function send(string $method, string $url, array $headers, ?string $body, float $timeout): HttpResponse
    {
        $handle = curl_init();
        if ($handle === false) {
            throw new ConnectionError('Não foi possível iniciar o cURL.');
        }

        $headerLines = [];
        foreach ($headers as $name => $value) {
            $headerLines[] = $name . ': ' . $value;
        }
        // "Expect:" sem valor faz o cURL omitir o 100-continue.
        $headerLines[] = 'Expect:';

        /** @var array<string, string> $responseHeaders */
        $responseHeaders = [];
        $timeoutMs = max(1, (int) ceil($timeout * 1000));

        $options = [
            CURLOPT_URL => $url,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $headerLines,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER => false,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_TIMEOUT_MS => $timeoutMs,
            CURLOPT_CONNECTTIMEOUT_MS => min($timeoutMs, (int) (self::MAX_CONNECT_TIMEOUT * 1000)),
            // Necessário para timeouts abaixo de 1s funcionarem em resolvedores síncronos.
            CURLOPT_NOSIGNAL => true,
            // String vazia = aceita qualquer compressão suportada e descompacta sozinho.
            CURLOPT_ENCODING => '',
            CURLOPT_HEADERFUNCTION => static function ($curl, string $line) use (&$responseHeaders): int {
                $length = \strlen($line);
                $trimmed = trim($line);
                if ($trimmed === '') {
                    return $length;
                }
                // Nova linha de status (ex.: resposta intermediária 1xx): recomeça.
                if (str_starts_with($trimmed, 'HTTP/')) {
                    $responseHeaders = [];

                    return $length;
                }
                $separator = strpos($trimmed, ':');
                if ($separator !== false) {
                    $name = strtolower(trim(substr($trimmed, 0, $separator)));
                    $value = trim(substr($trimmed, $separator + 1));
                    $responseHeaders[$name] = isset($responseHeaders[$name])
                        ? $responseHeaders[$name] . ', ' . $value
                        : $value;
                }

                return $length;
            },
        ];

        if ($body !== null) {
            $options[CURLOPT_POSTFIELDS] = $body;
        }
        if ($method === 'HEAD') {
            $options[CURLOPT_NOBODY] = true;
        }

        if (!curl_setopt_array($handle, $options)) {
            throw new ConnectionError('Não foi possível configurar o cURL: ' . curl_error($handle));
        }

        $raw = curl_exec($handle);
        if ($raw === false) {
            $errno = curl_errno($handle);
            $error = curl_error($handle);
            if ($errno === self::CURLE_TIMEOUT) {
                throw new ConnectionError(
                    sprintf('Tempo limite de %s s excedido ao chamar a API (%s).', self::formatSeconds($timeout), $error),
                    true,
                );
            }

            throw new ConnectionError(sprintf('Falha de conexão com a API (cURL %d): %s', $errno, $error));
        }

        $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);

        return new HttpResponse($status, $responseHeaders, \is_string($raw) ? $raw : '');
    }

    private static function formatSeconds(float $seconds): string
    {
        return rtrim(rtrim(number_format($seconds, 3, '.', ''), '0'), '.');
    }
}
