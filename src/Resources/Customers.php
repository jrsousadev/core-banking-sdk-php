<?php

declare(strict_types=1);

namespace CoreBanking\Resources;

/**
 * Clientes (compradores) da sua conta. Rotas /v2/customers.
 * Scopes: `viewCustomer` (leitura) e `manageCustomer` (escrita).
 */
final class Customers extends AbstractResource
{
    private const PATH = '/v2/customers';

    /**
     * POST /v2/customers
     *
     * @param array{name: string, email: string, document: string, phone?: string, metadata?: array<string, mixed>, ...} $params
     *
     * @return array<string, mixed>
     */
    public function create(array $params): array
    {
        return $this->call('POST', self::PATH, [], $params);
    }

    /**
     * GET /v2/customers
     *
     * @param array{page?: int, limit?: int, search?: string, includeDeleted?: bool} $query `page` começa em 0
     *
     * @return array<string, mixed>
     */
    public function list(array $query = []): array
    {
        return $this->call('GET', self::PATH, $query);
    }

    /**
     * GET /v2/customers/:id
     *
     * @return array<string, mixed>
     */
    public function get(string $id): array
    {
        return $this->call('GET', self::PATH . '/' . self::segment($id));
    }

    /**
     * PATCH /v2/customers/:id (só os campos enviados mudam)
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
     * DELETE /v2/customers/:id
     *
     * @return array<string, mixed>
     */
    public function delete(string $id): array
    {
        return $this->call('DELETE', self::PATH . '/' . self::segment($id));
    }

    /**
     * Histórico completo (stats, assinaturas, faturas, pagamentos, estornos).
     * GET /v2/customers/:id/history
     *
     * @return array<string, mixed>
     */
    public function history(string $id): array
    {
        return $this->call('GET', self::PATH . '/' . self::segment($id) . '/history');
    }
}
