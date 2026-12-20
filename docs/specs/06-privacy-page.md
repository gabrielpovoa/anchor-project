# Spec 06 — Página de privacidade

- **Marco:** M2
- **Branch:** `feature/privacy-page`
- **Requisitos:** RF-04; conteúdo baseado na seção 8 da `spec.md`

## Objetivo

Uma página pública em `GET /privacidade` que explica, em linguagem simples, **o que o Apito guarda, por quanto tempo e quem vê**. Ela é a promessa de privacidade do sistema para o denunciante: tudo o que ela afirma precisa ser verdade no código.

## Fora do escopo

- Link para a página a partir de outras telas (entra junto com os formulários de `/denunciar` e `/acompanhar`).
- Termos de uso, aviso de cookies ou texto jurídico completo da LGPD.
- Tratar `HEAD` como `GET` no Router (pendência separada).

## Decisões

### Rota e controller

`GET /privacidade` → `PageController::privacy(Request $request): Response`, que devolve o template `templates/privacy.php` com status 200.

A página não acessa o banco, então o controller **não recebe repository**.

### Prazo de retenção vem da configuração

O prazo de anonimização é configurável (`RETENTION_DAYS`, padrão 365). Se o número fosse escrito à mão no template, mudar o `.env` faria a página mentir.

Por isso o `PageController` recebe o prazo no construtor (`int $retentionDays`) e o repassa ao template. O `index.php` lê o valor de `$_ENV['RETENTION_DAYS']`.

### Conteúdo da página

Todo texto em português, sem jargão técnico. Seções:

1. **O que guardamos.** Categoria, datas, status e descrição; nome e e-mail só se a pessoa escolher se identificar; mensagens e anexos (só imagens JPG e PNG, regravadas sem metadados).
2. **O que nunca guardamos.** Endereço IP, navegador (*user agent*) e qualquer vínculo com a sessão. Para limitar abusos, guardamos só um código irreversível (HMAC) da origem, que expira em poucos minutos.
3. **Como protegemos.** Descrição, nome, e-mail, mensagens e nome dos anexos ficam criptografados no banco. A senha de acompanhamento é guardada só como *hash*: nem a equipe consegue lê-la.
4. **Por quanto tempo.** `RETENTION_DAYS` dias depois de a denúncia ser encerrada, apagamos nome, e-mail, mensagens e anexos.
5. **O que permanece.** Categoria, datas, status e **a descrição**, que é o registro histórico do caso (proposta da questão Q4). Por isso, a página recomenda **não escrever dados pessoais na descrição** se a pessoa quiser total anonimato.
6. **Quem acessa.** Analistas veem as denúncias atribuídas a eles; administradores veem todas; auditores veem só denúncias encerradas, **sem a identidade do denunciante**.

> **Atenção:** os itens 3 e 4 descrevem controles que só ficam prontos no M5 (criptografia e anonimização). A página é escrita já com o comportamento final; até o M5 ela está à frente do código, e isso precisa estar resolvido antes de qualquer uso real.

### Template

Mesmo esqueleto do `templates/categories.php` (HTML semântico, sem CSS por enquanto). O número de dias é impresso com `e()`, como toda saída (regra 2), mesmo sendo um inteiro.

## Critérios de aceite

| # | Critério | Teste |
| --- | --- | --- |
| CA-01 | `PageController::privacy` devolve status 200 | `PageControllerTest` |
| CA-02 | A página informa o prazo de retenção recebido no construtor (ex.: com 30, mostra "30 dias") | `PageControllerTest` |
| CA-03 | A página afirma que IP e navegador não são guardados | `PageControllerTest` |
| CA-04 | A página avisa que a descrição é mantida após a anonimização | `PageControllerTest` |
| CA-05 | A resposta traz os cabeçalhos de segurança (CSP, nosniff, frame DENY, referrer) | Coberto por `ResponseTest` |
| CA-06 | `GET /privacidade` devolve 200 no navegador | Manual (`curl -i`) |
| CA-07 | `POST /privacidade` sem token devolve 419 (o CSRF é checado antes do roteamento) | Manual (`curl -i -X POST`) |
