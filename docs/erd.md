# Diagrama entidade-relacionamento — Apito

> Marco M0. Fonte: seção 6 do [PRD](PRD.md). Decisões de tipos em [`spec.md`](spec.md), seção 5.
> MySQL 8, `utf8mb4`, InnoDB. Todas as FKs com `ON DELETE RESTRICT`.
> 🔒 = criptografado na aplicação (libsodium); no banco é binário.

## Diagrama

```mermaid
erDiagram
    users |o--o{ reports : "é responsável por (assigned_to)"
    categories ||--o{ reports : "classifica"
    reports ||--o{ report_status_history : "tem histórico"
    users |o--o{ report_status_history : "mudou (changed_by)"
    reports ||--o{ report_messages : "tem mensagens"
    users |o--o{ report_messages : "escreveu (user_id)"
    reports ||--o{ attachments : "tem anexos"
    report_messages |o--o{ attachments : "acompanha (message_id)"
    users |o--o{ audit_logs : "executou"

    users {
        int id PK
        varchar name
        varchar email UK
        varchar password_hash "Argon2id"
        enum role "admin | analyst | auditor"
        tinyint is_active
        datetime created_at
        datetime updated_at
    }

    categories {
        int id PK
        varchar name UK
        tinyint is_active
    }

    reports {
        int id PK
        char protocol UK "12 caracteres"
        varchar access_key_hash "Argon2id"
        int category_id FK
        enum status
        tinyint is_anonymous
        varbinary reporter_name "🔒 NULL"
        varbinary reporter_email "🔒 NULL"
        blob description "🔒"
        date occurred_on "NULL"
        int assigned_to FK "NULL"
        datetime closed_at "NULL"
        datetime anonymized_at "NULL"
        datetime created_at
        datetime updated_at
    }

    report_status_history {
        int id PK
        int report_id FK
        enum from_status "NULL na criação"
        enum to_status
        enum changed_by_type "staff | reporter | system"
        int changed_by FK "NULL se não for staff"
        varchar justification
        datetime created_at
    }

    report_messages {
        int id PK
        int report_id FK
        enum author_type "reporter | staff"
        int user_id FK "NULL se reporter"
        blob body "🔒 NULL após anonimizar"
        tinyint is_internal
        datetime created_at
    }

    attachments {
        int id PK
        int report_id FK
        int message_id FK "NULL"
        varbinary original_name "🔒"
        char stored_name "32 hex"
        varchar mime_type
        int size_bytes
        char sha256 "64 hex"
        datetime created_at
    }

    audit_logs {
        int id PK
        int user_id FK "NULL = sistema"
        varchar action
        varchar subject_type
        int subject_id "sem FK (polimórfico)"
        json metadata "sem dados pessoais"
        varchar ip_address "NULL; só equipe"
        datetime created_at
    }

    rate_limits {
        int id PK
        varchar bucket
        char key_hmac "64 hex, nunca o IP"
        int attempts
        datetime expires_at
    }

    migrations {
        int id PK
        varchar filename UK
        datetime applied_at
    }
```

`rate_limits` e `migrations` não se relacionam com as demais: são tabelas de infraestrutura.

## Como ler as relações

- `||--o{`: um para zero ou muitos, lado "um" obrigatório. Ex.: toda denúncia tem exatamente uma categoria.
- `|o--o{`: um para zero ou muitos, lado "um" opcional (FK aceita `NULL`). Ex.: uma denúncia pode ainda não ter responsável.

## Índices e por que existem

Índice custa espaço e deixa `INSERT` um pouco mais lento; cada um precisa de uma consulta que o justifique. Os índices `UNIQUE` também garantem regra de negócio. (O InnoDB cria índice automaticamente para cada FK que não esteja coberta por outro índice.)

| Tabela | Índice | Consulta ou regra que justifica |
| --- | --- | --- |
| `users` | `UNIQUE(email)` | Login busca por e-mail (RF-05); impede dois usuários com o mesmo e-mail |
| `categories` | `UNIQUE(name)` | Impede categorias duplicadas (RF-12) |
| `reports` | `UNIQUE(protocol)` | Consulta pública por protocolo (RF-02); garante unicidade mesmo se o gerador colidir |
| `reports` | `(status, created_at)` | Lista do admin e auditor filtrada por status e ordenada por data (RF-06); painel "abertas há mais de 30 dias" (RF-14) |
| `reports` | `(assigned_to, status)` | Lista do analista: "minhas denúncias", com filtro de status (RF-06). Também serve como índice da FK `assigned_to` |
| `reports` | `(category_id)` | Filtro por categoria (RF-06), totais por categoria (RF-14) e FK |
| `report_status_history` | `(report_id, created_at)` | Histórico de uma denúncia em ordem cronológica (RF-02, RF-07) |
| `report_messages` | `(report_id, created_at)` | Mensagens de uma denúncia em ordem (RF-02, RF-07) |
| `attachments` | `(report_id)` | Anexos de uma denúncia (RF-07) e remoção na anonimização (RF-15) |
| `audit_logs` | `(subject_type, subject_id)` | "Tudo que aconteceu com a denúncia X" |
| `audit_logs` | `(user_id, created_at)` | Filtro por usuário e período (RF-13) |
| `rate_limits` | `UNIQUE(bucket, key_hmac)` | Uma linha por origem e tipo de limite; permite `INSERT … ON DUPLICATE KEY UPDATE` atômico |
| `rate_limits` | `(expires_at)` | Limpeza dos vencidos (RF-16) sem varrer a tabela |
| `migrations` | `UNIQUE(filename)` | Impede aplicar a mesma migration duas vezes |

No M6 cada consulta principal será conferida com `EXPLAIN` para provar que o índice esperado é usado.
