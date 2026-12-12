# core-banking/sdk — SDK PHP

SDK oficial em PHP para a API pública de pagamentos: cobranças Pix, boleto,
cartão (por token) e moedas LATAM, saques, saldo, transferências internas,
catálogo (produtos, ofertas, cupons, links de pagamento), clientes,
assinaturas, faturas e verificação de webhooks.

- PHP **8.1+**, apenas `ext-curl` e `ext-json`. **Zero dependências** de runtime.
- Respostas devolvidas como **arrays associativos** (`json_decode(..., true)`).
- Valores monetários **em centavos** (inteiros), como na API.
- **Nunca repete** automaticamente POST/PUT/PATCH/DELETE (sem cobrança ou saque duplicado).

## Instalação

```bash
composer require core-banking/sdk
```

> **Publicação no Packagist:** o Packagist exige o `composer.json` na **raiz**
> de um repositório. Esta pasta (`php/`) faz parte de um repositório com os
> SDKs das três linguagens; para publicar, ela precisa virar um repositório
> próprio ou ser exportada por *subtree split* (ex.: `git subtree split --prefix=php`)
> para um repositório espelho, que é o cadastrado no Packagist.

## Configuração

```php
<?php

require __DIR__ . '/vendor/autoload.php';

use CoreBanking\Client;

$client = new Client(
    getenv('SECRET_KEY'),          // secret key da API — só no servidor, nunca no front
    'https://api.seudominio.com',  // baseUrl do seu ambiente (OBRIGATÓRIA)
    [
        'timeout' => 30,           // segundos por tentativa (padrão 30)
        'maxRetries' => 2,         // retentativas extras, SÓ para GET (padrão 2; 0 desliga)
        'userAgent' => 'minha-loja/1.0', // opcional, anexado ao User-Agent do SDK
    ],
);
```

- A `baseUrl` é obrigatória: cada operação tem o seu domínio de API. Não há URL padrão.
- **Sandbox:** use uma chave de teste (`sk_test_...`) com **a mesma `baseUrl`** e a
  mesma autenticação. Nada muda no código, só a chave.
- Autenticação: o SDK envia `Authorization: Basic base64("secret:" + secretKey)`.
- Guarde a chave em variável de ambiente ou cofre de segredos. O SDK não registra
  nada em log, e `var_dump($client)` não mostra a chave.

## Exemplos

### Cobrança Pix

```php
$tx = $client->transactions->create([
    'name' => 'João Silva',
    'email' => 'joao@exemplo.com',
    'cpf' => '12345678901',
    'phone' => '11999999999',
    'amount' => 1000,                     // R$ 10,00 em centavos
    'description' => 'Pedido #5678',
    'responsibleDocument' => '12345678000190',
    'responsibleExternalId' => 'loja-1',
    'externalId' => 'pedido-5678',        // sua referência ÚNICA (reuso responde 409)
    'postbackUrl' => 'https://seu-site.com/webhooks/pagamentos',
    'paymentMethod' => 'PIX',
]);

echo $tx['id'], PHP_EOL;        // id da transação
echo $tx['pixCode'], PHP_EOL;   // BR Code copia-e-cola para o pagador
```

Boleto, Pix+boleto, cartão (`paymentMethod: CREDIT_CARD` com `creditCard.token`)
e outras moedas (`currency: MXN`, `ARS`, `COP`, `BOB`...) usam o mesmo método
`create()` — veja na documentação da API os campos de cada caso.

### Consultar uma transação

```php
$tx = $client->transactions->get('17913320791467683016950003');

// Pelo seu externalId (útil para conciliar):
$tx = $client->transactions->get('pedido-5678', ['searchBy' => 'externalId']);

// Pelo end-to-end do Pix:
$tx = $client->transactions->get('E1234567820260408...', ['searchBy' => 'end2End']);

if ($tx['status'] === 'APPROVED') {
    // liberar o pedido
}
```

### Saque Pix

```php
$saque = $client->withdraws->createPix([
    'amount' => 10000,                    // R$ 100,00
    'pixKey' => 'maria@exemplo.com',
    'pixType' => 'EMAIL',                 // CPF, CNPJ, PHONE, EMAIL ou RANDOM
    'document' => '98765432100',
    'restrictReceiverDocument' => true,   // só paga se o dono da chave for este documento
    'externalId' => 'saque-789',          // SEMPRE envie: é a sua chave de idempotência
]);

echo $saque['status'], PHP_EOL; // WITHDRAW_REQUEST — o resultado final chega por webhook

// Mais tarde, ou depois de um timeout:
$saque = $client->withdraws->get('saque-789', ['searchBy' => 'externalId']);
```

Também há `createFromQrCode()` (pagar um BR Code) e `createCrypto()`.

### Saldo

```php
$saldo = $client->accounts->balance();
printf("Disponível: R$ %.2f\n", $saldo['balance'] / 100);

// Conta com mais de uma moeda:
foreach ($client->accounts->balances()['result'] as $item) {
    printf("%s: %.2f\n", $item['currency'], $item['balance'] / 100);
}
```

## Webhooks

Todo webhook traz o header `x-signature`: um HMAC-SHA256 do corpo. **Verifique
antes de processar.** A secret depende do canal:

- **Endpoint V2** (cadastrado no painel): a secret **daquele endpoint**, exibida
  uma única vez na criação (ou ao rotacionar).
- **`postbackUrl` (V1)**: a **chave de assinatura** da conta, no painel de credenciais.
- Em nenhum caso é a secret key da API.

Passe sempre o **corpo cru** da requisição — não um array já decodificado pelo
framework (que pode perder a diferença entre `{}` e `[]` e não bater).

### PHP puro

```php
<?php

require __DIR__ . '/vendor/autoload.php';

use CoreBanking\Exception\SignatureVerificationError;
use CoreBanking\Resources\Webhooks;

$rawBody = file_get_contents('php://input');
$signature = $_SERVER['HTTP_X_SIGNATURE'] ?? null;

try {
    $event = (new Webhooks())->constructEvent($rawBody, $signature, getenv('WEBHOOK_SECRET'));
} catch (SignatureVerificationError $e) {
    http_response_code(401);
    exit;
}

if (($event['environment'] ?? null) === 'TEST') {
    // evento de sandbox: nunca trate como pagamento real
}

switch ($event['event'] ?? null) {
    case 'cashin.paid':
        $pagamento = $event['payload'];
        // idempotente: o mesmo evento pode chegar mais de uma vez
        // marcarPedidoComoPago($pagamento['external_id'], $pagamento['transaction_id']);
        break;
    case 'cashout.success':
    case 'cashout.failed':
        // atualizar o saque
        break;
    default:
        // eventos novos podem surgir: responda 200 mesmo assim
        break;
}

http_response_code(200);
```

`$client->webhooks` também funciona; a verificação não usa a API key, então
`new Webhooks()` basta no endpoint.

### Laravel

Registre a rota em `routes/api.php` (sem CSRF):

```php
use CoreBanking\Exception\SignatureVerificationError;
use CoreBanking\Resources\Webhooks;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/webhooks/pagamentos', function (Request $request, Webhooks $webhooks) {
    try {
        $event = $webhooks->constructEvent(
            $request->getContent(),            // corpo CRU
            $request->header('x-signature'),
            config('services.pagamentos.webhook_secret'),
        );
    } catch (SignatureVerificationError $e) {
        return response()->json(['error' => 'assinatura inválida'], 401);
    }

    // Processe de forma assíncrona e responda rápido (até 10 s):
    // ProcessarWebhook::dispatch($event);

    return response()->json(['ok' => true]);
});
```

Se a rota ficar em `routes/web.php`, exclua-a da verificação de CSRF.

Para conferir sem lançar exceção: `$webhooks->verifySignature($rawBody, $signature, $secret)`
devolve `true`/`false` (comparação em tempo constante com `hash_equals`).

## Tratamento de erros

Todas as exceções do SDK herdam de `CoreBanking\Exception\CoreBankingException`.

| Exceção | Quando | O que tem |
|---|---|---|
| `ApiError` | a API respondeu fora de 2xx | `status`, `getMessage()` (mensagem da API), `body`, `traceId` (header `x-trace-id`) |
| `ConnectionError` | rede, TLS ou timeout | `isTimeout()` |
| `SignatureVerificationError` | webhook sem assinatura ou com assinatura inválida | — |

Erros de uso (baseUrl vazia, id vazio, opção desconhecida) lançam `\InvalidArgumentException`.

```php
use CoreBanking\Exception\ApiError;
use CoreBanking\Exception\ConnectionError;

try {
    $saque = $client->withdraws->createPix([/* ... */ 'externalId' => 'saque-789']);
} catch (ApiError $e) {
    // Guarde o traceId: é o que o suporte precisa para localizar a chamada.
    error_log(sprintf('[Saque] status=%d | trace=%s | %s', $e->status, $e->traceId, $e->getMessage()));

    if ($e->status >= 500) {
        // INCERTO: o saque pode ter sido criado. Consulte antes de qualquer ação.
        $saque = $client->withdraws->get('saque-789', ['searchBy' => 'externalId']);
    }
    // 4xx = recusa definitiva (validação, saldo insuficiente, IP não autorizado)
} catch (ConnectionError $e) {
    // Timeout/rede em POST também é INCERTO: reconcilie pelo externalId.
}
```

Como interpretar:

- **4xx rápido** (`400`, `403`, `422`): recusa definitiva. Seguro tratar como falha.
- **`409` em transação**: o `externalId` já foi usado; a cobrança original existe —
  consulte com `get($externalId, ['searchBy' => 'externalId'])`, não recrie.
- **`429`**: limite de requisições. GETs são repetidos sozinhos respeitando `Retry-After`.
- **`5xx` ou timeout**: estado **incerto** — pode ter sido processado.

## Retentativas e `externalId`

O SDK só repete automaticamente **GET** (erro de rede, `429` e `5xx`; até
`maxRetries` vezes, com backoff exponencial curto e respeitando `Retry-After`).

**POST, PUT, PATCH e DELETE nunca são repetidos pelo SDK.** Um timeout não
significa que a operação falhou: a cobrança ou o saque podem ter sido criados
mesmo sem você receber a resposta. Repetir às cegas é a causa mais comum de
saque pago em duplicidade. Por isso:

1. Envie sempre um `externalId` único por cobrança e por saque.
2. Em timeout/`5xx`, consulte pelo `externalId` antes de reenviar ou estornar.
3. No saque, reenviar o MESMO pedido com o MESMO `externalId` devolve o saque
   original (`idempotentReplay: true`) sem debitar de novo. Na cobrança, reusar
   o `externalId` responde `409`.
4. Nunca reenvie um saque que está em `WITHDRAW_REQUEST`/`WITHDRAW_PROCESSING`:
   aguarde o webhook final.

## Recursos e métodos

| Recurso | Métodos |
|---|---|
| `transactions` | `create`, `get($id, ['searchBy' => ...])`, `refund`, `cardConfig` |
| `withdraws` | `createPix`, `createFromQrCode`, `createCrypto`, `get($id, ['searchBy' => ...])` |
| `accounts` | `balance`, `balances`, `conversions(['limit' => ...])` |
| `receiverAccounts` | `list`, `create`, `delete` |
| `internalTransfers` | `resolve($accountNumber)`, `create` |
| `customers` | `create`, `list`, `get`, `update`, `delete`, `history` |
| `products` | `create`, `list`, `get`, `update`, `delete`, `listOffers` |
| `offers` | `create`, `list`, `get`, `update`, `delete` |
| `coupons` | `create`, `list`, `get`, `update`, `delete`, `pause`, `resume`, `redemptions` |
| `quickLinks` | `create`, `list`, `get`, `update`, `delete`, `pause`, `resume`, `duplicate`, `transactions` |
| `subscriptions` | `create`, `list`, `get`, `update`, `pause`, `resume`, `cancel`, `invoices` |
| `invoices` | `create`, `list`, `get`, `update`, `cancel`, `markRefunded`, `resendNotifications`, `metrics` |
| `webhooks` | `verifySignature`, `constructEvent`, `computeSignature` |

Observações:

- `update` usa `PATCH` (só os campos enviados mudam).
- Listagens aceitam filtros como array (`['page' => 0, 'limit' => 20, 'search' => '...']`);
  `page` começa em 0. Booleanos vão para a query como `true`/`false`.
- `transactions->refund()` pode estar **desativado** na plataforma: nesse caso a
  API responde `403` e o SDK lança `ApiError`. Solicite o estorno pelo suporte.
- `invoices->markRefunded()` está **desativado** (a API responde `410`) e marcado como obsoleto: o status `REFUNDED` da fatura muda sozinho quando o estorno é concluído.

### Rotas sem método próprio

Use `request()` para qualquer rota da API (ex.: gestão de endpoints de webhook):

```php
$endpoints = $client->request('GET', '/v2/webhooks');

$client->request('POST', '/v2/coupons/' . $cupomId . '/offers', [
    'body' => ['offerIds' => ['oferta-1', 'oferta-2']],
]);

$client->request('GET', '/v2/webhooks/' . $id . '/deliveries', [
    'query' => ['page' => 0, 'limit' => 50],
]);
```

O caminho é sempre relativo à `baseUrl` (URLs absolutas são recusadas, para a
chave nunca ir para outro host). A mesma regra de retentativa vale aqui.

## Testes

Os testes usam um transporte HTTP falso (nenhuma chamada de rede):

```bash
composer install
vendor/bin/phpunit
```

Para testar o seu código, injete um transporte próprio implementando
`CoreBanking\Http\HttpTransport`:

```php
$client = new Client('sk_test_x', 'https://api.exemplo.test', ['transport' => $meuTransporteFalso]);
```

Os testes de webhook usam o vetor compartilhado entre os SDKs
(`../test-vectors/webhook.json`, quando presente) e os casos de borda de
`tests/fixtures/canonical-vectors.json`, gerados com Node a partir do algoritmo
do servidor (`node tests/fixtures/generate-canonical-vectors.js`).

## Licença

MIT — veja [LICENSE](LICENSE).
