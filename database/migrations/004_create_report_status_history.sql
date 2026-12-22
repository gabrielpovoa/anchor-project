-- Histórico de status das denúncias (PRD, seção 6; spec 04). Append-only: só recebe INSERT,
-- por isso não tem updated_at. changed_by só é preenchido quando quem mudou foi a equipe (Q1).
CREATE TABLE report_status_history (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    report_id INT UNSIGNED NOT NULL,
    from_status ENUM(
        'received', 'in_triage', 'investigating', 'awaiting_reporter',
        'substantiated', 'unsubstantiated', 'archived'
    ) NULL,
    to_status ENUM(
        'received', 'in_triage', 'investigating', 'awaiting_reporter',
        'substantiated', 'unsubstantiated', 'archived'
    ) NOT NULL,
    changed_by_type ENUM('staff', 'reporter', 'system') NOT NULL,
    changed_by INT UNSIGNED NULL,
    justification VARCHAR(1000) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_history_report_created (report_id, created_at),
    CONSTRAINT fk_history_report FOREIGN KEY (report_id)
        REFERENCES reports (id) ON DELETE RESTRICT,
    CONSTRAINT fk_history_changed_by FOREIGN KEY (changed_by)
        REFERENCES users (id) ON DELETE RESTRICT,
    CONSTRAINT chk_history_changed_by_only_for_staff
        CHECK ((changed_by_type = 'staff') = (changed_by IS NOT NULL))
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci;
