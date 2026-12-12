<?php

declare(strict_types=1);

namespace CoreBanking\Exception;

/**
 * A assinatura do webhook está ausente ou não confere com o corpo recebido.
 *
 * Responda 400/401 ao remetente e NÃO processe o evento.
 */
class SignatureVerificationError extends CoreBankingException
{
}
