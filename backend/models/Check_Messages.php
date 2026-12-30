<?php
session_start();
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'No autorizado']);
    exit;
}

try {
    $pdo = Database::getConnection();
    $stmt = $pdo->prepare("SELECT id, contact_id, content, created_at FROM messages WHERE status = 'unread' ORDER BY created_at ASC");
    $stmt->execute();
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if ($messages) {
        echo json_encode(['hasNewMessages' => true, 'messages' => $messages]);
    } else {
        echo json_encode(['hasNewMessages' => false]);
    }
} catch (PDOException $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
