<?php

declare(strict_types=1);

namespace CoreBanking\Resources;

use CoreBanking\Exception\SignatureVerificationError;
use CoreBanking\Internal\CanonicalJson;

/**
 * Verificação da assinatura dos webhooks (header `x-signature`).
 *
 * Não precisa de API key: use `$client->webhooks` ou `new Webhooks()` direto
 * no endpoint que recebe os eventos.
 *
 * Qual secret usar depende do canal:
 * - endpoint V2 (cadastrado no painel): a secret DAQUELE endpoint;
 * - `postbackUrl` (V1): a chave de assinatura da conta.
 * Nunca é a secret key da API.
 *
 * Passe SEMPRE o corpo cru da requisição (`file_get_contents('php://input')`,
 * `$request->getContent()` no Laravel). Um array já decodificado perde a
 * diferença entre `{}` e `[]` e pode não bater.
 */
final class Webhooks
{
    /**
     * Confere a assinatura em tempo constante.
     *
     * @param string|array<mixed>|object $payload   corpo cru (recomendado) ou já decodificado
     * @param string|null                $signature valor do header `x-signature`
     * @param string                     $secret    secret do endpoint V2 ou chave de assinatura (V1)
     *
     * @throws \InvalidArgumentException se a secret estiver vazia
     */
    public function verifySignature(
        string|array|object $payload,
        ?string $signature,
        #[\SensitiveParameter] string $secret,
    ): bool {
        self::assertSecret($secret);

        $signature = strtolower(trim((string) $signature));
        if ($signature === '') {
            return false;
        }

        try {
            $expected = $this->computeSignature($payload, $secret);
        } catch (\JsonException|\InvalidArgumentException) {
            return false; // corpo que não é um objeto JSON nunca tem assinatura válida
        }

        return hash_equals($expected, $signature);
    }

    /**
     * Verifica a assinatura e devolve o evento decodificado.
     *
     * ```php
     * $event = $webhooks->constructEvent(
     *     file_get_contents('php://input'),
     *     $_SERVER['HTTP_X_SIGNATURE'] ?? null,
     *     getenv('WEBHOOK_SECRET'),
     * );
     * ```
     *
     * @return array<string, mixed>
     *
     * @throws SignatureVerificationError assinatura ausente ou inválida
     * @throws \InvalidArgumentException  se a secret estiver vazia
     */
    public function constructEvent(
        string $rawBody,
        ?string $signature,
        #[\SensitiveParameter] string $secret,
    ): array {
        self::assertSecret($secret);

        if ($signature === null || trim($signature) === '') {
            throw new SignatureVerificationError('Assinatura ausente: o header x-signature não foi enviado.');
        }
        if (!$this->verifySignature($rawBody, $signature, $secret)) {
            throw new SignatureVerificationError('Assinatura do webhook inválida.');
        }

        try {
            $event = json_decode($rawBody, true, 512, JSON_BIGINT_AS_STRING | JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new SignatureVerificationError('O corpo do webhook não é um JSON válido.', 0, $e);
        }
        if (!\is_array($event)) {
            throw new SignatureVerificationError('O corpo do webhook não é um objeto JSON.');
        }

        return $event;
    }

    /**
     * HMAC-SHA256 (hex minúsculo) do JSON canônico — o valor esperado no
     * header `x-signature`. Útil para testar o seu próprio endpoint.
     *
     * @param string|array<mixed>|object $payload corpo cru (recomendado) ou já decodificado
     *
     * @throws \JsonException            se o corpo cru não for JSON válido
     * @throws \InvalidArgumentException se o payload não for um objeto JSON
     */
    public function computeSignature(string|array|object $payload, #[\SensitiveParameter] string $secret): string
    {
        self::assertSecret($secret);

        return hash_hmac('sha256', CanonicalJson::forSignature($payload), $secret);
    }

    private static function assertSecret(string $secret): void
    {
        if ($secret === '') {
            throw new \InvalidArgumentException(
                'Informe a secret do webhook (secret do endpoint V2 ou chave de assinatura da conta). '
                . 'Não é a secret key da API.',
            );
        }
    }
}
