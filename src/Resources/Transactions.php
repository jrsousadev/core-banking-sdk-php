<?php

declare(strict_types=1);

namespace CoreBanking\Resources;

/**
 * Transações de entrada (cobranças): Pix, boleto, Pix+boleto, cartão por token
 * e moedas LATAM — todas pelo mesmo endpoint.
 */
final class Transactions extends AbstractResource
{
    /**
     * Cria uma cobrança. POST /transactions/v2/purchase
     *
     * Valores em CENTAVOS (inteiros). Envie sempre um `externalId` único: reusar
     * o mesmo responde 409 (a cobrança original continua valendo).
     *
     * @param array{
     *     name: string,
     *     email: string,
     *     amount: int,
     *     description: string,
     *     cpf?: string,
     *     phone?: string,
     *     responsibleDocument?: string,
     *     responsibleExternalId?: string,
     *     paymentMethod?: string,
     *     currency?: string,
     *     externalId?: string,
     *     postbackUrl?: string,
     *     referrerUrl?: string,
     *     checkoutUrl?: string,
     *     restrictPayerDocument?: bool,
     *     boletoAddress?: array<string, mixed>,
     *     creditCard?: array<string, mixed>,
     *     ...
     * } $params `paymentMethod`: PIX, BOLETO, PIX_BOLETO, CREDIT_CARD, SPEI, OXXO, BANK_TRANSFER, PSE, NEQUI, BREB, QR
     *
     * @return array<string, mixed> a transação criada (`id`, `status`, `pixCode`/`clabe`...)
     */
    public function create(array $params): array
    {
        return $this->call('POST', '/transactions/v2/purchase', [], $params);
    }

    /**
     * Busca uma transação. GET /transactions/:id
     *
     * @param string                                     $id      id interno, seu externalId ou o end2End do Pix
     * @param array{searchBy?: 'id'|'externalId'|'end2End'} $options qual campo usar na busca (padrão `id`)
     *
     * @return array<string, mixed>
     */
    public function get(string $id, array $options = []): array
    {
        return $this->call('GET', '/transactions/' . self::segment($id), self::searchQuery($options));
    }

    /**
     * Estorna uma transação aprovada. POST /transactions/refund/:transactionId
     *
     * ATENÇÃO: o estorno pela API pode estar DESATIVADO na plataforma — nesse
     * caso a API responde 403 e este método lança ApiError. Solicite o estorno
     * pelo suporte. Este método nunca é repetido automaticamente.
     *
     * @return array<string, mixed>
     */
    public function refund(string $transactionId): array
    {
        return $this->call('POST', '/transactions/refund/' . self::segment($transactionId, 'transactionId'));
    }

    /**
     * Configuração de cartão da conta (aceita cartão? tokeniza?). GET /transactions/card-config
     *
     * @return array{available: bool, tokenization?: string, tokenizationKey?: string, allowsInstallments?: bool}
     */
    public function cardConfig(): array
    {
        return $this->call('GET', '/transactions/card-config');
    }

    /**
     * @param array<string, mixed> $options
     *
     * @return array<string, mixed>
     */
    private static function searchQuery(array $options): array
    {
        return isset($options['searchBy']) ? ['searchBy' => $options['searchBy']] : [];
    }
}
