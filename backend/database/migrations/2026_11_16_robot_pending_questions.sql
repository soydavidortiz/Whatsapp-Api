-- ============================================================
-- Robot: preguntas que no pudo responder (paso 2)
-- Fecha: 2026-11-16
-- Se crea sola por código, pero se deja aquí para despliegues manuales.
-- ============================================================

CREATE TABLE IF NOT EXISTS robot_pending_questions (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    phone VARCHAR(30) NOT NULL,
    contact_name VARCHAR(150) DEFAULT NULL,
    question TEXT NOT NULL,
    status ENUM('pending','resolved','discarded') NOT NULL DEFAULT 'pending',
    attempts INT UNSIGNED NOT NULL DEFAULT 1,
    training_id INT UNSIGNED DEFAULT NULL,
    resolved_by INT UNSIGNED DEFAULT NULL,
    resolved_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_status (status),
    KEY idx_phone (phone),
    KEY idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
