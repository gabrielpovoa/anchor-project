# ADR 002 — Antecipar a criptografia de campos para o M2

- **Status:** Aceito
- **Data:** 2026-12-20
- **Marco:** M2

## Contexto

O PRD (seção 11) coloca a criptografia dos campos 🔒 (RNF-08) no M5. Mas é no M2 que a primeira denúncia é gravada, com descrição, nome e e-mail do denunciante.

Se a criptografia ficasse para o M5, o banco passaria três marcos guardando esses dados **em texto puro**. Além disso, a página de privacidade (spec 06), já publicada, afirma que eles ficam criptografados. Ela estaria mentindo até o M5.

## Decisão

Implementar `App\Security\Crypto` e a validação da `APP_KEY` **no M2**, numa branch própria (`feature/crypto`), antes do registro de denúncia. A spec 12 é escrita no início dessa branch.

- Só funções nativas da libsodium: `sodium_crypto_secretbox` e `sodium_crypto_secretbox_open`, com nonce de `random_bytes` (regras 5, 6 e 10 do `CLAUDE.md`).
- O registro de denúncia (spec 04) já nasce gravando os campos 🔒 criptografados.
- O restante do M5 continua lá: auditoria, anonimização e as demais RNFs.

## Alternativas consideradas

| Alternativa | Por que não |
| --- | --- |
| Texto puro até o M5 | Dado sensível em claro no banco, e uma página de privacidade que não diz a verdade. No M5 ainda seria preciso migrar os dados já gravados. |
| Adiar o registro de denúncia para depois do M5 | Inverte a ordem natural do produto: o painel (M3) não teria denúncias para mostrar. |

## Consequências

**Positivas**

- Nenhuma denúncia é gravada sem criptografia, nem em desenvolvimento.
- O que a página de privacidade promete sobre criptografia passa a ser verdade desde o M2.
- Não há migração de dados em claro para fazer no M5.

**Negativas**

- O M2 fica com uns dois passos a mais.
- A validação da `APP_KEY` no bootstrap obriga todo ambiente, inclusive o `.env` local e a CI, a ter uma chave válida a partir do M2.
- Os campos 🔒 não podem ser pesquisados pelo banco desde já (spec técnica, seção 5). Isso já era aceito.

**A atualizar**

- `docs/spec.md`, seção 10: a linha da `12-encryption.md` passa do M5 para o M2.
