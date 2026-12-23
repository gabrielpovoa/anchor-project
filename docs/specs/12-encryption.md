# Spec 12 — Criptografia de campos

- **Marco:** M2 (antecipada do M5 pelo ADR 002)
- **Branch:** `feature/crypto`
- **Requisitos:** RNF-08; regras de segurança 5, 6, 9 e 10 do `CLAUDE.md`; spec técnica, seções 4 e 5

## Objetivo

Uma classe, `App\Security\Crypto`, que criptografa e descriptografa os campos 🔒 (descrição, nome, e-mail, corpo das mensagens e nome original dos anexos) com a chave `APP_KEY`. A aplicação **recusa subir** sem uma chave válida.

## Fora do escopo

- Usar o `Crypto` no registro de denúncia: isso é a Parte 3 da spec 04.
- `HMAC_KEY` e a validação dela: entram com o `RateLimiter` (spec 05).
- Troca de `APP_KEY` com recriptografia dos dados (questão Q7): fora do MVP.
- O arquivo `config/bootstrap.php` da spec técnica (seção 2.2). Por enquanto, a validação da chave acontece no `public/index.php`, que é o único ponto de entrada.

## Decisões

### Algoritmo

`sodium_crypto_secretbox` (XSalsa20 + Poly1305), da libsodium, nativa no PHP. Nada de criptografia própria (regra 10).

É **criptografia autenticada**: além de esconder o texto, ela acrescenta um **MAC** de 16 bytes, que funciona como um lacre. Se um único byte do valor guardado for alterado, a abertura falha. Isso impede que alguém com acesso ao banco **modifique** uma denúncia sem ser percebido.

### Formato guardado

```
nonce (24 bytes) || ciphertext (texto + 16 bytes de MAC)
```

- O **nonce** é gerado com `random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES)` a **cada** criptografia (regra 5). Ele não é segredo e fica guardado junto, na frente.
- Nonce novo a cada vez faz o mesmo texto gerar resultados diferentes. Sem isso, dois "Ana" iguais no banco revelariam que as denúncias têm o mesmo nome.
- Tamanho final: texto + 40 bytes. Por isso as colunas são `VARBINARY(1100)` e `BLOB` (spec técnica, seção 5).

### Classe `App\Security\Crypto`

Um **objeto que recebe a chave no construtor**, diferente do `Csrf`, que é todo `static`.

| Método | Faz |
| --- | --- |
| `__construct(string $key)` | Guarda a chave (32 bytes, binária). Tamanho diferente → `CryptoException` |
| `static fromBase64(string $encoded): self` | Decodifica a `APP_KEY` com `base64_decode($encoded, true)` (modo estrito) e chama o construtor. Base64 inválido → `CryptoException` |
| `encrypt(string $plain): string` | Devolve `nonce \|\| ciphertext` |
| `decrypt(string $stored): string` | Devolve o texto original. Valor curto demais, adulterado ou criptografado com outra chave → `CryptoException` |

**Por que um objeto, e não métodos estáticos:**

- **Testes:** cada teste cria o seu `Crypto` com uma chave de `random_bytes(32)`, sem depender do `.env`.
- **A chave fica guardada no objeto**, numa propriedade `private readonly`, e só chega a quem recebe o `Crypto` por injeção de dependência (a Action de registro, na spec 04). Não fica num lugar global.

**`#[\SensitiveParameter]` no parâmetro da chave.** Esse atributo do PHP 8.2 faz o valor aparecer como `Object(SensitiveParameterValue)` em *stack traces*, em vez da chave em si. Se uma exceção acontecer no construtor, a chave **não vaza** em log nem em tela de erro (regra 9).

**`CryptoException`** (`App\Security\CryptoException`, `extends RuntimeException`), no mesmo padrão da `MigrationException`. As mensagens **nunca** contêm a chave nem o texto, só o motivo genérico ("Chave de criptografia inválida", "Dado criptografado inválido ou adulterado").

**`null` não é aceito.** Campos opcionais, como o nome numa denúncia anônima, simplesmente não são criptografados: quem chama decide. O `Crypto` só lida com `string`.

### Validação na subida

O `public/index.php` cria o `Crypto` logo depois de carregar o `.env`:

```php
$crypto = Crypto::fromBase64($_ENV['APP_KEY'] ?? '');
```

Chave ausente, base64 inválido ou tamanho errado lançam `CryptoException` **antes** de qualquer rota rodar. A aplicação falha alto em vez de gravar dado "criptografado" com chave fraca (spec técnica, seção 4).

### CI

O `.env` da CI ganha uma `APP_KEY` **gerada na hora**, a cada execução:

```bash
echo "APP_KEY=$(php -r 'echo base64_encode(random_bytes(32));')" >> .env
```

Nenhuma chave fica escrita no repositório, nem mesmo uma de teste.

### Limitação conhecida

O `secretbox` não amarra o valor à coluna nem à linha. Quem tem acesso ao banco poderia **copiar** o `reporter_name` criptografado de uma denúncia para outra, e a abertura funcionaria, porque o lacre continua íntegro. Evitar isso exigiria AEAD com dados associados (`sodium_crypto_aead_xchacha20poly1305_ietf_*`, usando id e coluna como dados associados). Registrado para o M5, junto com a auditoria.

## Critérios de aceite

| # | Critério | Teste |
| --- | --- | --- |
| CA-01 | Chave com tamanho diferente de 32 bytes → `CryptoException` | `CryptoTest` |
| CA-02 | O resultado de `encrypt` não contém o texto original | `CryptoTest` |
| CA-03 | Dois `encrypt` do mesmo texto dão resultados diferentes (nonce novo) | `CryptoTest` |
| CA-04 | O resultado tem o tamanho do texto + 40 bytes | `CryptoTest` |
| CA-05 | `decrypt(encrypt($x))` devolve `$x`, inclusive com acentos e emoji | `CryptoTest` |
| CA-06 | Um byte alterado no valor guardado → `CryptoException` | `CryptoTest` |
| CA-07 | Valor criptografado com outra chave → `CryptoException` | `CryptoTest` |
| CA-08 | Valor menor que 40 bytes → `CryptoException` | `CryptoTest` |
| CA-09 | `fromBase64` com base64 inválido → `CryptoException` | `CryptoTest` |
| CA-10 | `fromBase64` com base64 válido de 32 bytes funciona | `CryptoTest` |
| CA-11 | A mensagem da `CryptoException` do construtor não contém a chave | `CryptoTest` |
| CA-12 | Sem `APP_KEY` no `.env`, a aplicação não atende nenhuma rota | Manual |
| CA-13 | A CI passa com a `APP_KEY` gerada na hora | CI |
