<?php

declare(strict_types=1);

namespace CoreBanking\Resources;

/**
 * Produtos do catálogo. Rotas /v2/products.
 * Scopes: `viewProduct` (leitura) e `manageProduct` (escrita).
 */
final class Products extends AbstractResource
{
    private const PATH = '/v2/products';

    /**
     * POST /v2/products
     *
     * @param array{name: string, description?: string, externalId?: string, metadata?: array<string, mixed>, ...} $params
     *
     * @return array<string, mixed>
     */
    public function create(array $params): array
    {
        return $this->call('POST', self::PATH, [], $params);
    }

    /**
     * GET /v2/products
     *
     * @param array{active?: bool, search?: string, page?: int, limit?: int, includeDeleted?: bool} $query `page` começa em 0
     *
     * @return array<string, mixed>
     */
    public function list(array $query = []): array
    {
        return $this->call('GET', self::PATH, $query);
    }

    /**
     * GET /v2/products/:id
     *
     * @return array<string, mixed>
     */
    public function get(string $id): array
    {
        return $this->call('GET', self::PATH . '/' . self::segment($id));
    }

    /**
     * PATCH /v2/products/:id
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
     * DELETE /v2/products/:id
     *
     * @return array<string, mixed>
     */
    public function delete(string $id): array
    {
        return $this->call('DELETE', self::PATH . '/' . self::segment($id));
    }

    /**
     * Ofertas do produto. GET /v2/products/:id/offers
     *
     * @param array{active?: bool, page?: int, limit?: int} $query
     *
     * @return array<string, mixed>
     */
    public function listOffers(string $id, array $query = []): array
    {
        return $this->call('GET', self::PATH . '/' . self::segment($id) . '/offers', $query);
    }
}
