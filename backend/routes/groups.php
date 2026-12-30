<?php

require_once __DIR__ . '/../controllers/GroupController.php';

$controller = new GroupController();
$action = $_GET['action'] ?? '';

switch ($action) {
    case 'create':
        $controller->create();
        break;

    case 'list':
        $controller->list();
        break;

    case 'members':
        $controller->getMembers();
        break;

    case 'available-contacts':
        $controller->getAvailableContacts();
        break;

    case 'add-members':
        $controller->addMembers();
        break;

    default:
        http_response_code(404);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false,
            'message' => 'Acci¨®n de grupos no v¨¢lida'
        ], JSON_UNESCAPED_UNICODE);
        exit;
}
