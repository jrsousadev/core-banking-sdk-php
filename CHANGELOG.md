# Changelog

Todas as mudanças relevantes deste pacote são registradas aqui. O formato segue
[Keep a Changelog](https://keepachangelog.com/pt-BR/1.1.0/) e o versionamento
segue [SemVer](https://semver.org/lang/pt-BR/).

## [0.1.0] - 2026-12-12

### Adicionado

- `Client` com autenticação HTTP Basic (`secret:<secretKey>`), `baseUrl`
  obrigatória, `timeout`, `maxRetries` e `userAgent` configuráveis.
- Recursos: `transactions`, `withdraws`, `accounts`, `receiverAccounts`,
  `internalTransfers`, `customers`, `products`, `offers`, `coupons`,
  `quickLinks`, `subscriptions`, `invoices` e `webhooks`.
- `Client::request()` para chamar qualquer rota ainda sem método próprio.
- Retentativa automática **somente para GET** (erro de rede, 429 e 5xx), com
  backoff exponencial curto e respeito ao `Retry-After`. POST, PUT, PATCH e
  DELETE nunca são repetidos.
- Exceções `ApiError` (status, mensagem, corpo e `x-trace-id`),
  `ConnectionError` (rede/timeout) e `SignatureVerificationError`, todas
  derivadas de `CoreBankingException`.
- Verificação de assinatura de webhook (`verifySignature`, `constructEvent`,
  `computeSignature`) com JSON canônico idêntico ao `JSON.stringify` do
  servidor e comparação em tempo constante.
- Interface `HttpTransport` com implementação cURL, para injetar um transporte
  falso nos testes.
