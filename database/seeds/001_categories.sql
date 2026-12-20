-- Categorias fictícias para demo e testes manuais (spec 02).
-- Idempotente: se o nome já existir, o ON DUPLICATE KEY não duplica nem dá erro.
INSERT INTO categories (name) VALUES
    ('Assédio moral'),
    ('Fraude')
ON DUPLICATE KEY UPDATE name = name;
