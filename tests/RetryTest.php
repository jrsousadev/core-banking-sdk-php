<?php

declare(strict_types=1);

namespace CoreBanking\Tests;

use CoreBanking\Exception\ApiError;
use CoreBanking\Exception\ConnectionError;
use CoreBanking\Http\HttpResponse;

/**
 * Regra de ouro: só GET é repetido. POST/PUT/PATCH/DELETE NUNCA.
 */
final class RetryTest extends TestCase
{
    public function testGetRepeteEm503EDepoisSucede(): void
    {
        $this->transport
            ->pushJson(503, ['message' => 'indisponível'])
            ->pushJson(200, ['balance' => 1]);

        $result = $this->client()->accounts->balance();

        self::assertSame(['balance' => 1], $result);
        self::assertCount(2, $this->transport->requests);
        self::assertCount(1, $this->sleeps);
        self::assertGreaterThanOrEqual(0.5, $this->sleeps[0]);
        self::assertLessThanOrEqual(0.625, $this->sleeps[0]);
    }

    public function testGetRespeitaRetryAfterEm429(): void
    {
        $this->transport
            ->pushJson(429, ['message' => 'Too Many Requests'], ['Retry-After' => '3'])
            ->pushJson(200, ['result' => []]);

        $this->client()->accounts->balances();

        self::assertCount(2, $this->transport->requests);
        self::assertSame([3.0], $this->sleeps);
    }

    public function testRetryAfterMuitoLongoNaoEAguardado(): void
    {
        $this->transport->pushJson(429, ['message' => 'Too Many Requests'], ['Retry-After' => '3600']);

        try {
            $this->client()->accounts->balance();
            self::fail('Era esperado ApiError');
        } catch (ApiError $e) {
            self::assertSame(429, $e->status);
        }

        self::assertCount(1, $this->transport->requests);
        self::assertSame([], $this->sleeps);
    }

    public function testGetRepeteEmErroDeRede(): void
    {
        $this->transport
            ->push(new ConnectionError('Falha de conexão com a API (cURL 7): recusada'))
            ->pushJson(200, ['available' => false]);

        $result = $this->client()->transactions->cardConfig();

        self::assertSame(['available' => false], $result);
        self::assertCount(2, $this->transport->requests);
    }

    public function testGetDesisteDepoisDeMaxRetries(): void
    {
        $this->transport
            ->pushJson(502, ['message' => 'a'])
            ->pushJson(502, ['message' => 'b'])
            ->pushJson(502, ['message' => 'c']);

        try {
            $this->client()->accounts->balance();
            self::fail('Era esperado ApiError');
        } catch (ApiError $e) {
            self::assertSame(502, $e->status);
            self::assertSame('c', $e->getMessage());
        }

        // 1 tentativa + 2 retentativas (padrão)
        self::assertCount(3, $this->transport->requests);
        self::assertCount(2, $this->sleeps);
    }

    public function testMaxRetriesZeroDesligaRetentativa(): void
    {
        $this->transport->pushJson(500, ['message' => 'erro']);

        $this->expectException(ApiError::class);
        try {
            $this->client(['maxRetries' => 0])->accounts->balance();
        } finally {
            self::assertCount(1, $this->transport->requests);
        }
    }

    public function testGetNaoRepeteEm4xx(): void
    {
        $this->transport->pushJson(404, ['statusCode' => 404, 'message' => 'Transaction not found']);

        $this->expectException(ApiError::class);
        try {
            $this->client()->transactions->get('nao-existe');
        } finally {
            self::assertCount(1, $this->transport->requests);
            self::assertSame([], $this->sleeps);
        }
    }

    public function testPostNuncaRepeteEm5xx(): void
    {
        $this->transport->pushJson(503, ['message' => 'indisponível']);

        try {
            $this->client()->transactions->create(['amount' => 1000]);
            self::fail('Era esperado ApiError');
        } catch (ApiError $e) {
            self::assertSame(503, $e->status);
        }

        self::assertCount(1, $this->transport->requests);
        self::assertSame([], $this->sleeps);
    }

    public function testPostNuncaRepeteEm429(): void
    {
        $this->transport->pushJson(429, ['message' => 'Too Many Requests'], ['Retry-After' => '1']);

        $this->expectException(ApiError::class);
        try {
            $this->client()->withdraws->createPix(['amount' => 100, 'pixKey' => 'a@b.test', 'pixType' => 'EMAIL']);
        } finally {
            self::assertCount(1, $this->transport->requests);
        }
    }

    public function testPostNuncaRepeteEmTimeoutEAvisaQueEIncerto(): void
    {
        $this->transport->push(new ConnectionError('Tempo limite de 30 s excedido ao chamar a API.', true));

        try {
            $this->client()->withdraws->createPix(['amount' => 100, 'pixKey' => 'a@b.test', 'pixType' => 'EMAIL', 'externalId' => 'saque-1']);
            self::fail('Era esperado ConnectionError');
        } catch (ConnectionError $e) {
            self::assertTrue($e->isTimeout());
            self::assertStringContainsString('INCERTO', $e->getMessage());
            self::assertStringContainsString('externalId', $e->getMessage());
        }

        self::assertCount(1, $this->transport->requests);
        self::assertSame([], $this->sleeps);
    }

    public function testPatchEDeleteNuncaRepetem(): void
    {
        $this->transport
            ->pushJson(500, ['message' => 'erro'])
            ->pushJson(500, ['message' => 'erro']);
        $client = $this->client();

        try {
            $client->customers->update('c1', ['name' => 'Novo']);
            self::fail('Era esperado ApiError');
        } catch (ApiError) {
        }
        try {
            $client->products->delete('p1');
            self::fail('Era esperado ApiError');
        } catch (ApiError) {
        }

        self::assertCount(2, $this->transport->requests);
        self::assertSame([], $this->sleeps);
    }

    public function testRetryAfterEmFormatoDeData(): void
    {
        $date = gmdate('D, d M Y H:i:s', time() + 2) . ' GMT';
        $this->transport
            ->push(new HttpResponse(503, ['Retry-After' => $date], ''))
            ->pushJson(200, []);

        $this->client()->accounts->balance();

        self::assertCount(1, $this->sleeps);
        self::assertGreaterThanOrEqual(0.0, $this->sleeps[0]);
        self::assertLessThanOrEqual(3.0, $this->sleeps[0]);
    }
}
