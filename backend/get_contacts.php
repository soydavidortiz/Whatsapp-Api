<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");

try {
    require_once __DIR__ . '/config/db.php';
    $pdo = getDBConnection();
    
    // Solo usar wa_id si no hay columna de teléfono
    $sql = "SELECT 
                wa_id,
                wa_id as phone_number,
                COUNT(*) as message_count,
                MAX(created_at) as last_message_time
            FROM messages 
            WHERE wa_id IS NOT NULL 
            GROUP BY wa_id 
            ORDER BY last_message_time DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $contacts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'status' => 'success',
        'data' => $contacts
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
}
?>
