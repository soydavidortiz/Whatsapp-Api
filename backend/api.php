<?php
// backend/api.php
// DEPRECATED: Usar backend/routes/api.php como router principal
require_once __DIR__ . '/config/env.php';
// CORS: configurable
$corsOrigin = env('CORS_ALLOWED_ORIGIN', 'http://localhost/whatsapp/frontend');
header("Access-Control-Allow-Origin: " . $corsOrigin);
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header('Content-Type: application/json');
header('X-Deprecated-Endpoint: use /whatsapp/backend/routes/api.php');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require 'config/whatsapp_config.php';
require 'models/Message.php';

//Message::init($pdo);

if (($_GET['path'] ?? '') === 'messages') {
  try {
    $msgs = Message::all();
    echo json_encode($msgs);
  } catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error'=>'Error interno','message'=>$e->getMessage()]);
  }
  exit;
}

http_response_code(400);
echo json_encode(['error'=>'Bad endpoint']);



require __DIR__ . '/models/Message.php';

$path   = $_GET['path']   ?? '';
$method = $_SERVER['REQUEST_METHOD'];

function getJsonBody(){
    $raw = file_get_contents('php://input');
    return json_decode($raw, true) ?: [];
}

try {
    // GET /api.php?path=messages
    if ($path === 'messages' && $method === 'GET') {
        $msgs = Message::all();      // Ajusta aquí para paginar o filtrar por contacto
        echo json_encode($msgs);
        exit;
    }

    // GET /api.php?path=messages&contact=WA_ID
    if ($path === 'messages' && $method === 'GET' && isset($_GET['contact'])) {
        $contact = $_GET['contact'];
        $msgs    = Message::where('wa_id', $contact)->get();
        echo json_encode($msgs);
        exit;
    }

    // POST /api.php?path=messages/send
    if ($path === 'messages/send' && $method === 'POST') {
        $data = getJsonBody();
        // Aquí tu lógica de envío: p.ej. llama a la API de Meta y guardas en BD
        $resp = Message::sendMessage($data);
        echo json_encode($resp);
        exit;
    }

    // Si no matchea nada
    http_response_code(404);
    echo json_encode(['error'=>'Endpoint no encontrado']);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error'=>'Error interno','messages'=>$e->getMessage()]);
}
