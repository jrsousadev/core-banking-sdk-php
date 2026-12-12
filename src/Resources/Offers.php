<?php

declare(strict_types=1);

namespace CoreBanking\Resources;

/**
 * Ofertas (preços) de um produto: avulsas ou recorrentes. Rotas /v2/offers.
 * Scopes: `viewOffer` (leitura) e `manageOffer` (escrita).
 */
final class Offers extends AbstractResource
{
    private const PATH = '/v2/offers';

    /**
     * POST /v2/offers
     *
     * @param array{productId: string, name: string, amount: int, description?: string, externalId?: string, billingCycle?: string|null, billingCycleCount?: int, maxCycles?: int|null, trialDays?: int, metadata?: array<string, mixed>, ...} $params `amount` em centavos
     *
     * @return array<string, mixed>
     */
    public function create(array $params): array
    {
        return $this->call('POST', self::PATH, [], $params);
    }

    /**
     * GET /v2/offers
     *
     * @param array{productId?: string, active?: bool, kind?: 'recurring'|'oneoff'|'all', search?: string, page?: int, limit?: int} $query
     *
     * @return array<string, mixed>
     */
    public function list(array $query = []): array
    {
        return $this->call('GET', self::PATH, $query);
    }

    /**
     * GET /v2/offers/:id
     *
     * @return array<string, mixed>
     */
    public function get(string $id): array
    {
        return $this->call('GET', self::PATH . '/' . self::segment($id));
    }

    /**
     * PATCH /v2/offers/:id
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
     * DELETE /v2/offers/:id
     *
     * @return array<string, mixed>
     */
    public function delete(string $id): array
    {
        return $this->call('DELETE', self::PATH . '/' . self::segment($id));
    }
}
