<?php
require_once __DIR__ . '/config/env.php';
// 1. Configuración de CORS (Asegúrate de que tu frontend pueda comunicarse)
header("Access-Control-Allow-Origin: http://localhost/whatsapp/frontend/"); // Usa el puerto de tu frontend (3000, no 8000)
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header('Content-Type: application/json');

// 2. Validación del Webhook (GET)
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $token = (string) env('WHATSAPP_VERIFY_TOKEN', '');
    $hub_verify_token = $_GET['hub_verify_token'] ?? '';
    
    if ($hub_verify_token === $token) {
        echo $_GET['hub_challenge'];
        exit;
    }
    http_response_code(403);
    echo json_encode(['error' => 'Token inválido']);
    exit;
}

// 3. Procesamiento de Mensajes POST (Webhook de WhatsApp)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    file_put_contents('webhook.log', print_r($input, true)); // Debugging

    // Solo procesa si es un mensaje válido de WhatsApp
    if (isset($input['entry'][0]['changes'][0]['value']['messages'][0])) {
        require __DIR__ . '/config/whatsapp_config.php';
        require __DIR__ . '/models/Message.php';

        $messageData = $input['entry'][0]['changes'][0]['value']['messages'][0];
        $message = new Message();
        $message->saveMessage([
            'wa_id' => $messageData['from'],
            'wam_id' => $messageData['id'],
            'type' => $messageData['type'],
            'body' => $messageData['text']['body'] ?? '',
            'outgoing' => 0
        ]);
    }
    echo json_encode(['status' => 'success']);
    exit;
}

// 4. Endpoint API para el Frontend (GET /messages)
require __DIR__ . '/config/whatsapp_config.php';
require __DIR__ . '/models/Message.php';
$messages = Message::all();
echo json_encode($messages);

// Solo para la verificación del webhook
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $token = (string) env('WHATSAPP_VERIFY_TOKEN', '');
    $hub_verify_token = $_GET['hub_verify_token'] ?? '';
    
    if ($hub_verify_token === $token) {
        // Importante: Solo el hub_challenge, sin cabeceras ni formato
        echo $_GET['hub_challenge'];
        exit;
    }
    
    http_response_code(403);
    exit;
}