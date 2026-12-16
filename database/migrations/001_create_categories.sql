-- Categorias de denúncia (PRD, seção 6). Um comando por arquivo (spec 02).
-- UNIQUE(name) com collation _ai_ci: "Fraude", "fraude" e "Fráude" contam como iguais.
CREATE TABLE categories (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uq_categories_name (name)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci;
