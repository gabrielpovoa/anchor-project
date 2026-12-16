# ADR 001 — PHP sem framework

- **Status:** Aceito
- **Data:** 2026-12-15
- **Marco:** M0

## Contexto

O Apito é um projeto de estudo e de portfólio. O PRD (seção 2) define como objetivo principal **demonstrar fundamentos de back-end**: roteamento, sessão, CSRF, acesso a banco com PDO e controle de acesso. Também quer mostrar segurança aplicada (OWASP Top 10) com um teste para cada controle.

Um framework como Laravel ou Symfony já entrega quase tudo isso pronto. Isso é ótimo num produto, mas aqui esconderia exatamente o que queremos aprender e mostrar: quem lê o código veria `$request->validate()` ou `@csrf`, e não como esses mecanismos funcionam.

O escopo é pequeno e fechado (cerca de 15 rotas, 9 tabelas, sem API pública, sem SPA, sem multiempresa), então o volume de infraestrutura a escrever à mão é administrável.

## Decisão

Construir o Apito em **PHP 8.3+ puro**, sem framework e sem ORM:

- Roteador, Request/Response, middlewares, sessão, CSRF e renderização de templates escritos no próprio projeto.
- Acesso a banco com **PDO e SQL escrito à mão**, concentrado em `src/Repository/`.
- Composer usado apenas para **autoload PSR-4** e para um conjunto mínimo de dependências: `vlucas/phpdotenv` em produção; `phpunit/phpunit` e `phpstan/phpstan` em desenvolvimento.
- Criptografia, hash de senha e aleatoriedade **sempre com funções nativas** (`sodium_*`, `password_hash`, `random_bytes`). Escrever a infraestrutura web à mão não inclui escrever criptografia.

## Alternativas consideradas

| Alternativa | Por que não |
| --- | --- |
| Laravel ou Symfony | Resolvem roteamento, CSRF, ORM e autenticação por nós; o projeto deixaria de demonstrar esses fundamentos. |
| Microframework (Slim) | Menos mágica, mas ainda terceiriza roteamento e middlewares, que fazem parte do que queremos mostrar. |
| PHP puro com componentes avulsos (ex.: `symfony/http-foundation`, Doctrine DBAL) | Meio-termo razoável, mas cada componente é uma dependência a justificar e esconde parte do aprendizado. Pode ser revisitado num ADR futuro. |

## Consequências

**Positivas**

- Cada controle de segurança fica visível e testável no próprio código (ex.: o CSRF está em `src/Security/Csrf.php`, não num pacote).
- Poucas dependências: superfície de ataque menor e `composer audit` simples.
- Bom material para entrevista: dá para explicar cada linha do caminho de uma requisição.

**Negativas**

- **Mais código para manter** e mais chance de bug em infraestrutura que frameworks já resolveram e testaram por anos.
- **Risco de segurança** em partes escritas à mão (roteamento, sessão, CSRF, escape de saída).
- Sem as conveniências de um ecossistema (filas, e-mail, validação pronta). Aceitável, pois estão fora do escopo do MVP.
- Este não é o modo recomendado de construir um produto real; o README deve deixar isso claro.

**Mitigações**

- Regras de segurança não negociáveis no `CLAUDE.md` e no PRD (seção 9), cada uma com teste automatizado.
- PHPStan nível 6 e `declare(strict_types=1)` em todos os arquivos para pegar erros cedo.
- Camadas com responsabilidade única (ver `docs/spec.md`, seção 2) para que o código caseiro continue fácil de ler.
- Seguir as recomendações da OWASP (Cheat Sheet Series) ao implementar sessão, CSRF e uploads.
