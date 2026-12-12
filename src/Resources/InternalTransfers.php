<?php

declare(strict_types=1);

namespace CoreBanking\Resources;

/**
 * Transferências entre contas da plataforma (sem passar pela rede de pagamentos).
 */
final class InternalTransfers extends AbstractResource
{
    /**
     * Confere a conta de destino (nome e documento mascarado) antes de transferir.
     * GET /internal-transfers/resolve/:accountNumber
     *
     * @return array<string, mixed>
     */
    public function resolve(int|string $accountNumber): array
    {
        return $this->call('GET', '/internal-transfers/resolve/' . self::segment($accountNumber, 'accountNumber'));
    }

    /**
     * Transfere saldo. POST /internal-transfers
     *
     * A taxa é cobrada por cima: a origem é debitada em `amount + fee`.
     *
     * @param array{toAccountNumber: int, amount: int, description?: string} $params `amount` em centavos
     *
     * @return array<string, mixed>
     */
    public function create(array $params): array
    {
        return $this->call('POST', '/internal-transfers', [], $params);
    }
}
