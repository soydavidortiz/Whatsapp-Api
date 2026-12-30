<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");

try {
    require_once __DIR__ . '/config/db.php';
    $pdo = getDBConnection();
    
    $contact_id = $_GET['contact_id'] ?? '';
    
    if (empty($contact_id)) {
        throw new Exception('contact_id es requerido');
    }
    
    // Usar wa_id para buscar mensajes
    $sql = "SELECT 
                id,
                wa_id,
                wam_id,
                type,
                outgoing,
                body,
                status,
                caption,
                created_at,
                updated_at
            FROM messages 
            WHERE wa_id = :contact_id 
            ORDER BY created_at ASC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':contact_id', $contact_id);
    $stmt->execute();
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'status' => 'success',
        'data' => $messages,
        'debug' => [
            'contact_id' => $contact_id,
            'total_messages' => count($messages)
        ]
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage(),
        'contact_id' => $_GET['contact_id'] ?? 'no proporcionado'
    ]);
}
?>
