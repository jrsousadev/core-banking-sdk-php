<?php

declare(strict_types=1);

namespace CoreBanking\Tests;

use CoreBanking\Client;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Confere método HTTP, rota, query e corpo de TODOS os métodos do SDK
 * (tabela do SPEC.md / docs.ts).
 */
final class ResourcesTest extends TestCase
{
    /**
     * @return iterable<string, array{0: \Closure(Client): mixed, 1: string, 2: string, 3: ?string}>
     */
    public static function routes(): iterable
    {
        // --- transactions ---
        yield 'transactions.create' => [
            static fn (Client $c) => $c->transactions->create(['name' => 'João', 'amount' => 1000, 'paymentMethod' => 'PIX']),
            'POST', '/transactions/v2/purchase', '{"name":"João","amount":1000,"paymentMethod":"PIX"}',
        ];
        yield 'transactions.get' => [
            static fn (Client $c) => $c->transactions->get('17913320791467683016950003'),
            'GET', '/transactions/17913320791467683016950003', null,
        ];
        yield 'transactions.get searchBy' => [
            static fn (Client $c) => $c->transactions->get('pedido-5678', ['searchBy' => 'externalId']),
            'GET', '/transactions/pedido-5678?searchBy=externalId', null,
        ];
        yield 'transactions.refund' => [
            static fn (Client $c) => $c->transactions->refund('1234567'),
            'POST', '/transactions/refund/1234567', '{}',
        ];
        yield 'transactions.cardConfig' => [
            static fn (Client $c) => $c->transactions->cardConfig(),
            'GET', '/transactions/card-config', null,
        ];

        // --- withdraws ---
        yield 'withdraws.createPix' => [
            static fn (Client $c) => $c->withdraws->createPix(['amount' => 10000, 'pixKey' => 'maria@exemplo.com', 'pixType' => 'EMAIL', 'externalId' => 'saque-789']),
            'POST', '/withdraws/cash-out', '{"amount":10000,"pixKey":"maria@exemplo.com","pixType":"EMAIL","externalId":"saque-789"}',
        ];
        yield 'withdraws.createFromQrCode' => [
            static fn (Client $c) => $c->withdraws->createFromQrCode(['copyAndPaste' => '000201...6304B0D2', 'amount' => 10000]),
            'POST', '/withdraws/cash-out/qrc', '{"copyAndPaste":"000201...6304B0D2","amount":10000}',
        ];
        yield 'withdraws.createCrypto' => [
            static fn (Client $c) => $c->withdraws->createCrypto(['amount' => 1000000, 'network' => 'TRX', 'asset' => 'USDT', 'wallet' => 'Tabc']),
            'POST', '/withdraws/crypto', '{"amount":1000000,"network":"TRX","asset":"USDT","wallet":"Tabc"}',
        ];
        yield 'withdraws.get' => [
            static fn (Client $c) => $c->withdraws->get('withdraw-id-1234'),
            'GET', '/withdraws/collect/withdraw-id-1234', null,
        ];
        yield 'withdraws.get searchBy' => [
            static fn (Client $c) => $c->withdraws->get('saque-789', ['searchBy' => 'externalId']),
            'GET', '/withdraws/collect/saque-789?searchBy=externalId', null,
        ];

        // --- accounts ---
        yield 'accounts.balance' => [static fn (Client $c) => $c->accounts->balance(), 'GET', '/accounts/balance', null];
        yield 'accounts.balances' => [static fn (Client $c) => $c->accounts->balances(), 'GET', '/accounts/balances', null];
        yield 'accounts.conversions' => [static fn (Client $c) => $c->accounts->conversions(), 'GET', '/accounts/conversions', null];
        yield 'accounts.conversions limit' => [
            static fn (Client $c) => $c->accounts->conversions(['limit' => 10]),
            'GET', '/accounts/conversions?limit=10', null,
        ];

        // --- receiverAccounts ---
        yield 'receiverAccounts.list' => [static fn (Client $c) => $c->receiverAccounts->list(), 'GET', '/receiver-accounts', null];
        yield 'receiverAccounts.create' => [
            static fn (Client $c) => $c->receiverAccounts->create(['label' => 'Jogadores VIP']),
            'POST', '/receiver-accounts', '{"label":"Jogadores VIP"}',
        ];
        yield 'receiverAccounts.delete' => [
            static fn (Client $c) => $c->receiverAccounts->delete('b5f1c3a2'),
            'DELETE', '/receiver-accounts/b5f1c3a2', null,
        ];

        // --- internalTransfers ---
        yield 'internalTransfers.resolve' => [
            static fn (Client $c) => $c->internalTransfers->resolve(10062),
            'GET', '/internal-transfers/resolve/10062', null,
        ];
        yield 'internalTransfers.create' => [
            static fn (Client $c) => $c->internalTransfers->create(['toAccountNumber' => 10062, 'amount' => 150000, 'description' => 'repasse mensal']),
            'POST', '/internal-transfers', '{"toAccountNumber":10062,"amount":150000,"description":"repasse mensal"}',
        ];

        // --- customers ---
        yield 'customers.create' => [
            static fn (Client $c) => $c->customers->create(['name' => 'Ana', 'email' => 'ana@exemplo.com', 'document' => '12345678909']),
            'POST', '/v2/customers', '{"name":"Ana","email":"ana@exemplo.com","document":"12345678909"}',
        ];
        yield 'customers.list' => [
            static fn (Client $c) => $c->customers->list(['page' => 0, 'limit' => 20, 'search' => 'ana silva', 'includeDeleted' => false]),
            'GET', '/v2/customers?page=0&limit=20&search=ana%20silva&includeDeleted=false', null,
        ];
        yield 'customers.get' => [static fn (Client $c) => $c->customers->get('c1'), 'GET', '/v2/customers/c1', null];
        yield 'customers.update' => [
            static fn (Client $c) => $c->customers->update('c1', ['phone' => '11999999999']),
            'PATCH', '/v2/customers/c1', '{"phone":"11999999999"}',
        ];
        yield 'customers.delete' => [static fn (Client $c) => $c->customers->delete('c1'), 'DELETE', '/v2/customers/c1', null];
        yield 'customers.history' => [static fn (Client $c) => $c->customers->history('c1'), 'GET', '/v2/customers/c1/history', null];

        // --- products ---
        yield 'products.create' => [
            static fn (Client $c) => $c->products->create(['name' => 'Curso']),
            'POST', '/v2/products', '{"name":"Curso"}',
        ];
        yield 'products.list' => [
            static fn (Client $c) => $c->products->list(['active' => true]),
            'GET', '/v2/products?active=true', null,
        ];
        yield 'products.get' => [static fn (Client $c) => $c->products->get('p1'), 'GET', '/v2/products/p1', null];
        yield 'products.update' => [
            static fn (Client $c) => $c->products->update('p1', ['name' => 'Curso 2']),
            'PATCH', '/v2/products/p1', '{"name":"Curso 2"}',
        ];
        yield 'products.delete' => [static fn (Client $c) => $c->products->delete('p1'), 'DELETE', '/v2/products/p1', null];
        yield 'products.listOffers' => [
            static fn (Client $c) => $c->products->listOffers('p1', ['limit' => 5]),
            'GET', '/v2/products/p1/offers?limit=5', null,
        ];

        // --- offers ---
        yield 'offers.create' => [
            static fn (Client $c) => $c->offers->create(['productId' => 'p1', 'name' => 'Mensal', 'amount' => 4990, 'billingCycle' => 'MONTHLY']),
            'POST', '/v2/offers', '{"productId":"p1","name":"Mensal","amount":4990,"billingCycle":"MONTHLY"}',
        ];
        yield 'offers.list' => [
            static fn (Client $c) => $c->offers->list(['productId' => 'p1', 'kind' => 'recurring']),
            'GET', '/v2/offers?productId=p1&kind=recurring', null,
        ];
        yield 'offers.get' => [static fn (Client $c) => $c->offers->get('o1'), 'GET', '/v2/offers/o1', null];
        yield 'offers.update' => [
            static fn (Client $c) => $c->offers->update('o1', ['active' => false]),
            'PATCH', '/v2/offers/o1', '{"active":false}',
        ];
        yield 'offers.delete' => [static fn (Client $c) => $c->offers->delete('o1'), 'DELETE', '/v2/offers/o1', null];

        // --- coupons ---
        yield 'coupons.create' => [
            static fn (Client $c) => $c->coupons->create(['code' => 'BEMVINDO10', 'discountType' => 'PERCENTAGE', 'discountValue' => 10]),
            'POST', '/v2/coupons', '{"code":"BEMVINDO10","discountType":"PERCENTAGE","discountValue":10}',
        ];
        yield 'coupons.list' => [
            static fn (Client $c) => $c->coupons->list(['status' => 'ACTIVE']),
            'GET', '/v2/coupons?status=ACTIVE', null,
        ];
        yield 'coupons.get' => [static fn (Client $c) => $c->coupons->get('k1'), 'GET', '/v2/coupons/k1', null];
        yield 'coupons.update' => [
            static fn (Client $c) => $c->coupons->update('k1', ['maxUses' => 50]),
            'PATCH', '/v2/coupons/k1', '{"maxUses":50}',
        ];
        yield 'coupons.delete' => [static fn (Client $c) => $c->coupons->delete('k1'), 'DELETE', '/v2/coupons/k1', null];
        yield 'coupons.pause' => [static fn (Client $c) => $c->coupons->pause('k1'), 'POST', '/v2/coupons/k1/pause', '{}'];
        yield 'coupons.resume' => [static fn (Client $c) => $c->coupons->resume('k1'), 'POST', '/v2/coupons/k1/resume', '{}'];
        yield 'coupons.redemptions' => [
            static fn (Client $c) => $c->coupons->redemptions('k1', ['page' => 1]),
            'GET', '/v2/coupons/k1/redemptions?page=1', null,
        ];

        // --- quickLinks ---
        yield 'quickLinks.create' => [
            static fn (Client $c) => $c->quickLinks->create(['name' => 'Doação', 'slug' => 'doacao', 'amount' => 5000]),
            'POST', '/v2/quick-links', '{"name":"Doação","slug":"doacao","amount":5000}',
        ];
        yield 'quickLinks.list' => [static fn (Client $c) => $c->quickLinks->list(), 'GET', '/v2/quick-links', null];
        yield 'quickLinks.get' => [static fn (Client $c) => $c->quickLinks->get('q1'), 'GET', '/v2/quick-links/q1', null];
        yield 'quickLinks.update' => [
            static fn (Client $c) => $c->quickLinks->update('q1', ['amount' => 6000]),
            'PATCH', '/v2/quick-links/q1', '{"amount":6000}',
        ];
        yield 'quickLinks.delete' => [static fn (Client $c) => $c->quickLinks->delete('q1'), 'DELETE', '/v2/quick-links/q1', null];
        yield 'quickLinks.pause' => [static fn (Client $c) => $c->quickLinks->pause('q1'), 'POST', '/v2/quick-links/q1/pause', '{}'];
        yield 'quickLinks.resume' => [static fn (Client $c) => $c->quickLinks->resume('q1'), 'POST', '/v2/quick-links/q1/resume', '{}'];
        yield 'quickLinks.duplicate' => [static fn (Client $c) => $c->quickLinks->duplicate('q1'), 'POST', '/v2/quick-links/q1/duplicate', '{}'];
        yield 'quickLinks.duplicate com nome' => [
            static fn (Client $c) => $c->quickLinks->duplicate('q1', ['slug' => 'doacao-2']),
            'POST', '/v2/quick-links/q1/duplicate', '{"slug":"doacao-2"}',
        ];
        yield 'quickLinks.transactions' => [
            static fn (Client $c) => $c->quickLinks->transactions('q1', ['limit' => 50]),
            'GET', '/v2/quick-links/q1/transactions?limit=50', null,
        ];

        // --- subscriptions ---
        yield 'subscriptions.create' => [
            static fn (Client $c) => $c->subscriptions->create(['customerId' => 'c1', 'offerId' => 'o1']),
            'POST', '/v2/subscriptions', '{"customerId":"c1","offerId":"o1"}',
        ];
        yield 'subscriptions.list' => [
            static fn (Client $c) => $c->subscriptions->list(['status' => 'PAST_DUE', 'customerId' => 'c1']),
            'GET', '/v2/subscriptions?status=PAST_DUE&customerId=c1', null,
        ];
        yield 'subscriptions.get' => [static fn (Client $c) => $c->subscriptions->get('s1'), 'GET', '/v2/subscriptions/s1', null];
        yield 'subscriptions.update' => [
            static fn (Client $c) => $c->subscriptions->update('s1', ['amount' => 5990]),
            'PATCH', '/v2/subscriptions/s1', '{"amount":5990}',
        ];
        yield 'subscriptions.pause' => [static fn (Client $c) => $c->subscriptions->pause('s1'), 'POST', '/v2/subscriptions/s1/pause', '{}'];
        yield 'subscriptions.resume' => [static fn (Client $c) => $c->subscriptions->resume('s1'), 'POST', '/v2/subscriptions/s1/resume', '{}'];
        yield 'subscriptions.cancel' => [
            static fn (Client $c) => $c->subscriptions->cancel('s1', ['reason' => 'pedido do cliente']),
            'POST', '/v2/subscriptions/s1/cancel', '{"reason":"pedido do cliente"}',
        ];
        yield 'subscriptions.invoices' => [
            static fn (Client $c) => $c->subscriptions->invoices('s1'),
            'GET', '/v2/subscriptions/s1/invoices', null,
        ];

        // --- invoices ---
        yield 'invoices.create' => [
            static fn (Client $c) => $c->invoices->create(['description' => 'Mensalidade', 'amount' => 10000, 'dueDate' => '2026-12-31']),
            'POST', '/v2/invoices', '{"description":"Mensalidade","amount":10000,"dueDate":"2026-12-31"}',
        ];
        yield 'invoices.list' => [
            static fn (Client $c) => $c->invoices->list(['status' => 'OVERDUE', 'startDate' => '2026-12-01T00:00:00.000Z']),
            'GET', '/v2/invoices?status=OVERDUE&startDate=2026-12-01T00%3A00%3A00.000Z', null,
        ];
        yield 'invoices.get' => [static fn (Client $c) => $c->invoices->get('i1'), 'GET', '/v2/invoices/i1', null];
        yield 'invoices.update' => [
            static fn (Client $c) => $c->invoices->update('i1', ['dueDate' => '2027-01-10']),
            'PATCH', '/v2/invoices/i1', '{"dueDate":"2027-01-10"}',
        ];
        yield 'invoices.cancel' => [static fn (Client $c) => $c->invoices->cancel('i1'), 'POST', '/v2/invoices/i1/cancel', '{}'];
        yield 'invoices.markRefunded' => [
            static fn (Client $c) => $c->invoices->markRefunded('i1', ['refundedAmount' => 3000]),
            'POST', '/v2/invoices/i1/mark-refunded', '{"refundedAmount":3000}',
        ];
        yield 'invoices.resendNotifications' => [
            static fn (Client $c) => $c->invoices->resendNotifications('i1', ['type' => 'INVOICE_REMINDER', 'channel' => 'EMAIL']),
            'POST', '/v2/invoices/i1/notifications/resend', '{"type":"INVOICE_REMINDER","channel":"EMAIL"}',
        ];
        yield 'invoices.metrics' => [
            static fn (Client $c) => $c->invoices->metrics(['period' => '30d']),
            'GET', '/v2/invoices/metrics?period=30d', null,
        ];
    }

    /**
     * @param \Closure(Client): mixed $call
     */
    #[DataProvider('routes')]
    public function testRota(\Closure $call, string $method, string $path, ?string $body): void
    {
        $this->transport->pushJson(200, ['id' => 'resposta']);

        $result = $call($this->client());

        self::assertSame(['id' => 'resposta'], $result);
        self::assertCount(1, $this->transport->requests);
        $request = $this->transport->lastRequest();
        self::assertSame($method, $request['method']);
        self::assertSame(self::BASE_URL . $path, $request['url']);
        self::assertSame($body, $request['body']);
        if ($body !== null) {
            self::assertSame('application/json', $request['headers']['Content-Type']);
        }
    }

    public function testIdECodificadoNoCaminho(): void
    {
        $this->transport->pushJson(200, []);

        $this->client()->transactions->get('pedido/../1 2?x', ['searchBy' => 'externalId']);

        self::assertSame(
            self::BASE_URL . '/transactions/pedido%2F..%2F1%202%3Fx?searchBy=externalId',
            $this->transport->lastRequest()['url'],
        );
    }

    public function testIdVazioEhRecusadoSemChamarAApi(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        try {
            $this->client()->customers->delete('');
        } finally {
            self::assertSame([], $this->transport->requests);
        }
    }

    public function testRespostaEscalarViraArray(): void
    {
        $this->transport->pushJson(200, true);

        self::assertSame(['value' => true], $this->client()->coupons->pause('k1'));
    }
}
