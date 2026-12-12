<?php

declare(strict_types=1);

namespace CoreBanking\Resources;

/**
 * Assinaturas (cobrança recorrente). Rotas /v2/subscriptions.
 * Scopes: `viewSubscription` (leitura) e `manageSubscription` (escrita).
 */
final class Subscriptions extends AbstractResource
{
    private const PATH = '/v2/subscriptions';

    /**
     * POST /v2/subscriptions
     *
     * @param array{customerId: string, offerId?: string, amount?: int, description?: string, billingCycle?: 'DAILY'|'WEEKLY'|'MONTHLY'|'QUARTERLY'|'SEMIANNUAL'|'YEARLY', chargeNow?: bool, paymentMethods?: list<string>, metadata?: array<string, mixed>, ...} $params
     *
     * @return array<string, mixed>
     */
    public function create(array $params): array
    {
        return $this->call('POST', self::PATH, [], $params);
    }

    /**
     * GET /v2/subscriptions
     *
     * @param array{status?: 'ACTIVE'|'TRIAL'|'PAST_DUE'|'PAUSED'|'CANCELED'|'EXPIRED', customerId?: string, offerId?: string, page?: int, limit?: int} $query
     *
     * @return array<string, mixed>
     */
    public function list(array $query = []): array
    {
        return $this->call('GET', self::PATH, $query);
    }

    /**
     * GET /v2/subscriptions/:id
     *
     * @return array<string, mixed>
     */
    public function get(string $id): array
    {
        return $this->call('GET', self::PATH . '/' . self::segment($id));
    }

    /**
     * PATCH /v2/subscriptions/:id
     *
     * @param array<string, mixed> $params
     *
     * @return array<string, mixed>
     */
    public function update(string $id, array $params): array
    {
        return $this->call('PATCH', self::PATH . '/' . self::segment($id), [], $params);
    }

    /**
     * POST /v2/subscriptions/:id/pause
     *
     * @return array<string, mixed>
     */
    public function pause(string $id): array
    {
        return $this->call('POST', self::PATH . '/' . self::segment($id) . '/pause');
    }

    /**
     * POST /v2/subscriptions/:id/resume
     *
     * @return array<string, mixed>
     */
    public function resume(string $id): array
    {
        return $this->call('POST', self::PATH . '/' . self::segment($id) . '/resume');
    }

    /**
     * Cancela de vez (não pode ser desfeito) e cancela em cascata as faturas
     * PENDING/OVERDUE/DRAFT. POST /v2/subscriptions/:id/cancel
     *
     * @param array{reason?: string} $params
     *
     * @return array<string, mixed>
     */
    public function cancel(string $id, array $params = []): array
    {
        return $this->call('POST', self::PATH . '/' . self::segment($id) . '/cancel', [], $params);
    }

    /**
     * Faturas da assinatura. GET /v2/subscriptions/:id/invoices
     *
     * @param array{page?: int, limit?: int} $query
     *
     * @return array<string, mixed>
     */
    public function invoices(string $id, array $query = []): array
    {
        return $this->call('GET', self::PATH . '/' . self::segment($id) . '/invoices', $query);
    }
}
