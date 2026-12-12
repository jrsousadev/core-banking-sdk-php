<?php

declare(strict_types=1);

namespace CoreBanking\Tests;

use CoreBanking\Client;
use CoreBanking\Http\HttpResponse;

final class ClientTest extends TestCase
{
    public function testBaseUrlEObrigatoria(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('baseUrl');

        new Client(self::SECRET_KEY, '', ['transport' => $this->transport]);
    }

    public function testBaseUrlPrecisaSerHttp(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Client(self::SECRET_KEY, 'ftp://api.exemplo.test', ['transport' => $this->transport]);
    }

    public function testBaseUrlSemQueryString(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Client(self::SECRET_KEY, 'https://api.exemplo.test?x=1', ['transport' => $this->transport]);
    }

    public function testSecretKeyEObrigatoria(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Client('   ', self::BASE_URL, ['transport' => $this->transport]);
    }

    public function testOpcaoDesconhecidaFalha(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('max_retries');

        new Client(self::SECRET_KEY, self::BASE_URL, ['transport' => $this->transport, 'max_retries' => 1]);
    }

    public function testTimeoutInvalido(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->client(['timeout' => 0]);
    }

    public function testMaxRetriesInvalido(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->client(['maxRetries' => -1]);
    }

    public function testEnviaAutenticacaoBasicUserAgentEAccept(): void
    {
        $this->transport->pushJson(200, ['balance' => 150000]);

        $this->client()->accounts->balance();

        $request = $this->transport->lastRequest();
        self::assertSame('GET', $request['method']);
        self::assertSame(self::BASE_URL . '/accounts/balance', $request['url']);
        self::assertSame('Basic ' . base64_encode('secret:' . self::SECRET_KEY), $request['headers']['Authorization']);
        self::assertSame('application/json', $request['headers']['Accept']);
        self::assertSame('core-banking-sdk-php/' . Client::VERSION, $request['headers']['User-Agent']);
        self::assertArrayNotHasKey('Content-Type', $request['headers']);
        self::assertNull($request['body']);
        self::assertSame(Client::DEFAULT_TIMEOUT, $request['timeout']);
    }

    public function testUserAgentPersonalizadoEAnexado(): void
    {
        $this->transport->pushJson(200, []);

        $this->client(['userAgent' => 'minha-loja/2.0'])->accounts->balance();

        self::assertSame(
            'core-banking-sdk-php/' . Client::VERSION . ' minha-loja/2.0',
            $this->transport->lastRequest()['headers']['User-Agent'],
        );
    }

    public function testTimeoutPersonalizadoChegaAoTransporte(): void
    {
        $this->transport->pushJson(200, []);

        $this->client(['timeout' => 5])->accounts->balance();

        self::assertSame(5.0, $this->transport->lastRequest()['timeout']);
    }

    public function testBarraFinalDaBaseUrlERemovida(): void
    {
        $this->transport->pushJson(200, []);
        $client = new Client(self::SECRET_KEY, 'https://api.exemplo.test/', ['transport' => $this->transport]);

        $client->accounts->balances();

        self::assertSame('https://api.exemplo.test/accounts/balances', $this->transport->lastRequest()['url']);
    }

    public function testSecretKeyNaoApareceEmDump(): void
    {
        $client = $this->client();

        $dump = print_r($client, true);
        $base64 = base64_encode('secret:' . self::SECRET_KEY);

        self::assertStringNotContainsString(self::SECRET_KEY, $dump);
        self::assertStringNotContainsString($base64, $dump);
        self::assertStringNotContainsString(self::SECRET_KEY, var_export($client->__debugInfo(), true));
    }

    public function testRequestComQueryEBody(): void
    {
        $this->transport->pushJson(201, ['ok' => true]);

        $result = $this->client()->request('post', '/v2/coupons/abc/offers', [
            'query' => ['dryRun' => true, 'skip' => null, 'tags' => ['a', 'b c']],
            'body' => ['offerIds' => ['o1', 'o2'], 'url' => 'https://x.test/a/b', 'nome' => 'ação'],
        ]);

        self::assertSame(['ok' => true], $result);
        $request = $this->transport->lastRequest();
        self::assertSame('POST', $request['method']);
        self::assertSame(self::BASE_URL . '/v2/coupons/abc/offers?dryRun=true&tags=a&tags=b%20c', $request['url']);
        self::assertSame('application/json', $request['headers']['Content-Type']);
        self::assertSame('{"offerIds":["o1","o2"],"url":"https://x.test/a/b","nome":"ação"}', $request['body']);
    }

    public function testRequestAceitaHeadersExtrasMasNaoSobrescreveAutenticacao(): void
    {
        $this->transport->pushJson(200, []);

        $this->client()->request('GET', '/v2/webhooks', [
            'headers' => ['x-trace-id' => 'meu-trace', 'Authorization' => 'Bearer outra-coisa'],
        ]);

        $headers = $this->transport->lastRequest()['headers'];
        self::assertSame('meu-trace', $headers['x-trace-id']);
        self::assertSame('Basic ' . base64_encode('secret:' . self::SECRET_KEY), $headers['Authorization']);
    }

    public function testRequestRecusaUrlAbsoluta(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->client()->request('GET', 'https://outro-host.test/accounts/balance');
    }

    public function testRequestRecusaUrlSemEsquema(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->client()->request('GET', '//outro-host.test/accounts/balance');
    }

    public function testPostSemCorpoEnviaObjetoVazio(): void
    {
        $this->transport->pushJson(200, ['status' => 'PAUSED']);

        $this->client()->coupons->pause('cupom-1');

        $request = $this->transport->lastRequest();
        self::assertSame('{}', $request['body']);
        self::assertSame('application/json', $request['headers']['Content-Type']);
    }

    public function testDeleteNaoEnviaCorpo(): void
    {
        $this->transport->pushJson(200, ['ok' => true]);

        $this->client()->receiverAccounts->delete('conta-1');

        $request = $this->transport->lastRequest();
        self::assertSame('DELETE', $request['method']);
        self::assertNull($request['body']);
        self::assertArrayNotHasKey('Content-Type', $request['headers']);
    }

    public function testCorpoVazioNaRespostaViraNullNoRequestEArrayVazioNosRecursos(): void
    {
        $this->transport->push(new HttpResponse(204, [], ''));
        $this->transport->push(new HttpResponse(204, [], ''));

        $client = $this->client();

        self::assertNull($client->request('DELETE', '/v2/customers/c1'));
        self::assertSame([], $client->customers->delete('c1'));
    }

    public function testNumerosGrandesNaRespostaViramString(): void
    {
        $this->transport->push(new HttpResponse(200, [], '{"id":123456789012345678901234,"amount":1000}'));

        $result = $this->client()->transactions->get('123456789012345678901234');

        self::assertSame('123456789012345678901234', $result['id']);
        self::assertSame(1000, $result['amount']);
    }
}
