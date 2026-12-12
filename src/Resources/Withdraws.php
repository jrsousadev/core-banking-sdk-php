<?php

declare(strict_types=1);

namespace CoreBanking\Resources;

/**
 * Saques (cash-out): Pix por chave, pagamento de QR Code e cripto.
 *
 * NUNCA repetidos automaticamente. Em timeout/5xx o resultado é INCERTO:
 * consulte com `get($externalId, ['searchBy' => 'externalId'])` antes de
 * reenviar. Reenviar o MESMO saque com o MESMO `externalId` devolve o saque
 * original (`idempotentReplay: true`), sem debitar de novo.
 */
final class Withdraws extends AbstractResource
{
    /**
     * Saque Pix por chave. POST /withdraws/cash-out
     *
     * @param array{
     *     amount: int,
     *     pixKey: string,
     *     pixType: 'CPF'|'CNPJ'|'PHONE'|'EMAIL'|'RANDOM',
     *     document?: string,
     *     restrictReceiverDocument?: bool,
     *     externalId?: string,
     *     postbackUrl?: string,
     *     ...
     * } $params `amount` em centavos
     *
     * @return array<string, mixed> o saque (`status` inicial `WITHDRAW_REQUEST`)
     */
    public function createPix(array $params): array
    {
        return $this->call('POST', '/withdraws/cash-out', [], $params);
    }

    /**
     * Paga um QR Code Pix (BR Code copia-e-cola). POST /withdraws/cash-out/qrc
     *
     * @param array{copyAndPaste: string, amount: int, externalId?: string, postbackUrl?: string, ...} $params
     *
     * @return array<string, mixed>
     */
    public function createFromQrCode(array $params): array
    {
        return $this->call('POST', '/withdraws/cash-out/qrc', [], $params);
    }

    /**
     * Saque em criptomoeda (liquidação manual). POST /withdraws/crypto
     *
     * @param array{amount: int, network: string, asset: string, wallet: string, ...} $params `amount` em centavos de BRL
     *
     * @return array<string, mixed> o saque (`status` inicial `WITHDRAW_PROCESSING`)
     */
    public function createCrypto(array $params): array
    {
        return $this->call('POST', '/withdraws/crypto', [], $params);
    }

    /**
     * Busca um saque. GET /withdraws/collect/:withdrawId
     *
     * @param string                                        $withdrawId id interno, seu externalId ou o end2End
     * @param array{searchBy?: 'id'|'externalId'|'end2End'} $options    qual campo usar na busca (padrão `id`)
     *
     * @return array<string, mixed>
     */
    public function get(string $withdrawId, array $options = []): array
    {
        $query = isset($options['searchBy']) ? ['searchBy' => $options['searchBy']] : [];

        return $this->call('GET', '/withdraws/collect/' . self::segment($withdrawId, 'withdrawId'), $query);
    }
}
