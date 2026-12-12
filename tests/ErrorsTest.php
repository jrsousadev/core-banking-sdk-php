<?php

declare(strict_types=1);

namespace CoreBanking\Tests;

use CoreBanking\Exception\ApiError;
use CoreBanking\Exception\CoreBankingException;
use CoreBanking\Http\HttpResponse;

final class ErrorsTest extends TestCase
{
    public function testApiErrorTrazStatusMensagemCorpoETraceId(): void
    {
        $this->transport->pushJson(
            400,
            ['statusCode' => 400, 'message' => 'IP unauthorized'],
            ['X-Trace-Id' => 'trace-abc-123'],
        );

        try {
            $this->client()->withdraws->createPix(['amount' => 100, 'pixKey' => 'a@b.test', 'pixType' => 'EMAIL']);
            self::fail('Era esperado ApiError');
        } catch (ApiError $e) {
            self::assertInstanceOf(CoreBankingException::class, $e);
            self::assertSame(400, $e->status);
            self::assertSame(400, $e->getStatus());
            self::assertSame(400, $e->getCode());
            self::assertSame('IP unauthorized', $e->getMessage());
            self::assertSame(['statusCode' => 400, 'message' => 'IP unauthorized'], $e->body);
            self::assertSame('trace-abc-123', $e->traceId);
            self::assertSame('trace-abc-123', $e->getTraceId());
            self::assertSame('trace-abc-123', $e->getHeader('X-TRACE-ID'));
        }
    }

    public function testMensagemNoCampoError(): void
    {
        // Formato das rotas /v2: { "status": 404, "error": "..." }
        $this->transport->pushJson(404, ['status' => 404, 'error' => 'Invoice nao encontrada']);

        try {
            $this->client()->invoices->get('inv-1');
            self::fail('Era esperado ApiError');
        } catch (ApiError $e) {
            self::assertSame(404, $e->status);
            self::assertSame('Invoice nao encontrada', $e->getMessage());
            self::assertNull($e->traceId);
        }
    }

    public function testMensagemEmListaEUnida(): void
    {
        $this->transport->pushJson(400, [
            'statusCode' => 400,
            'message' => ['amount must be a number', 'email must be an email'],
            'error' => 'Bad Request',
        ]);

        try {
            $this->client()->transactions->create([]);
            self::fail('Era esperado ApiError');
        } catch (ApiError $e) {
            self::assertSame('amount must be a number; email must be an email', $e->getMessage());
        }
    }

    public function testCorpoNaoJsonNoErro(): void
    {
        $this->transport->push(new HttpResponse(502, ['Content-Type' => 'text/html'], '<html>Bad Gateway</html>'));

        try {
            $this->client(['maxRetries' => 0])->accounts->balance();
            self::fail('Era esperado ApiError');
        } catch (ApiError $e) {
            self::assertSame(502, $e->status);
            self::assertSame('A API respondeu com HTTP 502.', $e->getMessage());
            self::assertSame('<html>Bad Gateway</html>', $e->body);
        }
    }

    public function testTraceIdDoCorpoQuandoNaoVemNoHeader(): void
    {
        $this->transport->pushJson(502, ['statusCode' => 502, 'message' => 'Upstream timeout', 'traceId' => 'trace-do-corpo']);

        try {
            $this->client()->customers->create(['name' => 'A', 'email' => 'a@b.test', 'document' => '12345678909']);
            self::fail('Era esperado ApiError');
        } catch (ApiError $e) {
            self::assertSame('trace-do-corpo', $e->traceId);
            self::assertSame('Upstream timeout', $e->getMessage());
        }
    }

    public function testSucessoComCorpoInvalidoLancaApiError(): void
    {
        $this->transport->push(new HttpResponse(200, [], 'isto não é json'));

        try {
            $this->client()->accounts->balance();
            self::fail('Era esperado ApiError');
        } catch (ApiError $e) {
            self::assertSame(200, $e->status);
            self::assertSame('isto não é json', $e->body);
        }
    }

    public function testEstornoDesativadoViraApiError403(): void
    {
        $this->transport->pushJson(403, [
            'status' => 403,
            'message' => 'Refunds via API are temporarily disabled. Request the refund through support.',
        ]);

        try {
            $this->client()->transactions->refund('1234567');
            self::fail('Era esperado ApiError');
        } catch (ApiError $e) {
            self::assertSame(403, $e->status);
            self::assertStringContainsString('temporarily disabled', $e->getMessage());
        }

        self::assertCount(1, $this->transport->requests);
    }

    public function testCorpoNaoSerializavelELancadoAntesDeEnviar(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        try {
            $this->client()->transactions->create(['name' => "\xB1\x31"]); // UTF-8 inválido
        } finally {
            self::assertSame([], $this->transport->requests);
        }
    }
}
