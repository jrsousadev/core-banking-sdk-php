<?php

declare(strict_types=1);

namespace CoreBanking\Http;

/**
 * Resposta HTTP crua devolvida por um {@see HttpTransport}.
 */
final class HttpResponse
{
    /** @var array<string, string> nomes de header em minúsculas */
    public readonly array $headers;

    /**
     * @param array<string, string> $headers nome => valor (qualquer capitalização)
     */
    public function __construct(
        public readonly int $status,
        array $headers = [],
        public readonly string $body = '',
    ) {
        $normalized = [];
        foreach ($headers as $name => $value) {
            $normalized[strtolower((string) $name)] = (string) $value;
        }
        $this->headers = $normalized;
    }

    /** Valor do header (nome sem diferenciar maiúsculas) ou null. */
    public function header(string $name): ?string
    {
        return $this->headers[strtolower($name)] ?? null;
    }
}
