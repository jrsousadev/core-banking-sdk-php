<?php

declare(strict_types=1);

namespace CoreBanking\Resources;

use CoreBanking\Client;

/**
 * Base dos recursos da API. Cada método devolve o JSON da resposta já
 * decodificado como array associativo.
 *
 * @internal
 */
abstract class AbstractResource
{
    public function __construct(protected readonly Client $client)
    {
    }

    /**
     * @param array<string, mixed> $query
     *
     * @return array<string, mixed>
     */
    protected function call(string $method, string $path, array $query = [], mixed $body = null): array
    {
        $options = ['query' => $query];
        if ($body !== null) {
            $options['body'] = $body;
        }

        $result = $this->client->request($method, $path, $options);
        if ($result === null) {
            return [];
        }

        return \is_array($result) ? $result : ['value' => $result];
    }

    /**
     * Codifica um segmento de caminho (id, externalId...). Impede que um valor
     * com `/`, `?` ou `..` mude a rota chamada.
     */
    protected static function segment(string|int $value, string $name = 'id'): string
    {
        $value = (string) $value;
        if (trim($value) === '') {
            throw new \InvalidArgumentException(sprintf('O parâmetro "%s" é obrigatório.', $name));
        }

        return rawurlencode($value);
    }
}
