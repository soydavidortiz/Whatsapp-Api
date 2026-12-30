<?php
require_once __DIR__ . '/config/env.php';

$displayErrors = env('DISPLAY_ERRORS', '1');
ini_set('display_errors', $displayErrors === '1' ? 1 : 0);
ini_set('display_startup_errors', $displayErrors === '1' ? 1 : 0);
error_reporting(E_ALL);

date_default_timezone_set('America/Bogota');

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if (!defined('WHATSAPP_VERIFY_TOKEN')) {
    define('WHATSAPP_VERIFY_TOKEN', env('WHATSAPP_VERIFY_TOKEN', ''));
}
if (!defined('WHATSAPP_ACCESS_TOKEN')) {
    define('WHATSAPP_ACCESS_TOKEN', env('WHATSAPP_ACCESS_TOKEN', ''));
}
if (!defined('PHONE_NUMBER_ID')) {
    define('PHONE_NUMBER_ID', env('PHONE_NUMBER_ID', ''));
}
if (!defined('BUSINESS_ACCOUNT_ID')) {
    define('BUSINESS_ACCOUNT_ID', env('BUSINESS_ACCOUNT_ID', ''));
}
if (!defined('APP_ID')) {
    define('APP_ID', env('APP_ID', ''));
}
if (!defined('APP_SECRET')) {
    define('APP_SECRET', env('APP_SECRET', ''));
}
if (!defined('CLIENT_TOKEN')) {
    define('CLIENT_TOKEN', env('CLIENT_TOKEN', ''));
}
if (!defined('MEDIA_PROXY_BASE_URL')) {
    $mediaProxyBase = trim((string) env('MEDIA_PROXY_BASE_URL', ''));
    if ($mediaProxyBase === '') {
        $mediaProxyBase = app_base_url() . '/backend/media-proxy.php';
    }
    define('MEDIA_PROXY_BASE_URL', $mediaProxyBase);
}


define('CHAT_UPLOADS_BASE_DIR', dirname(__DIR__) . '/frontend/chat/uploads');
if (!defined('CHAT_UPLOADS_BASE_URL')) {
    $chatUploadsBase = trim((string) env('CHAT_UPLOADS_BASE_URL', ''));
    if ($chatUploadsBase === '') {
        $chatUploadsBase = app_base_url() . '/frontend/chat/uploads';
    }
    define('CHAT_UPLOADS_BASE_URL', rtrim($chatUploadsBase, '/'));
}
define('MEDIA_BASE_DIR', CHAT_UPLOADS_BASE_DIR);
define('MEDIA_AUDIO_DIR', MEDIA_BASE_DIR . '/audios');
define('MEDIA_IMAGE_DIR', MEDIA_BASE_DIR . '/images');
define('MEDIA_DOCUMENT_DIR', MEDIA_BASE_DIR . '/documents');
define('MEDIA_VIDEO_DIR', MEDIA_BASE_DIR . '/videos');
define('MEDIA_STICKER_DIR', MEDIA_BASE_DIR . '/stickers');

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/models/Message.php';
require_once __DIR__ . '/services/AssignmentService.php';

// ============================================================
// FUNCIONES UTILITARIAS
// ============================================================

function logDebug($message) {
    $logFile = __DIR__ . '/webhook-debug.log';
    $timestamp = date('Y-m-d H:i:s');
    $logMessage = "[$timestamp] $message" . PHP_EOL;
    @file_put_contents($logFile, $logMessage, FILE_APPEND);
    error_log($message);
}

function logRobotRoute($pdo, $phone, $message, $route, $detail = null) {
    try {
        if (!$pdo) {
            return;
        }
        ensureAdvisorSchema($pdo);
        $stmt = $pdo->prepare("
            INSERT INTO robot_route_log (phone, message, route, detail)
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([
            $phone !== null ? (string)$phone : null,
            $message !== null ? mb_substr((string)$message, 0, 500, 'UTF-8') : null,
            (string)$route,
            $detail !== null ? mb_substr((string)$detail, 0, 255, 'UTF-8') : null,
        ]);
    } catch (Exception $e) {
        error_log('No se pudo guardar la ruta del robot: ' . $e->getMessage());
    }
}

function normalizePhone($value) {
    return preg_replace('/[^\d]/', '', (string)$value);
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
        logDebug("❌ Error obteniendo columnas de $tableName: " . $e->getMessage());
        return [];
    }
}

function hasColumn($columns, $name) {
    return in_array($name, $columns, true);
}

function findProfileNameFromValue(array $value, string $waId): ?string {
    if (empty($value['contacts']) || !is_array($value['contacts'])) {
        return null;
    }
    foreach ($value['contacts'] as $contact) {
        $contactWaId = normalizePhone($contact['wa_id'] ?? '');
        if ($contactWaId === normalizePhone($waId)) {
            return $contact['profile']['name'] ?? null;
        }
    }
    return null;
}

function ensureDirectoryExists($dir) {
    if (is_dir($dir)) {
        return true;
    }
    if (@mkdir($dir, 0777, true)) {
        return true;
    }
    clearstatcache(true, $dir);
    return is_dir($dir);
}

function getExtensionFromMimeType(?string $mimeType, string $default = 'bin'): string {
    $mimeType = strtolower((string)$mimeType);
    $map = [
        'image/jpeg' => 'jpg',
        'image/jpg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
        'video/mp4' => 'mp4',
        'video/3gpp' => '3gp',
        'audio/ogg' => 'ogg',
        'audio/mpeg' => 'mp3',
        'audio/mp4' => 'm4a',
        'application/pdf' => 'pdf',
        'application/msword' => 'doc',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
        'application/vnd.ms-excel' => 'xls',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
        'text/plain' => 'txt',
        'application/zip' => 'zip'
    ];
    return $map[$mimeType] ?? $default;
}

function sanitizeFileName($name): string {
    $name = trim($name);
    $name = preg_replace('/[^\w\-\.]+/u', '_', $name);
    return $name !== '' ? $name : 'archivo';
}

// ============================================================
// CONTACTOS
// ============================================================

function createOrUpdateIncomingContact($pdo, string $waId, ?string $name = null, ?string $lastMessage = null, ?string $messageDate = null): bool {
    try {
        $columns = getTableColumns($pdo, 'contacts');
        if (empty($columns)) {
            logDebug("❌ No se pudieron leer columnas de contacts");
            return false;
        }

        $waId = normalizePhone($waId);
        if ($waId === '') {
            return false;
        }

        $incomingName = trim((string)($name ?? ''));
        $incomingNameLower = mb_strtolower($incomingName);

        $invalidNames = [
            '',
            'sin nombre',
            'contacto whatsapp',
            'unknown',
            'desconocido',
            'no name'
        ];

        $hasValidIncomingName = !in_array($incomingNameLower, $invalidNames, true);

        $stmt = $pdo->prepare("SELECT * FROM contacts WHERE wa_id = :wa_id OR phone = :phone LIMIT 1");
        $stmt->execute([
            ':wa_id' => $waId,
            ':phone' => $waId
        ]);
        $existing = $stmt->fetch(PDO::FETCH_ASSOC);

        $now = date('Y-m-d H:i:s');
        $messageDate = $messageDate ?: $now;

        if ($existing) {
            $parts = [];
            $params = [':id' => $existing['id']];

            $currentName = trim((string)($existing['name'] ?? ''));
            $currentNameLower = mb_strtolower($currentName);
            $currentNameIsWeak = in_array($currentNameLower, $invalidNames, true);

            if (hasColumn($columns, 'wa_id')) {
                $parts[] = "wa_id = :wa_id";
                $params[':wa_id'] = $waId;
            }

            if (hasColumn($columns, 'phone') && empty($existing['phone'])) {
                $parts[] = "phone = :phone";
                $params[':phone'] = $waId;
            }

            if (
                hasColumn($columns, 'name') &&
                $hasValidIncomingName &&
                ($currentName === '' || $currentNameIsWeak)
            ) {
                $parts[] = "name = :name";
                $params[':name'] = $incomingName;
                logDebug("📝 Nombre del contacto actualizado: {$currentName} => {$incomingName} para {$waId}");
            } else {
                if (!empty($incomingName)) {
                    logDebug("ℹ️ Nombre entrante ignorado para {$waId}. Actual: '{$currentName}', Entrante: '{$incomingName}'");
                }
            }

            if (hasColumn($columns, 'status')) {
                $parts[] = "status = :status";
                $params[':status'] = 'active';
            }

            if (hasColumn($columns, 'last_message') && $lastMessage !== null) {
                $parts[] = "last_message = :last_message";
                $params[':last_message'] = $lastMessage;
            }

            if (hasColumn($columns, 'last_message_time')) {
                $parts[] = "last_message_time = :last_message_time";
                $params[':last_message_time'] = $messageDate;
            }

            if (hasColumn($columns, 'last_message_outgoing')) {
                $parts[] = "last_message_outgoing = 0";
            }

            if (hasColumn($columns, 'message_count')) {
                $parts[] = "message_count = COALESCE(message_count, 0) + 1";
            }

            if (hasColumn($columns, 'unread_count')) {
                $parts[] = "unread_count = COALESCE(unread_count, 0) + 1";
            }

            if (hasColumn($columns, 'updated_at')) {
                $parts[] = "updated_at = :updated_at";
                $params[':updated_at'] = $now;
            }

            if (!empty($parts)) {
                $sql = "UPDATE contacts SET " . implode(', ', $parts) . " WHERE id = :id";
                $updateStmt = $pdo->prepare($sql);
                $updateStmt->execute($params);
            }

            logDebug("👤 Contacto actualizado: $waId");
            return true;
        }

        // Crear nuevo contacto
        $fields = [];
        $placeholders = [];
        $params = [];

        $safeName = $hasValidIncomingName ? $incomingName : 'Contacto WhatsApp';

        $possibleValues = [
            'user_id' => 1,
            'wa_id' => $waId,
            'phone' => $waId,
            'name' => $safeName,
            'status' => 'active',
            'last_message' => $lastMessage,
            'last_message_time' => $messageDate,
            'last_message_outgoing' => 0,
            'message_count' => 1,
            'unread_count' => 1,
            'created_at' => $messageDate,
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
            logDebug("❌ No hay columnas válidas para crear contacto");
            return false;
        }

        $sql = "INSERT INTO contacts (" . implode(', ', $fields) . ") VALUES (" . implode(', ', $placeholders) . ")";
        $insertStmt = $pdo->prepare($sql);
        $insertStmt->execute($params);

        logDebug("👤 Contacto nuevo creado: $waId");
        return true;

    } catch (Exception $e) {
        logDebug("❌ Error creando/actualizando contacto entrante: " . $e->getMessage());
        return false;
    }
}

// ============================================================
// ROUTING PRINCIPAL
// ============================================================

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    logDebug("🔍 GET request recibido: " . json_encode($_GET));

    if (
        isset($_GET['hub_mode']) &&
        $_GET['hub_mode'] === 'subscribe' &&
        isset($_GET['hub_verify_token']) &&
        $_GET['hub_verify_token'] === WHATSAPP_VERIFY_TOKEN
    ) {
        logDebug("✅ Verificación exitosa - Challenge: " . ($_GET['hub_challenge'] ?? ''));
        echo $_GET['hub_challenge'] ?? '';
        exit;
    }

    echo json_encode([
        'status' => 'Webhook activo',
        'timestamp' => date('Y-m-d H:i:s'),
        'app_id' => APP_ID,
        'business_account' => BUSINESS_ACCOUNT_ID
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);

    logDebug("📨 POST recibido COMPLETO: " . $input);

    if (!$data) {
        logDebug("❌ Error decodificando JSON");
        http_response_code(400);
        echo json_encode(['error' => 'JSON inválido']);
        exit;
    }

    try {
        $pdo = getDBConnection();
        if ($pdo === null) {
            throw new Exception('No se pudo conectar a la base de datos');
        }

        $processed = processWebhookData($data, $pdo);

        logDebug("✅ Webhook procesado - Mensajes: {$processed['messages']}, Estados: {$processed['statuses']}, Contactos: {$processed['contacts']}");

        http_response_code(200);
        echo json_encode([
            'status' => 'success',
            'processed' => $processed
        ]);
    } catch (Exception $e) {
        logDebug("❌ Error procesando webhook: " . $e->getMessage());
        http_response_code(500);
        echo json_encode([
            'status' => 'error',
            'message' => $e->getMessage()
        ]);
    }
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'Método no permitido']);
exit;

// ============================================================
// PROCESAMIENTO DE WEBHOOK
// ============================================================

function processWebhookData($data, $pdo) {
    $messagesProcessed = 0;
    $statusesProcessed = 0;
    $contactsProcessed = 0;

    if (!isset($data['entry']) || !is_array($data['entry'])) {
        return ['messages' => 0, 'statuses' => 0, 'contacts' => 0];
    }

    foreach ($data['entry'] as $entry) {
        if (!isset($entry['changes'])) {
            continue;
        }

        foreach ($entry['changes'] as $change) {
            $field = $change['field'] ?? '';
            $value = $change['value'] ?? [];

            if ($field === 'messages') {
                if (isset($value['contacts']) && is_array($value['contacts'])) {
                    foreach ($value['contacts'] as $contact) {
                        if (processContactChange($contact, $pdo)) {
                            $contactsProcessed++;
                        }
                    }
                }

                if (isset($value['messages']) && is_array($value['messages'])) {
                    foreach ($value['messages'] as $message) {
                        $profileName = findProfileNameFromValue($value, $message['from'] ?? '');
                        if (processIncomingMessage($message, $pdo, $profileName)) {
                            $messagesProcessed++;
                        }
                    }
                }

                if (isset($value['statuses']) && is_array($value['statuses'])) {
                    foreach ($value['statuses'] as $status) {
                        if (processMessageStatus($status, $pdo)) {
                            $statusesProcessed++;
                        }
                    }
                }
            }

            if ($field === 'message_template_status_update') {
                $templateName = $value['message_template_name'] ?? ($value['name'] ?? '');
                $templateId = $value['message_template_id'] ?? ($value['id'] ?? '');
                $newStatus = strtoupper($value['event'] ?? ($value['status'] ?? ''));
                // Map Meta events to our statuses
                $statusMap = [
                    'APPROVED' => 'APPROVED',
                    'REJECTED' => 'REJECTED',
                    'PENDING' => 'PENDING',
                    'PAUSED' => 'REJECTED',
                    'DISABLED' => 'REJECTED',
                ];
                $dbStatus = $statusMap[$newStatus] ?? null;
                if ($dbStatus) {
                    try {
                        if ($templateId) {
                            $stmt = $pdo->prepare("UPDATE templates SET status = ?, whatsapp_id = COALESCE(whatsapp_id, ?), updated_at = NOW() WHERE whatsapp_id = ? OR id = ?");
                            $stmt->execute([$dbStatus, $templateId, $templateId, is_numeric($templateId) ? (int)$templateId : 0]);
                        } elseif ($templateName) {
                            $stmt = $pdo->prepare("UPDATE templates SET status = ?, updated_at = NOW() WHERE name = ?");
                            $stmt->execute([$dbStatus, $templateName]);
                        }
                    } catch (Exception $e) {
                        logDebug("❌ Error actualizando estado de plantilla: " . $e->getMessage());
                    }
                }
                logDebug("📋 Template status update: $templateName ($templateId) -> $newStatus");
            }

            if ($field === 'contacts') {
                if (isset($value['contacts']) && is_array($value['contacts'])) {
                    foreach ($value['contacts'] as $contact) {
                        if (processContactChange($contact, $pdo)) {
                            $contactsProcessed++;
                        }
                    }
                }
            }
        }
    }

    return [
        'messages' => $messagesProcessed,
        'statuses' => $statusesProcessed,
        'contacts' => $contactsProcessed
    ];
}

function processIncomingMessage($msg, $pdo, $profileName = null) {
    $messageId = $msg['id'] ?? '';
    $from = $msg['from'] ?? '';
    $type = $msg['type'] ?? 'unknown';
    $timestamp = isset($msg['timestamp']) ? (int)$msg['timestamp'] : time();

    if (empty($messageId) || empty($from)) {
        logDebug("❌ Mensaje con datos incompletos");
        return false;
    }

    $messageDate = date('Y-m-d H:i:s', $timestamp);
    $now = date('Y-m-d H:i:s');

    $stmt = $pdo->prepare("SELECT id FROM messages WHERE wam_id = ?");
    $stmt->execute([$messageId]);
    if ($stmt->fetch()) {
        logDebug("⚠️ Mensaje duplicado ignorado: $messageId");
        return false;
    }

    $messageData = extractMessageContent($msg, $type);

    $stmt = $pdo->prepare("
        INSERT INTO messages (
            wa_id,
            wam_id,
            type,
            outgoing,
            body,
            status,
            caption,
            media_url,
            media_mime_type,
            timestamp,
            created_at,
            updated_at
        ) VALUES (?, ?, ?, 0, ?, 'received', ?, ?, ?, ?, ?, ?)
    ");

    $stmt->execute([
        normalizePhone($from),
        $messageId,
        $type,
        $messageData['body'],
        $messageData['caption'],
        $messageData['media_url'],
        $messageData['media_mime_type'],
        $messageDate,
        $messageDate,
        $now
    ]);

    createOrUpdateIncomingContact(
        $pdo,
        normalizePhone($from),
        $profileName,
        $messageData['body'],
        $messageDate
    );

    // Reparto por área: toda conversación queda asignada a un asesor (o en cola
    // si todavía no hay asesores disponibles). El asignado recibe notificación.
    try {
        ensureConversationAssignment(
            $pdo,
            normalizePhone($from),
            $profileName,
            $messageData['body'],
            $messageDate,
            true
        );
    } catch (Exception $e) {
        logDebug("⚠️ No se pudo asignar la conversación: " . $e->getMessage());
    }

    logDebug("✅ Mensaje guardado - Tipo: $type, De: $from, ID: $messageId, Fecha: $messageDate");

    // Si el contacto responde a una campaña, registrar la respuesta única
    if ((string)$type !== '') {
        markCampaignReply($pdo, normalizePhone($from));
    }

    // Seguimiento de clics en botones de plantillas (quick_reply)
    if (in_array($type, ['button', 'interactive'], true)) {
        try {
            $hasTable = $pdo->query("SHOW TABLES LIKE 'campaign_recipients'")->rowCount() > 0;
            if ($hasTable) {
                $stmt = $pdo->prepare("UPDATE campaign_recipients SET status='clicked', clicked_at=NOW() WHERE wa_id=? AND status IN ('sent','delivered','read') ORDER BY sent_at DESC LIMIT 1");
                $stmt->execute([normalizePhone($from)]);
                if ($stmt->rowCount() > 0) {
                    $stmt = $pdo->prepare("SELECT campaign_id FROM campaign_recipients WHERE wa_id=? ORDER BY clicked_at DESC LIMIT 1");
                    $stmt->execute([normalizePhone($from)]);
                    $cid = $stmt->fetchColumn();
                    if ($cid) {
                        $pdo->prepare("UPDATE campaigns SET total_clicked = (SELECT COUNT(*) FROM campaign_recipients WHERE campaign_id=? AND status='clicked'), updated_at=NOW() WHERE id=?")->execute([$cid, $cid]);
                    }
                }
            }
        } catch (Exception $e) {
            logDebug("Error registrando clic de campana: " . $e->getMessage());
        }
    }

    processMessageWithBot(normalizePhone($from), $messageData['body'], $pdo, $messageId);

    // El webhook es el motor del robot: marcar el mensaje como atendido para que
    // el polling del navegador (robot-runtime.js) no envíe una segunda respuesta.
    markIncomingMessageAsRobotProcessed($pdo, $messageId);

    return true;
}

// ============================================================
// EXTRACCION DE CONTENIDO DE MENSAJES
// ============================================================

function extractMessageContent($msg, $type) {
    $data = [
        'body' => '',
        'caption' => null,
        'media_url' => null,
        'media_mime_type' => null
    ];

    switch ($type) {
        case 'text':
            $textBody = trim((string)($msg['text']['body'] ?? ''));
            $previewUrl = $msg['text']['preview_url'] ?? false;
            $data['body'] = $textBody !== '' ? $textBody : '[Mensaje de texto vacío]';
            if ($previewUrl) {
                logDebug("🔗 Texto con vista previa de enlace detectado. body=" . $data['body']);
            } else {
                logDebug("💬 Texto recibido. body=" . $data['body']);
            }
            break;

        case 'audio':
            $mediaId = $msg['audio']['id'] ?? null;
            $mimeType = $msg['audio']['mime_type'] ?? 'audio/ogg';
            if ($mediaId) {
                logDebug("🎵 Audio recibido. mediaId={$mediaId}, mimeType={$mimeType}");
                $download = downloadWhatsAppMediaToLocal($mediaId, 'audio', $mimeType);
                if ($download) {
                    $data['media_url'] = $download['public_url'];
                    $data['media_mime_type'] = $download['mime_type'];
                    $data['body'] = '[Mensaje de audio]';
                    if (!empty($download['temporary_url'])) {
                        logDebug("⚠️ Audio no se descargó localmente. Se guardó URL temporal.");
                    } else {
                        logDebug("✅ Audio descargado correctamente. url=" . $download['public_url']);
                    }
                } else {
                    $data['body'] = '[Error al descargar audio]';
                    logDebug("❌ No se pudo descargar audio {$mediaId}");
                }
            } else {
                $data['body'] = '[Audio sin media_id]';
                logDebug("❌ Audio recibido sin mediaId");
            }
            break;

        case 'image':
            $mediaId = $msg['image']['id'] ?? null;
            $mimeType = $msg['image']['mime_type'] ?? 'image/jpeg';
            $caption = isset($msg['image']['caption']) ? trim((string)$msg['image']['caption']) : null;
            if ($mediaId) {
                logDebug("🖼️ Imagen recibida. mediaId={$mediaId}, mimeType={$mimeType}, caption=" . ($caption ?? ''));
                $download = downloadWhatsAppMediaToLocal($mediaId, 'image', $mimeType);
                if ($download) {
                    $data['body'] = '[Imagen]';
                    $data['caption'] = $caption;
                    $data['media_url'] = $download['public_url'];
                    $data['media_mime_type'] = $download['mime_type'];
                    if (!empty($download['temporary_url'])) {
                        logDebug("⚠️ Imagen no se descargó localmente. Se guardó URL temporal.");
                    } else {
                        logDebug("✅ Imagen descargada correctamente. url=" . $download['public_url']);
                    }
                } else {
                    $data['body'] = '[Error al descargar imagen]';
                    $data['caption'] = $caption;
                    logDebug("❌ No se pudo descargar imagen {$mediaId}");
                }
            } else {
                $data['body'] = '[Imagen sin media_id]';
                $data['caption'] = $caption;
                logDebug("❌ Imagen recibida sin mediaId");
            }
            break;

        case 'document':
            $mediaId = $msg['document']['id'] ?? null;
            $mimeType = $msg['document']['mime_type'] ?? 'application/octet-stream';
            $caption = isset($msg['document']['caption']) ? trim((string)$msg['document']['caption']) : null;
            $filename = trim((string)($msg['document']['filename'] ?? 'documento'));
            if ($mediaId) {
                logDebug("📄 Documento recibido. mediaId={$mediaId}, mimeType={$mimeType}, filename={$filename}");
                $download = downloadWhatsAppMediaToLocal($mediaId, 'document', $mimeType, $filename);
                if ($download) {
                    $data['body'] = "[Documento: $filename]";
                    $data['caption'] = $caption;
                    $data['media_url'] = $download['public_url'];
                    $data['media_mime_type'] = $download['mime_type'];
                    if (!empty($download['temporary_url'])) {
                        logDebug("⚠️ Documento no se descargó localmente. Se guardó URL temporal.");
                    } else {
                        logDebug("✅ Documento descargado correctamente. url=" . $download['public_url']);
                    }
                } else {
                    $data['body'] = "[Error al descargar documento: $filename]";
                    $data['caption'] = $caption;
                    logDebug("❌ No se pudo descargar documento {$mediaId}");
                }
            } else {
                $data['body'] = "[Documento sin media_id: $filename]";
                $data['caption'] = $caption;
                logDebug("❌ Documento recibido sin mediaId. filename={$filename}");
            }
            break;

        case 'video':
            $mediaId = $msg['video']['id'] ?? null;
            $mimeType = $msg['video']['mime_type'] ?? 'video/mp4';
            $caption = isset($msg['video']['caption']) ? trim((string)$msg['video']['caption']) : null;
            if ($mediaId) {
                logDebug("🎬 Video recibido. mediaId={$mediaId}, mimeType={$mimeType}, caption=" . ($caption ?? ''));
                $download = downloadWhatsAppMediaToLocal($mediaId, 'video', $mimeType);
                if ($download) {
                    $data['body'] = '[Video]';
                    $data['caption'] = $caption;
                    $data['media_url'] = $download['public_url'];
                    $data['media_mime_type'] = $download['mime_type'];
                    if (!empty($download['temporary_url'])) {
                        logDebug("⚠️ Video no se descargó localmente. Se guardó URL temporal.");
                    } else {
                        logDebug("✅ Video descargado correctamente. url=" . $download['public_url']);
                    }
                } else {
                    $data['body'] = '[Error al descargar video]';
                    $data['caption'] = $caption;
                    logDebug("❌ No se pudo descargar video {$mediaId}");
                }
            } else {
                $data['body'] = '[Video sin media_id]';
                $data['caption'] = $caption;
                logDebug("❌ Video recibido sin mediaId");
            }
            break;

        case 'sticker':
            $mediaId = $msg['sticker']['id'] ?? null;
            $mimeType = $msg['sticker']['mime_type'] ?? 'image/webp';
            if ($mediaId) {
                logDebug("🟩 Sticker recibido. mediaId={$mediaId}, mimeType={$mimeType}");
                $download = downloadWhatsAppMediaToLocal($mediaId, 'sticker', $mimeType);
                if ($download) {
                    $data['body'] = '[Sticker]';
                    $data['media_url'] = $download['public_url'];
                    $data['media_mime_type'] = $download['mime_type'];
                    if (!empty($download['temporary_url'])) {
                        logDebug("⚠️ Sticker no se descargó localmente. Se guardó URL temporal.");
                    } else {
                        logDebug("✅ Sticker descargado correctamente. url=" . $download['public_url']);
                    }
                } else {
                    $data['body'] = '[Error al descargar sticker]';
                    logDebug("❌ No se pudo descargar sticker {$mediaId}");
                }
            } else {
                $data['body'] = '[Sticker sin media_id]';
                logDebug("❌ Sticker recibido sin mediaId");
            }
            break;

        case 'location':
            $latitude = $msg['location']['latitude'] ?? '';
            $longitude = $msg['location']['longitude'] ?? '';
            $name = trim((string)($msg['location']['name'] ?? ''));
            $address = trim((string)($msg['location']['address'] ?? ''));
            $locationParts = [];
            if ($name !== '') {
                $locationParts[] = $name;
            }
            if ($address !== '') {
                $locationParts[] = $address;
            }
            if ($latitude !== '' && $longitude !== '') {
                $locationParts[] = "{$latitude}, {$longitude}";
            }
            $data['body'] = '[Ubicación';
            if (!empty($locationParts)) {
                $data['body'] .= ': ' . implode(' | ', $locationParts);
            }
            $data['body'] .= ']';
            logDebug("📍 Ubicación recibida. lat={$latitude}, lng={$longitude}, name={$name}, address={$address}");
            break;

        case 'contacts':
            $contactsList = $msg['contacts'] ?? [];
            $contactsCount = is_array($contactsList) ? count($contactsList) : 0;
            $contactNames = [];
            if (is_array($contactsList)) {
                foreach ($contactsList as $contactItem) {
                    $formattedName = trim((string)($contactItem['name']['formatted_name'] ?? ''));
                    if ($formattedName !== '') {
                        $contactNames[] = $formattedName;
                    }
                }
            }
            $data['body'] = "[Contacto(s): {$contactsCount}";
            if (!empty($contactNames)) {
                $data['body'] .= ' - ' . implode(', ', $contactNames);
            }
            $data['body'] .= ']';
            logDebug("👥 Contactos recibidos. total={$contactsCount}, names=" . implode(', ', $contactNames));
            break;

        case 'interactive':
            $interactiveType = $msg['interactive']['type'] ?? '';
            $interactiveText = '';
            if ($interactiveType === 'button_reply') {
                $interactiveText = trim((string)($msg['interactive']['button_reply']['title'] ?? ''));
            } elseif ($interactiveType === 'list_reply') {
                $interactiveText = trim((string)($msg['interactive']['list_reply']['title'] ?? ''));
            }
            $data['body'] = $interactiveText !== '' ? "[Interacción: {$interactiveText}]" : '[Interacción]';
            logDebug("🧩 Mensaje interactivo recibido. type={$interactiveType}, text={$interactiveText}");
            break;

        case 'button':
            $buttonText = trim((string)($msg['button']['text'] ?? ''));
            $data['body'] = $buttonText !== '' ? "[Botón: {$buttonText}]" : '[Botón]';
            logDebug("🔘 Botón recibido. text={$buttonText}");
            break;

        case 'order':
            $catalogId = $msg['order']['catalog_id'] ?? '';
            $productItems = $msg['order']['product_items'] ?? [];
            $countProducts = is_array($productItems) ? count($productItems) : 0;
            $data['body'] = "[Pedido: {$countProducts} producto(s)]";
            logDebug("🛒 Pedido recibido. catalog_id={$catalogId}, items={$countProducts}");
            break;

        case 'system':
            $data['body'] = '[Mensaje del sistema]';
            logDebug("⚙️ Mensaje de sistema recibido: " . json_encode($msg['system'] ?? [], JSON_UNESCAPED_UNICODE));
            break;

        default:
            $fallbackBody = trim((string)($msg['text']['body'] ?? ''));
            if ($fallbackBody !== '') {
                $data['body'] = $fallbackBody;
            } else {
                $data['body'] = "[Mensaje de tipo: {$type}]";
            }
            logDebug("❓ Tipo de mensaje no manejado explícitamente: {$type}. Payload=" . json_encode($msg, JSON_UNESCAPED_UNICODE));
            break;
    }

    return $data;
}

// ============================================================
// ESTADOS Y CONTACTOS
// ============================================================

function processMessageStatus($status, $pdo) {
    $messageId = $status['id'] ?? '';
    $statusType = strtolower($status['status'] ?? '');
    $errors = $status['errors'] ?? [];

    if (empty($messageId)) {
        return false;
    }

    $stmt = $pdo->prepare("
        UPDATE messages
        SET status = ?, updated_at = NOW()
        WHERE wam_id = ?
    ");
    $stmt->execute([$statusType, $messageId]);
    $messagesUpdated = $stmt->rowCount();

    // Actualizar campaign_recipients (seguimiento de campanas)
    try {
        $hasTable = $pdo->query("SHOW TABLES LIKE 'campaign_recipients'")->rowCount() > 0;
        if ($hasTable) {
            if ($statusType === 'delivered') {
                $stmt = $pdo->prepare("UPDATE campaign_recipients SET status='delivered', delivered_at=NOW() WHERE wam_id=? AND status IN ('sent')");
                $stmt->execute([$messageId]);
                // actualizar contador de la campana
                $stmt = $pdo->prepare("SELECT campaign_id FROM campaign_recipients WHERE wam_id=? LIMIT 1");
                $stmt->execute([$messageId]);
                $cid = $stmt->fetchColumn();
                if ($cid) {
                    $pdo->prepare("UPDATE campaigns SET total_delivered = (SELECT COUNT(*) FROM campaign_recipients WHERE campaign_id=? AND status IN ('delivered','read','clicked')), updated_at=NOW() WHERE id=?")->execute([$cid, $cid]);
                }
            } elseif ($statusType === 'read') {
                $stmt = $pdo->prepare("UPDATE campaign_recipients SET status='read', read_at=NOW() WHERE wam_id=? AND status IN ('sent','delivered')");
                $stmt->execute([$messageId]);
                $stmt = $pdo->prepare("SELECT campaign_id FROM campaign_recipients WHERE wam_id=? LIMIT 1");
                $stmt->execute([$messageId]);
                $cid = $stmt->fetchColumn();
                if ($cid) {
                    $pdo->prepare("UPDATE campaigns SET total_read = (SELECT COUNT(*) FROM campaign_recipients WHERE campaign_id=? AND status IN ('read','clicked')), updated_at=NOW() WHERE id=?")->execute([$cid, $cid]);
                }
            } elseif ($statusType === 'failed') {
                $errMsg = !empty($errors) ? json_encode($errors) : null;
                $stmt = $pdo->prepare("UPDATE campaign_recipients SET status='failed', error_message=? WHERE wam_id=?");
                $stmt->execute([$errMsg, $messageId]);
                $stmt = $pdo->prepare("SELECT campaign_id FROM campaign_recipients WHERE wam_id=? LIMIT 1");
                $stmt->execute([$messageId]);
                $cid = $stmt->fetchColumn();
                if ($cid) {
                    $pdo->prepare("UPDATE campaigns SET total_failed = (SELECT COUNT(*) FROM campaign_recipients WHERE campaign_id=? AND status='failed'), updated_at=NOW() WHERE id=?")->execute([$cid, $cid]);
                }
            }
        }
    } catch (Exception $e) {
        logDebug("Error actualizando campaign_recipients: " . $e->getMessage());
    }

    if (!empty($errors)) {
        logDebug("❌ Error de estado Meta para $messageId: " . json_encode($errors, JSON_UNESCAPED_UNICODE));
    }

    if ($messagesUpdated > 0) {
        logDebug("📌 Estado actualizado - Mensaje: $messageId, Estado: $statusType");
        return true;
    }

    return false;
}

function processContactChange($contact, $pdo) {
    $waId = normalizePhone($contact['wa_id'] ?? '');
    $profile = $contact['profile'] ?? [];
    $name = isset($profile['name']) ? trim((string)$profile['name']) : null;

    if (empty($waId)) {
        return false;
    }

    try {
        return createOrUpdateIncomingContact($pdo, $waId, $name, null, date('Y-m-d H:i:s'));
    } catch (Exception $e) {
        logDebug("❌ Error procesando contacto: " . $e->getMessage());
        return false;
    }
}

// ============================================================
// DESCARGA DE MEDIA
// ============================================================

function downloadMediaFile($mediaId, $savePath) {
    $metaUrl = "https://graph.facebook.com/v25.0/$mediaId";
    $headers = [
        "Authorization: Bearer " . WHATSAPP_ACCESS_TOKEN
    ];

    logDebug("📥 Iniciando descarga mediaId={$mediaId} destino={$savePath}");

    // 1) Obtener metadata
    $ch = curl_init();
    curl_apply_ssl($ch);
    curl_setopt_array($ch, [
        CURLOPT_URL => $metaUrl,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_CONNECTTIMEOUT => 20,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HEADER => false
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($curlError) {
        logDebug("❌ cURL error consultando metadata de media {$mediaId}: {$curlError}");
        return false;
    }

    if ($httpCode !== 200) {
        logDebug("❌ Meta respondió HTTP {$httpCode} al consultar media {$mediaId}: {$response}");
        return false;
    }

    $info = json_decode($response, true);

    if (!is_array($info)) {
        logDebug("❌ No se pudo decodificar metadata JSON de media {$mediaId}: {$response}");
        return false;
    }

    if (empty($info['url'])) {
        logDebug("❌ Meta no devolvió URL para media {$mediaId}: " . json_encode($info, JSON_UNESCAPED_UNICODE));
        return false;
    }

    $downloadUrl = $info['url'];
    logDebug("🔗 URL temporal de descarga media {$mediaId}: {$downloadUrl}");

    // 2) Validar carpeta destino
    $dir = dirname($savePath);

    if (!ensureDirectoryExists($dir)) {
        logDebug("❌ No se pudo crear/verificar carpeta destino: {$dir}");
        return false;
    }

    if (!is_writable($dir)) {
        logDebug("❌ La carpeta no tiene permisos de escritura: {$dir}");
        return false;
    }

    // 3) Intentar descarga con diferentes headers
    $attempts = [
        [
            "Authorization: Bearer " . WHATSAPP_ACCESS_TOKEN,
            "Accept: */*",
            "User-Agent: Mozilla/5.0"
        ],
        [
            "Authorization: Bearer " . WHATSAPP_ACCESS_TOKEN
        ]
    ];

    foreach ($attempts as $index => $downloadHeaders) {
        $tmpPath = $savePath . '.part';

        if (file_exists($tmpPath)) {
            @unlink($tmpPath);
        }

        $fp = @fopen($tmpPath, 'wb');
        if (!$fp) {
            logDebug("❌ No se pudo abrir archivo temporal para escritura: {$tmpPath}");
            return false;
        }

        $ch = curl_init();
        curl_apply_ssl($ch);
        curl_setopt_array($ch, [
            CURLOPT_URL => $downloadUrl,
            CURLOPT_FILE => $fp,
            CURLOPT_HTTPHEADER => $downloadHeaders,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_CONNECTTIMEOUT => 20,
            CURLOPT_TIMEOUT => 180,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_HEADER => false,
            CURLOPT_RETURNTRANSFER => false,
            CURLOPT_ENCODING => '',
            CURLOPT_USERAGENT => 'Mozilla/5.0'
        ]);

        curl_exec($ch);
        $downloadHttpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $downloadContentType = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
        $downloadError = curl_error($ch);
        curl_close($ch);
        fclose($fp);

        clearstatcache(true, $tmpPath);
        $tmpSize = file_exists($tmpPath) ? @filesize($tmpPath) : 0;

        if ($downloadError) {
            logDebug("❌ Intento #" . ($index + 1) . " cURL error descargando media {$mediaId}: {$downloadError}");
            @unlink($tmpPath);
            continue;
        }

        if ($downloadHttpCode === 200 && $tmpSize > 0) {
            @rename($tmpPath, $savePath);
            @chmod($savePath, 0775);
            clearstatcache(true, $savePath);

            if (file_exists($savePath) && @filesize($savePath) > 0) {
                logDebug("✅ Media descargado correctamente. mediaId={$mediaId}, bytes={$tmpSize}, path={$savePath}, mime={$downloadContentType}, intento=" . ($index + 1));
                return true;
            }
        }

        logDebug("❌ Intento #" . ($index + 1) . " falló descargando media {$mediaId}. HTTP={$downloadHttpCode} ContentType={$downloadContentType} Size={$tmpSize}");
        @unlink($tmpPath);
    }

    return false;
}

function downloadWhatsAppMediaToLocal(string $mediaId, string $type, ?string $mimeType = null, ?string $originalFileName = null): ?array {
    $type = strtolower(trim($type));

    $directoryMap = [
        'audio' => MEDIA_AUDIO_DIR,
        'image' => MEDIA_IMAGE_DIR,
        'document' => MEDIA_DOCUMENT_DIR,
        'video' => MEDIA_VIDEO_DIR,
        'sticker' => MEDIA_STICKER_DIR,
    ];

    $publicMap = [
        'audio' => CHAT_UPLOADS_BASE_URL . '/audios/',
        'image' => CHAT_UPLOADS_BASE_URL . '/images/',
        'document' => CHAT_UPLOADS_BASE_URL . '/documents/',
        'video' => CHAT_UPLOADS_BASE_URL . '/videos/',
        'sticker' => CHAT_UPLOADS_BASE_URL . '/stickers/',
    ];

    if (!isset($directoryMap[$type], $publicMap[$type])) {
        logDebug("❌ Tipo de media no soportado para descarga local: {$type}");
        return null;
    }

    $dir = $directoryMap[$type];

    if (!ensureDirectoryExists($dir)) {
        logDebug("❌ No se pudo preparar carpeta para tipo {$type}: {$dir}");
        return null;
    }

    $extension = getExtensionFromMimeType($mimeType, $type === 'sticker' ? 'webp' : 'bin');

    if ($originalFileName) {
        $baseName = pathinfo($originalFileName, PATHINFO_FILENAME);
        $baseName = sanitizeFileName($baseName);
    } else {
        $baseName = sanitizeFileName($type . '_' . date('Ymd_His'));
    }

    $fileName = $baseName . '_' . uniqid() . '.' . $extension;
    $savePath = $dir . '/' . $fileName;

    logDebug("📦 Preparando descarga local type={$type}, mediaId={$mediaId}, mimeType={$mimeType}, fileName={$fileName}, dir={$dir}");

    // Intentar descarga local
    if (downloadMediaFile($mediaId, $savePath)) {
        if (file_exists($savePath)) {
            $publicUrl = $publicMap[$type] . $fileName;
            logDebug("✅ Archivo listo para frontend: {$publicUrl}");
            return [
                'local_path' => $savePath,
                'public_url' => $publicUrl,
                'mime_type' => $mimeType,
                'file_name' => $fileName,
                'temporary_url' => null
            ];
        }
        logDebug("❌ El archivo descargado no existe físicamente: {$savePath}");
    }

    // Fallback: guardar URL temporal de Meta
    $metaUrl = "https://graph.facebook.com/v25.0/$mediaId";
    $headers = [
        "Authorization: Bearer " . WHATSAPP_ACCESS_TOKEN
    ];

    $ch = curl_init();
    curl_apply_ssl($ch);
    curl_setopt_array($ch, [
        CURLOPT_URL => $metaUrl,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_CONNECTTIMEOUT => 20,
        CURLOPT_TIMEOUT => 30
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);
/*
    if (!$curlError && $httpCode === 200) {
        $info = json_decode($response, true);
        if (is_array($info) && !empty($info['url'])) {
            logDebug("⚠️ No se pudo guardar localmente el media {$mediaId}, pero se conserva URL temporal.");
            return [
                'local_path' => null,
                'public_url' => $info['url'],
                'mime_type' => $mimeType,
                'file_name' => $fileName,
                'temporary_url' => $info['url']
            ];
        }
    }
*/


if (!$curlError && $httpCode === 200) {
    $info = json_decode($response, true);
    if (is_array($info) && !empty($info['url'])) {
        $proxyUrl = MEDIA_PROXY_BASE_URL . '?media_id=' . urlencode($mediaId);

        logDebug("⚠️ No se pudo guardar localmente el media {$mediaId}, se usará proxy backend: {$proxyUrl}");

        return [
            'local_path' => null,
            'public_url' => $proxyUrl,
            'mime_type' => $mimeType,
            'file_name' => $fileName,
            'temporary_url' => $info['url']
        ];
    }
}


    logDebug("❌ Falló completamente la descarga del media {$mediaId} para tipo {$type}.");
    return null;
}

// ============================================================
// RESPUESTAS DE CAMPAÑAS
// ============================================================

/**
 * Marca que el contacto respondió a la última campaña que le llegó.
 * Meta cuenta "respuestas únicas" por contacto, no por mensaje.
 */
function markCampaignReply($pdo, $waId) {
    if (!$pdo || $waId === '') {
        return;
    }

    try {
        $hasTable = $pdo->query("SHOW TABLES LIKE 'campaign_recipients'")->rowCount() > 0;
        if (!$hasTable) {
            return;
        }

        $colsRec = getTableColumns($pdo, 'campaign_recipients');
        if (!in_array('replied_at', $colsRec, true)) {
            $pdo->exec("ALTER TABLE campaign_recipients ADD COLUMN replied_at DATETIME NULL DEFAULT NULL");
        }

        $colsCamp = getTableColumns($pdo, 'campaigns');
        if (!in_array('total_replied', $colsCamp, true)) {
            $pdo->exec("ALTER TABLE campaigns ADD COLUMN total_replied INT UNSIGNED NOT NULL DEFAULT 0");
        }

        $stmt = $pdo->prepare("
            SELECT id, campaign_id
            FROM campaign_recipients
            WHERE wa_id = ?
              AND replied_at IS NULL
              AND status IN ('sent','delivered','read','clicked')
              AND sent_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
            ORDER BY sent_at DESC
            LIMIT 1
        ");
        $stmt->execute([$waId]);
        $recipient = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$recipient) {
            return;
        }

        $pdo->prepare("UPDATE campaign_recipients SET replied_at = NOW() WHERE id = ?")
            ->execute([$recipient['id']]);

        $pdo->prepare("
            UPDATE campaigns
            SET total_replied = (
                SELECT COUNT(*) FROM campaign_recipients
                WHERE campaign_id = ? AND replied_at IS NOT NULL
            ), updated_at = NOW()
            WHERE id = ?
        ")->execute([$recipient['campaign_id'], $recipient['campaign_id']]);

        logDebug("💬 Respuesta de campaña registrada - Campaña #{$recipient['campaign_id']}, Contacto: {$waId}");
    } catch (Exception $e) {
        logDebug("⚠️ No se pudo registrar la respuesta de campaña: " . $e->getMessage());
    }
}

// ============================================================
// BOT / FLUJOS
// ============================================================

function robotNormalizeText($text) {
    $text = trim((string)$text);
    if ($text === '') {
        return '';
    }
    $text = function_exists('mb_strtolower') ? mb_strtolower($text, 'UTF-8') : strtolower($text);
    return strtr($text, [
        'á' => 'a', 'à' => 'a', 'ä' => 'a', 'â' => 'a', 'ã' => 'a',
        'é' => 'e', 'è' => 'e', 'ë' => 'e', 'ê' => 'e',
        'í' => 'i', 'ì' => 'i', 'ï' => 'i', 'î' => 'i',
        'ó' => 'o', 'ò' => 'o', 'ö' => 'o', 'ô' => 'o', 'õ' => 'o',
        'ú' => 'u', 'ù' => 'u', 'ü' => 'u', 'û' => 'u',
        'ñ' => 'n', 'ç' => 'c',
    ]);
}

/**
 * Busca el flujo activo cuyo disparador aparezca en el mensaje.
 * Cada flujo puede tener varios disparadores separados por coma:
 *   "mama, mamá, malaga, málaga, serenata"
 * La comparación ignora mayúsculas y tildes. Gana el disparador más largo.
 */
function findRobotFlowByTrigger($message, $pdo) {
    $normalized = robotNormalizeText($message);
    if ($normalized === '') {
        return null;
    }

    $stmt = $pdo->prepare("SELECT * FROM robot_flows WHERE active = 1 ORDER BY id ASC");
    $stmt->execute();
    $flows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $bestFlow = null;
    $bestLength = 0;
    $fallbackFlow = null;
    $fallbackLength = 0;

    foreach ($flows as $flow) {
        $triggers = preg_split('/[,;|]+/u', (string)($flow['trigger_word'] ?? ''));
        foreach ($triggers as $trigger) {
            $word = robotNormalizeText($trigger);
            if ($word === '') {
                continue;
            }
            $length = function_exists('mb_strlen') ? mb_strlen($word) : strlen($word);

            // Coincidencia por palabra completa
            $pattern = '/(?<![\p{L}\p{N}])' . preg_quote($word, '/') . '(?![\p{L}\p{N}])/u';
            if (@preg_match($pattern, $normalized)) {
                if ($length > $bestLength) {
                    $bestFlow = $flow;
                    $bestLength = $length;
                }
                continue;
            }

            // Respaldo: coincidencia parcial para disparadores de 4+ letras
            if ($length >= 4 && strpos($normalized, $word) !== false && $length > $fallbackLength) {
                $fallbackFlow = $flow;
                $fallbackLength = $length;
            }
        }
    }

    if ($bestFlow) {
        logDebug("🎯 Flujo '{$bestFlow['name']}' por disparador exacto ('{$bestFlow['trigger_word']}') en: '$message'");
        return $bestFlow;
    }
    if ($fallbackFlow) {
        logDebug("🎯 Flujo '{$fallbackFlow['name']}' por disparador parcial ('{$fallbackFlow['trigger_word']}') en: '$message'");
        return $fallbackFlow;
    }
    return null;
}

/**
 * Pasos del flujo: primero la tabla robot_flow_steps (ordenada por sort_order)
 * y, si está vacía, el JSON guardado en robot_flows.steps.
 */
function getRobotFlowSteps($flow, $pdo) {
    if (!is_array($flow) || empty($flow['id'])) {
        return [];
    }

    try {
        $stmt = $pdo->prepare("
            SELECT * FROM robot_flow_steps
            WHERE flow_id = ?
            ORDER BY sort_order ASC, id ASC
        ");
        $stmt->execute([$flow['id']]);
        $steps = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (!empty($steps)) {
            return $steps;
        }
    } catch (Exception $e) {
        logDebug("⚠️ No se pudo leer robot_flow_steps: " . $e->getMessage());
    }

    $cached = $flow['steps'] ?? null;
    if (is_string($cached) && trim($cached) !== '') {
        $decoded = json_decode($cached, true);
        if (is_array($decoded) && !empty($decoded)) {
            usort($decoded, function ($a, $b) {
                return ((int)($a['sort_order'] ?? 0)) <=> ((int)($b['sort_order'] ?? 0));
            });
            return $decoded;
        }
    }

    return [];
}

function markIncomingMessageAsRobotProcessed($pdo, $wamId) {
    if (!$pdo || $wamId === '') {
        return;
    }
    try {
        $stmt = $pdo->prepare("
            SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'messages'
              AND COLUMN_NAME = 'robot_processed'
        ");
        $stmt->execute();
        if ((int)$stmt->fetchColumn() === 0) {
            $pdo->exec("ALTER TABLE messages ADD COLUMN robot_processed TINYINT(1) NOT NULL DEFAULT 0");
        }

        $update = "UPDATE messages SET robot_processed = 1";
        if (hasColumn(getTableColumns($pdo, 'messages'), 'robot_processed_at')) {
            $update .= ", robot_processed_at = NOW()";
        }
        $update .= " WHERE wam_id = ?";
        $pdo->prepare($update)->execute([$wamId]);
    } catch (Exception $e) {
        logDebug("⚠️ No se pudo marcar el mensaje como atendido por el robot: " . $e->getMessage());
    }
}

/**
 * Lee un valor de robot_config (con valor por defecto).
 */
function getRobotConfigValue($pdo, $key, $default = null) {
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

/**
 * Una "sesión" de conversación es nueva si el contacto no escribía desde hace
 * X horas (configurable en robot_config.greeting_idle_hours, 6 por defecto).
 * Evita saludar en cada mensaje seguido.
 */
function isNewRobotSession($pdo, $phone, $wamId = null, $idleHours = 6) {
    try {
        $idleHours = max(1, (int)$idleHours);

        $current = null;
        if ($wamId !== null && $wamId !== '') {
            $stmt = $pdo->prepare("SELECT timestamp FROM messages WHERE wam_id = ? LIMIT 1");
            $stmt->execute([$wamId]);
            $current = $stmt->fetchColumn();
        }
        if (!$current) {
            $current = date('Y-m-d H:i:s');
        }

        $sql = "SELECT MAX(timestamp) FROM messages WHERE wa_id = ? AND outgoing = 0";
        $params = [$phone];
        if ($wamId !== null && $wamId !== '') {
            $sql .= " AND (wam_id IS NULL OR wam_id <> ?)";
            $params[] = $wamId;
        }
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $previous = $stmt->fetchColumn();

        if (!$previous) {
            return true;
        }

        $deltaMinutes = (strtotime($current) - strtotime($previous)) / 60;
        return $deltaMinutes >= ($idleHours * 60);
    } catch (Exception $e) {
        logDebug("[ROBOT] No se pudo evaluar la sesión: " . $e->getMessage());
        return false;
    }
}

/**
 * Flujo de saludo: robot_config.greeting_flow_id o, si no está definido,
 * el primer flujo activo cuyo disparador sea un saludo típico.
 */
function getRobotGreetingFlow($pdo) {
    try {
        $id = (int)getRobotConfigValue($pdo, 'greeting_flow_id', 0);
        if ($id > 0) {
            $stmt = $pdo->prepare("SELECT * FROM robot_flows WHERE id = ? AND active = 1 LIMIT 1");
            $stmt->execute([$id]);
            $flow = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($flow) {
                return $flow;
            }
        }

        $greetings = ['hola', 'buenas', 'buenos dias', 'buenas tardes', 'buenas noches', 'bienvenido', 'bienvenida', 'inicio'];
        $stmt = $pdo->query("SELECT * FROM robot_flows WHERE active = 1 ORDER BY id ASC");
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $flow) {
            foreach (preg_split('/[,;|]+/u', (string)($flow['trigger_word'] ?? '')) as $trigger) {
                if (in_array(robotNormalizeText($trigger), $greetings, true)) {
                    return $flow;
                }
            }
        }
    } catch (Exception $e) {
        logDebug("[ROBOT] No se pudo obtener el flujo de saludo: " . $e->getMessage());
    }
    return null;
}

/**
 * Busca la mejor respuesta en robot_training para el mensaje recibido.
 * Puntúa por palabras clave (coincidencia exacta/promedio) y por palabras
 * compartidas con la pregunta entrenada. Todo local y en memoria: rápido.
 */
function findRobotTrainingAnswer($pdo, $message) {
    $normalized = robotNormalizeText($message);
    if ($normalized === '') {
        return null;
    }

    try {
        $rows = $pdo->query("SELECT * FROM robot_training WHERE active = 1 ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        logDebug("[ROBOT] No se pudo leer robot_training: " . $e->getMessage());
        return null;
    }
    if (empty($rows)) {
        return null;
    }

    $stop = ['para', 'por', 'con', 'como', 'que', 'los', 'las', 'del', 'una', 'uno', 'unos',
             'unas', 'mas', 'pero', 'sus', 'este', 'esta', 'estos', 'estas', 'sobre', 'desde',
             'hay', 'ser', 'son', 'esta', 'quiero', 'necesito', 'tienen', 'tiene', 'puedo',
             'hola', 'buenas', 'dias', 'tardes', 'noches', 'favor', 'gracias'];

    $messageWords = preg_split('/[^a-z0-9]+/u', $normalized, -1, PREG_SPLIT_NO_EMPTY);
    $messageTokens = array_values(array_unique(array_filter($messageWords, function ($w) use ($stop) {
        return strlen($w) >= 3 && !in_array($w, $stop, true);
    })));

    $best = null;
    $bestScore = 0;

    foreach ($rows as $row) {
        $score = 0;

        // Palabras clave configuradas para la respuesta
        foreach (preg_split('/[,;|]+/u', (string)($row['keywords'] ?? '')) as $keyword) {
            $k = robotNormalizeText($keyword);
            if ($k === '' || strlen($k) < 3) {
                continue;
            }
            $pattern = '/(?<![\p{L}\p{N}])' . preg_quote($k, '/') . '(?![\p{L}\p{N}])/u';
            if (@preg_match($pattern, $normalized)) {
                $score += 4;
            } elseif (strlen($k) >= 4 && strpos($normalized, $k) !== false) {
                $score += 2;
            }
        }

        // Palabras compartidas con la pregunta entrenada
        $questionWords = preg_split('/[^a-z0-9]+/u', robotNormalizeText((string)($row['question'] ?? '')), -1, PREG_SPLIT_NO_EMPTY);
        $questionTokens = array_unique(array_filter($questionWords, function ($w) use ($stop) {
            return strlen($w) >= 3 && !in_array($w, $stop, true);
        }));
        $overlap = 0;
        foreach ($questionTokens as $token) {
            if (in_array($token, $messageTokens, true)) {
                $overlap++;
            }
        }
        $score += min($overlap, 4);

        if ($score > $bestScore) {
            $bestScore = $score;
            $best = $row;
        }
    }

    // Umbral: una palabra clave exacta o al menos 3 palabras en común.
    // Para mensajes cortos (1-2 tokens) se acepta score >= 2 si hubo coincidencia
    // de palabra clave, para no perder respuestas simples (ej. "web").
    $minScore = (int)getRobotConfigValue($pdo, 'training_min_score', 3);
    if ($minScore < 1) {
        $minScore = 3;
    }
    if (count($messageTokens) <= 2 && $minScore > 2) {
        $minScore = 2;
    }
    if (!$best || $bestScore < $minScore) {
        return null;
    }

    logDebug("[ROBOT] Entrenamiento #{$best['id']} elegido (score {$bestScore}) para: '$message'");
    return $best;
}

/**
 * Guarda una entrada en robot_history sin duplicar filas idénticas:
 * si ya existe la misma combinación (teléfono, entrada, respuesta, tipo),
 * actualiza la fecha de la existente en lugar de insertar otra.
 */
function saveRobotHistoryEntry($pdo, $phone, $incoming, $response, $stepType) {
    try {
        $stmt = $pdo->prepare("
            SELECT id FROM robot_history
            WHERE phone = ? AND incoming_message = ? AND bot_response = ? AND step_type = ?
            ORDER BY id DESC LIMIT 1
        ");
        $stmt->execute([$phone, $incoming, $response, $stepType]);
        $existingId = $stmt->fetchColumn();
        if ($existingId) {
            $pdo->prepare("UPDATE robot_history SET created_at = NOW() WHERE id = ?")->execute([$existingId]);
            return;
        }
        $pdo->prepare("
            INSERT INTO robot_history (phone, incoming_message, bot_response, step_type)
            VALUES (?, ?, ?, ?)
        ")->execute([$phone, $incoming, $response, $stepType]);
    } catch (Exception $e) {
        logDebug("[ROBOT] No se pudo guardar en robot_history: " . $e->getMessage());
    }
}

/**
 * Envía la respuesta entrenada (texto o media con pie de foto).
 */
function sendRobotTrainingAnswer($pdo, $phone, $row) {
    try {
        $answer = trim((string)($row['answer'] ?? ''));
        $mediaUrl = trim((string)($row['media_url'] ?? ''));
        $mediaType = strtolower(trim((string)($row['media_type'] ?? '')));

        if ($answer === '' && $mediaUrl === '') {
            return false;
        }

        if ($mediaUrl !== '') {
            if (!in_array($mediaType, ['image', 'video', 'document', 'audio'], true)) {
                $mediaType = 'image';
            }
            $result = sendWhatsAppMediaMessage($phone, $mediaType, $mediaUrl, $answer);
            $bodyToSave = $answer !== '' ? $answer : '[' . $mediaType . ']';
            $typeToSave = $mediaType;
        } else {
            $result = sendWhatsAppMessage($phone, $answer);
            $bodyToSave = $answer;
            $typeToSave = 'text';
        }

        if (empty($result['success'])) {
            logDebug("[ROBOT] No se pudo enviar la respuesta entrenada a {$phone}: " . ($result['error'] ?? 'error desconocido'));
            return false;
        }

        saveOutgoingMessage($phone, $bodyToSave, $result['message_id'], $pdo, $typeToSave);

        saveRobotHistoryEntry($pdo, $phone, '[entrenamiento]', $bodyToSave, 'training');

        return true;
    } catch (Exception $e) {
        logDebug("[ROBOT] Error enviando respuesta entrenada: " . $e->getMessage());
        return false;
    }
}

/**
 * Crea (si no existe) la tabla de preguntas que el robot no pudo responder.
 * Se ejecuta una sola vez por petición.
 */
function ensureRobotPendingQuestionsTable($pdo) {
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
        logDebug("[ROBOT] No se pudo crear robot_pending_questions: " . $e->getMessage());
        return false;
    }
}

/**
 * Respuesta de respaldo cuando el robot no encuentra información.
 * Configurable en robot_config:
 *   fallback_enabled = 1 (por defecto) para activar/desactivar el respaldo
 *   fallback_message = texto a enviar
 */
function getRobotFallbackMessage($pdo) {
    $enabled = (string)getRobotConfigValue($pdo, 'fallback_enabled', '1');
    if ($enabled !== '1') {
        return '';
    }
    $message = trim((string)getRobotConfigValue($pdo, 'fallback_message', ''));
    if ($message === '') {
        $message = "En el momento no contamos con información sobre ese tema. Un asesor se pondrá en contacto contigo muy pronto para ayudarte.";
    }
    return $message;
}

/**
 * Detecta mensajes de cortesía ("hola", "gracias", "ok"...) que no son
 * preguntas reales y por tanto no deben guardarse como pendientes.
 */
function isRobotSmallTalk($message) {
    $normalized = robotNormalizeText($message);
    if ($normalized === '') {
        return true;
    }
    $words = preg_split('/[^a-z0-9]+/u', $normalized, -1, PREG_SPLIT_NO_EMPTY);
    if (empty($words)) {
        return true;
    }
    $small = ['hola', 'holi', 'buenas', 'buenos', 'dias', 'tardes', 'noches', 'bienvenido',
              'bienvenida', 'gracias', 'muchas', 'ok', 'okay', 'listo', 'perfecto', 'dale',
              'si', 'no', 'claro', 'hey', 'saludos', 'que', 'tal', 'como', 'esta', 'estas',
              'todo', 'bien', 'igualmente'];
    foreach ($words as $word) {
        if (!in_array($word, $small, true)) {
            return false;
        }
    }
    return true;
}

/**
 * Guarda la pregunta que el robot no pudo responder.
 * Si el mismo contacto repite la misma pregunta en 24 h, solo suma intentos.
 * Devuelve el ID de la fila (o null si no se pudo guardar).
 */
function saveRobotPendingQuestion($pdo, $phone, $question) {
    $question = trim((string)$question);
    if ($question === '' || isRobotSmallTalk($question)) {
        return null;
    }
    if (function_exists('mb_substr')) {
        $question = mb_substr($question, 0, 1000, 'UTF-8');
    } else {
        $question = substr($question, 0, 1000);
    }

    if (!ensureRobotPendingQuestionsTable($pdo)) {
        return null;
    }

    try {
        $stmt = $pdo->prepare("
            SELECT id, attempts FROM robot_pending_questions
            WHERE phone = ? AND status = 'pending'
              AND LOWER(TRIM(question)) = LOWER(TRIM(?))
            ORDER BY id DESC LIMIT 1
        ");
        $stmt->execute([$phone, $question]);
        $existing = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($existing) {
            $pdo->prepare("UPDATE robot_pending_questions SET attempts = attempts + 1, updated_at = NOW() WHERE id = ?")
                ->execute([$existing['id']]);
            logDebug("[ROBOT] Pregunta pendiente #{$existing['id']} repetida (intento " . ((int)$existing['attempts'] + 1) . ")");
            return (int)$existing['id'];
        }

        $name = null;
        try {
            $stmt = $pdo->prepare("SELECT name FROM contacts WHERE phone = ? LIMIT 1");
            $stmt->execute([$phone]);
            $name = $stmt->fetchColumn() ?: null;
        } catch (Exception $e) {
            $name = null;
        }

        $stmt = $pdo->prepare("
            INSERT INTO robot_pending_questions (phone, contact_name, question, status, attempts)
            VALUES (?, ?, ?, 'pending', 1)
        ");
        $stmt->execute([$phone, $name, $question]);

        $id = (int)$pdo->lastInsertId();
        logDebug("[ROBOT] Pregunta pendiente #{$id} guardada: '$question'");
        return $id;
    } catch (Exception $e) {
        logDebug("[ROBOT] No se pudo guardar la pregunta pendiente: " . $e->getMessage());
        return null;
    }
}

/**
 * Envía la respuesta de respaldo y la registra en messages + robot_history.
 */
function sendRobotFallback($pdo, $phone, $question, $pendingId = null) {
    $message = getRobotFallbackMessage($pdo);
    if ($message === '') {
        return false;
    }

    $result = sendWhatsAppMessage($phone, $message);
    if (empty($result['success'])) {
        logDebug("[ROBOT] No se pudo enviar el respaldo a {$phone}: " . ($result['error'] ?? 'error desconocido'));
        return false;
    }

    saveOutgoingMessage($phone, $message, $result['message_id'], $pdo, 'text');

    saveRobotHistoryEntry($pdo, $phone, $question, $message, 'fallback');

    logDebug("[ROBOT] Respaldo enviado a {$phone}" . ($pendingId ? " (pendiente #{$pendingId})" : ''));
    return true;
}

/**
 * Detecta el área/rol por palabras clave configuradas en roles_areas.
 * Puntúa igual que los flujos: palabra exacta +4, parcial +2.
 */
function findRobotAreaByKeywords($pdo, $message) {
    $normalized = robotNormalizeText($message);
    if ($normalized === '') {
        return null;
    }
    ensureAdvisorSchema($pdo);

    try {
        $rows = $pdo->query("SELECT * FROM roles_areas WHERE active = 1 ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        logDebug("[ROBOT] No se pudieron leer las áreas: " . $e->getMessage());
        return null;
    }
    if (empty($rows)) {
        return null;
    }

    $best = null;
    $bestScore = 0;
    foreach ($rows as $row) {
        $score = 0;
        foreach (preg_split('/[,;|]+/u', (string)($row['keywords'] ?? '')) as $keyword) {
            $keyword = trim($keyword);
            $k = robotNormalizeText($keyword);
            if ($k === '' || strlen($k) < 3) {
                continue;
            }
            $pattern = '/(?<![\p{L}\p{N}])' . preg_quote($k, '/') . '(?![\p{L}\p{N}])/u';
            if (@preg_match($pattern, $normalized)) {
                $score += 4;
            } elseif (strlen($k) >= 4 && strpos($normalized, $k) !== false) {
                $score += 2;
            }
        }
        if ($score > $bestScore) {
            $bestScore = $score;
            $best = $row;
        }
    }

    if (!$best || $bestScore < 2) {
        return null;
    }

    logDebug("[ROBOT] Área #{$best['id']} '{$best['name']}' detectada (score {$bestScore})");
    return $best;
}

/**
 * Primer asesor activo del área (users.role_id = área).
 */
function getRobotAreaAdvisor($pdo, $areaId) {
    if (!$areaId) {
        return null;
    }
    ensureAdvisorSchema($pdo);
    try {
        $stmt = $pdo->prepare("SELECT id, name, username FROM users WHERE role_id = ? AND active = 1 ORDER BY id ASC LIMIT 1");
        $stmt->execute([(int)$areaId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    } catch (Exception $e) {
        logDebug("[ROBOT] No se pudo buscar asesor del área: " . $e->getMessage());
        return null;
    }
}

/**
 * Resumen privado para el asesor: contacto, área, pregunta y últimos mensajes.
 */
function buildConversationHandoffSummary($pdo, $phone, $message, $area = null, $advisor = null) {
    $name = '';
    try {
        $stmt = $pdo->prepare("SELECT name FROM contacts WHERE phone = ? LIMIT 1");
        $stmt->execute([$phone]);
        $name = trim((string)$stmt->fetchColumn());
    } catch (Exception $e) {
        $name = '';
    }

    $lines = [];
    $lines[] = 'Contacto: ' . ($name !== '' ? $name . ' (' . $phone . ')' : $phone);
    $lines[] = 'Área detectada: ' . ($area['name'] ?? 'Sin área específica');
    if ($advisor && !empty($advisor['name'])) {
        $lines[] = 'Asesor asignado: ' . $advisor['name'] . (!empty($advisor['username']) ? ' (@' . $advisor['username'] . ')' : '');
    }
    $lines[] = 'Motivo: pregunta sin respuesta en el entrenamiento';
    $lines[] = 'Pregunta: ' . trim((string)$message);
    $lines[] = '';
    $lines[] = 'Últimos mensajes:';

    try {
        $stmt = $pdo->prepare("
            SELECT outgoing, body, caption, type, timestamp
            FROM messages
            WHERE wa_id = ?
            ORDER BY id DESC
            LIMIT 10
        ");
        $stmt->execute([$phone]);
        $history = array_reverse($stmt->fetchAll(PDO::FETCH_ASSOC));
        foreach ($history as $row) {
            $text = trim((string)($row['body'] ?? ''));
            $caption = trim((string)($row['caption'] ?? ''));
            if ($text === '' && $caption !== '') {
                $text = $caption;
            }
            if ($text === '') {
                $text = '[' . ($row['type'] ?? 'mensaje') . ']';
            }
            $text = preg_replace('/\s+/u', ' ', $text);
            if (function_exists('mb_substr')) {
                $text = mb_substr($text, 0, 200, 'UTF-8');
            } else {
                $text = substr($text, 0, 200);
            }
            $who = ((int)($row['outgoing'] ?? 0) === 1) ? 'Robot/Asesor' : 'Cliente';
            $when = !empty($row['timestamp']) ? date('d/m H:i', strtotime($row['timestamp'])) : '';
            $lines[] = '- ' . $when . ' ' . $who . ': ' . $text;
        }
    } catch (Exception $e) {
        $lines[] = '(No se pudo leer el historial de mensajes)';
    }

    return implode("\n", $lines);
}

/**
 * Entrega la conversación al asesor del área. Si ya hay una entrega abierta
 * para el teléfono, la actualiza en lugar de duplicarla.
 */
function createConversationHandoff($pdo, $phone, $message, $pendingId = null) {
    ensureAdvisorSchema($pdo);

    try {
        $area = findRobotAreaByKeywords($pdo, $message);

        $assignment = assignmentGetByPhone($pdo, $phone);
        if (!$area && $assignment && !empty($assignment['area_id'])) {
            $area = [
                'id' => (int)$assignment['area_id'],
                'name' => $assignment['area_name'] ?? '',
            ];
        }

        $advisor = null;
        if ($assignment && !empty($assignment['assigned_user_id'])) {
            $advisor = [
                'id' => (int)$assignment['assigned_user_id'],
                'name' => $assignment['advisor_name'] ?? 'Asesor',
            ];
        } else {
            if ($area) {
                $advisor = getRobotAreaAdvisor($pdo, (int)$area['id']);
            }
            if (!$advisor) {
                try {
                    $picked = assignmentPickNextUser($pdo, $area ? (int)$area['id'] : null);
                    if ($picked) {
                        $advisor = ['id' => (int)$picked['id'], 'name' => $picked['name'] ?? 'Asesor'];
                        if (!$area && !empty($picked['role_id'])) {
                            $area = ['id' => (int)$picked['role_id'], 'name' => $picked['role_name'] ?? 'Área'];
                        } elseif ($area && empty($area['name']) && !empty($picked['role_name'])) {
                            $area['name'] = $picked['role_name'];
                        }
                    }
                } catch (Exception $e) {
                    logDebug('[ROBOT] No se pudo pickNextUser en handoff: ' . $e->getMessage());
                }
            }
            if ($advisor) {
                try {
                    assignmentSyncFromHandoff($pdo, $phone, 'assigned', (int)$advisor['id'], $area ? (int)$area['id'] : null);
                    ensureConversationAssignment($pdo, $phone, null, $message, null, false, $area ? (int)$area['id'] : null, (int)$advisor['id']);
                } catch (Exception $e) {
                    logDebug('[ROBOT] Error sincronizando handoff: ' . $e->getMessage());
                }
            }
        }

        $summary = buildConversationHandoffSummary($pdo, $phone, $message, $area, $advisor);

        $name = null;
        try {
            $stmt = $pdo->prepare("SELECT name FROM contacts WHERE phone = ? LIMIT 1");
            $stmt->execute([$phone]);
            $name = $stmt->fetchColumn() ?: null;
        } catch (Exception $e) {
            $name = null;
        }

        $stmt = $pdo->prepare("
            SELECT id FROM conversation_handoffs
            WHERE phone = ? AND status IN ('pending','assigned')
            ORDER BY id DESC LIMIT 1
        ");
        $stmt->execute([$phone]);
        $existingId = $stmt->fetchColumn();

        if ($existingId) {
            $upd = $pdo->prepare("
                UPDATE conversation_handoffs
                SET area_id = COALESCE(?, area_id),
                    assigned_user_id = COALESCE(?, assigned_user_id),
                    status = CASE WHEN ? IS NOT NULL AND status <> 'closed' THEN 'assigned' ELSE status END,
                    contact_name = COALESCE(?, contact_name),
                    last_question = ?,
                    summary = ?,
                    pending_question_id = COALESCE(?, pending_question_id),
                    assigned_at = CASE WHEN assigned_at IS NULL AND ? IS NOT NULL THEN NOW() ELSE assigned_at END,
                    updated_at = NOW()
                WHERE id = ?
            ");
            $advisorId = $advisor ? (int)$advisor['id'] : null;
            $areaId = $area ? (int)$area['id'] : null;
            $upd->execute([$areaId, $advisorId, $advisorId, $name, trim((string)$message), $summary, $pendingId, $advisorId, $existingId]);
            logDebug("[ROBOT] Entrega #{$existingId} actualizada para {$phone}");
            return (int)$existingId;
        }

        $advisorId = $advisor ? (int)$advisor['id'] : null;
        $areaId = $area ? (int)$area['id'] : null;
        $status = $advisorId ? 'assigned' : 'pending';

        $ins = $pdo->prepare("
            INSERT INTO conversation_handoffs
                (phone, contact_name, area_id, assigned_user_id, status, reason, last_question, summary, pending_question_id, assigned_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $ins->execute([
            $phone,
            $name,
            $areaId,
            $advisorId,
            $status,
            'Pregunta sin respuesta',
            trim((string)$message),
            $summary,
            $pendingId,
            $advisorId ? date('Y-m-d H:i:s') : null
        ]);

        $id = (int)$pdo->lastInsertId();
        logDebug("[ROBOT] Entrega #{$id} creada para {$phone}" . ($area ? " (área {$area['name']})" : ' (sin área)') . ($advisor ? " → {$advisor['name']}" : ' (pendiente de asesor)'));
        return $id;
    } catch (Exception $e) {
        logDebug("[ROBOT] No se pudo crear/actualizar la entrega: " . $e->getMessage());
        return null;
    }
}

/**
 * Punto de entrada del robot para un mensaje entrante.
 *   1) Saluda si la conversación es nueva.
 *   2) Ejecuta el flujo cuyo disparador aparece en el mensaje.
 *   3) Busca la respuesta en el entrenamiento (robot_training).
 */
function processMessageWithBot($phone, $message, $pdo, $wamId = null) {
    try {
        $enabled = (string)getRobotConfigValue($pdo, 'enabled', '0');
        if ($enabled !== '1') {
            logDebug("[ROBOT] Deshabilitado (robot_config.enabled distinto de 1)");
            logRobotRoute($pdo, $phone, $message, 'disabled', 'robot disabled');
            return;
        }

        $flow = findRobotFlowByTrigger($message, $pdo);
        $greetingFlow = getRobotGreetingFlow($pdo);
        $isGreetingFlow = ($flow && $greetingFlow && (int)$flow['id'] === (int)$greetingFlow['id']);

        // 1) El robot siempre saluda al iniciar conversación
        $idleHours = (int)getRobotConfigValue($pdo, 'greeting_idle_hours', 6);
        if (isNewRobotSession($pdo, $phone, $wamId, $idleHours)) {
            if ($greetingFlow && !$isGreetingFlow) {
                logDebug("[ROBOT] Saludo inicial (flujo #{$greetingFlow['id']} '{$greetingFlow['name']}') para {$phone}");
                executeFlow($greetingFlow, $phone, $pdo);
            }
        }

        // 2) Flujo por disparador (programado: rutas + pasos)
        $flowSent = 0;
        if ($flow) {
            logDebug("[ROBOT] Flujo #{$flow['id']} '{$flow['name']}' por disparador para {$phone}");
            $flowSent = executeFlow($flow, $phone, $pdo);
            if (!$isGreetingFlow && $flowSent > 0) {
                logRobotRoute($pdo, $phone, $message, 'flow', '#' . $flow['id'] . ' ' . $flow['name'] . ' (' . $flowSent . ' pasos)');
                return;
            }
        }

        // 3) Entrenamiento (respuesta más parecida)
        $training = findRobotTrainingAnswer($pdo, $message);
        if ($training) {
            logDebug("[ROBOT] Respondiendo desde entrenamiento #{$training['id']} para {$phone}");
            sendRobotTrainingAnswer($pdo, $phone, $training);
            logRobotRoute($pdo, $phone, $message, 'training', '#' . $training['id'] . ' ' . ($training['question'] ?? ''));
            return;
        }

        // 4) Respaldo: no hay información → avisar al cliente y guardar la pregunta
        if (isRobotSmallTalk($message)) {
            logDebug("[ROBOT] Mensaje de cortesía sin intención para {$phone}: '$message'");
            logRobotRoute($pdo, $phone, $message, 'smalltalk', 'cortesía');
            return;
        }

        $pendingId = saveRobotPendingQuestion($pdo, $phone, $message);
        $handoffId = createConversationHandoff($pdo, $phone, $message, $pendingId);
        sendRobotFallback($pdo, $phone, $message, $pendingId);
        logRobotRoute($pdo, $phone, $message, 'fallback', 'handoff #' . (int)$handoffId);
        if ($handoffId) {
            logDebug("[ROBOT] Conversación {$phone} entregada al asesor (handoff #{$handoffId})");
        }
        logDebug("[ROBOT] Sin coincidencia; respaldo gestionado para: '$message'");
    } catch (Exception $e) {
        logDebug("[ROBOT] Error procesando mensaje: " . $e->getMessage());
    }
}

function executeFlow($flow, $phone, $pdo) {
    $sent = 0;
    try {
        $steps = getRobotFlowSteps($flow, $pdo);
        if (empty($steps)) {
            logDebug("⚠️ El flujo '{$flow['name']}' no tiene pasos configurados");
            return 0;
        }

        // Modo "respuesta directa": si está activo, se omiten los pasos de menú
        // para no dar opciones extra al usuario (solo texto/media).
        $directOnly = (string)getRobotConfigValue($pdo, 'flow_direct_only', '0') === '1';

        $total = count($steps);
        $index = 0;
        foreach ($steps as $step) {
            $type = strtolower(trim((string)($step['step_type'] ?? 'text')));
            if ($directOnly && $type === 'menu') {
                logDebug("⏭️ Paso de menú omitido (flow_direct_only) en flujo '{$flow['name']}'");
                continue;
            }
            $index++;
            $ok = executeFlowStep($step, $phone, $pdo);
            logDebug("📨 Paso {$index}/{$total} (" . ($step['step_type'] ?? '?') . ") " . ($ok ? 'enviado' : 'falló'));
            if ($ok) {
                $sent++;
            } else {
                break;
            }
            $delay = (int)($step['delay'] ?? 0);
            if ($delay > 0) {
                sleep(min($delay, 3));
            }
        }
    } catch (Exception $e) {
        logDebug("❌ Error ejecutando flujo: " . $e->getMessage());
    }
    return $sent;
}

function executeFlowStep($step, $phone, $pdo) {
    try {
        $type = strtolower(trim((string)($step['step_type'] ?? 'text')));
        $content = (string)($step['content'] ?? '');

        switch ($type) {
            case 'text':
                if (trim($content) === '') {
                    return true;
                }
                $result = sendWhatsAppMessage($phone, $content);
                if (!empty($result['success'])) {
                    saveOutgoingMessage($phone, $content, $result['message_id'], $pdo, 'text');
                    return true;
                }
                logDebug("❌ Paso de texto no enviado a {$phone}: " . ($result['error'] ?? 'error desconocido'));
                return false;

            case 'menu':
                $menuText = $content;
                $options = $step['options'] ?? null;
                if (is_string($options)) {
                    $options = json_decode($options, true);
                }
                if (is_array($options) && !empty($options)) {
                    $menuText .= "\n\n";
                    foreach ($options as $i => $option) {
                        $label = is_array($option) ? ($option['text'] ?? $option['label'] ?? '') : (string)$option;
                        if ($label !== '') {
                            $menuText .= ($i + 1) . ". " . $label . "\n";
                        }
                    }
                    $menuText = rtrim($menuText);
                }
                if (trim($menuText) === '') {
                    return true;
                }
                $result = sendWhatsAppMessage($phone, $menuText);
                if (!empty($result['success'])) {
                    saveOutgoingMessage($phone, $menuText, $result['message_id'], $pdo, 'text');
                    return true;
                }
                logDebug("❌ Paso de menú no enviado a {$phone}: " . ($result['error'] ?? 'error desconocido'));
                return false;

            case 'media':
            case 'image':
            case 'video':
            case 'document':
            case 'file':
            case 'audio':
                $mediaUrl = trim((string)($step['media_url'] ?? ''));
                if ($mediaUrl === '') {
                    logDebug("⚠️ Paso de media sin media_url para {$phone}");
                    return true;
                }
                $mediaType = in_array($type, ['media', 'file'], true)
                    ? strtolower(trim((string)($step['media_type'] ?? 'image')))
                    : $type;
                if ($mediaType === 'file') {
                    $mediaType = 'document';
                }
                if (!in_array($mediaType, ['image', 'video', 'document', 'audio'], true)) {
                    $mediaType = 'image';
                }

                $result = sendWhatsAppMediaMessage($phone, $mediaType, $mediaUrl, $content);
                if (!empty($result['success'])) {
                    $body = trim($content) !== '' ? $content : '[' . $mediaType . ']';
                    saveOutgoingMessage($phone, $body, $result['message_id'], $pdo, $mediaType);
                    return true;
                }
                logDebug("❌ Paso de media ({$mediaType}) no enviado a {$phone}: " . ($result['error'] ?? 'error desconocido'));
                return false;

            default:
                logDebug("⚠️ Tipo de paso no implementado: {$type}");
                return true;
        }
    } catch (Exception $e) {
        logDebug("❌ Error ejecutando paso: " . $e->getMessage());
        return false;
    }
}

// ============================================================
// ENVIO DE MENSAJES
// ============================================================

function sendWhatsAppMessage($phone, $message) {
    $apiUrl = "https://graph.facebook.com/v25.0/" . PHONE_NUMBER_ID . "/messages";

    $data = [
        'messaging_product' => 'whatsapp',
        'to' => normalizePhone($phone),
        'type' => 'text',
        'text' => ['body' => $message]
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
        CURLOPT_POSTFIELDS => json_encode($data),
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_TIMEOUT => 30
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);

    logDebug("📤 Enviando mensaje - Phone: $phone, HTTP: $httpCode");

    if ($error) {
        logDebug("❌ cURL Error: $error");
        return ['success' => false, 'error' => $error];
    }

    $responseData = json_decode($response, true);

    if ($httpCode === 200 && isset($responseData['messages'][0]['id'])) {
        logDebug("✅ Mensaje enviado - ID: " . $responseData['messages'][0]['id']);
        return [
            'success' => true,
            'message_id' => $responseData['messages'][0]['id']
        ];
    } else {
        $errorMsg = $responseData['error']['message'] ?? 'Error desconocido';
        logDebug("❌ Error enviando: $errorMsg (HTTP $httpCode)");
        return ['success' => false, 'error' => $errorMsg];
    }
}

function sendWhatsAppMediaMessage($phone, $type, $mediaUrl, $caption = '') {
    $apiUrl = "https://graph.facebook.com/v25.0/" . PHONE_NUMBER_ID . "/messages";

    $type = strtolower(trim((string)$type));
    if (!in_array($type, ['image', 'video', 'document', 'audio'], true)) {
        $type = 'image';
    }

    $mediaNode = ['link' => (string)$mediaUrl];
    if ($type !== 'audio' && trim((string)$caption) !== '') {
        $mediaNode['caption'] = (string)$caption;
    }
    if ($type === 'document') {
        $mediaNode['filename'] = basename(parse_url((string)$mediaUrl, PHP_URL_PATH) ?: 'documento');
    }

    $data = [
        'messaging_product' => 'whatsapp',
        'to' => normalizePhone($phone),
        'type' => $type,
        $type => $mediaNode,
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
        CURLOPT_POSTFIELDS => json_encode($data),
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_TIMEOUT => 30
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);

    logDebug("🖼️ Enviando media ({$type}) - Phone: $phone, URL: $mediaUrl, HTTP: $httpCode");

    if ($error) {
        logDebug("❌ cURL Error media: $error");
        return ['success' => false, 'error' => $error];
    }

    $responseData = json_decode($response, true);

    if ($httpCode === 200 && isset($responseData['messages'][0]['id'])) {
        logDebug("✅ Media enviada - ID: " . $responseData['messages'][0]['id']);
        return [
            'success' => true,
            'message_id' => $responseData['messages'][0]['id']
        ];
    }

    $errorMsg = $responseData['error']['message'] ?? 'Error desconocido';
    logDebug("❌ Error enviando media: $errorMsg (HTTP $httpCode)");
    return ['success' => false, 'error' => $errorMsg, 'response' => $responseData];
}

function saveOutgoingMessage($phone, $message, $whatsappId, $pdo, $type = 'text') {
    try {
        $now = date('Y-m-d H:i:s');

        $stmt = $pdo->prepare("
            INSERT INTO messages (
                wa_id,
                wam_id,
                type,
                outgoing,
                body,
                status,
                timestamp,
                created_at,
                updated_at
            ) VALUES (?, ?, ?, 1, ?, 'sent', ?, ?, ?)
        ");
        $stmt->execute([normalizePhone($phone), $whatsappId, $type, $message, $now, $now, $now]);

        createOrUpdateIncomingContact($pdo, normalizePhone($phone), null, $message, $now);

        logDebug("💾 Mensaje saliente guardado - ID: $whatsappId");
    } catch (Exception $e) {
        logDebug("❌ Error guardando mensaje saliente: " . $e->getMessage());
    }
}

  
 

  

function debugWhatsAppMediaDownload(string $mediaId, string $savePath): array {
    $result = [
        'media_id' => $mediaId,
        'meta_request_ok' => false,
        'meta_http_code' => null,
        'meta_response' => null,
        'download_url_found' => false,
        'download_request_ok' => false,
        'download_http_code' => null,
        'download_content_type' => null,
        'download_bytes' => 0,
        'directory_exists' => false,
        'directory_writable' => false,
        'file_saved' => false,
        'file_exists' => false,
        'save_path' => $savePath,
        'errors' => []
    ];

    $metaUrl = "https://graph.facebook.com/v25.0/$mediaId";
    $headers = [
        "Authorization: Bearer " . WHATSAPP_ACCESS_TOKEN
    ];

    $ch = curl_init();
    curl_apply_ssl($ch);
    curl_setopt_array($ch, [
        CURLOPT_URL => $metaUrl,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_CONNECTTIMEOUT => 20,
        CURLOPT_TIMEOUT => 30
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    $result['meta_http_code'] = $httpCode;
    $result['meta_response'] = $response;

    if ($curlError) {
        $result['errors'][] = "cURL meta error: {$curlError}";
        return $result;
    }

    if ($httpCode !== 200) {
        $result['errors'][] = "Meta HTTP inválido: {$httpCode}";
        return $result;
    }

    $result['meta_request_ok'] = true;

    $info = json_decode($response, true);
    if (!is_array($info) || empty($info['url'])) {
        $result['errors'][] = "Meta no devolvió URL válida";
        return $result;
    }

    $result['download_url_found'] = true;
    $downloadUrl = $info['url'];

    $dir = dirname($savePath);
    $result['directory_exists'] = ensureDirectoryExists($dir);
    $result['directory_writable'] = is_writable($dir);

    if (!$result['directory_exists']) {
        $result['errors'][] = "No existe/no pudo crearse directorio: {$dir}";
        return $result;
    }

    if (!$result['directory_writable']) {
        $result['errors'][] = "Directorio no escribible: {$dir}";
        return $result;
    }

    $ch = curl_init();
    curl_apply_ssl($ch);
    curl_setopt_array($ch, [
        CURLOPT_URL => $downloadUrl,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_CONNECTTIMEOUT => 20,
        CURLOPT_TIMEOUT => 90,
        CURLOPT_FOLLOWLOCATION => true
    ]);

    $fileData = curl_exec($ch);
    $downloadHttpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $contentType = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
    $downloadError = curl_error($ch);
    curl_close($ch);

    $result['download_http_code'] = $downloadHttpCode;
    $result['download_content_type'] = $contentType;

    if ($downloadError) {
        $result['errors'][] = "cURL download error: {$downloadError}";
        return $result;
    }

    if ($downloadHttpCode !== 200 || $fileData === false || $fileData === '') {
        $result['errors'][] = "Descarga inválida. HTTP={$downloadHttpCode}";
        return $result;
    }

    $result['download_request_ok'] = true;
    $result['download_bytes'] = strlen($fileData);

    $bytes = @file_put_contents($savePath, $fileData);
    if ($bytes === false || $bytes <= 0) {
        $result['errors'][] = "No se pudo guardar archivo";
        return $result;
    }

    $result['file_saved'] = true;
    $result['file_exists'] = file_exists($savePath);

    if (!$result['file_exists']) {
        $result['errors'][] = "Archivo no existe después de guardar";
    }

    return $result;
}

?>