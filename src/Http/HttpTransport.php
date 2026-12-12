<?php

declare(strict_types=1);

namespace CoreBanking\Http;

use CoreBanking\Exception\ConnectionError;

/**
 * Camada de transporte HTTP. A implementação padrão é {@see CurlTransport};
 * injete a sua (ou um falso, nos testes) pela opção `transport` do Client.
 *
 * O transporte só envia UMA requisição e devolve a resposta, seja qual for o
 * status HTTP. Retentativas, autenticação e tratamento de erro HTTP ficam no
 * Client.
 */
interface HttpTransport
{
    /**
     * @param string                $method  método HTTP em maiúsculas (GET, POST, PATCH, DELETE...)
     * @param string                $url     URL absoluta, já com a query string
     * @param array<string, string> $headers nome => valor
     * @param string|null           $body    corpo já serializado (JSON) ou null
     * @param float                 $timeout tempo limite total, em segundos
     *
     * @throws ConnectionError em falha de rede, TLS ou timeout
     */
    public function send(string $method, string $url, array $headers, ?string $body, float $timeout): HttpResponse;
}
