<?php
require_once __DIR__ . '/../config/env.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../controllers/ContactController.php';
require_once __DIR__ . '/../services/MessageService.php';
require_once __DIR__ . '/../services/AssignmentService.php';

$displayErrors = env('DISPLAY_ERRORS', '0');
error_reporting(E_ALL);
ini_set('display_errors', $displayErrors === '1' ? 1 : 0);
ini_set('log_errors', 1);
date_default_timezone_set('America/Bogota');

if (ob_get_level()) {
    ob_end_clean();
}
ob_start();

$corsOrigin = trim((string) env('CORS_ALLOWED_ORIGIN', '*'));
// Si por error se configuró una URL con path (p. ej. http://localhost/whatsapp/frontend),
// el navegador nunca la enviará como Origin: usar comodín.
if ($corsOrigin === '' || substr_count($corsOrigin, '/') > 2) {
    $corsOrigin = '*';
}
header("Access-Control-Allow-Origin: " . $corsOrigin);
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, Accept, X-Requested-With");
header("Content-Type: application/json; charset=utf-8");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

if (!defined('WHATSAPP_ACCESS_TOKEN')) {
    define('WHATSAPP_ACCESS_TOKEN', env('WHATSAPP_ACCESS_TOKEN', ''));
}
if (!defined('PHONE_NUMBER_ID')) {
    define('PHONE_NUMBER_ID', env('PHONE_NUMBER_ID', ''));
}
if (!defined('WHATSAPP_GRAPH_VERSION')) {
    define('WHATSAPP_GRAPH_VERSION', env('WHATSAPP_GRAPH_VERSION', 'v25.0'));
}
if (!defined('CHAT_UPLOADS_DIR')) {
    $chatUploadsDir = realpath(__DIR__ . '/../../frontend/chat') . '/uploads';
    define('CHAT_UPLOADS_DIR', $chatUploadsDir);
}
if (!defined('CHAT_UPLOADS_BASE_URL')) {
    $chatUploadsBase = trim((string) env('CHAT_UPLOADS_BASE_URL', ''));
    if ($chatUploadsBase === '') {
        $chatUploadsBase = app_base_url() . '/frontend/chat/uploads';
    }
    define('CHAT_UPLOADS_BASE_URL', rtrim($chatUploadsBase, '/'));
}

function getRawJsonBodySafe() {
    static $cached = null;

    if ($cached !== null) {
        return $cached;
    }

    $rawInput = file_get_contents('php://input');

    if (empty($rawInput)) {
        $cached = [];
        return $cached;
    }

    $data = json_decode($rawInput, true);
    if (json_last_error() !== JSON_ERROR_NONE || !is_array($data)) {
        $cached = [];
        return $cached;
    }

    $cached = $data;
    return $cached;
}

function getResolvedPath() {
    $path = '';

    if (isset($_GET['path']) && trim((string)$_GET['path']) !== '') {
        $path = trim((string)$_GET['path']);
    } elseif (isset($_POST['path']) && trim((string)$_POST['path']) !== '') {
        $path = trim((string)$_POST['path']);
    } else {
        $jsonBody = getRawJsonBodySafe();
        if (isset($jsonBody['path']) && trim((string)$jsonBody['path']) !== '') {
            $path = trim((string)$jsonBody['path']);
        }
    }

    return trim($path, '/');
}

$path = getResolvedPath();
$method = $_SERVER['REQUEST_METHOD'];

error_log("🚀 REQUEST: " . $_SERVER['REQUEST_METHOD'] . " " . $_SERVER['REQUEST_URI']);
error_log("🚀 PATH: " . $path);

function getJsonBody() {
    $rawInput = file_get_contents('php://input');

    if (!empty($_POST)) {
        return $_POST;
    }

    if (empty($rawInput)) {
        return [];
    }

    $data = json_decode($rawInput, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Invalid JSON input']);
        exit;
    }

    return $data ?: [];
}

function successResponse($data = null, $message = 'Operación exitosa') {
    $response = [
        'status' => 'success',
        'message' => $message
    ];
    if ($data !== null) {
        $response['data'] = $data;
    }
    return $response;
}

function errorResponse($message = 'Error desconocido', $code = 400) {
    http_response_code($code);
    return [
        'status' => 'error',
        'message' => $message
    ];
}

function handleUsersList($pdo) {
    try {
        if (!$pdo) { return errorResponse('Error de conexión a BD', 500); }
        ensureAdvisorSchema($pdo);
        $stmt = $pdo->query("
            SELECT u.id, u.name, u.email, u.username, u.whatsapp, u.created_at, u.active,
                   u.role_id, u.is_admin, a.name AS role_name,
                   p.chat_access, p.contacts_access, p.templates_access, p.robots_access
            FROM users u
            LEFT JOIN user_permissions p ON p.user_id = u.id
            LEFT JOIN roles_areas a ON a.id = u.role_id
            ORDER BY u.id ASC
        ");
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return successResponse($users, 'Usuarios obtenidos');
    } catch (Exception $e) {
        error_log('❌ Error en handleUsersList: ' . $e->getMessage());
        return errorResponse('Error obteniendo usuarios: ' . $e->getMessage(), 500);
    }
}

function handleUserCreate($pdo, $data) {
    try {
        if (!$pdo) { return errorResponse('Error de conexión a BD', 500); }
        $name = trim($data['name'] ?? ''); $username = trim($data['username'] ?? ''); $email = trim($data['email'] ?? ''); $whatsapp = trim($data['whatsapp'] ?? ''); $password = $data['password'] ?? '';
        if ($name === '' || $username === '' || $email === '' || $password === '') { return errorResponse('Campos requeridos: name, username, email, password', 400); }
        $hashed = password_hash($password, PASSWORD_BCRYPT);
        ensureAdvisorSchema($pdo);
        $roleId = intval($data['role_id'] ?? 0);
        $isAdmin = !empty($data['is_admin']) ? 1 : 0;
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("INSERT INTO users (name, email, whatsapp, username, password_hash, active, role_id, is_admin, created_at) VALUES (?, ?, ?, ?, ?, 1, ?, ?, NOW())");
        $stmt->execute([$name, $email, $whatsapp !== '' ? $whatsapp : null, $username, $hashed, $roleId > 0 ? $roleId : null, $isAdmin]);
        $userId = $pdo->lastInsertId();
        $stmtP = $pdo->prepare("INSERT INTO user_permissions (user_id, chat_access, contacts_access, templates_access, robots_access) VALUES (?, ?, ?, ?, ?)");
        $stmtP->execute([$userId, intval($data['chat_access'] ?? 0), intval($data['contacts_access'] ?? 0), intval($data['templates_access'] ?? 0), intval($data['robots_access'] ?? 0)]);
        $pdo->commit();
        return successResponse(['id' => $userId], 'Usuario creado correctamente');
    } catch (Exception $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        error_log('❌ Error en handleUserCreate: ' . $e->getMessage());
        return errorResponse('Error creando usuario: ' . $e->getMessage(), 500);
    }
}

function handleUserDelete($pdo, $data) {
    try {
        if (!$pdo) { return errorResponse('Error de conexión a BD', 500); }
        $id = intval($data['id'] ?? 0);
        if ($id <= 0) { return errorResponse('ID inválido', 400); }
        $pdo->beginTransaction();
        $pdo->prepare("DELETE FROM user_permissions WHERE user_id = ?")->execute([$id]);
        $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$id]);
        $pdo->commit();
        return successResponse(['id' => $id], 'Usuario eliminado correctamente');
    } catch (Exception $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        error_log('Error en handleUserDelete: ' . $e->getMessage());
        return errorResponse('Error eliminando usuario: ' . $e->getMessage(), 500);
    }
}

function handleUserToggle($pdo, $data) {
    try {
        if (!$pdo) { return errorResponse('Error de conexión a BD', 500); }
        $id = intval($data['id'] ?? 0);
        if ($id <= 0) { return errorResponse('ID inválido', 400); }
        $stmt = $pdo->prepare("SELECT active FROM users WHERE id = ?");
        $stmt->execute([$id]);
        $current = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($current === false) { return errorResponse('Usuario no encontrado', 404); }
        $value = ((int)($current['active'] ?? 1) === 1) ? 0 : 1;
        $pdo->prepare("UPDATE users SET active = ? WHERE id = ?")->execute([$value, $id]);
        return successResponse(['id' => $id, 'active' => $value], $value ? 'Usuario activado' : 'Usuario inactivado');
    } catch (Exception $e) {
        error_log('Error en handleUserToggle: ' . $e->getMessage());
        return errorResponse('Error actualizando usuario: ' . $e->getMessage(), 500);
    }
}

function handleUserUpdate($pdo, $data) {
    try {
        if (!$pdo) { return errorResponse('Error de conexión a BD', 500); }
        $id = intval($data['id'] ?? 0);
        if ($id <= 0) { return errorResponse('ID inválido', 400); }
        $name = trim($data['name'] ?? ''); $username = trim($data['username'] ?? ''); $email = trim($data['email'] ?? ''); $whatsapp = trim($data['whatsapp'] ?? '');
        if ($name === '' || $username === '' || $email === '') { return errorResponse('Campos requeridos: name, username, email', 400); }
        ensureAdvisorSchema($pdo);
        $roleId = intval($data['role_id'] ?? 0);
        $isAdmin = !empty($data['is_admin']) ? 1 : 0;
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("UPDATE users SET name = ?, username = ?, email = ?, whatsapp = ?, role_id = ?, is_admin = ? WHERE id = ?");
        $stmt->execute([$name, $username, $email, $whatsapp !== '' ? $whatsapp : null, $roleId > 0 ? $roleId : null, $isAdmin, $id]);
        $stmtP = $pdo->prepare("INSERT INTO user_permissions (user_id, chat_access, contacts_access, templates_access, robots_access) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE chat_access = VALUES(chat_access), contacts_access = VALUES(contacts_access), templates_access = VALUES(templates_access), robots_access = VALUES(robots_access)");
        $stmtP->execute([$id, intval($data['chat_access'] ?? 0), intval($data['contacts_access'] ?? 0), intval($data['templates_access'] ?? 0), intval($data['robots_access'] ?? 0)]);
        $pdo->commit();
        return successResponse(['id' => $id], 'Usuario actualizado correctamente');
    } catch (Exception $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        error_log('❌ Error en handleUserUpdate: ' . $e->getMessage());
        return errorResponse('Error actualizando usuario: ' . $e->getMessage(), 500);
    }
}


function getTableColumns($pdo, $tableName) {
    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM `$tableName`");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $columns = [];

        foreach ($rows as $row) {
            if (isset($row['Field'])) {
                $columns[] = $row['Field'];
            }
        }

        return $columns;
    } catch (Exception $e) {
        error_log("❌ Error obteniendo columnas de $tableName: " . $e->getMessage());
        return [];
    }
}

function hasColumn($columns, $name) {
    return in_array($name, $columns, true);
}

function firstExistingColumn($columns, $options, $default = null) {
    foreach ($options as $option) {
        if (in_array($option, $columns, true)) {
            return $option;
        }
    }
    return $default;
}

function normalizePhone($value) {
    return preg_replace('/[^\d]/', '', (string)$value);
}

function ensureDirectory($dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    return is_dir($dir);
}

function sanitizeFileName($name) {
    $name = preg_replace('/[^A-Za-z0-9\-_\.]/', '_', $name);
    $name = preg_replace('/_+/', '_', $name);
    return trim($name, '_');
}

function detectUploadCategory($extension, $mimeType) {
    $extension = strtolower((string)$extension);
    $mimeType = strtolower((string)$mimeType);

    $imageExt = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    $audioExt = ['mp3', 'ogg', 'aac', 'm4a', 'wav', 'webm', 'opus', 'oga'];
    $videoExt = ['mp4', 'mov', 'avi', 'mkv'];
    $documentExt = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'csv'];

    if (in_array($extension, $imageExt, true) || str_starts_with($mimeType, 'image/')) {
        return 'images';
    }

    if (in_array($extension, $audioExt, true) || str_starts_with($mimeType, 'audio/')) {
        return 'audios';
    }

    if (in_array($extension, $videoExt, true) || str_starts_with($mimeType, 'video/')) {
        return 'videos';
    }

    if (in_array($extension, $documentExt, true)) {
        return 'documents';
    }

    return 'documents';
}

function getMediaTypeFromUpload($extension, $mimeType) {
    $extension = strtolower((string)$extension);
    $mimeType = strtolower((string)$mimeType);

    $imageExt = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    $audioExt = ['mp3', 'ogg', 'aac', 'm4a', 'wav', 'webm', 'opus', 'oga'];
    $videoExt = ['mp4', 'mov', 'avi', 'mkv', 'webm'];
    $documentExt = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'csv'];

    if (in_array($extension, $imageExt, true) || str_starts_with($mimeType, 'image/')) {
        if ($extension === 'webp') {
            return 'sticker';
        }
        return 'image';
    }

    if (in_array($extension, $audioExt, true) || str_starts_with($mimeType, 'audio/')) {
        return 'audio';
    }

    if (in_array($extension, $videoExt, true) || str_starts_with($mimeType, 'video/')) {
        return 'video';
    }

    if (in_array($extension, $documentExt, true)) {
        return 'document';
    }

    return 'document';
}

function handleFileUploadApi() {
    try {
        if (empty($_FILES['file'])) {
            return errorResponse('No se recibió ningún archivo', 400);
        }

        $file = $_FILES['file'];

        if (!isset($file['error']) || is_array($file['error'])) {
            return errorResponse('Archivo inválido', 400);
        }

        if ($file['error'] !== UPLOAD_ERR_OK) {
            return errorResponse('Error subiendo archivo. Código: ' . $file['error'], 400);
        }

        $originalName = $file['name'] ?? 'archivo';
        $tmpPath = $file['tmp_name'] ?? '';
        $size = (int)($file['size'] ?? 0);

        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            return errorResponse('Archivo temporal inválido', 400);
        }

        if ($size <= 0) {
            return errorResponse('Archivo vacío', 400);
        }

        if ($size > 30 * 1024 * 1024) {
            return errorResponse('El archivo supera el límite permitido de 30 MB', 400);
        }

        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $tmpPath);
        finfo_close($finfo);

        $allowedExtensions = [
            'jpg', 'jpeg', 'png', 'webp', 'gif',
            'mp3', 'ogg', 'aac', 'm4a', 'wav', 'webm', 'opus', 'oga',
            'mp4', 'mov', 'avi', 'mkv',
            'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'csv'
        ];

        if (!in_array($extension, $allowedExtensions, true)) {
            return errorResponse('Tipo de archivo no permitido', 400);
        }

        $category = detectUploadCategory($extension, $mimeType);
        $mediaType = getMediaTypeFromUpload($extension, $mimeType);

        if (!ensureDirectory(CHAT_UPLOADS_DIR)) {
            return errorResponse('No se pudo crear la carpeta base de uploads', 500);
        }

        $targetDir = CHAT_UPLOADS_DIR . '/' . $category;
        if (!ensureDirectory($targetDir)) {
            return errorResponse('No se pudo crear la carpeta destino', 500);
        }

        $safeBaseName = sanitizeFileName(pathinfo($originalName, PATHINFO_FILENAME));
        if ($safeBaseName === '') {
            $safeBaseName = 'archivo';
        }

        $finalName = $safeBaseName . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $extension;
        $targetPath = $targetDir . '/' . $finalName;

        if (!move_uploaded_file($tmpPath, $targetPath)) {
            return errorResponse('No se pudo mover el archivo al destino final', 500);
        }

        $publicUrl = CHAT_UPLOADS_BASE_URL . '/' . $category . '/' . $finalName;

        return successResponse([
            'file_name' => $finalName,
            'original_name' => $originalName,
            'mime_type' => $mimeType,
            'size' => $size,
            'category' => $category,
            'media_type' => $mediaType,
            'url' => $publicUrl
        ], 'Archivo subido correctamente');

    } catch (Exception $e) {
        error_log("❌ Error en handleFileUploadApi: " . $e->getMessage());
        return errorResponse('Error subiendo archivo: ' . $e->getMessage(), 500);
    }
}

function findContactByPhoneOrWaId($pdo, $value) {
    $clean = normalizePhone($value);
    $stmt = $pdo->prepare("
        SELECT * FROM contacts
        WHERE phone = :clean
           OR wa_id = :clean
        LIMIT 1
    ");
    $stmt->execute([':clean' => $clean]);
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

function createOrUpdateContactByPhone($pdo, $phone, $name = null) {
    $columns = getTableColumns($pdo, 'contacts');
    if (empty($columns)) {
        return null;
    }

    $cleanPhone = normalizePhone($phone);
    if ($cleanPhone === '') {
        return null;
    }

    $existing = findContactByPhoneOrWaId($pdo, $cleanPhone);
    $now = date('Y-m-d H:i:s');

    if ($existing) {
        $updateParts = [];
        $params = [':id' => $existing['id']];

        if (hasColumn($columns, 'wa_id')) {
            $updateParts[] = "wa_id = :wa_id";
            $params[':wa_id'] = $cleanPhone;
        }
        if (hasColumn($columns, 'phone')) {
            $updateParts[] = "phone = :phone";
            $params[':phone'] = $cleanPhone;
        }
        if (!empty($name) && hasColumn($columns, 'name') && empty($existing['name'])) {
            $updateParts[] = "name = :name";
            $params[':name'] = $name;
        }
        if (hasColumn($columns, 'updated_at')) {
            $updateParts[] = "updated_at = :updated_at";
            $params[':updated_at'] = $now;
        }

        if (!empty($updateParts)) {
            $sql = "UPDATE contacts SET " . implode(', ', $updateParts) . " WHERE id = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
        }

        return $existing['id'];
    }

    $fields = [];
    $placeholders = [];
    $params = [];

    $possibleValues = [
        'wa_id' => $cleanPhone,
        'phone' => $cleanPhone,
        'name' => $name ?: 'Contacto WhatsApp',
        'status' => 'active',
        'created_at' => $now,
        'updated_at' => $now
    ];

    foreach ($possibleValues as $column => $value) {
        if (hasColumn($columns, $column)) {
            $fields[] = $column;
            $placeholders[] = ':' . $column;
            $params[':' . $column] = $value;
        }
    }

    if (empty($fields)) {
        return null;
    }

    $sql = "INSERT INTO contacts (" . implode(', ', $fields) . ")
            VALUES (" . implode(', ', $placeholders) . ")";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return $pdo->lastInsertId();
}

function updateContactMessageMeta($pdo, $phone, $message, $isOutgoing = false) {
    $columns = getTableColumns($pdo, 'contacts');
    if (empty($columns)) {
        return;
    }

    $cleanPhone = normalizePhone($phone);
    if ($cleanPhone === '') {
        return;
    }

    $contactIdColumn = firstExistingColumn($columns, ['wa_id', 'phone']);
    if (!$contactIdColumn) {
        return;
    }

    $parts = [];
    $params = [':contact_id' => $cleanPhone];

    if (hasColumn($columns, 'last_message')) {
        $parts[] = "last_message = :last_message";
        $params[':last_message'] = $message;
    }
    if (hasColumn($columns, 'last_message_time')) {
        $parts[] = "last_message_time = :last_message_time";
        $params[':last_message_time'] = date('Y-m-d H:i:s');
    }
    if (hasColumn($columns, 'last_message_outgoing')) {
        $parts[] = "last_message_outgoing = :last_message_outgoing";
        $params[':last_message_outgoing'] = $isOutgoing ? 1 : 0;
    }
    if (hasColumn($columns, 'message_count')) {
        $parts[] = "message_count = COALESCE(message_count, 0) + 1";
    }
    if (!$isOutgoing && hasColumn($columns, 'unread_count')) {
        $parts[] = "unread_count = COALESCE(unread_count, 0) + 1";
    }
    if (hasColumn($columns, 'updated_at')) {
        $parts[] = "updated_at = :updated_at";
        $params[':updated_at'] = date('Y-m-d H:i:s');
    }

    if (empty($parts)) {
        return;
    }

    $sql = "UPDATE contacts SET " . implode(', ', $parts) . " WHERE {$contactIdColumn} = :contact_id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
}

function handleContactsList($pdo, $data) {
    try {
        error_log("🚀 [handleContactsList] Iniciando");

        $page = max(1, intval($data['page'] ?? 1));
        $limit = max(1, min(500, intval($data['limit'] ?? 25)));
        $search = trim((string)($data['search'] ?? ''));
        $label = trim((string)($data['label'] ?? ''));
        $status = trim((string)($data['status'] ?? ''));
        $offset = ($page - 1) * $limit;

        if (!$pdo) {
            return errorResponse('Error de conexión a BD', 500);
        }

        $columns = getTableColumns($pdo, 'contacts');
        if (empty($columns)) {
            return errorResponse('No se pudo leer la tabla contacts', 500);
        }

        $whereConditions = [];
        $params = [];

        if ($search !== '') {
            $searchParts = [];
            foreach (['name', 'last_name', 'email', 'phone', 'wa_id'] as $field) {
                if (hasColumn($columns, $field)) {
                    $searchParts[] = "$field LIKE :search";
                }
            }
            if (!empty($searchParts)) {
                $whereConditions[] = '(' . implode(' OR ', $searchParts) . ')';
                $params[':search'] = '%' . $search . '%';
            }
        }

        if ($label !== '' && hasColumn($columns, 'labels')) {
            $whereConditions[] = "labels LIKE :label";
            $params[':label'] = '%' . $label . '%';
        }

        if ($status !== '' && hasColumn($columns, 'status')) {
            $whereConditions[] = "status = :status";
            $params[':status'] = $status;
        }

        $whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';
        $orderBy = hasColumn($columns, 'created_at') ? 'created_at DESC' : 'id DESC';

        $countQuery = "SELECT COUNT(*) as total FROM contacts $whereClause";
        $countStmt = $pdo->prepare($countQuery);
        $countStmt->execute($params);
        $countResult = $countStmt->fetch(PDO::FETCH_ASSOC);
        $total = intval($countResult['total'] ?? 0);

        $query = "SELECT * FROM contacts $whereClause ORDER BY $orderBy LIMIT :limit OFFSET :offset";
        $stmt = $pdo->prepare($query);

        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

        $stmt->execute();
        $contacts = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return successResponse([
            'contacts' => $contacts,
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
            'pages' => max(1, ceil($total / $limit))
        ], 'Contactos obtenidos exitosamente');

    } catch (Exception $e) {
        error_log("❌ Error en handleContactsList: " . $e->getMessage());
        return errorResponse('Error obteniendo contactos: ' . $e->getMessage(), 500);
    }
}

function handleGetAllContacts($pdo) {
    try {
        if (!$pdo) {
            return errorResponse('Error de conexión a BD', 500);
        }

        $columns = getTableColumns($pdo, 'contacts');
        if (empty($columns)) {
            return errorResponse('No se pudo leer la tabla contacts', 500);
        }

        $orderBy = in_array('last_message_time', $columns, true)
            ? 'last_message_time DESC'
            : (in_array('created_at', $columns, true) ? 'created_at DESC' : 'id DESC');

        $stmt = $pdo->prepare("SELECT * FROM contacts ORDER BY $orderBy LIMIT 500");
        $stmt->execute();
        $contacts = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return successResponse($contacts, 'Contactos obtenidos exitosamente');
    } catch (Exception $e) {
        error_log("❌ Error en handleGetAllContacts: " . $e->getMessage());
        return errorResponse('Error obteniendo contactos: ' . $e->getMessage(), 500);
    }
}

function handleGetAllLabelsApi($pdo) {
    try {
        if (!class_exists('Contact')) {
            require_once __DIR__ . '/../models/Contact.php';
        }
        $labels = Contact::getAllLabels();
        return successResponse($labels, 'Etiquetas obtenidas');
    } catch (Exception $e) {
        error_log("❌ Error en handleGetAllLabelsApi: " . $e->getMessage());
        return errorResponse('Error obteniendo etiquetas: ' . $e->getMessage(), 500);
    }
}

function handleGetContactsByLabelsApi($pdo, $labelsParam) {
    try {
        if (!$pdo) {
            return errorResponse('Error de conexión a BD', 500);
        }

        if (empty($labelsParam)) {
            return successResponse([], 'Sin etiquetas seleccionadas');
        }

        if (!class_exists('Contact')) {
            require_once __DIR__ . '/../models/Contact.php';
        }

        $selectedLabels = array_filter(array_map('trim', explode(',', $labelsParam)));
        if (empty($selectedLabels)) {
            return successResponse([], 'Sin etiquetas válidas');
        }

        $contacts = Contact::getByLabels($selectedLabels);
        return successResponse($contacts, 'Contactos obtenidos por etiquetas');
    } catch (Exception $e) {
        error_log("❌ Error en handleGetContactsByLabelsApi: " . $e->getMessage());
        return errorResponse('Error obteniendo contactos por etiquetas: ' . $e->getMessage(), 500);
    }
}

function handleMarkContactAsRead($pdo, $data) {
    try {
        if (!$pdo) {
            return errorResponse('Error de conexión a BD', 500);
        }

        $waId = normalizePhone($data['wa_id'] ?? '');
        if ($waId === '') {
            return errorResponse('wa_id requerido', 400);
        }

        $columns = getTableColumns($pdo, 'contacts');
        if (empty($columns)) {
            return errorResponse('No se pudo leer la tabla contacts', 500);
        }

        $contactIdColumn = firstExistingColumn($columns, ['wa_id', 'phone']);
        if (!$contactIdColumn) {
            return errorResponse('No existe columna válida para actualizar el contacto', 500);
        }

        $parts = [];
        $params = [':wa_id' => $waId];

        if (hasColumn($columns, 'unread_count')) {
            $parts[] = "unread_count = 0";
        }

        if (hasColumn($columns, 'updated_at')) {
            $parts[] = "updated_at = :updated_at";
            $params[':updated_at'] = date('Y-m-d H:i:s');
        }

        if (empty($parts)) {
            return successResponse(['wa_id' => $waId], 'No había campos para actualizar');
        }

        $sql = "UPDATE contacts SET " . implode(', ', $parts) . " WHERE {$contactIdColumn} = :wa_id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        return successResponse(['wa_id' => $waId], 'Chat marcado como leído');
    } catch (Exception $e) {
        error_log("❌ Error en handleMarkContactAsRead: " . $e->getMessage());
        return errorResponse('Error marcando chat como leído: ' . $e->getMessage(), 500);
    }
}

function handleMarkMessagesAsRead($pdo, $data) {
    try {
        if (!$pdo) {
            return errorResponse('Error de conexión a BD', 500);
        }

        $waId = normalizePhone($data['wa_id'] ?? '');
        if ($waId === '') {
            return errorResponse('wa_id requerido', 400);
        }

        $columns = getTableColumns($pdo, 'messages');
        if (empty($columns)) {
            return errorResponse('No se pudo leer la tabla messages', 500);
        }

        $waColumn = firstExistingColumn($columns, ['wa_id', 'phone', 'from_number', 'sender', 'from']);
        $statusColumn = firstExistingColumn($columns, ['status']);
        $outgoingColumn = firstExistingColumn($columns, ['outgoing']);
        $wamColumn = firstExistingColumn($columns, ['wam_id', 'message_id', 'wa_message_id']);
        if (!$waColumn || !$wamColumn) {
            return errorResponse('La tabla messages no tiene columnas compatibles', 500);
        }

        // Buscar solo el último mensaje entrante no leído:
        // Meta marca como leídos ese mensaje y todos los anteriores de la conversación.
        $sql = "SELECT {$wamColumn} AS wam_id FROM messages
                WHERE {$waColumn} = :wa
                  AND ({$outgoingColumn} = 0 OR {$outgoingColumn} IS NULL)";
        if ($statusColumn) {
            $sql .= " AND ({$statusColumn} IS NULL OR {$statusColumn} IN ('received','delivered'))";
        }
        $sql .= " ORDER BY " . (in_array('timestamp', $columns, true) ? 'timestamp' : 'id') . " DESC LIMIT 1";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':wa' => $waId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $token = env('WHATSAPP_ACCESS_TOKEN', defined('WHATSAPP_ACCESS_TOKEN') ? WHATSAPP_ACCESS_TOKEN : '');
        $phoneId = env('PHONE_NUMBER_ID', defined('PHONE_NUMBER_ID') ? PHONE_NUMBER_ID : '');
        $version = env('WHATSAPP_GRAPH_VERSION', 'v25.0');
        $apiUrl = "https://graph.facebook.com/$version/$phoneId/messages";

        $readCount = 0;
        $wamIds = [];
        foreach ($rows as $row) {
            $wamId = $row['wam_id'] ?? '';
            if ($wamId === '') continue;
            $wamIds[] = $wamId;

            // Enviar acuse de lectura a Meta (genera el check azul en el teléfono del cliente)
            $payload = [
                'messaging_product' => 'whatsapp',
                'status' => 'read',
                'message_id' => $wamId,
            ];
            $ch = curl_init();
            curl_apply_ssl($ch);
            curl_setopt_array($ch, [
                CURLOPT_URL => $apiUrl,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST => true,
                CURLOPT_HTTPHEADER => [
                    'Authorization: Bearer ' . $token,
                    'Content-Type: application/json'
                ],
                CURLOPT_POSTFIELDS => json_encode($payload),
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_TIMEOUT => 15
            ]);
            $resp = curl_exec($ch);
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($code >= 200 && $code < 300) {
                $readCount++;
            } else {
                error_log("⚠️ No se pudo marcar como leído en Meta ($wamId): HTTP $code - $resp");
            }
        }

        // Actualizar estado en la base de datos: todos los entrantes de este chat pasan a 'read'
        if ($statusColumn) {
            $updSql = "UPDATE messages SET {$statusColumn} = 'read' WHERE {$waColumn} = :wa AND ({$outgoingColumn} = 0 OR {$outgoingColumn} IS NULL)";
            if ($statusColumn) {
                $updSql .= " AND ({$statusColumn} IS NULL OR {$statusColumn} IN ('received','delivered','sent'))";
            }
            $upd = $pdo->prepare($updSql);
            $upd->execute([':wa' => $waId]);
        }

        return successResponse(['wa_id' => $waId, 'marked' => $readCount, 'total' => count($wamIds)], 'Mensajes marcados como leídos');
    } catch (Exception $e) {
        error_log("❌ Error en handleMarkMessagesAsRead: " . $e->getMessage());
        return errorResponse('Error marcando mensajes como leídos: ' . $e->getMessage(), 500);
    }
}

function handleGetContactById($pdo, $id) {
    try {
        $id = intval($id);
        if ($id <= 0) {
            return errorResponse('ID de contacto inválido', 400);
        }

        $stmt = $pdo->prepare("SELECT * FROM contacts WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $contact = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$contact) {
            return errorResponse('Contacto no encontrado', 404);
        }

        return successResponse($contact, 'Contacto obtenido exitosamente');
    } catch (Exception $e) {
        error_log("❌ Error en handleGetContactById: " . $e->getMessage());
        return errorResponse('Error obteniendo contacto: ' . $e->getMessage(), 500);
    }
}

function handleCreateContact($pdo, $data) {
    try {
        if (!$pdo) {
            return errorResponse('Error de conexión a BD', 500);
        }

        $columns = getTableColumns($pdo, 'contacts');
        if (empty($columns)) {
            return errorResponse('No se pudo leer la tabla contacts', 500);
        }

        $name = trim((string)($data['name'] ?? ''));
        $phone = normalizePhone($data['phone'] ?? '');
        $waId = normalizePhone($data['wa_id'] ?? '');

        if ($name === '') {
            return errorResponse('El nombre es obligatorio', 400);
        }

        if ($phone === '') {
            return errorResponse('El teléfono es obligatorio', 400);
        }

        $existing = findContactByPhoneOrWaId($pdo, $waId ?: $phone);
        if ($existing) {
            return successResponse([
                'id' => $existing['id'],
                'existing' => true
            ], 'El contacto ya existe');
        }

        $now = date('Y-m-d H:i:s');
        $possibleValues = [
            'wa_id' => $waId ?: $phone,
            'phone' => $phone,
            'name' => $name,
            'last_name' => trim((string)($data['last_name'] ?? '')),
            'email' => trim((string)($data['email'] ?? '')),
            'labels' => trim((string)($data['labels'] ?? '')),
            'notes' => trim((string)($data['notes'] ?? '')),
            'company' => trim((string)($data['company'] ?? '')),
            'position' => trim((string)($data['position'] ?? '')),
            'country_code' => trim((string)($data['country_code'] ?? '')),
            'status' => trim((string)($data['status'] ?? 'active')),
            'created_at' => $now,
            'updated_at' => $now
        ];

        $fields = [];
        $placeholders = [];
        $params = [];

        foreach ($possibleValues as $column => $value) {
            if (hasColumn($columns, $column)) {
                $fields[] = $column;
                $placeholders[] = ':' . $column;
                $params[':' . $column] = $value;
            }
        }

        $sql = "INSERT INTO contacts (" . implode(', ', $fields) . ") VALUES (" . implode(', ', $placeholders) . ")";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        return successResponse([
            'id' => $pdo->lastInsertId()
        ], 'Contacto creado exitosamente');

    } catch (Exception $e) {
        error_log("❌ Error en handleCreateContact: " . $e->getMessage());
        return errorResponse('Error creando contacto: ' . $e->getMessage(), 500);
    }
}

function handleUpdateContact($pdo, $data) {
    try {
        if (!$pdo) {
            return errorResponse('Error de conexión a BD', 500);
        }

        $columns = getTableColumns($pdo, 'contacts');
        if (empty($columns)) {
            return errorResponse('No se pudo leer la tabla contacts', 500);
        }

        $id = intval($data['id'] ?? 0);
        if ($id <= 0) {
            return errorResponse('ID de contacto inválido', 400);
        }

        $check = $pdo->prepare("SELECT id FROM contacts WHERE id = :id LIMIT 1");
        $check->execute([':id' => $id]);
        if (!$check->fetch(PDO::FETCH_ASSOC)) {
            return errorResponse('Contacto no encontrado', 404);
        }

        $possibleValues = [
            'wa_id' => isset($data['wa_id']) ? normalizePhone($data['wa_id']) : null,
            'phone' => isset($data['phone']) ? normalizePhone($data['phone']) : null,
            'name' => isset($data['name']) ? trim((string)$data['name']) : null,
            'last_name' => isset($data['last_name']) ? trim((string)$data['last_name']) : null,
            'email' => isset($data['email']) ? trim((string)$data['email']) : null,
            'labels' => isset($data['labels']) ? trim((string)$data['labels']) : null,
            'notes' => isset($data['notes']) ? trim((string)$data['notes']) : null,
            'company' => isset($data['company']) ? trim((string)$data['company']) : null,
            'position' => isset($data['position']) ? trim((string)$data['position']) : null,
            'country_code' => isset($data['country_code']) ? trim((string)$data['country_code']) : null,
            'status' => isset($data['status']) ? trim((string)$data['status']) : null,
            'updated_at' => date('Y-m-d H:i:s')
        ];

        $setParts = [];
        $params = [':id' => $id];

        foreach ($possibleValues as $column => $value) {
            if (hasColumn($columns, $column) && $value !== null) {
                $setParts[] = "$column = :$column";
                $params[":$column"] = $value;
            }
        }

        if (empty($setParts)) {
            return errorResponse('No hay campos válidos para actualizar', 400);
        }

        $sql = "UPDATE contacts SET " . implode(', ', $setParts) . " WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        return successResponse(['id' => $id], 'Contacto actualizado exitosamente');
    } catch (Exception $e) {
        error_log("❌ Error en handleUpdateContact: " . $e->getMessage());
        return errorResponse('Error actualizando contacto: ' . $e->getMessage(), 500);
    }
}

function handleDeleteContact($pdo, $data) {
    try {
        if (!$pdo) {
            return errorResponse('Error de conexión a BD', 500);
        }

        $id = intval($data['id'] ?? 0);
        if ($id <= 0) {
            return errorResponse('ID de contacto inválido', 400);
        }

        $check = $pdo->prepare("SELECT id FROM contacts WHERE id = :id LIMIT 1");
        $check->execute([':id' => $id]);
        if (!$check->fetch(PDO::FETCH_ASSOC)) {
            return errorResponse('Contacto no encontrado', 404);
        }

        $stmt = $pdo->prepare("DELETE FROM contacts WHERE id = :id");
        $stmt->execute([':id' => $id]);

        return successResponse(['id' => $id], 'Contacto eliminado exitosamente');
    } catch (Exception $e) {
        error_log("❌ Error en handleDeleteContact: " . $e->getMessage());
        return errorResponse('Error eliminando contacto: ' . $e->getMessage(), 500);
    }
}

function handleGetMessages($pdo, $waId) {
    try {
        if (empty($waId)) {
            return errorResponse('wa_id requerido', 400);
        }

        if (!$pdo) {
            return errorResponse('Error de conexión a BD', 500);
        }

        $columns = getTableColumns($pdo, 'messages');
        if (empty($columns)) {
            return errorResponse('No se pudo leer la tabla messages', 500);
        }

        $waColumn = firstExistingColumn($columns, ['wa_id', 'phone', 'chat_id', 'from_number', 'sender', 'from']);
        $timeColumn = firstExistingColumn($columns, ['timestamp', 'created_at', 'date', 'sent_at', 'updated_at']);
        $idColumn = firstExistingColumn($columns, ['id']);

        if (!$waColumn) {
            return errorResponse('La tabla messages no tiene columna compatible para buscar mensajes', 500);
        }

        $cleanWaId = normalizePhone($waId);
        $orderBy = $timeColumn ? $timeColumn . " ASC" : ($idColumn ? $idColumn . " ASC" : "1 ASC");

        $query = "SELECT * FROM messages WHERE $waColumn = :wa1";
        $params = [':wa1' => $waId];

        if ($cleanWaId !== $waId) {
            $query .= " OR $waColumn = :wa2";
            $params[':wa2'] = $cleanWaId;
        }

        $query .= " ORDER BY $orderBy LIMIT 200";
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return successResponse($messages, 'Mensajes obtenidos exitosamente');
    } catch (Exception $e) {
        error_log("❌ Error en handleGetMessages: " . $e->getMessage());
        return errorResponse('Error obteniendo mensajes: ' . $e->getMessage(), 500);
    }
}

function handleSendMessage($pdo, $data) {
    try {
        if (empty($data['to']) || empty($data['message'])) {
            return errorResponse('Parámetros requeridos: to, message', 400);
        }

        if (!$pdo) {
            return errorResponse('Error de conexión a BD', 500);
        }

        $columns = getTableColumns($pdo, 'messages');
        if (empty($columns)) {
            return errorResponse('No se pudo leer la tabla messages', 500);
        }

        $to = normalizePhone($data['to']);
        $message = trim((string)$data['message']);
        $type = $data['type'] ?? 'text';

        if ($to === '' || $message === '') {
            return errorResponse('Destino o mensaje inválido', 400);
        }

        createOrUpdateContactByPhone($pdo, $to);
        $now = date('Y-m-d H:i:s');

        // Si un asesor responde una conversación en cola, la toma para sí.
        try {
            $me = assignmentSessionUser($pdo);
            if ($me) {
                $assignment = assignmentGetByPhone($pdo, $to);
                if ($assignment && empty($assignment['assigned_user_id'])) {
                    $canClaim = !empty($me['is_admin'])
                        || (!empty($assignment['area_id'])
                            && !empty($me['role_id'])
                            && (int)$assignment['area_id'] === (int)$me['role_id']);
                    if ($canClaim) {
                        $pdo->prepare("
                            UPDATE conversation_assignments
                            SET assigned_user_id = ?, status = 'assigned',
                                assigned_at = COALESCE(assigned_at, NOW()), updated_at = NOW()
                            WHERE phone = ?
                        ")->execute([(int)$me['id'], $to]);
                    }
                }
            }
        } catch (Exception $e) {
            error_log('No se pudo tomar la conversación en cola: ' . $e->getMessage());
        }

        $sendResult = sendWhatsAppCloudMessage($to, $message);

        $statusToSave = $sendResult['success'] ? 'sent' : 'failed';
        $wamId = $sendResult['success'] ? ($sendResult['message_id'] ?? null) : null;

        $fields = [];
        $placeholders = [];
        $params = [];

        $possibleValues = [
            'wa_id' => $to,
            'from_number' => $to,
            'sender' => $to,
            'phone' => $to,
            'wam_id' => $wamId,
            'body' => $message,
            'message' => $message,
            'text' => $message,
            'content' => $message,
            'caption' => null,
            'type' => $type,
            'outgoing' => 1,
            'from_me' => 1,
            'status' => $statusToSave,
            'timestamp' => $now,
            'created_at' => $now,
            'updated_at' => $now
        ];

        foreach ($possibleValues as $column => $value) {
            if (hasColumn($columns, $column)) {
                $fields[] = $column;
                $placeholders[] = ':' . $column;
                $params[':' . $column] = $value;
            }
        }

        if (empty($fields)) {
            return errorResponse('La tabla messages no tiene columnas compatibles para insertar', 500);
        }

        $sql = "INSERT INTO messages (" . implode(', ', $fields) . ") VALUES (" . implode(', ', $placeholders) . ")";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        updateContactMessageMeta($pdo, $to, $message, true);

        try {
            $pdo->prepare("
                UPDATE conversation_assignments
                SET unread_count = 0, last_message_at = ?, last_message_preview = ?, updated_at = NOW()
                WHERE phone = ?
            ")->execute([$now, assignmentPreview($message), $to]);
        } catch (Exception $e) {
            // La asignación es opcional para el envío.
        }

        if (!$sendResult['success']) {
            return [
                'status' => 'error',
                'message' => 'Meta no aceptó el envío: ' . ($sendResult['error'] ?? 'Error desconocido'),
                'data' => [
                    'saved' => true,
                    'sent_to_meta' => false
                ]
            ];
        }

        return successResponse([
            'id' => $pdo->lastInsertId(),
            'wam_id' => $wamId,
            'to' => $to,
            'message' => $message,
            'status' => 'sent',
            'sent_to_meta' => true
        ], 'Mensaje enviado exitosamente');

    } catch (Exception $e) {
        error_log("❌ Error en handleSendMessage: " . $e->getMessage());
        return errorResponse('Error enviando mensaje: ' . $e->getMessage(), 500);
    }
}


function handleGetMessagesByGroup($pdo, $groupId) {
    try {
        $groupId = intval($groupId);
        if ($groupId <= 0) {
            return errorResponse('group_id requerido', 400);
        }

        if (!$pdo) {
            return errorResponse('Error de conexión a BD', 500);
        }

        $columns = getTableColumns($pdo, 'messages');
        if (empty($columns)) {
            return errorResponse('No se pudo leer la tabla messages', 500);
        }

        if (!hasColumn($columns, 'group_id')) {
            return errorResponse('La tabla messages no tiene columna group_id', 500);
        }

        $timeColumn = firstExistingColumn($columns, ['timestamp', 'created_at', 'updated_at', 'date'], null);
        $idColumn = firstExistingColumn($columns, ['id']);

        $orderBy = ($timeColumn ? $timeColumn . " ASC" : "1 ASC");

        $limit = 200;
        $sql = "SELECT * FROM messages WHERE group_id = :gid ORDER BY $orderBy";
        if ($idColumn) $sql .= ", $idColumn ASC";
        $sql .= " LIMIT " . intval($limit);

        $stmt = $pdo->prepare($sql);
        $stmt->execute([':gid' => $groupId]);
        $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return successResponse($messages, 'Mensajes del grupo obtenidos exitosamente');
    } catch (Exception $e) {
        error_log("❌ Error en handleGetMessagesByGroup: " . $e->getMessage());
        return errorResponse('Error obteniendo mensajes del grupo: ' . $e->getMessage(), 500);
    }
}

function handleSendMessageToGroup($pdo, $data) {
    try {
        if (!$pdo) {
            return errorResponse('Error de conexión a BD', 500);
        }

        $groupId = intval($data['group_id'] ?? 0);
        $message = trim((string)($data['message'] ?? ''));
        $type = $data['type'] ?? 'text';

        if ($groupId <= 0 || $message === '') {
            return errorResponse('Parámetros requeridos: group_id, message', 400);
        }

        $columns = getTableColumns($pdo, 'messages');
        if (empty($columns)) {
            return errorResponse('No se pudo leer la tabla messages', 500);
        }

        if (!hasColumn($columns, 'group_id')) {
            return errorResponse('La tabla messages no tiene columna group_id', 500);
        }

        // OJO: esto depende de tus tablas reales.
        // Según tu frontend usa contact_group_members(group_id, contact_id).
        // Si no existe con esos nombres, dímelo y lo ajusto.
        $memberStmt = $pdo->prepare("
            SELECT DISTINCT c.wa_id
            FROM contact_group_members gm
            INNER JOIN contacts c ON c.id = gm.contact_id
            WHERE gm.group_id = :gid
              AND c.wa_id IS NOT NULL AND c.wa_id <> ''
        ");
        $memberStmt->execute([':gid' => $groupId]);
        $memberWaIds = $memberStmt->fetchAll(PDO::FETCH_COLUMN, 0) ?: [];

        if (empty($memberWaIds)) {
            return errorResponse('El grupo no tiene miembros con wa_id', 404);
        }

        $now = date('Y-m-d H:i:s');

        $pdo->beginTransaction();

        $results = [];
        $sentCount = 0;

        foreach ($memberWaIds as $toWa) {
            $to = normalizePhone($toWa);
            if ($to === '') continue;

            // crea/actualiza contact base
            createOrUpdateContactByPhone($pdo, $to);

            // guarda el mensaje en messages con group_id
            $fields = [];
            $placeholders = [];
            $params = [];

            $possibleValues = [
                'wa_id' => $to,
                'group_id' => $groupId,
                'wam_id' => null,
                'body' => $message,
                'message' => $message,
                'caption' => null,
                'type' => $type,
                'outgoing' => 1,
                'from_me' => 1,
                'status' => 'sending',
                'timestamp' => $now,
                'created_at' => $now,
                'updated_at' => $now
            ];

            foreach ($possibleValues as $col => $val) {
                if (hasColumn($columns, $col)) {
                    $fields[] = $col;
                    $placeholders[] = ':' . $col;
                    $params[':' . $col] = $val;
                }
            }

            if (empty($fields)) {
                $pdo->rollBack();
                return errorResponse('La tabla messages no tiene columnas compatibles para insertar', 500);
            }

            $sql = "INSERT INTO messages (" . implode(', ', $fields) . ")
                    VALUES (" . implode(', ', $placeholders) . ")";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $messageRowId = $pdo->lastInsertId();

            // envía a WhatsApp (individual a cada miembro)
            $sendResult = sendWhatsAppCloudMessage($to, $message);

            if (!empty($sendResult['success'])) {
                $wamId = $sendResult['message_id'] ?? null;
                $statusToSave = 'sent';

                $upd = $pdo->prepare("UPDATE messages SET status = :st, updated_at = NOW(), wam_id = :wam_id WHERE id = :id");
                $upd->execute([
                    ':st' => $statusToSave,
                    ':wam_id' => $wamId,
                    ':id' => $messageRowId
                ]);

                $sentCount++;
                $results[] = ['to' => $to, 'status' => 'sent', 'message_id' => $messageRowId, 'whatsapp_message_id' => $wamId];
            } else {
                $upd = $pdo->prepare("UPDATE messages SET status = :st, updated_at = NOW() WHERE id = :id");
                $upd->execute([
                    ':st' => 'failed',
                    ':id' => $messageRowId
                ]);

                $results[] = [
                    'to' => $to,
                    'status' => 'failed',
                    'message_id' => $messageRowId,
                    'error' => $sendResult['error'] ?? 'unknown'
                ];
            }
        }

        $pdo->commit();

        return successResponse([
            'group_id' => $groupId,
            'sent_count' => $sentCount,
            'results' => $results
        ], 'Mensaje enviado al grupo');

    } catch (Exception $e) {
        try { if ($pdo && $pdo->inTransaction()) $pdo->rollBack(); } catch (Throwable $ignore) {}
        error_log("❌ Error en handleSendMessageToGroup: " . $e->getMessage());
        return errorResponse('Error enviando mensaje al grupo: ' . $e->getMessage(), 500);
    }
}





function sendWhatsAppCloudMessage($phone, $message) {
    $phone = normalizePhone($phone);

    $apiUrl = "https://graph.facebook.com/" . WHATSAPP_GRAPH_VERSION . "/" . PHONE_NUMBER_ID . "/messages";

    $payload = [
        'messaging_product' => 'whatsapp',
        'to' => $phone,
        'type' => 'text',
        'text' => [
            'body' => $message
        ]
    ];

    $ch = curl_init();
    curl_apply_ssl($ch);
    curl_setopt_array($ch, [
        CURLOPT_URL => $apiUrl,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . WHATSAPP_ACCESS_TOKEN,
            'Content-Type: application/json'
        ],
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_TIMEOUT => 30
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($curlError) {
        return [
            'success' => false,
            'error' => 'cURL Error: ' . $curlError
        ];
    }

    $responseData = json_decode($response, true);

    if ($httpCode >= 200 && $httpCode < 300 && isset($responseData['messages'][0]['id'])) {
        return [
            'success' => true,
            'message_id' => $responseData['messages'][0]['id'],
            'response' => $responseData
        ];
    }

    return [
        'success' => false,
        'error' => $responseData['error']['message'] ?? ('HTTP ' . $httpCode),
        'response' => $responseData
    ];
}

function sendWhatsAppCloudMediaMessage($phone, $mediaUrl, $mediaType = 'image', $caption = '') {
    $phone = normalizePhone($phone);

    $allowedTypes = ['image', 'video', 'audio', 'document', 'sticker'];
    if (!in_array($mediaType, $allowedTypes, true)) {
        $mediaType = 'image';
    }

    $apiUrl = "https://graph.facebook.com/" . WHATSAPP_GRAPH_VERSION . "/" . PHONE_NUMBER_ID . "/messages";

    $payload = [
        'messaging_product' => 'whatsapp',
        'recipient_type' => 'individual',
        'to' => $phone,
        'type' => $mediaType,
        $mediaType => [
            'link' => $mediaUrl
        ]
    ];

    if (in_array($mediaType, ['image', 'video', 'document'], true) && trim($caption) !== '') {
        $payload[$mediaType]['caption'] = $caption;
    }

    error_log("📤 Enviando media a WhatsApp: " . json_encode($payload, JSON_UNESCAPED_UNICODE));

    $ch = curl_init();
    curl_apply_ssl($ch);
    curl_setopt_array($ch, [
        CURLOPT_URL => $apiUrl,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . WHATSAPP_ACCESS_TOKEN,
            'Content-Type: application/json'
        ],
        CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_TIMEOUT => 45
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    error_log("📥 Respuesta Meta media HTTP $httpCode: " . $response);

    if ($curlError) {
        return [
            'success' => false,
            'error' => 'cURL Error: ' . $curlError
        ];
    }

    $responseData = json_decode($response, true);

    if ($httpCode >= 200 && $httpCode < 300 && isset($responseData['messages'][0]['id'])) {
        return [
            'success' => true,
            'message_id' => $responseData['messages'][0]['id'],
            'response' => $responseData
        ];
    }

    return [
        'success' => false,
        'error' => $responseData['error']['message'] ?? ('HTTP ' . $httpCode),
        'response' => $responseData,
        'http_code' => $httpCode,
        'payload' => $payload
    ];
}

function handleGetRobotConfig($pdo) {
    try {
        if (!$pdo) {
            return errorResponse('Error de conexión a BD', 500);
        }

        $stmt = $pdo->prepare("SELECT config_key, config_value FROM robot_config ORDER BY updated_at DESC");
        $stmt->execute();
        $configs = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $configArray = [];
        foreach ($configs as $config) {
            $key = $config['config_key'];
            $raw = trim((string)$config['config_value']);
            // Conserva el valor crudo (números, texto) y también un booleano
            // para las claves on/off, para no perder información.
            $lower = strtolower($raw);
            $configArray[$key] = $raw;
            $configArray[$key . '_bool'] = ($lower === '1' || $lower === 'true' || $lower === 'on');
        }

        $enabledRaw = $configArray['enabled'] ?? '0';
        $enabledBool = !empty($configArray['enabled_bool']);

        return successResponse([
            'enabled' => $enabledBool,
            'configs' => $configArray
        ], 'Configuración obtenida');
    } catch (Exception $e) {
        error_log("❌ Error en handleGetRobotConfig: " . $e->getMessage());
        return successResponse(['enabled' => false], 'Robot deshabilitado por defecto');
    }
}

function handleSaveRobotConfig($pdo, $data) {
    try {
        if (!$pdo) {
            return errorResponse('Error de conexión a BD', 500);
        }

        $now = date('Y-m-d H:i:s');

        $pairs = [];
        if (array_key_exists('enabled', $data)) {
            $pairs['enabled'] = !empty($data['enabled']) ? '1' : '0';
        }
        if (array_key_exists('flow_direct_only', $data)) {
            $pairs['flow_direct_only'] = !empty($data['flow_direct_only']) ? '1' : '0';
        }
        if (array_key_exists('training_min_score', $data)) {
            $pairs['training_min_score'] = (string)max(1, (int)$data['training_min_score']);
        }

        if (empty($pairs)) {
            $pairs['enabled'] = '1';
        }

        foreach ($pairs as $key => $value) {
            $stmt = $pdo->prepare("
                INSERT INTO robot_config (config_key, config_value, updated_at)
                VALUES (:key, :config_value, :updated_at)
                ON DUPLICATE KEY UPDATE
                    config_value = VALUES(config_value),
                    updated_at = VALUES(updated_at)
            ");
            $stmt->execute([
                ':key' => $key,
                ':config_value' => $value,
                ':updated_at' => $now
            ]);
        }

        return successResponse([
            'enabled' => (array_key_exists('enabled', $pairs) ? $pairs['enabled'] === '1' : null),
            'flow_direct_only' => (array_key_exists('flow_direct_only', $pairs) ? $pairs['flow_direct_only'] === '1' : null),
        ], 'Configuración guardada correctamente');
    } catch (Exception $e) {
        error_log("❌ Error en handleSaveRobotConfig: " . $e->getMessage());
        return errorResponse('Error guardando configuración del robot: ' . $e->getMessage(), 500);
    }
}

function handleGetRobotRouteLog($pdo, $data) {
    try {
        if (!$pdo) {
            return errorResponse('Error de conexión a BD', 500);
        }
        ensureAdvisorSchema($pdo);

        $limit = max(1, min(200, intval($data['limit'] ?? 50)));
        $phone = isset($data['phone']) ? assignmentNormalizePhone($data['phone']) : '';

        $sql = "SELECT * FROM robot_route_log";
        $params = [];
        if ($phone !== '') {
            $sql .= " WHERE phone = ?";
            $params[] = $phone;
        }
        $sql .= " ORDER BY id DESC LIMIT " . $limit;

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        return successResponse($rows, 'Bitácora de rutas obtenida');
    } catch (Exception $e) {
        error_log("❌ Error en handleGetRobotRouteLog: " . $e->getMessage());
        return errorResponse('Error obteniendo bitácora de rutas: ' . $e->getMessage(), 500);
    }
}

function handleProcessMessageWithBot($pdo, $data) {
    try {
        if (empty($data['wa_id']) || empty($data['message'])) {
            return errorResponse('Parámetros requeridos: wa_id, message', 400);
        }

        require_once __DIR__ . '/../controllers/RobotController.php';

        $controller = new RobotController();
        $result = $controller->processMessage([
            'id' => isset($data['message_id']) ? (int)$data['message_id'] : null,
            'wa_id' => $data['wa_id'],
            'body' => $data['message'],
            'type' => isset($data['type']) ? $data['type'] : 'text'
        ]);

        if (($result['status'] ?? '') === 'error') {
            return errorResponse($result['message'] ?? 'Error procesando con bot', 500);
        }

        return successResponse([
            'messages_sent' => isset($result['data']['sent']) ? (int)$result['data']['sent'] : 1,
            'response' => $result['message'] ?? 'Mensaje procesado',
            'raw' => $result
        ], 'Mensaje procesado por el bot');
    } catch (Exception $e) {
        error_log("❌ Error en handleProcessMessageWithBot: " . $e->getMessage());
        return errorResponse('Error procesando con bot: ' . $e->getMessage(), 500);
    }
}

function handleTemplateSendToContactApi($data) {
    try {
        if (empty($data['template_id']) || empty($data['contact_id'])) {
            return errorResponse('Parámetros requeridos: template_id, contact_id', 400);
        }

        require_once __DIR__ . '/../controllers/TemplateController.php';

        $_POST['template_id'] = $data['template_id'];
        $_POST['contact_id'] = $data['contact_id'];

        ob_start();
        $controller = new TemplateController();
        $controller->handleSendTemplateToContact();
        $output = ob_get_clean();

        $decoded = json_decode($output, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            if (($decoded['success'] ?? false) === true) {
                return successResponse($decoded, $decoded['message'] ?? 'Enviado OK');
            }
            return errorResponse($decoded['error'] ?? 'Error enviando plantilla', 400);
        }

        return errorResponse('Respuesta inválida del controlador de plantillas', 500);
    } catch (Exception $e) {
        error_log("❌ Error en handleTemplateSendToContactApi: " . $e->getMessage());
        return errorResponse('Error enviando plantilla al contacto: ' . $e->getMessage(), 500);
    }
}

function handleTemplateGetByIdApi($data) {
    try {
        $templateId = intval($data['template_id'] ?? ($_GET['template_id'] ?? 0));
        if ($templateId <= 0) {
            return errorResponse('template_id inválido', 400);
        }

        require_once __DIR__ . '/../models/Template.php';
        $template = Template::getById($templateId);

        if (!$template) {
            return errorResponse('Plantilla no encontrada', 404);
        }

        return successResponse($template, 'Plantilla obtenida correctamente');
    } catch (Exception $e) {
        error_log("❌ Error en handleTemplateGetByIdApi: " . $e->getMessage());
        return errorResponse('Error obteniendo plantilla: ' . $e->getMessage(), 500);
    }
}

function handleTemplateSendBulkPreviewApi($pdo, $data) {
    try {
        if (!$pdo) {
            return errorResponse('Error de conexión a BD', 500);
        }

        $labels = $data['labels'] ?? ($_GET['labels'] ?? '');
        if (is_string($labels)) {
            $labels = array_filter(array_map('trim', explode(',', $labels)));
        }

        if (!is_array($labels) || empty($labels)) {
            return successResponse([
                'total' => 0,
                'contacts' => []
            ], 'Sin etiquetas seleccionadas');
        }

        $contacts = Contact::getByLabels($labels);

        return successResponse([
            'total' => count($contacts),
            'contacts' => $contacts
        ], 'Vista previa de campaña generada');
    } catch (Exception $e) {
        error_log("❌ Error en handleTemplateSendBulkPreviewApi: " . $e->getMessage());
        return errorResponse('Error generando vista previa del envío masivo: ' . $e->getMessage(), 500);
    }
}

/* =========================
   ROBOT - FLUJOS Y PASOS
   ========================= */

function handleRobotGetFlows($pdo) {
    try {
        $stmt = $pdo->prepare("
            SELECT *
            FROM robot_flows
            ORDER BY updated_at DESC, id DESC
        ");
        $stmt->execute();
        $flows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($flows as &$flow) {
            if (isset($flow['steps']) && is_string($flow['steps'])) {
                $decoded = json_decode($flow['steps'], true);
                $flow['steps'] = is_array($decoded) ? $decoded : [];
            }
        }

        return successResponse($flows, 'Flujos obtenidos correctamente');
    } catch (Exception $e) {
        error_log("❌ Error en handleRobotGetFlows: " . $e->getMessage());
        return errorResponse('Error obteniendo flujos del robot: ' . $e->getMessage(), 500);
    }
}

function handleRobotCreateFlow($pdo, $data) {
    try {
        $name = trim((string)($data['name'] ?? ''));
        $description = trim((string)($data['description'] ?? ''));
        $triggerWord = trim((string)($data['trigger_word'] ?? ''));
        $active = !empty($data['active']) ? 1 : 0;
        $steps = $data['steps'] ?? '[]';
        $now = date('Y-m-d H:i:s');

        if ($name === '') {
            return errorResponse('El nombre del flujo es obligatorio', 400);
        }

        if (is_array($steps)) {
            $steps = json_encode($steps, JSON_UNESCAPED_UNICODE);
        }

        $stmt = $pdo->prepare("
            INSERT INTO robot_flows (name, description, trigger_word, active, steps, created_at, updated_at)
            VALUES (:name, :description, :trigger_word, :active, :steps, :created_at, :updated_at)
        ");
        $stmt->execute([
            ':name' => $name,
            ':description' => $description,
            ':trigger_word' => $triggerWord,
            ':active' => $active,
            ':steps' => $steps ?: '[]',
            ':created_at' => $now,
            ':updated_at' => $now
        ]);

        return successResponse([
            'flow_id' => $pdo->lastInsertId()
        ], 'Flujo creado correctamente');
    } catch (Exception $e) {
        error_log("❌ Error en handleRobotCreateFlow: " . $e->getMessage());
        return errorResponse('Error creando flujo del robot: ' . $e->getMessage(), 500);
    }
}

function handleRobotUpdateFlow($pdo, $data) {
    try {
        $id = intval($data['id'] ?? 0);
        $name = trim((string)($data['name'] ?? ''));
        $description = trim((string)($data['description'] ?? ''));
        $triggerWord = trim((string)($data['trigger_word'] ?? ''));
        $active = !empty($data['active']) ? 1 : 0;
        $steps = $data['steps'] ?? '[]';
        $now = date('Y-m-d H:i:s');

        if ($id <= 0) {
            return errorResponse('ID de flujo inválido', 400);
        }

        if ($name === '') {
            return errorResponse('El nombre del flujo es obligatorio', 400);
        }

        if (is_array($steps)) {
            $steps = json_encode($steps, JSON_UNESCAPED_UNICODE);
        }

        $stmt = $pdo->prepare("
            UPDATE robot_flows
            SET
                name = :name,
                description = :description,
                trigger_word = :trigger_word,
                active = :active,
                steps = :steps,
                updated_at = :updated_at
            WHERE id = :id
        ");
        $stmt->execute([
            ':id' => $id,
            ':name' => $name,
            ':description' => $description,
            ':trigger_word' => $triggerWord,
            ':active' => $active,
            ':steps' => $steps ?: '[]',
            ':updated_at' => $now
        ]);

        return successResponse([
            'flow_id' => $id
        ], 'Flujo actualizado correctamente');
    } catch (Exception $e) {
        error_log("❌ Error en handleRobotUpdateFlow: " . $e->getMessage());
        return errorResponse('Error actualizando flujo del robot: ' . $e->getMessage(), 500);
    }
}

function handleRobotDeleteFlow($pdo, $data) {
    try {
        $id = intval($data['id'] ?? 0);
        if ($id <= 0) {
            return errorResponse('ID de flujo inválido', 400);
        }

        $stmtSteps = $pdo->prepare("DELETE FROM robot_flow_steps WHERE flow_id = :flow_id");
        $stmtSteps->execute([':flow_id' => $id]);

        $stmt = $pdo->prepare("DELETE FROM robot_flows WHERE id = :id");
        $stmt->execute([':id' => $id]);

        return successResponse(['id' => $id], 'Flujo eliminado correctamente');
    } catch (Exception $e) {
        error_log("❌ Error en handleRobotDeleteFlow: " . $e->getMessage());
        return errorResponse('Error eliminando flujo del robot: ' . $e->getMessage(), 500);
    }
}

function handleRobotGetFlowSteps($pdo, $flowId) {
    try {
        $flowId = intval($flowId);
        if ($flowId <= 0) {
            return errorResponse('ID de flujo inválido', 400);
        }

        $stmtFlow = $pdo->prepare("SELECT * FROM robot_flows WHERE id = :id LIMIT 1");
        $stmtFlow->execute([':id' => $flowId]);
        $flow = $stmtFlow->fetch(PDO::FETCH_ASSOC);

        if (!$flow) {
            return errorResponse('Flujo no encontrado', 404);
        }

        $stmt = $pdo->prepare("
            SELECT *
            FROM robot_flow_steps
            WHERE flow_id = :flow_id
            ORDER BY sort_order ASC, id ASC
        ");
        $stmt->execute([':flow_id' => $flowId]);
        $steps = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($steps as &$step) {
            if (isset($step['options']) && is_string($step['options'])) {
                $decoded = json_decode($step['options'], true);
                $step['options'] = is_array($decoded) ? $decoded : [];
            }
        }

        return successResponse([
            'flow' => $flow,
            'steps' => $steps
        ], 'Pasos del flujo obtenidos correctamente');
    } catch (Exception $e) {
        error_log("❌ Error en handleRobotGetFlowSteps: " . $e->getMessage());
        return errorResponse('Error obteniendo pasos del flujo: ' . $e->getMessage(), 500);
    }
}

function refreshRobotFlowStepsCache($pdo, $flowId) {
    try {
        $stmt = $pdo->prepare("
            SELECT id, flow_id, step_type, content, options, media_url, media_type, delay, sort_order, created_at, updated_at
            FROM robot_flow_steps
            WHERE flow_id = :flow_id
            ORDER BY sort_order ASC, id ASC
        ");
        $stmt->execute([':flow_id' => $flowId]);
        $steps = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($steps as &$step) {
            if (isset($step['options']) && is_string($step['options'])) {
                $decoded = json_decode($step['options'], true);
                $step['options'] = is_array($decoded) ? $decoded : [];
            }
        }

        $stmtUpdate = $pdo->prepare("
            UPDATE robot_flows
            SET steps = :steps, updated_at = :updated_at
            WHERE id = :id
        ");
        $stmtUpdate->execute([
            ':steps' => json_encode($steps, JSON_UNESCAPED_UNICODE),
            ':updated_at' => date('Y-m-d H:i:s'),
            ':id' => $flowId
        ]);
    } catch (Exception $e) {
        error_log("❌ Error en refreshRobotFlowStepsCache: " . $e->getMessage());
    }
}

function handleRobotCreateFlowStep($pdo, $data) {
    try {
        $flowId = intval($data['flow_id'] ?? 0);
        $type = trim((string)($data['type'] ?? ''));
        $content = trim((string)($data['content'] ?? ''));
        $options = $data['options'] ?? [];
        $mediaUrl = trim((string)($data['media_url'] ?? ''));
        $mediaType = trim((string)($data['media_type'] ?? ''));
        $delay = intval($data['delay'] ?? 0);
        $now = date('Y-m-d H:i:s');

        if ($flowId <= 0) {
            return errorResponse('flow_id inválido', 400);
        }

        if (!in_array($type, ['text', 'menu', 'media'], true)) {
            return errorResponse('Tipo de paso inválido', 400);
        }

        $stmtFlow = $pdo->prepare("SELECT id FROM robot_flows WHERE id = :id LIMIT 1");
        $stmtFlow->execute([':id' => $flowId]);
        if (!$stmtFlow->fetch(PDO::FETCH_ASSOC)) {
            return errorResponse('Flujo no encontrado', 404);
        }

        $stmtOrder = $pdo->prepare("SELECT COALESCE(MAX(sort_order), 0) + 1 AS next_order FROM robot_flow_steps WHERE flow_id = :flow_id");
        $stmtOrder->execute([':flow_id' => $flowId]);
        $nextOrder = intval($stmtOrder->fetchColumn() ?: 1);

        if (!is_array($options)) {
            $decoded = json_decode((string)$options, true);
            $options = is_array($decoded) ? $decoded : [];
        }

        $stmt = $pdo->prepare("
            INSERT INTO robot_flow_steps
            (flow_id, step_type, content, options, media_url, media_type, delay, sort_order, created_at, updated_at)
            VALUES
            (:flow_id, :step_type, :content, :options, :media_url, :media_type, :delay, :sort_order, :created_at, :updated_at)
        ");
        $stmt->execute([
            ':flow_id' => $flowId,
            ':step_type' => $type,
            ':content' => $content,
            ':options' => json_encode($options, JSON_UNESCAPED_UNICODE),
            ':media_url' => $mediaUrl !== '' ? $mediaUrl : null,
            ':media_type' => $mediaType !== '' ? $mediaType : null,
            ':delay' => $delay,
            ':sort_order' => $nextOrder,
            ':created_at' => $now,
            ':updated_at' => $now
        ]);

        $stepId = $pdo->lastInsertId();

        refreshRobotFlowStepsCache($pdo, $flowId);

        return successResponse([
            'step_id' => $stepId,
            'flow_id' => $flowId
        ], 'Paso creado correctamente');
    } catch (Exception $e) {
        error_log("❌ Error en handleRobotCreateFlowStep: " . $e->getMessage());
        return errorResponse('Error creando paso del flujo: ' . $e->getMessage(), 500);
    }
}

function handleRobotUpdateFlowStep($pdo, $data) {
    try {
        $stepId = intval($data['id'] ?? $data['step_id'] ?? 0);
        if ($stepId <= 0) {
            return errorResponse('ID de paso inválido', 400);
        }

        $stmtFind = $pdo->prepare("SELECT flow_id FROM robot_flow_steps WHERE id = :id LIMIT 1");
        $stmtFind->execute([':id' => $stepId]);
        $step = $stmtFind->fetch(PDO::FETCH_ASSOC);
        if (!$step) {
            return errorResponse('Paso no encontrado', 404);
        }
        $flowId = intval($step['flow_id']);

        $type = isset($data['type']) ? trim((string)$data['type']) : null;
        $content = array_key_exists('content', $data) ? trim((string)$data['content']) : null;
        $options = array_key_exists('options', $data) ? $data['options'] : null;
        $mediaUrl = array_key_exists('media_url', $data) ? trim((string)$data['media_url']) : null;
        $mediaType = array_key_exists('media_type', $data) ? trim((string)$data['media_type']) : null;
        $delay = array_key_exists('delay', $data) ? intval($data['delay']) : null;

        if ($type !== null && !in_array($type, ['text', 'menu', 'media'], true)) {
            return errorResponse('Tipo de paso inválido', 400);
        }
        if ($options !== null && !is_array($options)) {
            $decoded = json_decode((string)$options, true);
            $options = is_array($decoded) ? $decoded : [];
        }

        $fields = [];
        $params = [':id' => $stepId];
        if ($type !== null) { $fields[] = "step_type = :step_type"; $params[':step_type'] = $type; }
        if ($content !== null) { $fields[] = "content = :content"; $params[':content'] = $content; }
        if ($options !== null) { $fields[] = "options = :options"; $params[':options'] = json_encode($options, JSON_UNESCAPED_UNICODE); }
        if (array_key_exists('media_url', $data)) { $fields[] = "media_url = :media_url"; $params[':media_url'] = ($mediaUrl !== '' ? $mediaUrl : null); }
        if (array_key_exists('media_type', $data)) { $fields[] = "media_type = :media_type"; $params[':media_type'] = ($mediaType !== '' ? $mediaType : null); }
        if ($delay !== null) { $fields[] = "delay = :delay"; $params[':delay'] = $delay; }

        if (empty($fields)) {
            return errorResponse('No hay cambios para guardar', 400);
        }
        $fields[] = "updated_at = :updated_at";
        $params[':updated_at'] = date('Y-m-d H:i:s');

        $sql = "UPDATE robot_flow_steps SET " . implode(', ', $fields) . " WHERE id = :id";
        $pdo->prepare($sql)->execute($params);

        refreshRobotFlowStepsCache($pdo, $flowId);

        return successResponse(['id' => $stepId, 'flow_id' => $flowId], 'Paso actualizado correctamente');
    } catch (Exception $e) {
        error_log("❌ Error en handleRobotUpdateFlowStep: " . $e->getMessage());
        return errorResponse('Error actualizando paso del flujo: ' . $e->getMessage(), 500);
    }
}

function handleRobotDeleteFlowStep($pdo, $stepId) {
    try {
        $stepId = intval($stepId);
        if ($stepId <= 0) {
            return errorResponse('ID de paso inválido', 400);
        }

        $stmtFind = $pdo->prepare("SELECT flow_id FROM robot_flow_steps WHERE id = :id LIMIT 1");
        $stmtFind->execute([':id' => $stepId]);
        $step = $stmtFind->fetch(PDO::FETCH_ASSOC);

        if (!$step) {
            return errorResponse('Paso no encontrado', 404);
        }

        $flowId = intval($step['flow_id']);

        $stmt = $pdo->prepare("DELETE FROM robot_flow_steps WHERE id = :id");
        $stmt->execute([':id' => $stepId]);

        refreshRobotFlowStepsCache($pdo, $flowId);

        return successResponse([
            'id' => $stepId,
            'flow_id' => $flowId
        ], 'Paso eliminado correctamente');
    } catch (Exception $e) {
        error_log("❌ Error en handleRobotDeleteFlowStep: " . $e->getMessage());
        return errorResponse('Error eliminando paso del flujo: ' . $e->getMessage(), 500);
    }
}

function handleRobotReorderFlowSteps($pdo, $data) {
    try {
        $flowId = intval($data['flow_id'] ?? 0);
        $stepIds = $data['step_ids'] ?? [];
        if ($flowId <= 0 || !is_array($stepIds) || empty($stepIds)) {
            return errorResponse('Datos inválidos', 400);
        }
        $pdo->beginTransaction();
        $order = 1;
        foreach ($stepIds as $sid) {
            $sid = intval($sid);
            if ($sid <= 0) continue;
            $stmt = $pdo->prepare("UPDATE robot_flow_steps SET sort_order = :sort_order, updated_at = NOW() WHERE id = :id AND flow_id = :flow_id");
            $stmt->execute([':sort_order' => $order, ':id' => $sid, ':flow_id' => $flowId]);
            $order++;
        }
        $pdo->commit();
        refreshRobotFlowStepsCache($pdo, $flowId);
        return successResponse(['flow_id' => $flowId], 'Orden actualizado');
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log("❌ Error en handleRobotReorderFlowSteps: " . $e->getMessage());
        return errorResponse('Error reordenando pasos: ' . $e->getMessage(), 500);
    }
}

function handleGetNewMessagesForRobot($pdo) {
    try {
        if (!$pdo) {
            return errorResponse('Error de conexión a BD', 500);
        }

        $columns = getTableColumns($pdo, 'messages');
        if (empty($columns)) {
            return successResponse([], 'No hay tabla de mensajes disponible');
        }

        $waColumn = firstExistingColumn($columns, ['wa_id', 'phone', 'from_number', 'sender', 'from']);
        $bodyColumn = firstExistingColumn($columns, ['body', 'message', 'text', 'content']);
        $timeColumn = firstExistingColumn($columns, ['timestamp', 'created_at', 'date', 'sent_at', 'updated_at']);
        $outgoingColumn = firstExistingColumn($columns, ['outgoing', 'from_me']);
        $processedColumn = hasColumn($columns, 'robot_processed') ? 'robot_processed' : null;
        $processedAtColumn = hasColumn($columns, 'robot_processed_at') ? 'robot_processed_at' : null;

        if (!$waColumn || !$bodyColumn) {
            return successResponse([], 'Columnas insuficientes para polling');
        }

        $where = [];

        if ($outgoingColumn) {
            $where[] = "COALESCE($outgoingColumn, 0) = 0";
        }

        if ($processedColumn) {
            $where[] = "COALESCE($processedColumn, 0) = 0";
        }

        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
        $orderBy = $timeColumn ? "$timeColumn ASC" : "id ASC";

        $sql = "SELECT * FROM messages $whereClause ORDER BY $orderBy LIMIT 10";
        $stmt = $pdo->prepare($sql);
        $stmt->execute();
        $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $normalized = [];
        $idsToMark = [];

        foreach ($messages as $row) {
            if (isset($row['id'])) {
                $idsToMark[] = intval($row['id']);
            }

            $normalized[] = [
                'id' => $row['id'] ?? null,
                'phone' => $row[$waColumn] ?? null,
                'content' => $row[$bodyColumn] ?? '',
                'timestamp' => $timeColumn && isset($row[$timeColumn]) ? $row[$timeColumn] : null
            ];
        }

        if (!empty($idsToMark) && $processedColumn) {
            $placeholders = implode(',', array_fill(0, count($idsToMark), '?'));

            $setParts = ["$processedColumn = 1"];
            if ($processedAtColumn) {
                $setParts[] = "$processedAtColumn = ?";
            }

            $sqlUpdate = "UPDATE messages SET " . implode(', ', $setParts) . " WHERE id IN ($placeholders)";
            $params = [];

            if ($processedAtColumn) {
                $params[] = date('Y-m-d H:i:s');
            }

            foreach ($idsToMark as $id) {
                $params[] = $id;
            }

            $stmtUpdate = $pdo->prepare($sqlUpdate);
            $stmtUpdate->execute($params);
        }

        return successResponse($normalized, 'Mensajes nuevos obtenidos');
    } catch (Exception $e) {
        error_log("❌ Error en handleGetNewMessagesForRobot: " . $e->getMessage());
        return errorResponse('Error obteniendo mensajes nuevos: ' . $e->getMessage(), 500);
    }
}

function handleSendTextMessageApi($pdo, $data) {
    $payload = [
        'to' => $data['phone'] ?? '',
        'message' => $data['message'] ?? '',
        'type' => 'text'
    ];
    return handleSendMessage($pdo, $payload);
}

function handleSendMediaMessageApi($pdo, $data) {
    try {
        if (empty($data['phone']) || empty($data['media_url'])) {
            return errorResponse('Parámetros requeridos: phone, media_url', 400);
        }

        $phone = normalizePhone($data['phone']);
        $mediaUrl = trim((string)$data['media_url']);
        $mediaType = trim((string)($data['media_type'] ?? 'image'));
        $caption = trim((string)($data['caption'] ?? ''));
        $mimeType = trim((string)($data['mime_type'] ?? ''));
        $fileName = trim((string)($data['file_name'] ?? ''));

        if ($phone === '' || $mediaUrl === '') {
            return errorResponse('Parámetros inválidos', 400);
        }

        if (!filter_var($mediaUrl, FILTER_VALIDATE_URL)) {
            return errorResponse('La URL del archivo no es válida', 400);
        }

        createOrUpdateContactByPhone($pdo, $phone);

        $sendResult = sendWhatsAppCloudMediaMessage($phone, $mediaUrl, $mediaType, $caption);
        $now = date('Y-m-d H:i:s');

        $columns = getTableColumns($pdo, 'messages');
        if (!empty($columns)) {
            $fields = [];
            $placeholders = [];
            $params = [];

            $statusToSave = $sendResult['success'] ? 'sent' : 'failed';
            $wamId = $sendResult['success'] ? ($sendResult['message_id'] ?? null) : null;

            $possibleValues = [
                'wa_id' => $phone,
                'from_number' => $phone,
                'sender' => $phone,
                'phone' => $phone,
                'wam_id' => $wamId,
                'body' => $caption,
                'message' => $caption,
                'text' => $caption,
                'content' => $caption,
                'caption' => $caption,
                'type' => $mediaType,
                'media_url' => $mediaUrl,
                'media_mime_type' => $mimeType !== '' ? $mimeType : null,
                'mime_type' => $mimeType !== '' ? $mimeType : null,
                'file_name' => $fileName !== '' ? $fileName : null,
                'filename' => $fileName !== '' ? $fileName : null,
                'outgoing' => 1,
                'from_me' => 1,
                'status' => $statusToSave,
                'timestamp' => $now,
                'created_at' => $now,
                'updated_at' => $now
            ];

            foreach ($possibleValues as $column => $value) {
                if (hasColumn($columns, $column)) {
                    $fields[] = $column;
                    $placeholders[] = ':' . $column;
                    $params[':' . $column] = $value;
                }
            }

            if (!empty($fields)) {
                $sql = "INSERT INTO messages (" . implode(', ', $fields) . ") VALUES (" . implode(', ', $placeholders) . ")";
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
            }
        }

        updateContactMessageMeta($pdo, $phone, $caption !== '' ? $caption : '[' . strtoupper($mediaType) . ']', true);

        if (!$sendResult['success']) {
            return [
                'status' => 'error',
                'message' => 'Meta no aceptó el envío de media',
                'data' => [
                    'meta_error' => $sendResult['error'] ?? 'Error desconocido',
                    'http_code' => $sendResult['http_code'] ?? null,
                    'response' => $sendResult['response'] ?? null,
                    'payload' => $sendResult['payload'] ?? null
                ]
            ];
        }

        return successResponse([
            'phone' => $phone,
            'media_type' => $mediaType,
            'media_url' => $mediaUrl,
            'mime_type' => $mimeType,
            'file_name' => $fileName,
            'wam_id' => $sendResult['message_id'] ?? null
        ], 'Mensaje multimedia enviado correctamente');
    } catch (Exception $e) {
        error_log("❌ Error en handleSendMediaMessageApi: " . $e->getMessage());
        return errorResponse('Error enviando media: ' . $e->getMessage(), 500);
    }
}

try {
    require_once __DIR__ . '/../config/db.php';
    require_once __DIR__ . '/../models/Contact.php';
function handleRobotHistoryList($pdo, $data) {
    try {
        $limit = max(1, min(500, intval($data['limit'] ?? 10)));
        $offset = max(0, intval($data['offset'] ?? 0));
        $phone = trim((string)($data['phone'] ?? ''));
        $search = trim((string)($data['search'] ?? ''));
        $where = '';
        $params = [];
        if ($phone !== '') { $where = 'WHERE phone = :phone'; $params[':phone'] = $phone; }
        $stmt = $pdo->prepare("SELECT * FROM robot_history $where ORDER BY created_at DESC, id DESC");
        foreach ($params as $k => $v) $stmt->bindValue($k, $v);
        $stmt->execute();
        $all = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if ($search !== '') {
            $q = mb_strtolower($search);
            $all = array_values(array_filter($all, function ($r) use ($q) {
                $hay = mb_strtolower(
                    (string)($r['phone'] ?? '') . ' ' .
                    (string)($r['incoming_message'] ?? '') . ' ' .
                    (string)($r['bot_response'] ?? '') . ' ' .
                    (string)($r['step_type'] ?? '') . ' ' .
                    (string)($r['created_at'] ?? '')
                );
                return mb_strpos($hay, $q) !== false;
            }));
        }

        $total = count($all);
        $rows = array_slice($all, $offset, $limit);
        return successResponse([
            'rows' => $rows,
            'total' => $total,
            'limit' => $limit,
            'offset' => $offset
        ], 'Historial obtenido');
    } catch (Exception $e) {
        return errorResponse('Error obteniendo historial: ' . $e->getMessage(), 500);
    }
}

function handleRobotTrainingList($pdo, $params = []) {
    try {
        $limit = max(1, min(200, intval($params['limit'] ?? 20)));
        $offset = max(0, intval($params['offset'] ?? 0));
        $search = trim((string)($params['search'] ?? ''));

        $stmt = $pdo->query('SELECT * FROM robot_training ORDER BY created_at DESC');
        $all = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if ($search !== '') {
            $q = mb_strtolower($search);
            $all = array_values(array_filter($all, function ($r) use ($q) {
                $hay = mb_strtolower(
                    (string)($r['question'] ?? '') . ' ' .
                    (string)($r['answer'] ?? '') . ' ' .
                    (string)($r['keywords'] ?? '')
                );
                return mb_strpos($hay, $q) !== false;
            }));
        }

        $total = count($all);
        $rows = array_slice($all, $offset, $limit);

        return successResponse(['rows' => $rows, 'total' => $total, 'limit' => $limit, 'offset' => $offset], 'Entrenamiento obtenido');
    } catch (Exception $e) {
        return errorResponse('Error obteniendo entrenamiento: ' . $e->getMessage(), 500);
    }
}

function handleRobotTrainingSave($pdo, $data) {
    try {
        $question = trim((string)($data['question'] ?? ''));
        $answer = trim((string)($data['answer'] ?? ''));
        $keywords = trim((string)($data['keywords'] ?? ''));
        $mediaUrl = trim((string)($data['media_url'] ?? ''));
        $mediaType = trim((string)($data['media_type'] ?? ''));
        if ($question === '' || $answer === '') {
            return errorResponse('Pregunta y respuesta son requeridas', 400);
        }
        if (!empty($data['id'])) {
            $stmt = $pdo->prepare("UPDATE robot_training SET question=?, answer=?, keywords=?, media_url=?, media_type=?, active=? WHERE id=?");
            $stmt->execute([$question, $answer, $keywords, $mediaUrl ?: null, $mediaType ?: null, intval($data['active'] ?? 1), intval($data['id'])]);
            return successResponse(['id' => intval($data['id'])], 'Entrenamiento actualizado');
        }
        $stmt = $pdo->prepare("INSERT INTO robot_training (question, answer, keywords, media_url, media_type, active) VALUES (?,?,?,?,?,?)");
        $stmt->execute([$question, $answer, $keywords, $mediaUrl ?: null, $mediaType ?: null, intval($data['active'] ?? 1)]);
        return successResponse(['id' => $pdo->lastInsertId()], 'Entrenamiento creado');
    } catch (Exception $e) {
        return errorResponse('Error guardando entrenamiento: ' . $e->getMessage(), 500);
    }
}

function handleRobotTrainingDelete($pdo, $data) {
    try {
        $id = intval($data['id'] ?? 0);
        if ($id <= 0) return errorResponse('ID requerido', 400);
        $pdo->prepare("DELETE FROM robot_training WHERE id = ?")->execute([$id]);
        return successResponse([], 'Eliminado');
    } catch (Exception $e) {
        return errorResponse('Error eliminando: ' . $e->getMessage(), 500);
    }
}

function robotEnsurePendingTable($pdo) {
    static $ensured = false;
    if ($ensured) {
        return true;
    }
    try {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS robot_pending_questions (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                phone VARCHAR(30) NOT NULL,
                contact_name VARCHAR(150) DEFAULT NULL,
                question TEXT NOT NULL,
                status ENUM('pending','resolved','discarded') NOT NULL DEFAULT 'pending',
                attempts INT UNSIGNED NOT NULL DEFAULT 1,
                training_id INT UNSIGNED DEFAULT NULL,
                resolved_by INT UNSIGNED DEFAULT NULL,
                resolved_at DATETIME DEFAULT NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_status (status),
                KEY idx_phone (phone),
                KEY idx_created (created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        $ensured = true;
        return true;
    } catch (Exception $e) {
        error_log("Error creando robot_pending_questions: " . $e->getMessage());
        return false;
    }
}

function handleRobotPendingList($pdo, $data) {
    try {
        if (!robotEnsurePendingTable($pdo)) {
            return errorResponse('No se pudo preparar la tabla de pendientes', 500);
        }

        $status = trim((string)($data['status'] ?? 'pending'));
        if (!in_array($status, ['pending', 'resolved', 'discarded', 'all'], true)) {
            $status = 'pending';
        }
        $limit = max(1, min(500, intval($data['limit'] ?? 10)));
        $offset = max(0, intval($data['offset'] ?? 0));
        $search = trim((string)($data['search'] ?? ''));

        $where = ($status === 'all') ? '' : 'WHERE status = :status';
        $stmt = $pdo->prepare("SELECT * FROM robot_pending_questions $where ORDER BY created_at DESC, id DESC");
        if ($where !== '') {
            $stmt->bindValue(':status', $status);
        }
        $stmt->execute();
        $all = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if ($search !== '') {
            $q = mb_strtolower($search);
            $all = array_values(array_filter($all, function ($r) use ($q) {
                $hay = mb_strtolower(
                    (string)($r['contact_name'] ?? '') . ' ' .
                    (string)($r['phone'] ?? '') . ' ' .
                    (string)($r['question'] ?? '') . ' ' .
                    (string)($r['status'] ?? '') . ' ' .
                    (string)($r['created_at'] ?? '')
                );
                return mb_strpos($hay, $q) !== false;
            }));
        }

        $total = count($all);
        $rows = array_slice($all, $offset, $limit);
        $pendingCount = (int)$pdo->query("SELECT COUNT(*) FROM robot_pending_questions WHERE status = 'pending'")->fetchColumn();

        return successResponse([
            'questions' => $rows,
            'rows' => $rows,
            'total' => $total,
            'limit' => $limit,
            'offset' => $offset,
            'pending_count' => $pendingCount
        ], 'Preguntas pendientes obtenidas');
    } catch (Exception $e) {
        return errorResponse('Error obteniendo pendientes: ' . $e->getMessage(), 500);
    }
}

function handleRobotPendingResolve($pdo, $data) {
    try {
        $id = intval($data['id'] ?? 0);
        $answer = trim((string)($data['answer'] ?? ''));
        $keywords = trim((string)($data['keywords'] ?? ''));

        if ($id <= 0) {
            return errorResponse('ID requerido', 400);
        }
        if ($answer === '') {
            return errorResponse('La respuesta es requerida', 400);
        }
        if (!robotEnsurePendingTable($pdo)) {
            return errorResponse('No se pudo preparar la tabla de pendientes', 500);
        }

        $stmt = $pdo->prepare("SELECT * FROM robot_pending_questions WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return errorResponse('Pregunta no encontrada', 404);
        }
        if ($row['status'] === 'resolved' && !empty($row['training_id'])) {
            return errorResponse('Esta pregunta ya fue pasada al entrenamiento', 409);
        }

        $question = trim((string)($data['question'] ?? ''));
        if ($question === '') {
            $question = (string)$row['question'];
        }

        $ins = $pdo->prepare("INSERT INTO robot_training (question, answer, keywords, media_url, media_type, active) VALUES (?,?,?,NULL,NULL,1)");
        $ins->execute([$question, $answer, $keywords]);
        $trainingId = (int)$pdo->lastInsertId();

        $resolvedBy = null;
        if (isset($_SESSION['user_id'])) {
            $resolvedBy = (int)$_SESSION['user_id'];
        } elseif (isset($_SESSION['user']['id'])) {
            $resolvedBy = (int)$_SESSION['user']['id'];
        }

        $upd = $pdo->prepare("
            UPDATE robot_pending_questions
            SET status = 'resolved', training_id = ?, resolved_by = ?, resolved_at = NOW(), updated_at = NOW()
            WHERE id = ?
        ");
        $upd->execute([$trainingId, $resolvedBy, $id]);

        return successResponse([
            'id' => $id,
            'training_id' => $trainingId
        ], 'Pregunta pasada al entrenamiento');
    } catch (Exception $e) {
        return errorResponse('Error resolviendo la pregunta: ' . $e->getMessage(), 500);
    }
}

function handleRobotPendingDiscard($pdo, $data) {
    try {
        $id = intval($data['id'] ?? 0);
        if ($id <= 0) {
            return errorResponse('ID requerido', 400);
        }
        if (!robotEnsurePendingTable($pdo)) {
            return errorResponse('No se pudo preparar la tabla de pendientes', 500);
        }

        $stmt = $pdo->prepare("SELECT id FROM robot_pending_questions WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        if (!$stmt->fetchColumn()) {
            return errorResponse('Pregunta no encontrada', 404);
        }

        $pdo->prepare("
            UPDATE robot_pending_questions
            SET status = 'discarded', resolved_at = NOW(), updated_at = NOW()
            WHERE id = ?
        ")->execute([$id]);

        return successResponse(['id' => $id], 'Pregunta descartada');
    } catch (Exception $e) {
        return errorResponse('Error descartando la pregunta: ' . $e->getMessage(), 500);
    }
}

function handleRobotPendingDelete($pdo, $data) {
    try {
        $id = intval($data['id'] ?? 0);
        if ($id <= 0) {
            return errorResponse('ID requerido', 400);
        }
        if (!robotEnsurePendingTable($pdo)) {
            return errorResponse('No se pudo preparar la tabla de pendientes', 500);
        }

        $stmt = $pdo->prepare("DELETE FROM robot_pending_questions WHERE id = ?");
        $stmt->execute([$id]);
        if ($stmt->rowCount() === 0) {
            return errorResponse('Pregunta no encontrada', 404);
        }

        return successResponse(['id' => $id], 'Pregunta eliminada');
    } catch (Exception $e) {
        return errorResponse('Error eliminando la pregunta: ' . $e->getMessage(), 500);
    }
}

function apiRobotConfigValue($pdo, $key, $default = null) {
    try {
        $stmt = $pdo->prepare("SELECT config_value FROM robot_config WHERE config_key = ? LIMIT 1");
        $stmt->execute([$key]);
        $value = $stmt->fetchColumn();
        if ($value === false || $value === null || $value === '') {
            return $default;
        }
        return $value;
    } catch (Exception $e) {
        return $default;
    }
}

function handleRobotAreasList($pdo) {
    try {
        ensureAdvisorSchema($pdo);
        $rows = $pdo->query("
            SELECT a.*,
                (SELECT GROUP_CONCAT(CONCAT(u.name, ' (@', u.username, ')') SEPARATOR ', ')
                 FROM users u WHERE u.role_id = a.id AND u.active = 1) AS advisors,
                (SELECT COUNT(*) FROM conversation_handoffs h WHERE h.area_id = a.id) AS handoffs_total,
                (SELECT COUNT(*) FROM conversation_handoffs h WHERE h.area_id = a.id AND h.status = 'pending') AS handoffs_pending,
                (SELECT COUNT(*) FROM conversation_handoffs h WHERE h.area_id = a.id AND h.status = 'assigned') AS handoffs_assigned
            FROM roles_areas a
            ORDER BY a.active DESC, a.id ASC
        ")->fetchAll(PDO::FETCH_ASSOC);
        return successResponse($rows, 'Áreas obtenidas');
    } catch (Exception $e) {
        return errorResponse('Error obteniendo áreas: ' . $e->getMessage(), 500);
    }
}

function handleRobotAreaSave($pdo, $data) {
    try {
        ensureAdvisorSchema($pdo);
        $id = intval($data['id'] ?? 0);
        $name = trim((string)($data['name'] ?? ''));
        $keywords = trim((string)($data['keywords'] ?? ''));
        $description = trim((string)($data['description'] ?? ''));
        $active = intval($data['active'] ?? 1) === 1 ? 1 : 0;

        if ($name === '' || $keywords === '') {
            return errorResponse('Nombre y palabras clave son requeridos', 400);
        }

        if ($id > 0) {
            $stmt = $pdo->prepare("UPDATE roles_areas SET name = ?, keywords = ?, description = ?, active = ? WHERE id = ?");
            $stmt->execute([$name, $keywords, $description !== '' ? $description : null, $active, $id]);
            return successResponse(['id' => $id], 'Área actualizada');
        }

        $stmt = $pdo->prepare("INSERT INTO roles_areas (name, keywords, description, active) VALUES (?, ?, ?, ?)");
        $stmt->execute([$name, $keywords, $description !== '' ? $description : null, $active]);
        return successResponse(['id' => (int)$pdo->lastInsertId()], 'Área creada');
    } catch (Exception $e) {
        return errorResponse('Error guardando el área: ' . $e->getMessage(), 500);
    }
}

function handleRobotAreaDelete($pdo, $data) {
    try {
        ensureAdvisorSchema($pdo);
        $id = intval($data['id'] ?? 0);
        if ($id <= 0) {
            return errorResponse('ID requerido', 400);
        }
        $pdo->beginTransaction();
        $pdo->prepare("UPDATE users SET role_id = NULL WHERE role_id = ?")->execute([$id]);
        $pdo->prepare("DELETE FROM roles_areas WHERE id = ?")->execute([$id]);
        $pdo->commit();
        return successResponse(['id' => $id], 'Área eliminada');
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return errorResponse('Error eliminando el área: ' . $e->getMessage(), 500);
    }
}

function handleRobotFunnel($pdo) {
    try {
        ensureAdvisorSchema($pdo);
        robotEnsurePendingTable($pdo);

        $contacts = (int)$pdo->query("SELECT COUNT(*) FROM contacts")->fetchColumn();
        $conversations = (int)$pdo->query("SELECT COUNT(DISTINCT wa_id) FROM messages")->fetchColumn();
        $training = (int)$pdo->query("SELECT COUNT(*) FROM robot_history WHERE step_type = 'training'")->fetchColumn();
        $fallbacks = (int)$pdo->query("SELECT COUNT(*) FROM robot_history WHERE step_type = 'fallback'")->fetchColumn();
        $pendingQuestions = (int)$pdo->query("SELECT COUNT(*) FROM robot_pending_questions WHERE status = 'pending'")->fetchColumn();

        $handoffsTotal = (int)$pdo->query("SELECT COUNT(*) FROM conversation_handoffs")->fetchColumn();
        $handoffsPending = (int)$pdo->query("SELECT COUNT(*) FROM conversation_handoffs WHERE status = 'pending'")->fetchColumn();
        $handoffsAssigned = (int)$pdo->query("SELECT COUNT(*) FROM conversation_handoffs WHERE status = 'assigned'")->fetchColumn();
        $handoffsClosed = (int)$pdo->query("SELECT COUNT(*) FROM conversation_handoffs WHERE status = 'closed'")->fetchColumn();

        $areas = $pdo->query("
            SELECT a.id, a.name, a.keywords, a.active,
                (SELECT GROUP_CONCAT(u.name SEPARATOR ', ') FROM users u WHERE u.role_id = a.id AND u.active = 1) AS advisors,
                (SELECT COUNT(*) FROM conversation_handoffs h WHERE h.area_id = a.id) AS handoffs_total,
                (SELECT COUNT(*) FROM conversation_handoffs h WHERE h.area_id = a.id AND h.status = 'assigned') AS handoffs_assigned,
                (SELECT COUNT(*) FROM conversation_handoffs h WHERE h.area_id = a.id AND h.status = 'pending') AS handoffs_pending,
                (SELECT COUNT(*) FROM conversation_handoffs h WHERE h.area_id = a.id AND h.status = 'closed') AS handoffs_closed
            FROM roles_areas a
            ORDER BY handoffs_total DESC, a.id ASC
        ")->fetchAll(PDO::FETCH_ASSOC);

        $funnel = [
            ['label' => 'Contactos', 'value' => $contacts],
            ['label' => 'Conversaciones', 'value' => $conversations],
            ['label' => 'Atendidas por el robot', 'value' => $training + $fallbacks],
            ['label' => 'Preguntas sin respuesta', 'value' => $pendingQuestions],
            ['label' => 'Entregadas a asesores', 'value' => $handoffsTotal],
        ];

        return successResponse([
            'totals' => [
                'contacts' => $contacts,
                'conversations' => $conversations,
                'training_answers' => $training,
                'fallbacks' => $fallbacks,
                'pending_questions' => $pendingQuestions,
                'handoffs' => $handoffsTotal,
                'handoffs_pending' => $handoffsPending,
                'handoffs_assigned' => $handoffsAssigned,
                'handoffs_closed' => $handoffsClosed,
            ],
            'funnel' => $funnel,
            'areas' => $areas,
        ], 'Embudo obtenido');
    } catch (Exception $e) {
        return errorResponse('Error obteniendo el embudo: ' . $e->getMessage(), 500);
    }
}

function handleRobotHandoffsList($pdo, $data) {
    try {
        ensureAdvisorSchema($pdo);
        $status = trim((string)($data['status'] ?? 'all'));
        if (!in_array($status, ['pending', 'assigned', 'closed', 'all'], true)) {
            $status = 'all';
        }
        $limit = max(1, min(500, intval($data['limit'] ?? 100)));
        $areaId = intval($data['area_id'] ?? 0);

        $where = [];
        $params = [];
        if ($status !== 'all') {
            $where[] = 'h.status = :status';
            $params[':status'] = $status;
        }
        if ($areaId > 0) {
            $where[] = 'h.area_id = :area_id';
            $params[':area_id'] = $areaId;
        }
        $whereSql = !empty($where) ? ('WHERE ' . implode(' AND ', $where)) : '';

        $stmt = $pdo->prepare("
            SELECT h.*, a.name AS area_name, u.name AS advisor_name, u.username AS advisor_username
            FROM conversation_handoffs h
            LEFT JOIN roles_areas a ON a.id = h.area_id
            LEFT JOIN users u ON u.id = h.assigned_user_id
            $whereSql
            ORDER BY h.created_at DESC, h.id DESC
            LIMIT :limit
        ");
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return successResponse($stmt->fetchAll(PDO::FETCH_ASSOC), 'Entregas obtenidas');
    } catch (Exception $e) {
        return errorResponse('Error obteniendo entregas: ' . $e->getMessage(), 500);
    }
}

function handleChatAccess($pdo) {
    try {
        if (!$pdo) {
            return errorResponse('Error de conexión a BD', 500);
        }
        ensureAdvisorSchema($pdo);

        $me = assignmentSessionUser($pdo);
        if (!$me) {
            return errorResponse('Sesión requerida', 401);
        }

        $robotEnabled = (string)apiRobotConfigValue($pdo, 'enabled', '0');
        $gatingEnabled = (string)apiRobotConfigValue($pdo, 'chat_gating_enabled', '1');
        $isAdmin = !empty($me['is_admin']);
        $roleId = (int)($me['role_id'] ?? 0);

        $assignmentSql = "
            SELECT a.id, a.phone, a.contact_name, a.area_id, a.assigned_user_id,
                   a.status, a.assigned_at, a.closed_at, a.last_message_at,
                   a.last_message_preview, a.unread_count, a.created_at, a.updated_at,
                   r.name AS area_name, u.name AS advisor_name, u.username AS advisor_username
            FROM conversation_assignments a
            LEFT JOIN roles_areas r ON r.id = a.area_id
            LEFT JOIN users u ON u.id = a.assigned_user_id
        ";
        if (!$isAdmin) {
            $assignmentSql .= " WHERE a.assigned_user_id = :me
                OR (a.assigned_user_id IS NULL AND a.area_id IS NOT NULL AND a.area_id = :role)";
        }
        $assignmentSql .= " ORDER BY COALESCE(a.last_message_at, a.updated_at) DESC, a.id DESC LIMIT 2000";
        $stmt = $pdo->prepare($assignmentSql);
        if (!$isAdmin) {
            $stmt->bindValue(':me', (int)$me['id'], PDO::PARAM_INT);
            $stmt->bindValue(':role', $roleId, PDO::PARAM_INT);
        }
        $stmt->execute();
        $assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $handoffSql = "
            SELECT h.id, h.phone, h.contact_name, h.area_id, h.assigned_user_id, h.status,
                   h.reason, h.summary, h.created_at, h.updated_at,
                   a.name AS area_name, u.name AS advisor_name
            FROM conversation_handoffs h
            LEFT JOIN roles_areas a ON a.id = h.area_id
            LEFT JOIN users u ON u.id = h.assigned_user_id
        ";
        if (!$isAdmin) {
            $handoffSql .= " WHERE h.assigned_user_id = :me
                OR (h.assigned_user_id IS NULL AND h.area_id IS NOT NULL AND h.area_id = :role)";
        }
        $handoffSql .= " ORDER BY h.id DESC LIMIT 2000";
        $stmt = $pdo->prepare($handoffSql);
        if (!$isAdmin) {
            $stmt->bindValue(':me', (int)$me['id'], PDO::PARAM_INT);
            $stmt->bindValue(':role', $roleId, PDO::PARAM_INT);
        }
        $stmt->execute();
        $handoffs = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $areas = $pdo->query("
            SELECT id, name, keywords, description, active
            FROM roles_areas WHERE active = 1 ORDER BY name ASC
        ")->fetchAll(PDO::FETCH_ASSOC);

        $advisors = $pdo->query("
            SELECT u.id, u.name, u.username, u.role_id, u.is_admin, r.name AS area_name
            FROM users u
            LEFT JOIN user_permissions p ON p.user_id = u.id
            LEFT JOIN roles_areas r ON r.id = u.role_id
            WHERE u.active = 1 AND COALESCE(p.chat_access, 1) = 1
            ORDER BY u.name ASC
        ")->fetchAll(PDO::FETCH_ASSOC);

        $unread = 0;
        try {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM chat_notifications WHERE user_id = ? AND read_at IS NULL");
            $stmt->execute([(int)$me['id']]);
            $unread = (int)$stmt->fetchColumn();
        } catch (Exception $e) {
            $unread = 0;
        }

        return successResponse([
            // El frontend usa show_all/isolation; gating se mantiene por compatibilidad.
            'gating' => !$isAdmin,
            'isolation' => true,
            'show_all' => $isAdmin,
            'robot_enabled' => $robotEnabled === '1',
            'chat_gating_enabled' => $gatingEnabled === '1',
            'me' => $me,
            'handoffs' => $handoffs,
            'assignments' => $assignments,
            'areas' => $areas,
            'advisors' => $advisors,
            'unread_notifications' => $unread,
        ], 'Acceso de chat obtenido');
    } catch (Exception $e) {
        return errorResponse('Error obteniendo accesos de chat: ' . $e->getMessage(), 500);
    }
}

function handleChatNotificationsList($pdo, $data) {
    try {
        $me = assignmentSessionUser($pdo);
        if (!$me) {
            return errorResponse('Sesión requerida', 401);
        }
        ensureAdvisorSchema($pdo);

        $limit = max(1, min(100, intval($data['limit'] ?? 40)));
        $unreadOnly = !empty($data['unread']);
        $where = "n.user_id = :me";
        if ($unreadOnly) {
            $where .= " AND n.read_at IS NULL";
        }

        $sql = "
            SELECT n.id, n.user_id, n.phone, n.type, n.title, n.body, n.count,
                   n.read_at, n.created_at, n.updated_at,
                   COALESCE(c.name, a.contact_name) AS contact_name,
                   a.status AS assignment_status, a.area_id,
                   r.name AS area_name
            FROM chat_notifications n
            LEFT JOIN contacts c ON c.wa_id = n.phone OR c.phone = n.phone
            LEFT JOIN conversation_assignments a ON a.phone = n.phone
            LEFT JOIN roles_areas r ON r.id = a.area_id
            WHERE $where
            ORDER BY n.updated_at DESC, n.id DESC
            LIMIT :limit
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':me', (int)$me['id'], PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM chat_notifications WHERE user_id = ? AND read_at IS NULL");
        $stmt->execute([(int)$me['id']]);
        $unread = (int)$stmt->fetchColumn();

        return successResponse([
            'notifications' => $notifications,
            'unread_count' => $unread,
        ], 'Notificaciones obtenidas');
    } catch (Exception $e) {
        return errorResponse('Error obteniendo notificaciones: ' . $e->getMessage(), 500);
    }
}

function handleChatNotificationsRead($pdo, $data) {
    try {
        $me = assignmentSessionUser($pdo);
        if (!$me) {
            return errorResponse('Sesión requerida', 401);
        }
        ensureAdvisorSchema($pdo);

        $id = intval($data['id'] ?? 0);
        $phone = assignmentNormalizePhone($data['phone'] ?? '');
        $userId = (int)$me['id'];

        if ($id > 0) {
            $pdo->prepare("UPDATE chat_notifications SET read_at = NOW() WHERE id = ? AND user_id = ?")
                ->execute([$id, $userId]);
        } elseif ($phone !== '') {
            $pdo->prepare("UPDATE chat_notifications SET read_at = NOW() WHERE user_id = ? AND phone = ? AND read_at IS NULL")
                ->execute([$userId, $phone]);
        } else {
            $pdo->prepare("UPDATE chat_notifications SET read_at = NOW() WHERE user_id = ? AND read_at IS NULL")
                ->execute([$userId]);
        }

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM chat_notifications WHERE user_id = ? AND read_at IS NULL");
        $stmt->execute([$userId]);
        $unread = (int)$stmt->fetchColumn();

        return successResponse(['unread_count' => $unread], 'Notificaciones actualizadas');
    } catch (Exception $e) {
        return errorResponse('Error actualizando notificaciones: ' . $e->getMessage(), 500);
    }
}

function handleChatAssignmentSave($pdo, $data) {
    try {
        $me = assignmentSessionUser($pdo);
        if (!$me) {
            return errorResponse('Sesión requerida', 401);
        }
        ensureAdvisorSchema($pdo);

        $phone = assignmentNormalizePhone($data['phone'] ?? '');
        $name = trim((string)($data['name'] ?? ''));
        if ($phone === '' || strlen($phone) < 7) {
            return errorResponse('Teléfono inválido', 400);
        }
        if ($name === '') {
            $name = 'Contacto WhatsApp';
        }

        assignmentEnsureContact($pdo, $phone, $name);

        $isAdmin = !empty($me['is_admin']);
        $areaId = intval($data['area_id'] ?? 0);
        if (!$isAdmin) {
            $areaId = (int)($me['role_id'] ?? 0);
        }

        $assignedUserId = intval($data['assigned_user_id'] ?? 0);
        if ($isAdmin) {
            if ($assignedUserId > 0) {
                $rows = assignmentQueryEligibleUsers($pdo, 'u.id = :id', [':id' => $assignedUserId]);
                if (empty($rows)) {
                    $assignedUserId = 0;
                }
            }
            if ($assignedUserId <= 0 && $areaId > 0) {
                $picked = assignmentPickNextUser($pdo, $areaId);
                $assignedUserId = $picked ? (int)$picked['id'] : 0;
            }
            if ($assignedUserId <= 0) {
                $assignedUserId = (int)$me['id'];
            }
        } else {
            $assignedUserId = (int)$me['id'];
        }

        $existing = assignmentGetByPhone($pdo, $phone);
        if ($existing) {
            $pdo->prepare("
                UPDATE conversation_assignments
                SET contact_name = ?, area_id = ?, assigned_user_id = ?, status = 'assigned',
                    assigned_at = COALESCE(assigned_at, NOW()), closed_at = NULL, updated_at = NOW()
                WHERE phone = ?
            ")->execute([
                mb_substr($name, 0, 150, 'UTF-8'),
                $areaId > 0 ? $areaId : null,
                $assignedUserId > 0 ? $assignedUserId : null,
                $phone,
            ]);
        } else {
            $pdo->prepare("
                INSERT INTO conversation_assignments
                    (phone, contact_name, area_id, assigned_user_id, status, assigned_at,
                     last_message_at, last_message_preview, unread_count)
                VALUES (?, ?, ?, ?, 'assigned', NOW(), NULL, NULL, 0)
            ")->execute([
                $phone,
                mb_substr($name, 0, 150, 'UTF-8'),
                $areaId > 0 ? $areaId : null,
                $assignedUserId > 0 ? $assignedUserId : null,
            ]);
        }

        if ($assignedUserId > 0 && $assignedUserId !== (int)$me['id']) {
            assignmentCreateNotification(
                $pdo,
                $assignedUserId,
                $phone,
                'assigned',
                'Nuevo chat asignado',
                $name . ' fue asignado a ti.',
                false
            );
        }

        $message = trim((string)($data['message'] ?? ''));
        $sendMessage = !empty($data['send_message']);
        $sendResult = null;
        if ($message !== '' && $sendMessage) {
            $sendResult = handleSendMessage($pdo, [
                'to' => $phone,
                'message' => $message,
                'type' => 'text',
            ]);
            if (is_array($sendResult) && ($sendResult['status'] ?? '') === 'success') {
                $pdo->prepare("
                    UPDATE conversation_assignments
                    SET last_message_at = NOW(), last_message_preview = ?, updated_at = NOW()
                    WHERE phone = ?
                ")->execute([assignmentPreview($message), $phone]);
            }
        }

        return successResponse([
            'assignment' => assignmentGetByPhone($pdo, $phone),
            'send' => $sendResult,
        ], 'Chat preparado correctamente');
    } catch (Exception $e) {
        return errorResponse('Error preparando el chat: ' . $e->getMessage(), 500);
    }
}

function handleChatAssignmentTakeover($pdo, $data) {
    try {
        $me = assignmentSessionUser($pdo);
        if (!$me) {
            return errorResponse('Sesion requerida', 401);
        }
        ensureAdvisorSchema($pdo);

        $handoffId = intval($data['handoff_id'] ?? 0);
        $phone = '';
        if ($handoffId > 0) {
            $stmtH = $pdo->prepare("SELECT phone FROM conversation_handoffs WHERE id = ? LIMIT 1");
            $stmtH->execute([$handoffId]);
            $rowH = $stmtH->fetch(PDO::FETCH_ASSOC);
            $phone = $rowH ? assignmentNormalizePhone($rowH['phone']) : '';
        } else {
            $phone = assignmentNormalizePhone($data['phone'] ?? '');
        }
        if ($phone === '') {
            return errorResponse('Telefono requerido', 400);
        }
        if (empty($me['is_admin']) && empty($me['role_id'])) {
            return errorResponse('Solo usuarios administrativos pueden tomar control', 403);
        }

        $now = date('Y-m-d H:i:s');
        $existing = assignmentGetByPhone($pdo, $phone);
        $name = 'Contacto WhatsApp';
        $areaId = null;

        if ($existing) {
            $name = (string)($existing['contact_name'] ?? '');
            $areaId = $existing['area_id'] ? (int)$existing['area_id'] : null;
            $pdo->prepare("
                UPDATE conversation_assignments
                SET assigned_user_id = ?, status = 'assigned', assigned_at = COALESCE(assigned_at, ?), closed_at = NULL, updated_at = ?
                WHERE phone = ?
            ")->execute([(int)$me['id'], $now, $now, $phone]);
        } else {
            $pdo->prepare("
                INSERT INTO conversation_assignments
                    (phone, contact_name, area_id, assigned_user_id, status, assigned_at, last_message_at, last_message_preview, unread_count)
                VALUES (?, ?, ?, ?, 'assigned', ?, NULL, NULL, 0)
            ")->execute([$phone, $name, $areaId, (int)$me['id'], $now]);
        }

        assignmentCreateNotification(
            $pdo,
            (int)$me['id'],
            $phone,
            'assigned',
            'Control tomado',
            'El administrador toma el control de la conversacion.',
            false
        );

        return successResponse(['assignment' => assignmentGetByPhone($pdo, $phone)], 'Control tomado correctamente');
    } catch (Exception $e) {
        return errorResponse('Error tomando el control: ' . $e->getMessage(), 500);
    }
}

function handleChatHandoffGet($pdo, $data) {
    try {
        ensureAdvisorSchema($pdo);
        $phone = assignmentNormalizePhone($data['phone'] ?? '');
        if ($phone === '') {
            return errorResponse('Teléfono requerido', 400);
        }

        $me = assignmentSessionUser($pdo);
        if (!$me) {
            return errorResponse('Sesión requerida', 401);
        }
        if (!assignmentCanAccessPhone($pdo, $me, $phone)) {
            return errorResponse('Sin acceso a esta conversación', 403);
        }

        $stmt = $pdo->prepare("
            SELECT h.*, a.name AS area_name, u.name AS advisor_name, u.username AS advisor_username
            FROM conversation_handoffs h
            LEFT JOIN roles_areas a ON a.id = h.area_id
            LEFT JOIN users u ON u.id = h.assigned_user_id
            WHERE h.phone = ?
            ORDER BY (h.status IN ('pending','assigned')) DESC, h.id DESC
            LIMIT 1
        ");
        $stmt->execute([$phone]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return successResponse($row ?: null, $row ? 'Entrega obtenida' : 'Sin entrega para este contacto');
    } catch (Exception $e) {
        return errorResponse('Error obteniendo la entrega: ' . $e->getMessage(), 500);
    }
}

function handleChatHandoffStatus($pdo, $data) {
    try {
        ensureAdvisorSchema($pdo);
        $id = intval($data['id'] ?? 0);
        $status = trim((string)($data['status'] ?? ''));
        if ($id <= 0) {
            return errorResponse('ID requerido', 400);
        }
        if (!in_array($status, ['assigned', 'closed', 'pending'], true)) {
            return errorResponse('Estado inválido', 400);
        }

        $me = assignmentSessionUser($pdo);
        if (!$me) {
            return errorResponse('Sesión requerida', 401);
        }

        $stmt = $pdo->prepare("SELECT id, phone, area_id, assigned_user_id FROM conversation_handoffs WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        $handoff = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$handoff) {
            return errorResponse('Entrega no encontrada', 404);
        }
        if (!assignmentCanAccessPhone($pdo, $me, $handoff['phone'])) {
            return errorResponse('Sin acceso a esta conversación', 403);
        }

        $sessionUser = (int)$me['id'];
        if ($status === 'closed') {
            $pdo->prepare("UPDATE conversation_handoffs SET status = 'closed', closed_at = NOW(), updated_at = NOW() WHERE id = ?")->execute([$id]);
        } elseif ($status === 'assigned') {
            $pdo->prepare("UPDATE conversation_handoffs SET status = 'assigned', assigned_user_id = COALESCE(assigned_user_id, ?), assigned_at = COALESCE(assigned_at, NOW()), closed_at = NULL, updated_at = NOW() WHERE id = ?")->execute([$sessionUser, $id]);
        } else {
            $pdo->prepare("UPDATE conversation_handoffs SET status = 'pending', closed_at = NULL, updated_at = NOW() WHERE id = ?")->execute([$id]);
        }

        assignmentSyncFromHandoff(
            $pdo,
            $handoff['phone'],
            $status,
            $status === 'assigned' ? $sessionUser : null,
            $handoff['area_id'] ?? null
        );

        return successResponse(['id' => $id, 'status' => $status], 'Entrega actualizada');
    } catch (Exception $e) {
        return errorResponse('Error actualizando la entrega: ' . $e->getMessage(), 500);
    }
}


    $pdo = getDBConnection();
    if ($pdo === null) {
        throw new Exception('No se pudo conectar a la base de datos');
    }

    $messageService = new MessageService();

    switch (true) {
        case $path === 'contacts' && $method === 'GET':
            echo json_encode(handleGetAllContacts($pdo));
            exit;

        case $path === 'contacts/list' && $method === 'POST':
            echo json_encode(handleContactsList($pdo, getJsonBody()));
            exit;

        case $path === 'contacts/labels' && $method === 'GET':
            echo json_encode(handleGetAllLabelsApi($pdo));
            exit;

        case $path === 'contacts/by-label' && $method === 'GET':
            echo json_encode(handleGetContactsByLabelsApi($pdo, $_GET['labels'] ?? ''));
            exit;

        case $path === 'contacts/by-label' && $method === 'POST':
            $body = getJsonBody();
            echo json_encode(handleGetContactsByLabelsApi($pdo, $body['labels'] ?? ''));
            exit;

        case $path === 'contacts/get' && $method === 'GET':
            echo json_encode(handleGetContactById($pdo, $_GET['id'] ?? 0));
            exit;
            
        case $path === 'messages/mark-read' && $method === 'POST':
            echo json_encode(handleMarkMessagesAsRead($pdo, getJsonBody()));
            exit;

        case $path === 'contacts/mark-read' && $method === 'POST':
            echo json_encode(handleMarkContactAsRead($pdo, getJsonBody()));
            exit;

        case $path === 'contacts/create' && $method === 'POST':
            echo json_encode(handleCreateContact($pdo, getJsonBody()));
            exit;

        case $path === 'contacts/update' && $method === 'POST':
            echo json_encode(handleUpdateContact($pdo, getJsonBody()));
            exit;

        case $path === 'contacts/delete' && $method === 'POST':
            echo json_encode(handleDeleteContact($pdo, getJsonBody()));
            exit;

        case $path === 'users/list' && ($method === 'GET' || $method === 'POST'):
            echo json_encode(handleUsersList($pdo));
            exit;

        case $path === 'users/create' && $method === 'POST':
            echo json_encode(handleUserCreate($pdo, getJsonBody()));
            exit;

        case $path === 'users/update' && $method === 'POST':
            echo json_encode(handleUserUpdate($pdo, getJsonBody()));
            exit;

        case $path === 'users/delete' && $method === 'POST':
            echo json_encode(handleUserDelete($pdo, getJsonBody()));
            exit;

        case $path === 'users/toggle' && $method === 'POST':
            echo json_encode(handleUserToggle($pdo, getJsonBody()));
            exit;
/*
        case $path === 'messages' && $method === 'GET':
            $waId = $_GET['wa_id'] ?? null;
            echo json_encode(handleGetMessages($pdo, $waId));
            exit;
*/


case $path === 'messages' && $method === 'GET':
    if (isset($_GET['group_id']) && trim((string)$_GET['group_id']) !== '') {
        echo json_encode(handleGetMessagesByGroup($pdo, $_GET['group_id']));
        exit;
    }
    $waId = $_GET['wa_id'] ?? null;
    if ($waId) {
        $me = assignmentSessionUser($pdo);
        if (!$me) {
            echo json_encode(errorResponse('Sesión requerida', 401));
            exit;
        }
        if (!assignmentCanAccessPhone($pdo, $me, $waId)) {
            echo json_encode(errorResponse('Sin acceso a esta conversación', 403));
            exit;
        }
        echo json_encode($messageService->getMessages($waId));
        exit;
    }
    echo json_encode(handleGetMessages($pdo, $waId));
    exit;



/*
        case $path === 'messages/send' && $method === 'POST':
            echo json_encode(handleSendMessage($pdo, getJsonBody()));
            exit;
*/


case $path === 'messages/send' && $method === 'POST':
    $body = getJsonBody();
    if (isset($body['group_id']) && trim((string)$body['group_id']) !== '') {
        echo json_encode(handleSendMessageToGroup($pdo, $body));
        exit;
    }
    echo json_encode(handleSendMessage($pdo, $body));
    exit;




        case $path === 'files/upload' && $method === 'POST':
            echo json_encode(handleFileUploadApi());
            exit;

        case $path === 'templates/send-to-contact' && $method === 'POST':
            echo json_encode(handleTemplateSendToContactApi(getJsonBody()));
            exit;

        case $path === 'templates/get' && ($method === 'GET' || $method === 'POST'):
            echo json_encode(handleTemplateGetByIdApi($method === 'POST' ? getJsonBody() : $_GET));
            exit;

        case $path === 'templates/send-bulk-preview' && ($method === 'GET' || $method === 'POST'):
            echo json_encode(handleTemplateSendBulkPreviewApi($pdo, $method === 'POST' ? getJsonBody() : $_GET));
            exit;

        case $path === 'robot/config' && $method === 'GET':
            echo json_encode(handleGetRobotConfig($pdo));
            exit;

        case $path === 'robot/config' && $method === 'POST':
            echo json_encode(handleSaveRobotConfig($pdo, getJsonBody()));
            exit;

        case $path === 'robot/route_log' && $method === 'GET':
            echo json_encode(handleGetRobotRouteLog($pdo, $_GET));
            exit;

        case $path === 'robot/process' && $method === 'POST':
            echo json_encode(handleProcessMessageWithBot($pdo, getJsonBody()));
            exit;

        case $path === 'robot/flows' && $method === 'GET':
            echo json_encode(handleRobotGetFlows($pdo));
            exit;

        case $path === 'robot/flows' && $method === 'POST':
            echo json_encode(handleRobotCreateFlow($pdo, getJsonBody()));
            exit;

        case $path === 'robot/flows/save' && $method === 'POST':
            $body = getJsonBody();
            if (!empty($body['id'])) {
                echo json_encode(handleRobotUpdateFlow($pdo, $body));
            } else {
                echo json_encode(handleRobotCreateFlow($pdo, $body));
            }
            exit;

        case $path === 'robot/flows/update' && $method === 'POST':
            echo json_encode(handleRobotUpdateFlow($pdo, getJsonBody()));
            exit;

        case $path === 'robot/flows/delete' && $method === 'POST':
            echo json_encode(handleRobotDeleteFlow($pdo, getJsonBody()));
            exit;

        case preg_match('#^robot/flow/(\d+)/steps$#', $path, $matches) && $method === 'GET':
            echo json_encode(handleRobotGetFlowSteps($pdo, $matches[1]));
            exit;

        case $path === 'robot/flow/step' && $method === 'POST':
            echo json_encode(handleRobotCreateFlowStep($pdo, getJsonBody()));
            exit;

        case preg_match('#^robot/flow/step/(\d+)$#', $path, $matches) && in_array($method, ['PUT', 'POST'], true):
            $body = getJsonBody();
            $body['id'] = intval($matches[1]);
            echo json_encode(handleRobotUpdateFlowStep($pdo, $body));
            exit;

        case $path === 'robot/flow/steps/reorder' && $method === 'POST':
            echo json_encode(handleRobotReorderFlowSteps($pdo, getJsonBody()));
            exit;

        case preg_match('#^robot/flow/step/(\d+)$#', $path, $matches) && $method === 'DELETE':
            echo json_encode(handleRobotDeleteFlowStep($pdo, $matches[1]));
            exit;

        case $path === 'robot/history' && $method === 'GET':
            echo json_encode(handleRobotHistoryList($pdo, $_GET));
            exit;

        case $path === 'robot/training' && $method === 'GET':
            echo json_encode(handleRobotTrainingList($pdo, $_GET));
            exit;

        case $path === 'robot/training' && $method === 'POST':
            echo json_encode(handleRobotTrainingSave($pdo, getJsonBody()));
            exit;

        case $path === 'robot/training/delete' && $method === 'POST':
            echo json_encode(handleRobotTrainingDelete($pdo, getJsonBody()));
            exit;

        case $path === 'robot/pending_questions' && $method === 'GET':
            echo json_encode(handleRobotPendingList($pdo, $_GET));
            exit;

        case $path === 'robot/pending_questions/resolve' && $method === 'POST':
            echo json_encode(handleRobotPendingResolve($pdo, getJsonBody()));
            exit;

        case $path === 'robot/pending_questions/discard' && $method === 'POST':
            echo json_encode(handleRobotPendingDiscard($pdo, getJsonBody()));
            exit;

        case $path === 'robot/pending_questions/delete' && $method === 'POST':
            echo json_encode(handleRobotPendingDelete($pdo, getJsonBody()));
            exit;

        case $path === 'robot/areas' && $method === 'GET':
            echo json_encode(handleRobotAreasList($pdo));
            exit;

        case $path === 'robot/areas/save' && $method === 'POST':
            echo json_encode(handleRobotAreaSave($pdo, getJsonBody()));
            exit;

        case $path === 'robot/areas/delete' && $method === 'POST':
            echo json_encode(handleRobotAreaDelete($pdo, getJsonBody()));
            exit;

        case $path === 'robot/funnel' && $method === 'GET':
            echo json_encode(handleRobotFunnel($pdo));
            exit;

        case $path === 'robot/handoffs' && $method === 'GET':
            echo json_encode(handleRobotHandoffsList($pdo, $_GET));
            exit;

        case $path === 'chat/access' && $method === 'GET':
            echo json_encode(handleChatAccess($pdo));
            exit;

        case $path === 'chat/handoff' && $method === 'GET':
            echo json_encode(handleChatHandoffGet($pdo, $_GET));
            exit;

        case $path === 'chat/handoff/status' && $method === 'POST':
            echo json_encode(handleChatHandoffStatus($pdo, getJsonBody()));
            exit;

        case $path === 'chat/notifications' && $method === 'GET':
            echo json_encode(handleChatNotificationsList($pdo, $_GET));
            exit;

        case $path === 'chat/notifications/read' && $method === 'POST':
            echo json_encode(handleChatNotificationsRead($pdo, getJsonBody()));
            exit;

        case $path === 'chat/assignment/save' && $method === 'POST':
            echo json_encode(handleChatAssignmentSave($pdo, getJsonBody()));
            exit;

        case $path === 'chat/assignment/takeover' && $method === 'POST':
            echo json_encode(handleChatAssignmentTakeover($pdo, getJsonBody()));
            exit;

        case $path === 'whatsapp/messages/new' && $method === 'GET':
            echo json_encode(handleGetNewMessagesForRobot($pdo));
            exit;

        case $path === 'whatsapp/send/text' && $method === 'POST':
            echo json_encode(handleSendTextMessageApi($pdo, getJsonBody()));
            exit;

        case $path === 'whatsapp/send/media' && $method === 'POST':
            echo json_encode(handleSendMediaMessageApi($pdo, getJsonBody()));
            exit;

        case $path === 'health' && $method === 'GET':
        case $path === 'status' && $method === 'GET':
            echo json_encode([
                'status' => 'operational',
                'message' => 'API funcionando correctamente',
                'timestamp' => date('c'),
                'version' => '2.2.0',
                'php_version' => PHP_VERSION,
                'database' => 'connected',
                'resolved_path' => $path
            ]);
            exit;

        default:
            echo json_encode(errorResponse("Endpoint no encontrado: $path", 404));
            exit;
    }

} catch (Exception $e) {
    error_log("❌ API Error General: " . $e->getMessage());
    echo json_encode(errorResponse('Error interno del servidor: ' . $e->getMessage(), 500));
    exit;
}
?>

