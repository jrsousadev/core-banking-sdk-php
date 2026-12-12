<?php

declare(strict_types=1);

namespace CoreBanking\Resources;

/**
 * Contas de recebimento fixas (CLABE no México, chave Pix no Brasil).
 */
final class ReceiverAccounts extends AbstractResource
{
    /**
     * Lista as contas de recebimento. GET /receiver-accounts
     *
     * @return array{result: list<array<string, mixed>>}
     */
    public function list(): array
    {
        return $this->call('GET', '/receiver-accounts');
    }

    /**
     * Gera uma conta de recebimento nova. POST /receiver-accounts
     *
     * IRREVERSÍVEL do lado do banco: a conta não pode ser apagada de lá.
     *
     * @param array{label: string} $params `label` é obrigatório
     *
     * @return array<string, mixed>
     */
    public function create(array $params): array
    {
        return $this->call('POST', '/receiver-accounts', [], $params);
    }

    /**
     * Remove o VÍNCULO da conta com você (a conta continua existindo no banco;
     * pagamentos enviados a ela deixam de ser creditados). DELETE /receiver-accounts/:id
     *
     * @return array<string, mixed>
     */
    public function delete(string $id): array
    {
        return $this->call('DELETE', '/receiver-accounts/' . self::segment($id));
    }
}
