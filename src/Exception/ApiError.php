<?php

declare(strict_types=1);

namespace CoreBanking\Exception;

/**
 * A API respondeu com status HTTP fora da faixa 2xx (ou com um 2xx que não é
 * JSON válido).
 *
 * - `status`  — status HTTP da resposta (também disponível em `getCode()`).
 * - `getMessage()` — mensagem devolvida pela API (`message` ou `error` do corpo).
 * - `body`    — corpo decodificado (array) ou o texto cru, se não for JSON.
 * - `traceId` — header `x-trace-id` da resposta; informe ao suporte.
 *
 * Como interpretar (veja o README):
 * - 4xx rápido = recusa definitiva (validação, saldo insuficiente, IP não autorizado);
 * - 409 em transação = `externalId` já usado, a cobrança original existe;
 * - 5xx em POST = resultado INCERTO, reconcilie por `externalId`.
 */
class ApiError extends CoreBankingException
{
    /**
     * @param mixed                 $body    corpo decodificado (array) ou texto cru
     * @param array<string, string> $headers headers da resposta (nomes em minúsculas)
     */
    public function __construct(
        string $message,
        public readonly int $status,
        public readonly mixed $body = null,
        public readonly ?string $traceId = null,
        public readonly array $headers = [],
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, $status, $previous);
    }

    public function getStatus(): int
    {
        return $this->status;
    }

    public function getBody(): mixed
    {
        return $this->body;
    }

    public function getTraceId(): ?string
    {
        return $this->traceId;
    }

    /** Valor de um header da resposta (nome sem diferenciar maiúsculas). */
    public function getHeader(string $name): ?string
    {
        return $this->headers[strtolower($name)] ?? null;
    }
}
