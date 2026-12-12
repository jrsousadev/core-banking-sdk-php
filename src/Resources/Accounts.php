<?php

declare(strict_types=1);

namespace CoreBanking\Resources;

/**
 * Saldo da conta e liquidações de câmbio. Valores em centavos.
 */
final class Accounts extends AbstractResource
{
    /**
     * Saldo (um bloco só, sem moeda). GET /accounts/balance
     *
     * Conta multi-moeda: prefira {@see balances()}.
     *
     * @return array{balance: int, balanceCreditCard?: int, pendingBalance?: int, garanteeBalance?: int, precautionaryBlock?: int, chargebackAnalysis?: int}
     */
    public function balance(): array
    {
        return $this->call('GET', '/accounts/balance');
    }

    /**
     * Saldo separado por moeda. GET /accounts/balances
     *
     * @return array{result: list<array<string, mixed>>}
     */
    public function balances(): array
    {
        return $this->call('GET', '/accounts/balances');
    }

    /**
     * Liquidações de câmbio (mais recentes primeiro). GET /accounts/conversions
     *
     * @param array{limit?: int} $query `limit` padrão 50, máximo 200
     *
     * @return array{result: list<array<string, mixed>>}
     */
    public function conversions(array $query = []): array
    {
        return $this->call('GET', '/accounts/conversions', $query);
    }
}
