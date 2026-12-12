<?php

declare(strict_types=1);

namespace CoreBanking\Resources;

/**
 * Links de pagamento. Rotas /v2/quick-links.
 * Scopes: `viewQuickLink` (leitura) e `manageQuickLink` (escrita).
 */
final class QuickLinks extends AbstractResource
{
    private const PATH = '/v2/quick-links';

    /**
     * POST /v2/quick-links
     *
     * @param array{name: string, slug: string, amount: int, description?: string|null, validFrom?: string, validUntil?: string, maxUses?: int|null, metadata?: array<string, mixed>, ...} $params `amount` em centavos
     *
     * @return array<string, mixed>
     */
    public function create(array $params): array
    {
        return $this->call('POST', self::PATH, [], $params);
    }

    /**
     * GET /v2/quick-links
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
     * GET /v2/quick-links/:id
     *
     * @return array<string, mixed>
     */
    public function get(string $id): array
    {
        return $this->call('GET', self::PATH . '/' . self::segment($id));
    }

    /**
     * PATCH /v2/quick-links/:id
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
     * Arquiva o link. DELETE /v2/quick-links/:id
     *
     * @return array<string, mixed>
     */
    public function delete(string $id): array
    {
        return $this->call('DELETE', self::PATH . '/' . self::segment($id));
    }

    /**
     * POST /v2/quick-links/:id/pause
     *
     * @return array<string, mixed>
     */
    public function pause(string $id): array
    {
        return $this->call('POST', self::PATH . '/' . self::segment($id) . '/pause');
    }

    /**
     * POST /v2/quick-links/:id/resume
     *
     * @return array<string, mixed>
     */
    public function resume(string $id): array
    {
        return $this->call('POST', self::PATH . '/' . self::segment($id) . '/resume');
    }

    /**
     * Cria uma cópia do link (datas de validade zeradas). POST /v2/quick-links/:id/duplicate
     *
     * @param array{name?: string, slug?: string} $params sobrescritas opcionais
     *
     * @return array<string, mixed>
     */
    public function duplicate(string $id, array $params = []): array
    {
        return $this->call('POST', self::PATH . '/' . self::segment($id) . '/duplicate', [], $params);
    }

    /**
     * Transações geradas pelo link. GET /v2/quick-links/:id/transactions
     *
     * @param array{page?: int, limit?: int} $query
     *
     * @return array<string, mixed>
     */
    public function transactions(string $id, array $query = []): array
    {
        return $this->call('GET', self::PATH . '/' . self::segment($id) . '/transactions', $query);
    }
}
