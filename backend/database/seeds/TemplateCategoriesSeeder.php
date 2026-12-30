<?php
$db = require __DIR__.'/../../backend/config/database.php';

try {
    // Categorías predefinidas
    $categories = [
        ['name' => 'Notificaciones', 'category' => 'UTILITY'],
        ['name' => 'Promociones', 'category' => 'MARKETING'],
        ['name' => 'Recordatorios', 'category' => 'UTILITY'],
        ['name' => 'Verificación', 'category' => 'AUTHENTICATION'],
        ['name' => 'Ofertas', 'category' => 'MARKETING']
    ];
    
    // Insertar categorías en configuración
    foreach ($categories as $cat) {
        $stmt = $db->prepare("INSERT INTO template_categories (name, category) VALUES (?, ?)");
        $stmt->execute([$cat['name'], $cat['category']]);
    }
    
    echo "Seeder ejecutado con éxito. Categorías creadas: ".count($categories);
    
} catch (PDOException $e) {
    die("Error en seeder: ".$e->getMessage());
}
