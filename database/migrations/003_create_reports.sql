-- Denúncias (PRD, seção 6; spec 04). Campos 🔒 são binários: guardam nonce + texto criptografado.
CREATE TABLE reports (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    protocol CHAR(12) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    access_key_hash VARCHAR(255) NOT NULL,
    category_id INT UNSIGNED NOT NULL,
    status ENUM(
        'received', 'in_triage', 'investigating', 'awaiting_reporter',
        'substantiated', 'unsubstantiated', 'archived'
    ) NOT NULL DEFAULT 'received',
    is_anonymous TINYINT(1) NOT NULL DEFAULT 1,
    reporter_name VARBINARY(1100) NULL,
    reporter_email VARBINARY(1100) NULL,
    description BLOB NOT NULL,
    occurred_on DATE NULL,
    assigned_to INT UNSIGNED NULL,
    closed_at DATETIME NULL,
    anonymized_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_reports_protocol (protocol),
    KEY idx_reports_status_created (status, created_at),
    KEY idx_reports_assigned_status (assigned_to, status),
    KEY idx_reports_category (category_id),
    CONSTRAINT fk_reports_category FOREIGN KEY (category_id)
        REFERENCES categories (id) ON DELETE RESTRICT,
    CONSTRAINT fk_reports_assigned_to FOREIGN KEY (assigned_to)
        REFERENCES users (id) ON DELETE RESTRICT,
    CONSTRAINT chk_reports_anonymous_has_no_identity
        CHECK (is_anonymous = 0 OR (reporter_name IS NULL AND reporter_email IS NULL))
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci;
