-- ============================================================
-- Paso 3: áreas/roles, rol por usuario y entregas de conversación
-- Fecha: 2026-11-16
-- El código crea todo automáticamente; este archivo es para
-- despliegues manuales o revisión en el servidor.
-- ============================================================

CREATE TABLE IF NOT EXISTS roles_areas (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(120) NOT NULL,
    keywords TEXT NOT NULL,
    description VARCHAR(255) DEFAULT NULL,
    active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_active (active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS conversation_handoffs (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    phone VARCHAR(30) NOT NULL,
    contact_name VARCHAR(150) DEFAULT NULL,
    area_id INT UNSIGNED DEFAULT NULL,
    assigned_user_id INT UNSIGNED DEFAULT NULL,
    status ENUM('pending','assigned','closed') NOT NULL DEFAULT 'pending',
    reason VARCHAR(190) DEFAULT NULL,
    last_question TEXT DEFAULT NULL,
    summary TEXT DEFAULT NULL,
    pending_question_id INT UNSIGNED DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    assigned_at DATETIME DEFAULT NULL,
    closed_at DATETIME DEFAULT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_phone (phone),
    KEY idx_status (status),
    KEY idx_area (area_id),
    KEY idx_assigned (assigned_user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Si la columna ya existe, MySQL devolverá error 1060; se puede ignorar.
ALTER TABLE users ADD COLUMN role_id INT UNSIGNED NULL AFTER active;
