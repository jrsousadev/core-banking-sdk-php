<?php

declare(strict_types=1);

namespace CoreBanking\Resources;

/**
 * Faturas. Rotas /v2/invoices.
 * Scopes: `viewInvoice` (leitura) e `manageInvoice` (escrita).
 */
final class Invoices extends AbstractResource
{
    private const PATH = '/v2/invoices';

    /**
     * POST /v2/invoices
     *
     * @param array{description: string, amount: int, dueDate: string, customerId?: string|null, subscriptionId?: string, items?: list<array<string, mixed>>, expiresAt?: string, paymentMethods?: list<string>, metadata?: array<string, mixed>, ...} $params `amount` em centavos
     *
     * @return array<string, mixed>
     */
    public function create(array $params): array
    {
        return $this->call('POST', self::PATH, [], $params);
    }

    /**
     * GET /v2/invoices
     *
     * @param array{status?: 'DRAFT'|'PENDING'|'PAID'|'OVERDUE'|'REFUNDED'|'CANCELED'|'EXPIRED', customerId?: string, subscriptionId?: string, startDate?: string, endDate?: string, search?: string, page?: int, limit?: int} $query
     *
     * @return array<string, mixed>
     */
    public function list(array $query = []): array
    {
        return $this->call('GET', self::PATH, $query);
    }

    /**
     * GET /v2/invoices/:id
     *
     * @return array<string, mixed>
     */
    public function get(string $id): array
    {
        return $this->call('GET', self::PATH . '/' . self::segment($id));
    }

    /**
     * PATCH /v2/invoices/:id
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
     * POST /v2/invoices/:id/cancel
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
     * POST /v2/invoices/:id/mark-refunded
     *
     * @deprecated Desativado na plataforma: a API responde 410 e este método
     * lança ApiError. O status REFUNDED da fatura é aplicado sozinho quando o
     * estorno é concluído; para estornar, fale com o suporte. Mantido só por
     * compatibilidade.
     *
     * @param array{refundedAmount: int} $params centavos
     *
     * @return array<string, mixed>
     */
    public function markRefunded(string $id, array $params): array
    {
        return $this->call('POST', self::PATH . '/' . self::segment($id) . '/mark-refunded', [], $params);
    }

    /**
     * Reenfileira uma notificação ao cliente da fatura.
     * POST /v2/invoices/:id/notifications/resend
     *
     * @param array{type: 'INVOICE_CREATED'|'INVOICE_REMINDER'|'INVOICE_OVERDUE'|'INVOICE_PAID'|'INVOICE_CANCELED', channel?: string} $params `channel` padrão `EMAIL`
     *
     * @return array<string, mixed>
     */
    public function resendNotifications(string $id, array $params): array
    {
        return $this->call('POST', self::PATH . '/' . self::segment($id) . '/notifications/resend', [], $params);
    }

    /**
     * Métricas agregadas. GET /v2/invoices/metrics
     *
     * @param array{period?: '7d'|'30d'|'90d'|'mtd'} $query
     *
     * @return array<string, mixed>
     */
    public function metrics(array $query = []): array
    {
        return $this->call('GET', self::PATH . '/metrics', $query);
    }
}
