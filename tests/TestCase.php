<?php

declare(strict_types=1);

namespace CoreBanking\Tests;

use CoreBanking\Client;

/**
 * Base dos testes: cria um Client com transporte falso e sem esperas reais.
 */
abstract class TestCase extends \PHPUnit\Framework\TestCase
{
    protected const SECRET_KEY = 'sk_test_00000000-0000-0000-0000-000000000000';

    protected const BASE_URL = 'https://api.exemplo.test';

    protected FakeTransport $transport;

    /** @var list<float> esperas pedidas pelo Client entre retentativas */
    protected array $sleeps = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->transport = new FakeTransport();
        $this->sleeps = [];
    }

    /**
     * @param array<string, mixed> $options
     */
    protected function client(array $options = []): Client
    {
        return new Client(self::SECRET_KEY, self::BASE_URL, $options + [
            'transport' => $this->transport,
            'sleep' => function (float $seconds): void {
                $this->sleeps[] = $seconds;
            },
        ]);
    }
}
