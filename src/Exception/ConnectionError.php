<?php

declare(strict_types=1);

namespace CoreBanking\Exception;

/**
 * Falha de rede: DNS, conexão recusada, TLS, timeout ou resposta interrompida.
 *
 * ATENÇÃO: em POST/PUT/PATCH/DELETE o resultado é INCERTO — a API pode ter
 * processado a operação antes de a conexão cair. Não repita às cegas:
 * consulte pelo `externalId` (ex.: `transactions->get($externalId, ['searchBy' => 'externalId'])`
 * ou `withdraws->get($externalId, ['searchBy' => 'externalId'])`) antes de reenviar.
 */
class ConnectionError extends CoreBankingException
{
    public function __construct(
        string $message,
        public readonly bool $timedOut = false,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }

    /** A falha foi por tempo limite excedido (opção `timeout`). */
    public function isTimeout(): bool
    {
        return $this->timedOut;
    }
}
