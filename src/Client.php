<?php

declare(strict_types=1);

namespace CoreBanking;

use CoreBanking\Exception\ApiError;
use CoreBanking\Exception\ConnectionError;
use CoreBanking\Http\CurlTransport;
use CoreBanking\Http\HttpResponse;
use CoreBanking\Http\HttpTransport;
use CoreBanking\Resources\Accounts;
use CoreBanking\Resources\Coupons;
use CoreBanking\Resources\Customers;
use CoreBanking\Resources\InternalTransfers;
use CoreBanking\Resources\Invoices;
use CoreBanking\Resources\Offers;
use CoreBanking\Resources\Products;
use CoreBanking\Resources\QuickLinks;
use CoreBanking\Resources\ReceiverAccounts;
use CoreBanking\Resources\Subscriptions;
use CoreBanking\Resources\Transactions;
use CoreBanking\Resources\Webhooks;
use CoreBanking\Resources\Withdraws;

/**
 * Cliente da API pública.
 *
 * ```php
 * $client = new \CoreBanking\Client(getenv('SECRET_KEY'), 'https://api.seudominio.com');
 * $tx = $client->transactions->create([...]);
 * ```
 *
 * Retentativas: SOMENTE requisições GET são repetidas automaticamente (erro de
 * rede, 429 ou 5xx), respeitando `Retry-After`. POST/PUT/PATCH/DELETE NUNCA são
 * repetidos pelo SDK — uma repetição às cegas pode gerar cobrança ou saque
 * duplicado. Use `externalId` para reconciliar.
 */
final class Client
{
    public const VERSION = '0.1.0';

    public const DEFAULT_TIMEOUT = 30.0;

    public const DEFAULT_MAX_RETRIES = 2;

    /** Retry-After acima disto (segundos) não é aguardado: o erro é lançado. */
    private const MAX_RETRY_AFTER = 60.0;

    private const BACKOFF_BASE = 0.5;

    private const BACKOFF_MAX = 8.0;

    private const KNOWN_OPTIONS = ['timeout', 'maxRetries', 'userAgent', 'transport', 'sleep'];

    public readonly Transactions $transactions;
    public readonly Withdraws $withdraws;
    public readonly Accounts $accounts;
    public readonly ReceiverAccounts $receiverAccounts;
    public readonly InternalTransfers $internalTransfers;
    public readonly Customers $customers;
    public readonly Products $products;
    public readonly Offers $offers;
    public readonly Coupons $coupons;
    public readonly QuickLinks $quickLinks;
    public readonly Subscriptions $subscriptions;
    public readonly Invoices $invoices;
    public readonly Webhooks $webhooks;

    private readonly string $authorization;
    private readonly string $baseUrl;
    private readonly float $timeout;
    private readonly int $maxRetries;
    private readonly string $userAgent;
    private readonly HttpTransport $transport;

    /** @var \Closure(float): void */
    private readonly \Closure $sleep;

    /**
     * @param string $secretKey chave secreta da API (`sk_test_...` no sandbox). Fica só no servidor.
     * @param string $baseUrl   URL base da API do seu ambiente, ex.: `https://api.seudominio.com`. Obrigatória.
     * @param array{
     *     timeout?: int|float,
     *     maxRetries?: int,
     *     userAgent?: string|null,
     *     transport?: HttpTransport|null,
     *     sleep?: callable(float): void
     * } $options
     *   - `timeout`: tempo limite por tentativa, em SEGUNDOS (padrão 30).
     *   - `maxRetries`: tentativas extras para GET em erro de rede/429/5xx (padrão 2; 0 desliga).
     *   - `userAgent`: identificação do seu aplicativo, anexada ao User-Agent do SDK.
     *   - `transport`: implementação de {@see HttpTransport} (padrão: cURL). Útil em testes.
     *   - `sleep`: função de espera entre retentativas, em segundos (para testes).
     *
     * @throws \InvalidArgumentException se a chave, a URL ou alguma opção for inválida
     */
    public function __construct(
        #[\SensitiveParameter] string $secretKey,
        string $baseUrl,
        array $options = [],
    ) {
        $secretKey = trim($secretKey);
        if ($secretKey === '') {
            throw new \InvalidArgumentException('Informe a secret key da API (primeiro argumento do Client).');
        }

        $unknown = array_diff(array_keys($options), self::KNOWN_OPTIONS);
        if ($unknown !== []) {
            throw new \InvalidArgumentException(sprintf(
                'Opção desconhecida: %s. Opções aceitas: %s.',
                implode(', ', array_map('strval', $unknown)),
                implode(', ', self::KNOWN_OPTIONS),
            ));
        }

        $this->baseUrl = self::normalizeBaseUrl($baseUrl);
        $this->authorization = 'Basic ' . base64_encode('secret:' . $secretKey);

        $timeout = $options['timeout'] ?? self::DEFAULT_TIMEOUT;
        if ((!\is_int($timeout) && !\is_float($timeout)) || $timeout <= 0) {
            throw new \InvalidArgumentException('A opção "timeout" deve ser um número de segundos maior que zero.');
        }
        $this->timeout = (float) $timeout;

        $maxRetries = $options['maxRetries'] ?? self::DEFAULT_MAX_RETRIES;
        if (!\is_int($maxRetries) || $maxRetries < 0) {
            throw new \InvalidArgumentException('A opção "maxRetries" deve ser um inteiro maior ou igual a zero.');
        }
        $this->maxRetries = $maxRetries;

        $userAgent = 'core-banking-sdk-php/' . self::VERSION;
        $custom = $options['userAgent'] ?? null;
        if ($custom !== null) {
            if (!\is_string($custom) || preg_match('/[\r\n]/', $custom) === 1) {
                throw new \InvalidArgumentException('A opção "userAgent" deve ser um texto de uma linha.');
            }
            if (trim($custom) !== '') {
                $userAgent .= ' ' . trim($custom);
            }
        }
        $this->userAgent = $userAgent;

        $transport = $options['transport'] ?? null;
        if ($transport !== null && !$transport instanceof HttpTransport) {
            throw new \InvalidArgumentException('A opção "transport" deve implementar ' . HttpTransport::class . '.');
        }
        $this->transport = $transport ?? new CurlTransport();

        $sleep = $options['sleep'] ?? null;
        if ($sleep !== null && !\is_callable($sleep)) {
            throw new \InvalidArgumentException('A opção "sleep" deve ser uma função.');
        }
        $this->sleep = $sleep !== null
            ? \Closure::fromCallable($sleep)
            : static function (float $seconds): void {
                if ($seconds > 0) {
                    usleep((int) round($seconds * 1_000_000));
                }
            };

        $this->transactions = new Transactions($this);
        $this->withdraws = new Withdraws($this);
        $this->accounts = new Accounts($this);
        $this->receiverAccounts = new ReceiverAccounts($this);
        $this->internalTransfers = new InternalTransfers($this);
        $this->customers = new Customers($this);
        $this->products = new Products($this);
        $this->offers = new Offers($this);
        $this->coupons = new Coupons($this);
        $this->quickLinks = new QuickLinks($this);
        $this->subscriptions = new Subscriptions($this);
        $this->invoices = new Invoices($this);
        $this->webhooks = new Webhooks();
    }

    /**
     * Escape hatch: chama qualquer rota da API, inclusive as que não têm método
     * próprio no SDK (ex.: `/v2/webhooks`).
     *
     * ```php
     * $client->request('GET', '/v2/webhooks');
     * $client->request('POST', '/v2/coupons/' . $id . '/offers', ['body' => ['offerIds' => [...]]]);
     * ```
     *
     * @param string $method  GET, POST, PUT, PATCH ou DELETE
     * @param string $path    caminho relativo à baseUrl, começando com `/`
     * @param array{
     *     query?: array<string, mixed>,
     *     body?: mixed,
     *     headers?: array<string, string>
     * } $options
     *
     * @return mixed JSON decodificado (arrays associativos); null se a resposta vier sem corpo
     *
     * @throws ApiError        status HTTP fora de 2xx
     * @throws ConnectionError falha de rede/timeout
     */
    public function request(string $method, string $path, array $options = []): mixed
    {
        $method = strtoupper(trim($method));
        if (preg_match('/^[A-Z]+$/', $method) !== 1) {
            throw new \InvalidArgumentException('Método HTTP inválido.');
        }

        $url = $this->buildUrl($path, $options['query'] ?? []);

        $headers = [];
        foreach ($options['headers'] ?? [] as $name => $value) {
            $name = (string) $name;
            $value = (string) $value;
            if (preg_match('/[\r\n:]/', $name) === 1 || preg_match('/[\r\n]/', $value) === 1) {
                throw new \InvalidArgumentException(sprintf('Header inválido: "%s".', $name));
            }
            if (\in_array(strtolower($name), ['authorization', 'user-agent', 'content-type', 'accept'], true)) {
                continue; // controlados pelo SDK
            }
            $headers[$name] = $value;
        }
        $headers['Authorization'] = $this->authorization;
        $headers['Accept'] = 'application/json';
        $headers['User-Agent'] = $this->userAgent;

        $body = null;
        $hasBody = \array_key_exists('body', $options) && $options['body'] !== null;
        if ($hasBody) {
            $body = self::encodeBody($options['body']);
        } elseif (\in_array($method, ['POST', 'PUT', 'PATCH'], true)) {
            // Corpo vazio explícito: o servidor rejeita POST com Content-Type JSON e sem corpo.
            $body = '{}';
        }
        if ($body !== null) {
            $headers['Content-Type'] = 'application/json';
        }

        $response = $this->send($method, $url, $headers, $body);

        return $this->decodeSuccess($response);
    }

    /**
     * Esconde a secret key de var_dump()/print_r().
     *
     * @return array<string, mixed>
     */
    public function __debugInfo(): array
    {
        return [
            'baseUrl' => $this->baseUrl,
            'timeout' => $this->timeout,
            'maxRetries' => $this->maxRetries,
            'userAgent' => $this->userAgent,
            'authorization' => '[oculto]',
        ];
    }

    public function getBaseUrl(): string
    {
        return $this->baseUrl;
    }

    /**
     * Envia com a política de retentativa: somente GET é repetido.
     *
     * @param array<string, string> $headers
     */
    private function send(string $method, string $url, array $headers, ?string $body): HttpResponse
    {
        $retryable = $method === 'GET';
        $attempt = 0;

        while (true) {
            try {
                $response = $this->transport->send($method, $url, $headers, $body, $this->timeout);
            } catch (ConnectionError $error) {
                if ($retryable && $attempt < $this->maxRetries) {
                    ($this->sleep)($this->backoff($attempt));
                    ++$attempt;
                    continue;
                }
                if (!$retryable) {
                    throw new ConnectionError(
                        $error->getMessage() . ' Resultado INCERTO: a operação pode ter sido processada. '
                        . 'Não repita às cegas; consulte pelo externalId antes de reenviar.',
                        $error->timedOut,
                        $error,
                    );
                }

                throw $error;
            }

            $status = $response->status;
            if ($status >= 200 && $status < 300) {
                return $response;
            }

            if ($retryable && $attempt < $this->maxRetries && ($status === 429 || $status >= 500)) {
                $delay = $this->retryDelay($response, $attempt);
                if ($delay !== null) {
                    ($this->sleep)($delay);
                    ++$attempt;
                    continue;
                }
            }

            throw $this->buildApiError($response);
        }
    }

    /** Segundos a esperar antes da próxima tentativa, ou null para não repetir. */
    private function retryDelay(HttpResponse $response, int $attempt): ?float
    {
        $retryAfter = self::parseRetryAfter($response->header('retry-after'));
        if ($retryAfter === null) {
            return $this->backoff($attempt);
        }

        return $retryAfter > self::MAX_RETRY_AFTER ? null : $retryAfter;
    }

    /** Backoff exponencial curto com jitter: ~0,5 s, ~1 s, ~2 s... (máx. 8 s). */
    private function backoff(int $attempt): float
    {
        $base = min(self::BACKOFF_MAX, self::BACKOFF_BASE * (2 ** $attempt));
        $jitter = $base * 0.25 * (mt_rand() / mt_getrandmax());

        return $base + $jitter;
    }

    /** Aceita segundos (`Retry-After: 3`) ou data HTTP. */
    private static function parseRetryAfter(?string $value): ?float
    {
        if ($value === null) {
            return null;
        }
        $value = trim($value);
        if ($value === '') {
            return null;
        }
        if (is_numeric($value)) {
            return max(0.0, (float) $value);
        }
        $timestamp = strtotime($value);
        if ($timestamp === false) {
            return null;
        }

        return (float) max(0, $timestamp - time());
    }

    private function decodeSuccess(HttpResponse $response): mixed
    {
        if (trim($response->body) === '') {
            return null;
        }

        try {
            return json_decode($response->body, true, 512, JSON_BIGINT_AS_STRING | JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new ApiError(
                sprintf('A API respondeu HTTP %d com um corpo que não é JSON válido.', $response->status),
                $response->status,
                $response->body,
                $response->header('x-trace-id'),
                $response->headers,
                $e,
            );
        }
    }

    private function buildApiError(HttpResponse $response): ApiError
    {
        $body = $response->body;
        $decoded = null;
        if (trim($body) !== '') {
            try {
                $decoded = json_decode($body, true, 512, JSON_BIGINT_AS_STRING | JSON_THROW_ON_ERROR);
            } catch (\JsonException) {
                $decoded = null;
            }
        }

        $traceId = $response->header('x-trace-id');
        if ($traceId === null && \is_array($decoded) && \is_string($decoded['traceId'] ?? null)) {
            $traceId = $decoded['traceId'];
        }

        return new ApiError(
            self::extractMessage($decoded, $response->status),
            $response->status,
            $decoded ?? ($body === '' ? null : $body),
            $traceId,
            $response->headers,
        );
    }

    /** A API usa `message` (string ou lista) ou `error`, conforme a rota. */
    private static function extractMessage(mixed $decoded, int $status): string
    {
        if (\is_array($decoded)) {
            foreach (['message', 'error'] as $field) {
                $value = $decoded[$field] ?? null;
                if (\is_string($value) && trim($value) !== '') {
                    return $value;
                }
                if (\is_array($value)) {
                    $parts = array_values(array_filter($value, static fn ($item): bool => \is_string($item) && $item !== ''));
                    if ($parts !== []) {
                        return implode('; ', $parts);
                    }
                }
            }
        }

        return sprintf('A API respondeu com HTTP %d.', $status);
    }

    private static function normalizeBaseUrl(string $baseUrl): string
    {
        $baseUrl = trim($baseUrl);
        if ($baseUrl === '') {
            throw new \InvalidArgumentException(
                'Informe a baseUrl da API do seu ambiente (ex.: https://api.seudominio.com). Ela é obrigatória.',
            );
        }

        $parts = parse_url($baseUrl);
        $scheme = \is_array($parts) ? strtolower((string) ($parts['scheme'] ?? '')) : '';
        if (
            !\is_array($parts)
            || !\in_array($scheme, ['http', 'https'], true)
            || ($parts['host'] ?? '') === ''
            || isset($parts['query'])
            || isset($parts['fragment'])
            || isset($parts['user'])
        ) {
            throw new \InvalidArgumentException(
                'baseUrl inválida: use uma URL http(s) sem query string, ex.: https://api.seudominio.com.',
            );
        }

        return rtrim($baseUrl, '/');
    }

    /**
     * @param array<string, mixed> $query
     */
    private function buildUrl(string $path, array $query): string
    {
        $path = trim($path);
        if ($path === '' || preg_match('#^[a-z][a-z0-9+.\-]*:#i', $path) === 1 || str_starts_with($path, '//')) {
            // Nunca mandar a Authorization para outro host.
            throw new \InvalidArgumentException('Informe um caminho relativo à baseUrl, ex.: /v2/customers.');
        }
        if ($path[0] !== '/') {
            $path = '/' . $path;
        }

        $queryString = self::buildQuery($query);
        if ($queryString !== '') {
            $path .= (str_contains($path, '?') ? '&' : '?') . $queryString;
        }

        return $this->baseUrl . $path;
    }

    /**
     * Monta a query string. Booleanos viram `true`/`false` (a API compara com a
     * string "true"); null é omitido; listas repetem a chave.
     *
     * @param array<string, mixed> $query
     */
    private static function buildQuery(array $query): string
    {
        $pairs = [];
        foreach ($query as $key => $value) {
            $values = \is_array($value) ? $value : [$value];
            foreach ($values as $item) {
                if ($item === null) {
                    continue;
                }
                if (\is_bool($item)) {
                    $item = $item ? 'true' : 'false';
                } elseif ($item instanceof \Stringable || \is_scalar($item)) {
                    $item = (string) $item;
                } else {
                    throw new \InvalidArgumentException(sprintf('Valor inválido no parâmetro de query "%s".', $key));
                }
                $pairs[] = rawurlencode((string) $key) . '=' . rawurlencode($item);
            }
        }

        return implode('&', $pairs);
    }

    private static function encodeBody(mixed $body): string
    {
        if (\is_string($body)) {
            return $body; // já serializado pelo chamador
        }
        if ($body === []) {
            return '{}';
        }

        try {
            return json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new \InvalidArgumentException('Não foi possível serializar o corpo da requisição em JSON: ' . $e->getMessage(), 0, $e);
        }
    }
}
