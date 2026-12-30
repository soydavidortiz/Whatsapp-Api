<?php
require_once __DIR__ . '/../config/db.php';

error_reporting(E_ALL);
ini_set('display_errors', 1);

class TemplateMessage {
    private static $pdo;
    private static $table = 'templates';

    public static function getAllTemplates() {
        $db = getDBConnection();

        if ($db === null) {
            error_log("❌ [TEMPLATE] Error: No se pudo conectar a la base de datos en getAllTemplates");
            return [];
        }

        try {
            $stmt = $db->query("SELECT id FROM templates ORDER BY created_at DESC");
            $templates = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $result = [];
            foreach ($templates as $template) {
                $result[] = self::getWithComponents($template['id']);
            }
            return $result;
        } catch (PDOException $e) {
            error_log("❌ [TEMPLATE] Error en getAllTemplates: " . $e->getMessage());
            return [];
        }
    }

    public static function getWithComponents($id) {
        $db = getDBConnection();

        if ($db === null) {
            error_log("❌ [TEMPLATE] Error: No se pudo conectar a la base de datos en getWithComponents");
            return null;
        }

        try {
            $stmt = $db->prepare("SELECT * FROM templates WHERE id = ?");
            $stmt->execute([$id]);
            $template = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$template) {
                return null;
            }

            $template['variables'] = json_decode($template['variables'] ?? '[]', true);
            $template['buttons'] = json_decode($template['buttons'] ?? '[]', true);

            if (!is_array($template['variables'])) {
                $template['variables'] = [];
            }

            if (!is_array($template['buttons'])) {
                $template['buttons'] = [];
            }

            $components = [];

            if (
                !empty($template['header_type']) ||
                !empty($template['header_content']) ||
                !empty($template['header_image_url']) ||
                !empty($template['header_video_url']) ||
                !empty($template['header_document_url'])
            ) {
                $components[] = [
                    'type' => 'HEADER',
                    'header_type' => $template['header_type'],
                    'header_content' => $template['header_content'],
                    'header_image_url' => $template['header_image_url'] ?? null,
                    'header_video_url' => $template['header_video_url'] ?? null,
                    'header_document_url' => $template['header_document_url'] ?? null
                ];
            }

            if (!empty($template['body'])) {
                $components[] = [
                    'type' => 'BODY',
                    'text' => $template['body'],
                    'variables' => $template['variables']
                ];
            }

            if (!empty($template['footer'])) {
                $components[] = [
                    'type' => 'FOOTER',
                    'text' => $template['footer']
                ];
            }

            if (!empty($template['buttons'])) {
                $components[] = [
                    'type' => 'BUTTONS',
                    'buttons' => $template['buttons']
                ];
            }

            $template['components'] = $components;
            return $template;
        } catch (PDOException $e) {
            error_log("❌ [TEMPLATE] Error en getWithComponents: " . $e->getMessage());
            return null;
        }
    }

    public static function create($data) {
        $db = getDBConnection();

        if ($db === null) {
            error_log("❌ [TEMPLATE] Error: No se pudo conectar a la base de datos en create");
            throw new Exception("Error de conexión a la base de datos.");
        }

        $db->beginTransaction();
        try {
            $stmt = $db->prepare("
                INSERT INTO templates (
                    name, category, status, type, language, whatsapp_id,
                    rejection_reason, header_type, header_content, header_image_url,
                    header_video_url, header_document_url,
                    body, footer, variables, buttons, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ");

            $params = [
                $data['name'] ?? null,
                $data['category'] ?? null,
                $data['status'] ?? 'DRAFT',
                $data['type'] ?? 'PERSONAL',
                $data['language'] ?? 'es_MX',
                $data['whatsapp_id'] ?? null,
                $data['rejection_reason'] ?? null,
                $data['header_type'] ?? null,
                $data['header_content'] ?? null,
                $data['header_image_url'] ?? null,
                $data['header_video_url'] ?? null,
                $data['header_document_url'] ?? null,
                $data['body'] ?? null,
                $data['footer'] ?? null,
                is_array($data['variables'] ?? null) ? json_encode($data['variables']) : ($data['variables'] ?? '[]'),
                is_array($data['buttons'] ?? null) ? json_encode($data['buttons']) : ($data['buttons'] ?? '[]')
            ];

            $stmt->execute($params);

            $templateId = $db->lastInsertId();
            $db->commit();

            return self::getWithComponents($templateId);
        } catch (PDOException $e) {
            $db->rollBack();
            error_log("Error PDO al crear plantilla: " . $e->getMessage() . " | SQLSTATE: " . $e->getCode() . " | Data: " . print_r($data, true));
            throw new Exception("Error al guardar la plantilla en la base de datos.");
        } catch (Exception $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            error_log("Error general al crear plantilla: " . $e->getMessage() . " | Data: " . print_r($data, true));
            throw $e;
        }
    }

    /**
     * Sincroniza estado, calidad y whatsapp_id locales con las plantillas de Meta.
     * Empareja primero por whatsapp_id y luego por nombre + idioma (sin distinguir mayúsculas).
     */
    public static function syncFromMeta(array $metaTemplates): array {
        $db = getDBConnection();

        if ($db === null) {
            throw new Exception('No se pudo conectar a la base de datos para sincronizar plantillas.');
        }

        $stats = [
            'matched' => 0,
            'updated' => 0,
            'ids_linked' => 0,
            'skipped' => 0,
            'unmatched' => [],
        ];

        $statusMap = [
            'APPROVED'  => 'APPROVED',
            'REJECTED'  => 'REJECTED',
            'PENDING'   => 'PENDING',
            'PAUSED'    => 'PAUSED',
            'DISABLED'  => 'DISABLED',
            'IN_APPEAL' => 'IN_APPEAL',
            'DELETED'   => 'DELETED',
        ];

        $validQuality = ['GREEN', 'YELLOW', 'RED', 'UNKNOWN'];

        $findById = $db->prepare("SELECT * FROM templates WHERE whatsapp_id = ? LIMIT 1");
        $findByNameLang = $db->prepare("SELECT * FROM templates WHERE LOWER(name) = LOWER(?) AND language = ? ORDER BY id ASC LIMIT 1");
        $findByName = $db->prepare("SELECT * FROM templates WHERE LOWER(name) = LOWER(?) ORDER BY id ASC LIMIT 1");
        $update = $db->prepare("
            UPDATE templates
               SET status = ?,
                   quality_score = ?,
                   whatsapp_id = COALESCE(?, whatsapp_id),
                   rejection_reason = ?,
                   last_synced_at = NOW()
             WHERE id = ?
        ");

        foreach ($metaTemplates as $meta) {
            if (!is_array($meta) || empty($meta['name'])) {
                $stats['skipped']++;
                continue;
            }

            $metaId = trim((string)($meta['id'] ?? ''));
            $name = (string)$meta['name'];
            $language = (string)($meta['language'] ?? '');

            $row = null;

            if ($metaId !== '') {
                $findById->execute([$metaId]);
                $row = $findById->fetch(PDO::FETCH_ASSOC) ?: null;
            }

            if (!$row) {
                $findByNameLang->execute([$name, $language]);
                $row = $findByNameLang->fetch(PDO::FETCH_ASSOC) ?: null;
            }

            if (!$row) {
                $findByName->execute([$name]);
                $row = $findByName->fetch(PDO::FETCH_ASSOC) ?: null;
            }

            if (!$row) {
                $stats['skipped']++;
                $stats['unmatched'][] = $name;
                continue;
            }

            $stats['matched']++;

            $metaStatus = strtoupper((string)($meta['status'] ?? ''));
            $newStatus = $statusMap[$metaStatus] ?? 'PENDING';

            $quality = strtoupper((string)($meta['quality_score']['score'] ?? ''));
            if (!in_array($quality, $validQuality, true)) {
                $quality = 'UNKNOWN';
            }

            $reason = $meta['rejected_reason'] ?? null;
            if ($reason !== null) {
                $reason = trim((string)$reason);
                if ($reason === '' || strtoupper($reason) === 'NONE') {
                    $reason = null;
                }
            }

            $newWaId = $metaId !== '' ? $metaId : null;

            $changed = (
                (string)($row['status'] ?? '') !== $newStatus ||
                strtoupper((string)($row['quality_score'] ?? '')) !== $quality ||
                (string)($row['rejection_reason'] ?? '') !== (string)($reason ?? '') ||
                ($newWaId !== null && (string)($row['whatsapp_id'] ?? '') !== $newWaId)
            );

            if ($newWaId !== null && (string)($row['whatsapp_id'] ?? '') !== $newWaId) {
                $stats['ids_linked']++;
            }

            $update->execute([$newStatus, $quality, $newWaId, $reason, $row['id']]);

            if ($changed) {
                $stats['updated']++;
            }
        }

        return $stats;
    }

    public static function updateStatus($id, $status) {
        $db = getDBConnection();

        if ($db === null) {
            error_log("❌ [TEMPLATE] Error: No se pudo conectar a la base de datos en updateStatus");
            return false;
        }

        try {
            $stmt = $db->prepare("UPDATE templates SET status = ?, updated_at = NOW() WHERE id = ?");
            return $stmt->execute([$status, $id]);
        } catch (PDOException $e) {
            error_log("❌ [TEMPLATE] Error en updateStatus: " . $e->getMessage());
            return false;
        }
    }

    public static function updateWhatsappId($id, $whatsappId) {
        $db = getDBConnection();

        if ($db === null) {
            error_log("❌ [TEMPLATE] Error: No se pudo conectar a la base de datos en updateWhatsappId");
            return false;
        }

        try {
            $stmt = $db->prepare("UPDATE templates SET whatsapp_id = ?, updated_at = NOW() WHERE id = ?");
            return $stmt->execute([$whatsappId, $id]);
        } catch (PDOException $e) {
            error_log("❌ [TEMPLATE] Error en updateWhatsappId: " . $e->getMessage());
            return false;
        }
    }

    public static function getPreviewText($components) {
        if (!is_array($components) || empty($components)) {
            return '';
        }

        $preview = '';
        foreach ($components as $component) {
            if ($component['type'] === 'BODY' && !empty($component['text'])) {
                $preview = substr($component['text'], 0, 250) . '...';
                break;
            }
        }

        return htmlspecialchars($preview);
    }
}
?>
