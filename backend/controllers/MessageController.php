<?php
require_once __DIR__ . '/../models/Message.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/env.php';
date_default_timezone_set('America/Bogota');

class MessageController {
    private $accessToken;
    private $phoneNumberId;
    private $apiUrl;

    public function __construct() {
        $config = require __DIR__ . '/../config/whatsapp.php';
        $this->accessToken = (string) ($config['token'] ?? '');
        $this->phoneNumberId = (string) ($config['phone_number_id'] ?? '');
        $this->apiUrl = (string) ($config['api_url'] ?? 'https://graph.facebook.com/v25.0/');
        Message::init();
    }

    public function verifyWebhook($params) {
        $verify_token = (string) env('WHATSAPP_VERIFY_TOKEN', '');
        if (isset($params['hub_verify_token']) && $params['hub_verify_token'] === $verify_token) {
            return $params['hub_challenge'] ?? 'OK';
        }
        return ['error' => 'Token inválido'];
    }

    public function getLastMessageUpdate() {
        try {
            $pdo = getDBConnection();
            $stmt = $pdo->query("SELECT MAX(timestamp) as lastUpdate FROM messages");
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return [
                'status' => 'success',
                'lastUpdate' => $result['lastUpdate'] ?? 0
            ];
        } catch (Exception $e) {
            error_log("Error getting last update: " . $e->getMessage());
            return ['status' => 'error', 'message' => $e->getMessage()];
        }
    }

    public function handleMessage($request) {
        try {
            error_log("Webhook recibido: " . json_encode($request));
            if (!$this->isValidWebhook($request)) {
                error_log("Estructura de webhook no válida");
                return ['status' => 'error', 'message' => 'Estructura inválida'];
            }
            $messageData = $request['entry'][0]['changes'][0]['value']['messages'][0];
            $contactData = $request['entry'][0]['changes'][0]['value']['contacts'][0];
            $messageTimestamp = isset($messageData['timestamp']) ? (int)$messageData['timestamp'] : time();
            $messageDate = date('Y-m-d H:i:s', $messageTimestamp);
            $message = [
                'wa_id' => $contactData['wa_id'],
                'wam_id' => $messageData['id'],
                'type' => $messageData['type'],
                'outgoing' => 0,
                'body' => $messageData['text']['body'] ?? null,
                'status' => 'received',
                'timestamp' => $messageDate,
                'created_at' => $messageDate
            ];
            if ($messageData['type'] === 'image') {
                $message['type'] = 'image';
                $message['media_url'] = $messageData['image']['url'] ?? null;
                $message['media_size'] = $messageData['image']['size'] ?? null;
                $message['media_mime_type'] = $messageData['image']['mime_type'] ?? null;
            } elseif ($messageData['type'] === 'audio') {
                $message['type'] = 'audio';
                $message['media_url'] = $messageData['audio']['url'] ?? null;
                $message['media_size'] = $messageData['audio']['size'] ?? null;
                $message['media_mime_type'] = $messageData['audio']['mime_type'] ?? null;
            }
            error_log("Guardando mensaje: " . json_encode($message));
            $result = Message::create($message);
            if ($result) {
                error_log("Mensaje guardado con ID: " . $result);
                return ['status' => 'success', 'message_id' => $result];
            } else {
                error_log("Error al guardar mensaje en DB");
                return ['status' => 'error', 'message' => 'Error al guardar'];
            }
        } catch (Exception $e) {
            error_log("Excepción en handleMessage: " . $e->getMessage());
            return ['status' => 'error', 'message' => $e->getMessage()];
        }
    }

    // =========================================================
    // CORRECCIÓN: sendMessage soporta group_id para chat grupal
    // - No rompe el chat individual (si no viene group_id)
    // - Envía el mensaje a cada miembro (WhatsApp 1-a-1)
    // - Guarda en messages con group_id para que se muestre en el grupo
    // =========================================================
    public function sendMessage($data) {
        try {
            error_log("sendMessage ENTRY - Argument Type: " . gettype($data));
            error_log("sendMessage ENTRY - Argument Value: " . print_r($data, true));
            error_log("🚀 Iniciando sendMessage con datos: " . json_encode($data));

            // Validación
            if (empty($data['message'])) {
                return ['status' => 'error', 'message' => 'Datos incompletos'];
            }

            $now = date('Y-m-d H:i:s');

            // =========================
            // MODO GRUPO
            // =========================
            if (!empty($data['group_id'])) {
                $groupId = (int)$data['group_id'];

                // Obtener wa_id de miembros
                $memberWaIds = $this->getGroupMembersWaIds($groupId);

                if (empty($memberWaIds)) {
                    return ['status' => 'error', 'message' => 'El grupo no tiene miembros con wa_id'];
                }

                $results = [];
                $sentCount = 0;

                foreach ($memberWaIds as $toWa) {
                    // Guardar mensaje (outgoing) con group_id
                    $message = [
                        'wa_id' => $toWa,
                        'group_id' => $groupId, // <-- NUEVO
                        'body' => $data['message'],
                        'type' => 'text',
                        'outgoing' => 1,
                        'status' => 'sending',
                        'timestamp' => $now,
                        'created_at' => $now
                    ];

                    $messageId = Message::create($message);
                    if (!$messageId) {
                        $results[] = [
                            'to' => $toWa,
                            'status' => 'db_error'
                        ];
                        continue;
                    }

                    $whatsappResponse = $this->sendToWhatsApp($toWa, $data['message']);

                    if (!empty($whatsappResponse['success'])) {
                        Message::updateStatus($messageId, 'sent');
                        if (isset($whatsappResponse['wam_id'])) {
                            Message::updateWamId($messageId, $whatsappResponse['wam_id']);
                        }
                        $sentCount++;

                        $results[] = [
                            'to' => $toWa,
                            'status' => 'sent',
                            'message_id' => $messageId,
                            'whatsapp_message_id' => $whatsappResponse['wam_id'] ?? null
                        ];
                    } else {
                        Message::updateStatus($messageId, 'failed');
                        $results[] = [
                            'to' => $toWa,
                            'status' => 'failed',
                            'message_id' => $messageId,
                            'error' => $whatsappResponse['error'] ?? 'unknown'
                        ];
                    }
                }

                return [
                    'status' => 'success',
                    'group_id' => $groupId,
                    'sent_count' => $sentCount,
                    'results' => $results
                ];
            }

            // =========================
            // MODO INDIVIDUAL (original)
            // =========================
            if (empty($data['to'])) {
                return ['status' => 'error', 'message' => 'Datos incompletos'];
            }

            $message = [
                'wa_id' => $data['to'],
                'body' => $data['message'],
                'type' => 'text',
                'outgoing' => 1,
                'status' => 'sending',
                'timestamp' => $now,
                'created_at' => $now
            ];

            $messageId = Message::create($message);
            if (!$messageId) {
                return ['status' => 'error', 'message' => 'Error al guardar mensaje'];
            }

            $whatsappResponse = $this->sendToWhatsApp($data['to'], $data['message']);

            if ($whatsappResponse['success']) {
                Message::updateStatus($messageId, 'sent');
                if (isset($whatsappResponse['wam_id'])) {
                    Message::updateWamId($messageId, $whatsappResponse['wam_id']);
                }
                error_log("✅ Mensaje enviado exitosamente. ID: $messageId");
                return [
                    'status' => 'success',
                    'message_id' => $messageId,
                    'whatsapp_message_id' => $whatsappResponse['wam_id'] ?? null
                ];
            } else {
                Message::updateStatus($messageId, 'failed');
                error_log("❌ Error enviando mensaje: " . $whatsappResponse['error']);
                return [
                    'status' => 'error',
                    'message' => 'Error al enviar: ' . $whatsappResponse['error'],
                    'message_id' => $messageId
                ];
            }
        } catch (Exception $e) {
            error_log("❌ Excepción en sendMessage: " . $e->getMessage());
            return ['status' => 'error', 'message' => $e->getMessage()];
        }
    }

    private function sendToWhatsApp($to, $message) {
        try {
            error_log("📡 Enviando a WhatsApp API - To: $to, Message: $message");
            $postData = [
                'messaging_product' => 'whatsapp',
                'to' => $to,
                'type' => 'text',
                'text' => [
                    'body' => $message
                ]
            ];
            $headers = [
                'Authorization: Bearer ' . $this->accessToken,
                'Content-Type: application/json'
            ];
            $url = $this->apiUrl . $this->phoneNumberId . '/messages';
            error_log("📡 URL: $url");
            error_log("📡 Datos: " . json_encode($postData));
            $ch = curl_init();
            curl_apply_ssl($ch);
            curl_setopt_array($ch, [
                CURLOPT_URL => $url,
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => json_encode($postData),
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_SSL_VERIFYPEER => true
            ]);
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlError = curl_error($ch);
            curl_close($ch);
            error_log("📡 HTTP Code: $httpCode");
            error_log("📡 Response: $response");
            if ($curlError) {
                error_log("❌ cURL Error: $curlError");
                return ['success' => false, 'error' => 'Error de conexión: ' . $curlError];
            }
            $responseData = json_decode($response, true);
            if ($httpCode === 200 && isset($responseData['messages'][0]['id'])) {
                return [
                    'success' => true,
                    'wam_id' => $responseData['messages'][0]['id'],
                    'response' => $responseData
                ];
            } else {
                $errorMsg = $responseData['error']['message'] ?? 'Error desconocido de WhatsApp API';
                return ['success' => false, 'error' => $errorMsg];
            }
        } catch (Exception $e) {
            error_log("❌ Excepción en sendToWhatsApp: " . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    // =========================================================
    // CORRECCIÓN: getMessages soporta group_id
    // =========================================================
    public function getMessages($params) {
        try {
            // Modo grupo
            if (isset($params['group_id'])) {
                $groupId = (int)$params['group_id'];

                // Requiere que implementes Message::getByGroupId($groupId)
                // (te lo pediré si aún no existe).
                return ['status' => 'success', 'data' => Message::getByGroupId($groupId)];
            }

            // Modo individual (original)
            if (isset($params['wa_id'])) {
                return ['status' => 'success', 'data' => Message::getByWaId($params['wa_id'])];
            } else {
                return ['status' => 'success', 'data' => Message::all()];
            }
        } catch (Exception $e) {
            return ['status' => 'error', 'message' => $e->getMessage()];
        }
    }

    public function getContacts() {
        try {
            return ['status' => 'success', 'data' => Message::getUniqueContacts()];
        } catch (Exception $e) {
            return ['status' => 'error', 'message' => $e->getMessage()];
        }
    }

    public function handleWebhook($data) {
        try {
            error_log("=== WEBHOOK RECIBIDO ===");
            error_log("Data: " . print_r($data, true));
            if (isset($data['hub_mode']) && $data['hub_mode'] === 'subscribe') {
                return $this->verifyWebhook($data);
            }
            if (!isset($data['entry']) || !is_array($data['entry'])) {
                error_log("No entry data found in webhook");
                return ['status' => 'success', 'message' => 'No entry data'];
            }
            foreach ($data['entry'] as $entry) {
                if (!isset($entry['changes'])) continue;
                foreach ($entry['changes'] as $change) {
                    if (($change['field'] ?? '') !== 'messages') continue;
                    $value = $change['value'];
                    if (isset($value['messages'])) {
                        foreach ($value['messages'] as $message) {
                            $messageData = $this->processIncomingMessage($message, $value);
                            if (!empty($messageData['body']) && ($messageData['outgoing'] ?? 0) == 0) {
                                $this->processWithRobot($messageData['body'], $messageData['wa_id']);
                            }
                        }
                    }
                    if (isset($value['statuses'])) {
                        foreach ($value['statuses'] as $status) {
                            if (method_exists($this, 'processMessageStatus')) {
                                $this->processMessageStatus($status);
                            }
                        }
                    }
                }
            }
            return ['status' => 'success', 'message' => 'Webhook procesado'];
        } catch (Exception $e) {
            error_log("Error en handleWebhook: " . $e->getMessage());
            error_log("Stack trace: " . $e->getTraceAsString());
            return ['status' => 'error', 'message' => 'Error procesando webhook: ' . $e->getMessage()];
        }
    }

    private function processIncomingMessage($message, $value) {
        try {
            $waId = $message['from'] ?? '';
            $messageId = $message['id'] ?? '';
            $timestamp = isset($message['timestamp']) ? (int)$message['timestamp'] : time();
            $messageDate = date('Y-m-d H:i:s', $timestamp);
            $body = '';
            $messageType = $message['type'] ?? 'text';
            $mediaFile = null;
            $mediaMimeType = null;
            $mediaSize = null;
            $metadata = null;

            switch ($messageType) {
                case 'text':
                    $body = $message['text']['body'] ?? '';
                    break;
                case 'image':
                    $body = '[Imagen]';
                    $mediaMimeType = $message['image']['mime_type'] ?? null;
                    $mediaSize = $message['image']['file_size'] ?? ($message['image']['size'] ?? null);
                    break;
                case 'document':
                    $body = '[Documento]';
                    $mediaMimeType = $message['document']['mime_type'] ?? null;
                    $mediaSize = $message['document']['file_size'] ?? null;
                    break;
                case 'audio':
                    $body = '[Audio]';
                    $mediaMimeType = $message['audio']['mime_type'] ?? null;
                    $mediaSize = $message['audio']['file_size'] ?? ($message['audio']['size'] ?? null);
                    break;
                case 'video':
                    $body = '[Video]';
                    $mediaMimeType = $message['video']['mime_type'] ?? null;
                    $mediaSize = $message['video']['file_size'] ?? null;
                    break;
                case 'contacts':
                    $sharedContacts = $message['contacts'] ?? [];
                    $contactDetails = [
                        'count' => count($sharedContacts),
                        'contacts' => []
                    ];
                    foreach ($sharedContacts as $contact) {
                        $contactDetails['contacts'][] = [
                            'name' => $contact['name']['formatted_name'] ?? 'Sin nombre',
                            'phones' => array_column($contact['phones'] ?? [], 'phone')
                        ];
                    }
                    $body = json_encode($contactDetails, JSON_UNESCAPED_UNICODE);
                    $metadata = json_encode(['is_contact' => true], JSON_UNESCAPED_UNICODE);
                    break;
                case 'sticker':
                    $stickerData = $message['sticker'] ?? [];
                    $mediaFile = $this->downloadMedia($stickerData['url'] ?? '');
                    $mediaMimeType = $stickerData['mime_type'] ?? 'image/webp';
                    $mediaSize = $stickerData['file_size'] ?? 0;
                    $body = '[Sticker] ' . ($stickerData['emoji'] ?? '🎨');
                    break;
                default:
                    $body = '[Mensaje no soportado]';
                    error_log("Payload completo: " . print_r($message, true));
                    break;
            }

            $contactName = '';
            if (isset($value['contacts']) && is_array($value['contacts'])) {
                foreach ($value['contacts'] as $contact) {
                    if (($contact['wa_id'] ?? '') === $waId) {
                        $contactName = $contact['profile']['name'] ?? '';
                        break;
                    }
                }
            }

            $this->createOrUpdateContact($waId, $contactName);

            $messageData = [
                'wa_id' => $waId,
                'message_id' => $messageId,
                'wam_id' => $messageId,
                'status' => 'received',
                'body' => $body,
                'type' => $messageType,
                'media_url' => $mediaFile,
                'media_mime_type' => $mediaMimeType,
                'media_size' => $mediaSize,
                'metadata' => $metadata,
                'outgoing' => 0,
                'timestamp' => $messageDate,
                'created_at' => $messageDate
            ];

            // NOTA:
            // Para “recibidos” en grupo necesitas asignar group_id.
            // Aquí lo dejamos como antes (group_id NULL) para no dañar lógica existente.
            // Luego lo ajustamos con una regla clara.
            $this->saveMessage($messageData);

            error_log("Mensaje procesado: $body de $waId");
            return $messageData;
        } catch (Exception $e) {
            error_log("Error procesando mensaje entrante: " . $e->getMessage());
            throw $e;
        }
    }

    private function downloadMedia($url) {
        try {
            if (empty($url)) {
                return '';
            }
            $mediaDir = 'media/';
            if (!is_dir($mediaDir)) {
                mkdir($mediaDir, 0755, true);
            }
            $fileContent = @file_get_contents($url);
            if ($fileContent === false) {
                error_log("Error descargando: $url");
                return '';
            }
            $fileName = $mediaDir . uniqid() . '.png';
            file_put_contents($fileName, $fileContent);

            if (!file_exists($fileName) || filesize($fileName) === 0) {
                if (file_exists($fileName)) {
                    unlink($fileName);
                }
                throw new Exception("Archivo vacío descargado");
            }
            return $fileName;
        } catch (Exception $e) {
            error_log("Error en downloadMedia: " . $e->getMessage());
            return '';
        }
    }

    private function processWithRobot($messageText, $waId) {
        try {
            error_log("🤖 Procesando con robot: '$messageText' de $waId");
            $robotEnabled = true;
            if (!$robotEnabled) {
                error_log("Robot desactivado, saltando procesamiento");
                return;
            }
            $pdo = getDBConnection();
            $query = "SELECT * FROM robot_responses WHERE active = 1 AND LOWER(?) LIKE CONCAT('%', LOWER(trigger_word), '%')";
            $stmt = $pdo->prepare($query);
            $stmt->execute([$messageText]);
            $response = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($response) {
                error_log("🎯 Respuesta rápida encontrada: " . $response['name']);
                $this->sendAutoResponse($response['message'], $waId);
                return;
            }
            $query = "SELECT * FROM robot_keywords WHERE active = 1 AND LOWER(?) LIKE CONCAT('%', LOWER(word), '%')";
            $stmt = $pdo->prepare($query);
            $stmt->execute([$messageText]);
            $keyword = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($keyword) {
                error_log("🔑 Palabra clave encontrada: " . $keyword['word']);
                switch ($keyword['action_type']) {
                    case 'response':
                        $this->sendAutoResponse($keyword['action'], $waId);
                        break;
                    case 'flow':
                        $this->executeFlow($keyword['flow_id'], $waId);
                        break;
                }
                return;
            }
            error_log("❌ No se encontraron coincidencias para: '$messageText'");
        } catch (Exception $e) {
            error_log("Error processing with robot: " . $e->getMessage());
        }
    }

    private function sendAutoResponse($message, $waId) {
        try {
            error_log("📤 Enviando respuesta automática a $waId: $message");
            $messageData = [
                'to' => $waId,
                'message' => $message
            ];
            $result = $this->sendMessage($messageData);
            error_log("✅ Respuesta automática enviada: " . print_r($result, true));
        } catch (Exception $e) {
            error_log("❌ Error enviando respuesta automática: " . $e->getMessage());
        }
    }

    private function executeFlow($flowId, $waId) {
        try {
            error_log("🔄 Ejecutando flujo $flowId para $waId");
            $pdo = getDBConnection();
            $query = "SELECT * FROM robot_flows WHERE id = ? AND active = 1";
            $stmt = $pdo->prepare($query);
            $stmt->execute([$flowId]);
            $flow = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($flow) {
                $steps = json_decode($flow['steps'], true);
                if (!empty($steps) && isset($steps[0])) {
                    $firstStep = $steps[0];
                    if (($firstStep['type'] ?? '') === 'message') {
                        $this->sendAutoResponse($firstStep['content'], $waId);
                    }
                }
            } else {
                error_log("❌ Flujo $flowId no encontrado o inactivo");
            }
        } catch (Exception $e) {
            error_log("❌ Error ejecutando flujo: " . $e->getMessage());
        }
    }

    private function createOrUpdateContact($waId, $name) {
        try {
            $pdo = getDBConnection();
            $query = "SELECT id FROM contacts WHERE wa_id = ?";
            $stmt = $pdo->prepare($query);
            $stmt->execute([$waId]);
            $contact = $stmt->fetch();
            if (!$contact && !empty($name)) {
                $query = "INSERT INTO contacts (wa_id, name, phone, created_at, updated_at) VALUES (?, ?, ?, NOW(), NOW())";
                $stmt = $pdo->prepare($query);
                $stmt->execute([$waId, $name, $waId]);
                error_log("✅ Contacto creado: $name ($waId)");
            }
        } catch (Exception $e) {
            error_log("Error creando/actualizando contacto: " . $e->getMessage());
        }
    }

    // =========================================================
    // CORRECCIÓN: saveMessage ahora inserta group_id si viene
    // (no rompe nada si no viene; usa NULL)
    // =========================================================
    private function saveMessage($messageData) {
        try {
            if (empty($messageData['wa_id']) || empty($messageData['wam_id'])) {
                throw new InvalidArgumentException("Faltan campos requeridos: wa_id o wam_id");
            }
            $pdo = getDBConnection();
            $query = "INSERT INTO messages (
                        wa_id,
                        group_id,
                        wam_id,
                        type,
                        outgoing,
                        body,
                        status,
                        media_url,
                        timestamp,
                        created_at
                      ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $pdo->prepare($query);
            $stmt->execute([
                $messageData['wa_id'],
                $messageData['group_id'] ?? null,
                $messageData['wam_id'],
                $messageData['type'],
                $messageData['outgoing'] ?? 0,
                $messageData['body'] ?? '',
                $messageData['status'] ?? 'received',
                $messageData['media_url'] ?? null,
                $messageData['timestamp'] ?? date('Y-m-d H:i:s'),
                $messageData['created_at'] ?? date('Y-m-d H:i:s')
            ]);
            error_log("✅ Mensaje guardado - ID: " . $pdo->lastInsertId());
        } catch (Exception $e) {
            error_log("🚨 Error en saveMessage: " . $e->getMessage());
            throw new RuntimeException("Error al guardar mensaje: " . $e->getMessage(), 0, $e);
        }
    }

    private function isValidWebhook($data) {
        return isset(
            $data['entry'][0]['changes'][0]['value']['messages'][0],
            $data['entry'][0]['changes'][0]['value']['contacts'][0]
        );
    }

    // =========================================================
    // Helper: trae wa_id de miembros de un group_id
    // =========================================================
    private function getGroupMembersWaIds(int $groupId): array {
        try {
            $pdo = getDBConnection();
            $stmt = $pdo->prepare("
                SELECT DISTINCT c.wa_id
                FROM contact_group_members gm
                INNER JOIN contacts c ON c.id = gm.contact_id
                WHERE gm.group_id = :group_id
                  AND c.wa_id IS NOT NULL
                  AND c.wa_id <> ''
            ");
            $stmt->execute([':group_id' => $groupId]);
            return $stmt->fetchAll(PDO::FETCH_COLUMN, 0) ?: [];
        } catch (Exception $e) {
            error_log("Error getGroupMembersWaIds: " . $e->getMessage());
            return [];
        }
    }
}
?>