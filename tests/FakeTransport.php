<?php

declare(strict_types=1);

namespace CoreBanking\Tests;

use CoreBanking\Http\HttpResponse;
use CoreBanking\Http\HttpTransport;

/**
 * Transporte falso: devolve respostas enfileiradas e grava as requisições.
 * Nenhuma chamada de rede acontece nos testes.
 */
final class FakeTransport implements HttpTransport
{
    /** @var list<array{method: string, url: string, headers: array<string, string>, body: ?string, timeout: float}> */
    public array $requests = [];

    /** @var list<HttpResponse|\Throwable> */
    private array $queue = [];

    public function push(HttpResponse|\Throwable $next): self
    {
        $this->queue[] = $next;

        return $this;
    }

    /**
     * @param array<string, string> $headers
     */
    public function pushJson(int $status, mixed $data, array $headers = []): self
    {
        $body = json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        return $this->push(new HttpResponse($status, $headers + ['Content-Type' => 'application/json'], $body));
    }

    public function send(string $method, string $url, array $headers, ?string $body, float $timeout): HttpResponse
    {
        $this->requests[] = [
            'method' => $method,
            'url' => $url,
            'headers' => $headers,
            'body' => $body,
            'timeout' => $timeout,
        ];

        if ($this->queue === []) {
            throw new \LogicException('FakeTransport: nenhuma resposta enfileirada para ' . $method . ' ' . $url);
        }

        $next = array_shift($this->queue);
        if ($next instanceof \Throwable) {
            throw $next;
        }

        return $next;
    }

    /**
     * @return array{method: string, url: string, headers: array<string, string>, body: ?string, timeout: float}
     */
    public function lastRequest(): array
    {
        if ($this->requests === []) {
            throw new \LogicException('FakeTransport: nenhuma requisição enviada.');
        }

        return $this->requests[\count($this->requests) - 1];
    }
}
