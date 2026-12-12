<?php

declare(strict_types=1);

namespace CoreBanking\Exception;

/**
 * Base de todos os erros lançados pelo SDK.
 *
 * Capture esta classe para tratar qualquer falha do SDK num único `catch`.
 * Erros de uso (parâmetro inválido no construtor, id vazio etc.) são
 * `\InvalidArgumentException` e NÃO herdam desta classe.
 */
class CoreBankingException extends \RuntimeException
{
}
