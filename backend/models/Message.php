<?php
require_once __DIR__ . '/../config/db.php';

class Message {
    private static $pdo = null;
    private static $table = 'messages';
/*
    private static $fillable = [
        'wa_id', 'wam_id', 'type', 'outgoing',
        'body', 'status', 'caption', 'created_at',
        'media_url', 'metadata', 'media_size', 'media_mime_type'
    ];
*/
    private static $fillable = [
        'wa_id', 'wam_id', 'type', 'outgoing',
        'body', 'status', 'caption', 'timestamp', 'created_at',
        'media_url', 'metadata', 'media_size', 'media_mime_type',
        'group_id'
    ];

    public static function init() {
        if (self::$pdo === null) {
            self::$pdo = getDBConnection();
        }
    }

    public static function all(): array {
        self::init();
        $stmt = self::$pdo->query("
            SELECT id, wa_id, wam_id, type, outgoing, body, status, caption, media_url, media_size, media_mime_type, created_at, updated_at
            FROM " . self::$table . "
            ORDER BY timestamp ASC, id ASC
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function create(array $data) {
        self::init();

        $filteredData = array_intersect_key($data, array_flip(self::$fillable));

        $filteredData['status'] = $filteredData['status'] ?? 'received';
        $filteredData['timestamp'] = $filteredData['timestamp'] ?? date('Y-m-d H:i:s');
        $filteredData['created_at'] = $filteredData['created_at'] ?? date('Y-m-d H:i:s');

        $columns = implode(', ', array_keys($filteredData));
        $placeholders = ':' . implode(', :', array_keys($filteredData));

        $sql = "INSERT INTO " . self::$table . " ($columns) VALUES ($placeholders)";
        $stmt = self::$pdo->prepare($sql);

        if ($stmt->execute($filteredData)) {
            return self::$pdo->lastInsertId();
        } else {
            error_log("Error al crear mensaje: " . print_r($stmt->errorInfo(), true));
            return false;
        }
    }

    public static function updateStatus($id, $status) {
        try {
            self::init();
            $stmt = self::$pdo->prepare("UPDATE " . self::$table . " SET status = ?, updated_at = NOW() WHERE id = ?");
            $result = $stmt->execute([$status, $id]);

            if (!$result) {
                error_log("Error SQL updateStatus: " . print_r($stmt->errorInfo(), true));
            }

            return $result;
        } catch (Exception $e) {
            error_log("Error actualizando status: " . $e->getMessage());
            return false;
        }
    }

    public static function updateWamId($id, $wamId) {
        try {
            self::init();
            $stmt = self::$pdo->prepare("UPDATE " . self::$table . " SET wam_id = ?, updated_at = NOW() WHERE id = ?");
            $result = $stmt->execute([$wamId, $id]);

            if (!$result) {
                error_log("Error SQL updateWamId: " . print_r($stmt->errorInfo(), true));
            }

            return $result;
        } catch (Exception $e) {
            error_log("Error actualizando wam_id: " . $e->getMessage());
            return false;
        }
    }

    public static function getByWaId(string $wa_id): array {
        self::init();
        $stmt = self::$pdo->prepare("
            SELECT *
            FROM " . self::$table . "
            WHERE wa_id = ?
            ORDER BY timestamp ASC, id ASC
            LIMIT 100
        ");
        $stmt->execute([$wa_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    // =========================================================
    // NUEVO: mensajes por grupo (historial del grupo)
    // =========================================================
    public static function getByGroupId(int $group_id): array {
        self::init();
        $stmt = self::$pdo->prepare("
            SELECT *
            FROM " . self::$table . "
            WHERE group_id = ?
            ORDER BY timestamp ASC, id ASC
            LIMIT 200
        ");
        $stmt->execute([$group_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /*
    public static function getUniqueContacts(): array {
        self::init();
        $stmt = self::$pdo->query("
            SELECT
                wa_id,
                wa_id as phone,
                MAX(created_at) as last_message_time,
                COUNT(*) as message_count,
                MAX(body) as last_message_preview
            FROM " . self::$table . "
            WHERE wa_id IS NOT NULL AND wa_id != ''
            GROUP BY wa_id
            ORDER BY last_message_time DESC
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    */

    public static function getUniqueContacts(): array {
        self::init();
        $stmt = self::$pdo->query("
            SELECT
                wa_id,
                wa_id as phone,
                MAX(timestamp) as last_message_time,
                COUNT(*) as message_count,
                MAX(body) as last_message_preview
            FROM " . self::$table . "
            WHERE wa_id IS NOT NULL AND wa_id != ''
            GROUP BY wa_id
            ORDER BY last_message_time DESC
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function getUniqueContactsWithNames(): array {
        self::init();
        try {
            $stmt = self::$pdo->query("
                SELECT
                    m.wa_id,
                    COALESCE(
                        NULLIF(c.name, ''),
                        CASE
                            WHEN m.type = 'contacts' THEN
                                SUBSTRING_INDEX(
                                    SUBSTRING_INDEX(m.body, '\n', 1),
                                    ': ',
                                    1
                                )
                            ELSE CONCAT('+', m.wa_id)
                        END
                    ) AS contact_name,
                    COALESCE(c.phone, m.wa_id) AS phone,
                    MAX(m.timestamp) AS last_interaction,
                    COUNT(m.id) AS total_messages,
                    MAX(
                        CASE
                            WHEN m.type = 'text' THEN m.body
                            WHEN m.type = 'image' THEN '[Imagen]'
                            WHEN m.type = 'sticker' THEN '[Sticker]'
                            ELSE '[Mensaje]'
                        END
                    ) AS last_message_preview,
                    SUM(CASE WHEN m.outgoing = 0 AND m.status = 'received' THEN 1 ELSE 0 END) AS unread_count,
                    c.profile_pic_url
                FROM " . self::$table . " m
                LEFT JOIN contacts c ON m.wa_id = c.wa_id
                WHERE m.wa_id IS NOT NULL
                    AND m.wa_id != ''
                    AND m.type NOT IN ('system', 'template')
                GROUP BY
                    m.wa_id,
                    c.name,
                    c.phone,
                    c.profile_pic_url
                ORDER BY last_interaction DESC
                LIMIT 200
            ");
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Error en getUniqueContactsWithNames: " . $e->getMessage());
            return self::getUniqueContacts();
        }
    }

    public static function getConversationWithNames($wa_id): array {
        self::init();

        try {
            $stmt = self::$pdo->prepare("
                SELECT
                    m.*,
                    COALESCE(c.name, CONCAT('+', m.wa_id)) as contact_name
                FROM " . self::$table . " m
                LEFT JOIN contacts c ON m.wa_id = c.wa_id
                WHERE m.wa_id = ?
                ORDER BY m.timestamp ASC, m.id ASC
                LIMIT 100
            ");
            $stmt->execute([$wa_id]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        } catch (Exception $e) {
            error_log("Error en getConversationWithNames: " . $e->getMessage());
            return self::getByWaId($wa_id);
        }
    }

    // Tu código original
    public function saveTemplateMessage($templateData) {
        $db = Database::getConnection();

        try {
            $db->beginTransaction();

            $this->validateTemplateStructure($templateData);

            $templateId = $this->insertTemplateHeader($db, [
                'name' => $templateData['name'],
                'category' => strtoupper($templateData['category']),
                'user_id' => $templateData['user_id'],
                'status' => 'PENDING_APPROVAL'
            ]);

            $this->saveTemplateComponents($db, $templateId, $templateData['components']);

            $this->logTemplateCreation($db, $templateId, $templateData['user_id']);

            $db->commit();

            return $this->getFullTemplate($templateId);

        } catch (Exception $e) {
            $db->rollBack();
            error_log("Template Save Error: " . $e->getMessage());
            throw new Exception("Error al guardar plantilla: " . $e->getMessage());
        }
    }

    private function validateTemplateStructure($templateData) {
        $required = ['name', 'category', 'components', 'user_id'];
        foreach ($required as $field) {
            if (empty($templateData[$field])) {
                throw new InvalidArgumentException("Campo requerido faltante: $field");
            }
        }

        $allowedCategories = ['MARKETING', 'UTILITY', 'AUTHENTICATION'];
        if (!in_array(strtoupper($templateData['category']), $allowedCategories)) {
            throw new InvalidArgumentException("Categoría no permitida");
        }

        $hasBody = false;
        foreach ($templateData['components'] as $comp) {
            if ($comp['type'] === 'BODY') $hasBody = true;
        }
        if (!$hasBody) {
            throw new InvalidArgumentException("Toda plantilla debe tener un BODY");
        }
    }

    private function insertTemplateHeader($db, $data) {
        $query = "INSERT INTO templates
                 (name, category, user_id, status, created_at)
                 VALUES (:name, :category, :user_id, :status, NOW())";

        $stmt = $db->prepare($query);
        $stmt->execute([
            ':name' => $data['name'],
            ':category' => $data['category'],
            ':user_id' => $data['user_id'],
            ':status' => $data['status']
        ]);

        return $db->lastInsertId();
    }

    private function saveTemplateComponents($db, $templateId, $components) {
        $order = 0;

        foreach ($components as $comp) {
            $query = "INSERT INTO template_components
                     (template_id, type, text, component_order, button_type)
                     VALUES (:template_id, :type, :text, :order, :button_type)";

            $stmt = $db->prepare($query);
            $stmt->execute([
                ':template_id' => $templateId,
                ':type' => strtoupper($comp['type']),
                ':text' => $comp['text'] ?? null,
                ':order' => $order++,
                ':button_type' => $comp['button_type'] ?? null
            ]);

            if ($comp['type'] === 'BUTTONS' && !empty($comp['buttons'])) {
                $componentId = $db->lastInsertId();
                $this->saveButtons($db, $componentId, $comp['buttons']);
            }
        }
    }

    private function saveButtons($db, $componentId, $buttons) {
        $query = "INSERT INTO template_buttons
                 (component_id, button_type, text, url, phone_number)
                 VALUES (:component_id, :button_type, :text, :url, :phone)";

        foreach ($buttons as $btn) {
            $stmt = $db->prepare($query);
            $stmt->execute([
                ':component_id' => $componentId,
                ':button_type' => strtoupper($btn['type']),
                ':text' => $btn['text'],
                ':url' => $btn['url'] ?? null,
                ':phone' => $btn['phone_number'] ?? null
            ]);
        }
    }

    private function logTemplateCreation($db, $templateId, $userId) {
        $query = "INSERT INTO audit_log
                 (user_id, action, entity_type, entity_id, created_at)
                 VALUES (:user_id, 'CREATE_TEMPLATE', 'TEMPLATE', :template_id, NOW())";

        $stmt = $db->prepare($query);
        $stmt->execute([
            ':user_id' => $userId,
            ':template_id' => $templateId
        ]);
    }

    private function getFullTemplate($templateId) {
        $db = Database::getConnection();

        $stmt = $db->prepare("SELECT * FROM templates WHERE id = ?");
        $stmt->execute([$templateId]);
        $template = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$template) return null;

        $stmt = $db->prepare("SELECT * FROM template_components WHERE template_id = ? ORDER BY component_order");
        $stmt->execute([$templateId]);
        $components = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($components as &$comp) {
            if ($comp['type'] === 'BUTTONS') {
                $stmt = $db->prepare("SELECT * FROM template_buttons WHERE component_id = ?");
                $stmt->execute([$comp['id']]);
                $comp['buttons'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            }
        }

        $template['components'] = $components;
        return $template;
    }
}
?>