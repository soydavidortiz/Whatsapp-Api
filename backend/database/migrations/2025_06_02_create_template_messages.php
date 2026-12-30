<?php
$db = require __DIR__.'/../../backend/config/database.php';

try {
    // Tabla principal de plantillas
    $db->exec("CREATE TABLE IF NOT EXISTS message_templates (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        category ENUM('MARKETING', 'UTILITY', 'AUTHENTICATION') NOT NULL,
        status ENUM('DRAFT', 'PENDING', 'APPROVED', 'REJECTED') DEFAULT 'DRAFT',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NULL
    )");
    
    // Componentes de plantilla
    $db->exec("CREATE TABLE IF NOT EXISTS template_components (
        id INT AUTO_INCREMENT PRIMARY KEY,
        template_id INT NOT NULL,
        type ENUM('HEADER', 'BODY', 'FOOTER', 'BUTTONS') NOT NULL,
        text TEXT NULL,
        component_order INT DEFAULT 0,
        button_type ENUM('QUICK_REPLY', 'URL', 'PHONE_NUMBER') NULL,
        FOREIGN KEY (template_id) REFERENCES message_templates(id) ON DELETE CASCADE
    )");
    
    // Botones de plantilla
    $db->exec("CREATE TABLE IF NOT EXISTS template_buttons (
        id INT AUTO_INCREMENT PRIMARY KEY,
        component_id INT NOT NULL,
        button_type ENUM('QUICK_REPLY', 'URL', 'PHONE_NUMBER') NOT NULL,
        text VARCHAR(50) NOT NULL,
        url_example VARCHAR(255) NULL,
        phone_number VARCHAR(20) NULL,
        FOREIGN KEY (component_id) REFERENCES template_components(id) ON DELETE CASCADE
    )");
    
    // Cola de mensajes
    $db->exec("CREATE TABLE IF NOT EXISTS message_queue (
        id INT AUTO_INCREMENT PRIMARY KEY,
        batch_id VARCHAR(50) NOT NULL,
        template_id INT NOT NULL,
        phone VARCHAR(20) NOT NULL,
        payload TEXT NOT NULL,
        status ENUM('PENDING', 'SENT', 'FAILED') DEFAULT 'PENDING',
        retry_count INT DEFAULT 0,
        error TEXT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NULL,
        FOREIGN KEY (template_id) REFERENCES message_templates(id)
    )");
    
    echo "Migración completada con éxito\n";
    
} catch (PDOException $e) {
    die("Error en migración: " . $e->getMessage());
}
