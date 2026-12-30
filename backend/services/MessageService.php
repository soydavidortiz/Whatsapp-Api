<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/env.php';

class MessageService {
    private $pdo;

    public function __construct() {
        $this->pdo = getDBConnection();
    }

    private function getTableColumns($tableName) {
        try {
            if (!$this->pdo) return [];
            $stmt = $this->pdo->query("SHOW COLUMNS FROM `$tableName`");
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $cols = [];
            foreach ($rows as $row) {
                if (isset($row['Field'])) $cols[] = $row['Field'];
            }
            return $cols;
        } catch (Exception $e) {
            return [];
        }
    }

    private function hasColumn($cols, $name) {
        return in_array($name, $cols, true);
    }

    private function normalizePhone($value) {
        return preg_replace('/[^\d]/', '', (string)$value);
    }

    public function sendWhatsAppText($phone, $message) {
        $phone = $this->normalizePhone($phone);
        $token = env('WHATSAPP_ACCESS_TOKEN', defined('WHATSAPP_ACCESS_TOKEN') ? WHATSAPP_ACCESS_TOKEN : '');
        $phoneId = env('PHONE_NUMBER_ID', defined('PHONE_NUMBER_ID') ? PHONE_NUMBER_ID : '');
        $version = env('WHATSAPP_GRAPH_VERSION', 'v25.0');
        $apiUrl = "https://graph.facebook.com/$version/$phoneId/messages";

        $payload = [
            'messaging_product' => 'whatsapp',
            'to' => $phone,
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
                'Authorization: Bearer ' . $token,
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
            return ['success' => false, 'error' => 'cURL Error: ' . $curlError];
        }
        $responseData = json_decode($response, true);
        if ($httpCode >= 200 && $httpCode < 300 && isset($responseData['messages'][0]['id'])) {
            return ['success' => true, 'message_id' => $responseData['messages'][0]['id'], 'response' => $responseData];
        }
        return ['success' => false, 'error' => $responseData['error']['message'] ?? ('HTTP ' . $httpCode), 'response' => $responseData];
    }

    public function getMessages($waId) {
        try {
            if (empty($waId)) {
                return ['status' => 'error', 'message' => 'wa_id requerido'];
            }
            if (!$this->pdo) {
                return ['status' => 'error', 'message' => 'Error de conexión a BD'];
            }
            $columns = $this->getTableColumns('messages');
            if (empty($columns)) {
                return ['status' => 'error', 'message' => 'No se pudo leer la tabla messages'];
            }
            $waColumn = $this->firstExistingColumn($columns, ['wa_id', 'phone', 'chat_id', 'from_number', 'sender', 'from']);
            $timeColumn = $this->firstExistingColumn($columns, ['timestamp', 'created_at', 'date', 'sent_at', 'updated_at']);
            $idColumn = $this->firstExistingColumn($columns, ['id']);
            if (!$waColumn) {
                return ['status' => 'error', 'message' => 'La tabla messages no tiene columna compatible'];
            }
            $cleanWaId = $this->normalizePhone($waId);
            $orderBy = $timeColumn ? $timeColumn . " ASC" : ($idColumn ? $idColumn . " ASC" : "1 ASC");
            $query = "SELECT * FROM messages WHERE $waColumn = :wa1";
            $params = [':wa1' => $waId];
            if ($cleanWaId !== $waId) {
                $query .= " OR $waColumn = :wa2";
                $params[':wa2'] = $cleanWaId;
            }
            $query .= " ORDER BY $orderBy LIMIT 200";
            $stmt = $this->pdo->prepare($query);
            $stmt->execute($params);
            $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
            return ['status' => 'success', 'data' => $messages, 'message' => 'Mensajes obtenidos exitosamente'];
        } catch (Exception $e) {
            return ['status' => 'error', 'message' => 'Error obteniendo mensajes: ' . $e->getMessage()];
        }
    }

    private function firstExistingColumn($columns, $options, $default = null) {
        foreach ($options as $option) {
            if (in_array($option, $columns, true)) {
                return $option;
            }
        }
        return $default;
    }
}
