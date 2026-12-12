<?php

declare(strict_types=1);

namespace CoreBanking\Resources;

/**
 * Cupons de desconto. Rotas /v2/coupons.
 * Scopes: `viewCoupon` (leitura) e `manageCoupon` (escrita).
 */
final class Coupons extends AbstractResource
{
    private const PATH = '/v2/coupons';

    /**
     * POST /v2/coupons
     *
     * @param array{code: string, discountType: 'PERCENTAGE'|'FIXED', discountValue: int, description?: string, maxUses?: int|null, validFrom?: string, validUntil?: string, minPurchaseAmount?: int|null, offerIds?: list<string>, metadata?: array<string, mixed>, ...} $params
     *
     * @return array<string, mixed>
     */
    public function create(array $params): array
    {
        return $this->call('POST', self::PATH, [], $params);
    }

    /**
     * GET /v2/coupons
     *
     * @param array{status?: 'ACTIVE'|'PAUSED'|'ARCHIVED', search?: string, page?: int, limit?: int, includeDeleted?: bool} $query
     *
     * @return array<string, mixed>
     */
    public function list(array $query = []): array
    {
        return $this->call('GET', self::PATH, $query);
    }

    /**
     * GET /v2/coupons/:id
     *
     * @return array<string, mixed>
     */
    public function get(string $id): array
    {
        return $this->call('GET', self::PATH . '/' . self::segment($id));
    }

    /**
     * PATCH /v2/coupons/:id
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
     * Arquiva o cupom. DELETE /v2/coupons/:id
     *
     * @return array<string, mixed>
     */
    public function delete(string $id): array
    {
        return $this->call('DELETE', self::PATH . '/' . self::segment($id));
    }

    /**
     * POST /v2/coupons/:id/pause
     *
     * @return array<string, mixed>
     */
    public function pause(string $id): array
    {
        return $this->call('POST', self::PATH . '/' . self::segment($id) . '/pause');
    }

    /**
     * POST /v2/coupons/:id/resume
     *
     * @return array<string, mixed>
     */
    public function resume(string $id): array
    {
        return $this->call('POST', self::PATH . '/' . self::segment($id) . '/resume');
    }

    /**
     * Usos do cupom. GET /v2/coupons/:id/redemptions
     *
     * @param array{page?: int, limit?: int} $query
     *
     * @return array<string, mixed>
     */
    public function redemptions(string $id, array $query = []): array
    {
        return $this->call('GET', self::PATH . '/' . self::segment($id) . '/redemptions', $query);
    }
}
