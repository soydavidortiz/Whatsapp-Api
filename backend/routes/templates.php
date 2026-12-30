<?php
require_once __DIR__.'/../controllers/TemplateController.php';

$router = new Router();

// Listar plantillas aprobadas (Video 19)
$router->get('/api/templates', function($req, $res) {
    $messageController = new TemplateController();
    return $messageController->listTemplates($req, $res);
});

// Obtener detalles de plantilla (Video 19)
$router->get('/api/templates/(\d+)', function($req, $res) {
    $messageController = new TemplateController();
    $req->params['id'] = $req->matches[1];
    return $messageController->getTemplate($req, $res);
});

// Crear nueva plantilla (Video 23)
$router->post('/api/templates', function($req, $res) {
    $messageController = new TemplateController();
    return $messageController->createTemplate($req, $res);
});

// Enviar mensaje plantilla (Video 22)
$router->post('/api/templates/send', function($req, $res) {
    $messageController = new TemplateController();
    return $messageController->sendTemplate($req, $res);
});

// Envío masivo (Video 25)
$router->post('/api/messages/queue', function($req, $res) {
    $messageController = new TemplateController();
    return $messageController->queueMessages($req, $res);
});

return $router;
