<?php

declare(strict_types=1);

namespace CoreBanking\Tests;

use CoreBanking\Exception\SignatureVerificationError;
use CoreBanking\Internal\CanonicalJson;
use CoreBanking\Resources\Webhooks;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Assinatura de webhook: os vetores foram gerados com node a partir do
 * algoritmo real do servidor (signature.service.ts), então o PHP tem que
 * chegar byte a byte ao mesmo JSON canônico e ao mesmo HMAC.
 */
final class WebhooksTest extends \PHPUnit\Framework\TestCase
{
    /**
     * Vetor compartilhado entre os SDKs (Node, Python e PHP). Cópia de
     * test-vectors/webhook.json do monorepo, para o pacote PHP testar sozinho;
     * a CI do monorepo confere que as cópias são idênticas.
     */
    private const SHARED_VECTOR = __DIR__ . '/fixtures/webhook-vector.json';

    /** Vetores extras de casos de borda (gerados por fixtures/generate-canonical-vectors.js). */
    private const CANONICAL_VECTORS = __DIR__ . '/fixtures/canonical-vectors.json';

    /**
     * @return array{secret: string, rawBody: string, canonical: string, expectedSignature: string}
     */
    private static function sharedVector(): array
    {
        if (!is_file(self::SHARED_VECTOR)) {
            self::markTestSkipped(
                'Vetor compartilhado não encontrado em tests/fixtures/webhook-vector.json.',
            );
        }

        /** @var array{secret: string, rawBody: string, canonical: string, expectedSignature: string} $vector */
        $vector = json_decode((string) file_get_contents(self::SHARED_VECTOR), true, 512, JSON_THROW_ON_ERROR);

        return $vector;
    }

    public function testVetorCompartilhadoJsonCanonico(): void
    {
        $vector = self::sharedVector();

        self::assertSame($vector['canonical'], CanonicalJson::forSignature($vector['rawBody']));
    }

    public function testVetorCompartilhadoAssinatura(): void
    {
        $vector = self::sharedVector();
        $webhooks = new Webhooks();

        self::assertSame($vector['expectedSignature'], $webhooks->computeSignature($vector['rawBody'], $vector['secret']));
        self::assertTrue($webhooks->verifySignature($vector['rawBody'], $vector['expectedSignature'], $vector['secret']));
    }

    public function testVetorCompartilhadoComPayloadJaDecodificado(): void
    {
        $vector = self::sharedVector();
        $webhooks = new Webhooks();

        $asArray = json_decode($vector['rawBody'], true, 512, JSON_THROW_ON_ERROR);
        $asObject = json_decode($vector['rawBody'], false, 512, JSON_THROW_ON_ERROR);

        self::assertTrue($webhooks->verifySignature($asArray, $vector['expectedSignature'], $vector['secret']));
        self::assertTrue($webhooks->verifySignature($asObject, $vector['expectedSignature'], $vector['secret']));
    }

    public function testVetorCompartilhadoConstructEvent(): void
    {
        $vector = self::sharedVector();

        $event = (new Webhooks())->constructEvent($vector['rawBody'], $vector['expectedSignature'], $vector['secret']);

        self::assertSame('transaction.paid', $event['event']);
        self::assertSame(15990, $event['data']['amount']);
        // O evento devolvido é o corpo inteiro, inclusive o campo signature.
        self::assertArrayHasKey('signature', $event);
    }

    public function testCorpoAlteradoNaoBate(): void
    {
        $vector = self::sharedVector();
        $tampered = str_replace('"amount":15990', '"amount":15991', $vector['rawBody']);

        self::assertNotSame($vector['rawBody'], $tampered);
        self::assertFalse((new Webhooks())->verifySignature($tampered, $vector['expectedSignature'], $vector['secret']));
    }

    public function testSecretErradaNaoBate(): void
    {
        $vector = self::sharedVector();

        self::assertFalse((new Webhooks())->verifySignature($vector['rawBody'], $vector['expectedSignature'], 'outra-secret'));
    }

    public function testCampoSignatureDoTopoNaoEntraNaAssinatura(): void
    {
        $vector = self::sharedVector();
        $otherSignatureField = str_replace(
            '"signature":"0000000000000000000000000000000000000000000000000000000000000000"',
            '"signature":"qualquer-outro-valor"',
            $vector['rawBody'],
        );

        self::assertNotSame($vector['rawBody'], $otherSignatureField);
        self::assertTrue((new Webhooks())->verifySignature($otherSignatureField, $vector['expectedSignature'], $vector['secret']));
    }

    public function testHeaderEmMaiusculasEComEspacosAindaBate(): void
    {
        $vector = self::sharedVector();

        self::assertTrue((new Webhooks())->verifySignature(
            $vector['rawBody'],
            '  ' . strtoupper($vector['expectedSignature']) . "\n",
            $vector['secret'],
        ));
    }

    /**
     * @return iterable<string, array{0: string, 1: string, 2: string, 3: string}>
     */
    public static function canonicalVectors(): iterable
    {
        /** @var array{secret: string, cases: list<array{name: string, rawBody: string, canonical: string, signature: string}>} $data */
        $data = json_decode((string) file_get_contents(self::CANONICAL_VECTORS), true, 512, JSON_THROW_ON_ERROR);

        foreach ($data['cases'] as $case) {
            yield $case['name'] => [$case['rawBody'], $case['canonical'], $case['signature'], $data['secret']];
        }
    }

    #[DataProvider('canonicalVectors')]
    public function testCasosDeBorda(string $rawBody, string $canonical, string $signature, string $secret): void
    {
        self::assertSame($canonical, CanonicalJson::forSignature($rawBody));

        $webhooks = new Webhooks();
        self::assertSame($signature, $webhooks->computeSignature($rawBody, $secret));
        self::assertTrue($webhooks->verifySignature($rawBody, $signature, $secret));
    }

    public function testAssinaturaVaziaOuAusente(): void
    {
        $webhooks = new Webhooks();

        self::assertFalse($webhooks->verifySignature('{"a":1}', '', 'secret'));
        self::assertFalse($webhooks->verifySignature('{"a":1}', null, 'secret'));
    }

    public function testCorpoInvalidoNuncaBate(): void
    {
        $webhooks = new Webhooks();

        self::assertFalse($webhooks->verifySignature('não é json', str_repeat('a', 64), 'secret'));
        self::assertFalse($webhooks->verifySignature('[1,2,3]', str_repeat('a', 64), 'secret'));
        self::assertFalse($webhooks->verifySignature('"texto"', str_repeat('a', 64), 'secret'));
    }

    public function testSecretVaziaELancada(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        (new Webhooks())->verifySignature('{"a":1}', str_repeat('a', 64), '');
    }

    public function testConstructEventSemHeaderLanca(): void
    {
        $this->expectException(SignatureVerificationError::class);
        $this->expectExceptionMessage('x-signature');

        (new Webhooks())->constructEvent('{"a":1}', null, 'secret');
    }

    public function testConstructEventComAssinaturaInvalidaLanca(): void
    {
        $this->expectException(SignatureVerificationError::class);

        (new Webhooks())->constructEvent('{"a":1}', str_repeat('0', 64), 'secret');
    }

    public function testComputeSignatureBateComHmacDoJsonCanonico(): void
    {
        $raw = '{"z":1,"a":{"c":[3,{"y":2,"x":1}],"b":"/ç"}}';
        $expectedCanonical = '{"a":{"b":"/ç","c":[3,{"x":1,"y":2}]},"z":1}';

        self::assertSame($expectedCanonical, CanonicalJson::forSignature($raw));
        self::assertSame(
            hash_hmac('sha256', $expectedCanonical, 'segredo'),
            (new Webhooks())->computeSignature($raw, 'segredo'),
        );
    }
}
