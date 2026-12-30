<?php
require_once __DIR__ . '/env.php';

function getDBConnection() {
    $host = env('DB_HOST', 'localhost');
    $dbname = env('DB_NAME', 'whatsapp');
    $username = env('DB_USER', 'root');
    $password = env('DB_PASS', '');
    $charset = env('DB_CHARSET', 'utf8mb4');
    $timeout = (int) env('DB_TIMEOUT', 10);

    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_TIMEOUT => $timeout,
    ];

    try {
        $dsn = "mysql:host=$host;dbname=$dbname;charset=$charset";
        return new PDO($dsn, $username, $password, $options);
    } catch (PDOException $e) {
        error_log('Error de conexión DB: ' . $e->getMessage());
        return null;
    }
}
// Variables globales (compatibilidad)
$pdo = getDBConnection();

/**
 * Esquema del paso 3: áreas/roles, rol por usuario y entregas de conversación.
 * Se ejecuta una sola vez por petición y es idempotente.
 */
function ensureAdvisorSchema($pdo) {
    static $done = false;
    if ($done || !$pdo) {
        return;
    }
    $done = true;
    try {
        $pdo->exec("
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
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $pdo->exec("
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
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'role_id'");
        $hasRole = $stmt && $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$hasRole) {
            $pdo->exec("ALTER TABLE users ADD COLUMN role_id INT UNSIGNED NULL AFTER active");
        }

        // Administrador / dueño de la cuenta. El primer usuario activo queda como
        // administrador la primera vez que se crea la columna.
        $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'is_admin'");
        $hasAdmin = $stmt && $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$hasAdmin) {
            $pdo->exec("ALTER TABLE users ADD COLUMN is_admin TINYINT(1) NOT NULL DEFAULT 0 AFTER role_id");
            try {
                $ownerId = $pdo->query("SELECT id FROM users WHERE active = 1 ORDER BY id ASC LIMIT 1")->fetchColumn();
                if ($ownerId) {
                    $pdo->prepare("UPDATE users SET is_admin = 1 WHERE id = ?")->execute([$ownerId]);
                }
            } catch (Exception $e) {
                error_log('No se pudo marcar el administrador inicial: ' . $e->getMessage());
            }
        }

        // Round-robin del área: recuerda a quién se le entregó la última conversación.
        $stmt = $pdo->query("SHOW COLUMNS FROM roles_areas LIKE 'last_assigned_user_id'");
        $hasRoundRobin = $stmt && $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$hasRoundRobin) {
            $pdo->exec("ALTER TABLE roles_areas ADD COLUMN last_assigned_user_id INT UNSIGNED NULL AFTER active");
        }

        // Asignación persistente por conversación (incluye las que el robot sí responde).
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS conversation_assignments (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                phone VARCHAR(30) NOT NULL,
                contact_name VARCHAR(150) DEFAULT NULL,
                area_id INT UNSIGNED DEFAULT NULL,
                assigned_user_id INT UNSIGNED DEFAULT NULL,
                status ENUM('queued','assigned','closed') NOT NULL DEFAULT 'queued',
                assigned_at DATETIME DEFAULT NULL,
                closed_at DATETIME DEFAULT NULL,
                last_message_at DATETIME DEFAULT NULL,
                last_message_preview VARCHAR(255) DEFAULT NULL,
                unread_count INT UNSIGNED NOT NULL DEFAULT 0,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uniq_phone (phone),
                KEY idx_assigned (assigned_user_id),
                KEY idx_area (area_id),
                KEY idx_status (status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // Notificaciones internas (campana + toast + notificación del navegador).
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS chat_notifications (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                user_id INT UNSIGNED NOT NULL,
                phone VARCHAR(30) NOT NULL,
                type VARCHAR(40) NOT NULL DEFAULT 'assigned',
                title VARCHAR(190) NOT NULL,
                body VARCHAR(500) DEFAULT NULL,
                count INT UNSIGNED NOT NULL DEFAULT 1,
                read_at DATETIME DEFAULT NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_user_unread (user_id, read_at),
                KEY idx_phone (phone)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // Bitácora de la ruta que tomó el robot por mensaje (flujo/entrenamiento/fallback).
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS robot_route_log (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                phone VARCHAR(30) DEFAULT NULL,
                message VARCHAR(500) DEFAULT NULL,
                route VARCHAR(40) NOT NULL,
                detail VARCHAR(255) DEFAULT NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_phone (phone),
                KEY idx_created (created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    } catch (Exception $e) {
        error_log('Error preparando esquema de asesores: ' . $e->getMessage());
    }
}
