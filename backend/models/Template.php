<?php
require_once __DIR__ . '/../config/db.php';

class Template
{
    private static $pdo       = null;
    private static $table     = 'templates';
    
    /**
     * Campos permitidos para create/update
     */
    private static $fillable  = [
        'name', 'category', 'type', 'language',
        'body', 'header_type', 'header_content', 'footer',
        'buttons', 'variables', 'status', 'whatsapp_id',
        'rejection_reason', 'messages_sent', 'read_rate',
        'created_at'
    ];
    
    /**
     * Inicializa la conexión PDO
     */
    private static function init()
    {
        if (self::$pdo === null) {
            self::$pdo = getDBConnection();
        }
    }
    
    /**
     * Devuelve todas las plantillas
     * @return array
     */
    public static function all(): array
    {
        self::init();
        $sql = "
          SELECT id, name, category, type, language,
                 body, status, whatsapp_id,
                 messages_sent, read_rate,
                 created_at, updated_at
          FROM " . self::$table . "
          ORDER BY updated_at DESC
        ";
        $stmt = self::$pdo->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Devuelve plantillas según filtros opcionales
     * @param array $filters ['search','category','language','status','days']
     * @return array
     */
    public static function getFiltered(array $filters = []): array
    {
        self::init();
        $sql = "
          SELECT id, name, category, type, language,
                 body, status, whatsapp_id,
                 messages_sent, read_rate,
                 created_at, updated_at
          FROM " . self::$table;
        
        $conditions = [];
        $params     = [];
        
        if (!empty($filters['search'])) {
            $conditions[] = "(name LIKE ? OR body LIKE ?)";
            $term = '%' . $filters['search'] . '%';
            $params[] = $term;
            $params[] = $term;
        }
        if (!empty($filters['category'])) {
            $conditions[] = "category = ?";
            $params[] = $filters['category'];
        }
        if (!empty($filters['language'])) {
            $conditions[] = "language = ?";
            $params[] = $filters['language'];
        }
        if (!empty($filters['status'])) {
            $conditions[] = "status = ?";
            $params[] = $filters['status'];
        }
        if (!empty($filters['days']) && is_numeric($filters['days'])) {
            $conditions[] = "created_at >= DATE_SUB(CURRENT_DATE(), INTERVAL ? DAY)";
            $params[] = intval($filters['days']);
        }
        
        if ($conditions) {
            $sql .= " WHERE " . implode(" AND ", $conditions);
        }
        $sql .= " ORDER BY updated_at DESC";
        
        $stmt = self::$pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }
    
    /**
     * Crea una nueva plantilla
     * @param array $data
     * @return int|false  ID o false en error
     */
    public static function create(array $data)
    {
        self::init();
        $filtered = array_intersect_key($data, array_flip(self::$fillable));
        
        // defaults
        $filtered['status']     = $filtered['status']     ?? 'draft';
        $filtered['created_at'] = $filtered['created_at'] ?? date('Y-m-d H:i:s');
        
        // JSON encode
        if (isset($filtered['buttons'])   && is_array($filtered['buttons']))   {
            $filtered['buttons'] = json_encode($filtered['buttons']);
        }
        if (isset($filtered['variables']) && is_array($filtered['variables'])) {
            $filtered['variables'] = json_encode($filtered['variables']);
        }
        
        $cols = implode(', ', array_keys($filtered));
        $phs  = ':' . implode(', :', array_keys($filtered));
        $sql  = "INSERT INTO " . self::$table . " ($cols) VALUES ($phs)";
        
        $stmt = self::$pdo->prepare($sql);
        if ($stmt->execute($filtered)) {
            return (int) self::$pdo->lastInsertId();
        }
        error_log("Template::create error: " . print_r($stmt->errorInfo(), true));
        return false;
    }
    
    /**
     * Busca plantilla por ID
     * @param int $id
     * @return array|false
     */
    public static function getById(int $id)
    {
        self::init();
        $stmt = self::$pdo->prepare(
            "SELECT * FROM " . self::$table . " WHERE id = ? LIMIT 1"
        );
        $stmt->execute([$id]);
        $tpl = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($tpl) {
            // JSON decode
            if (!empty($tpl['buttons']))   {
                $tpl['buttons']   = json_decode($tpl['buttons'], true);
            }
            if (!empty($tpl['variables'])) {
                $tpl['variables'] = json_decode($tpl['variables'], true);
            }
            return $tpl;
        }
        return false;
    }
    
    /**
     * Busca por nombre y lenguaje
     */
    public static function getByNameAndLanguage(string $name, string $lang)
    {
        self::init();
        $stmt = self::$pdo->prepare(
            "SELECT * FROM " . self::$table . " 
             WHERE name = ? AND language = ? LIMIT 1"
        );
        $stmt->execute([$name, $lang]);
        $tpl = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($tpl) {
            if (!empty($tpl['buttons']))   $tpl['buttons']   = json_decode($tpl['buttons'], true);
            if (!empty($tpl['variables'])) $tpl['variables'] = json_decode($tpl['variables'], true);
            return $tpl;
        }
        return false;
    }
    
    /**
     * Actualiza una plantilla
     */
    public static function update(int $id, array $data): bool
    {
        self::init();
        $filtered = array_intersect_key($data, array_flip(self::$fillable));
        
        if (isset($filtered['buttons'])   && is_array($filtered['buttons']))   {
            $filtered['buttons']   = json_encode($filtered['buttons']);
        }
        if (isset($filtered['variables']) && is_array($filtered['variables'])) {
            $filtered['variables'] = json_encode($filtered['variables']);
        }
        
        $parts = [];
        foreach ($filtered as $field => $_) {
            $parts[] = "$field = :$field";
        }
        $parts[] = "updated_at = NOW()";
        
        $sql  = "UPDATE " . self::$table . " SET " . implode(', ', $parts) . " WHERE id = :id";
        $stmt = self::$pdo->prepare($sql);
        $filtered['id'] = $id;
        
        if ($stmt->execute($filtered)) {
            return true;
        }
        error_log("Template::update error: " . print_r($stmt->errorInfo(), true));
        return false;
    }
    
    /**
     * Cambia estado (y opcional reason)
     */
    public static function updateStatus(int $id, string $status, string $reason = null): bool
    {
        self::init();
        $sql    = "UPDATE " . self::$table . " SET status = ?, updated_at = NOW()";
        $params = [$status];
        if ($reason !== null) {
            $sql    .= ", rejection_reason = ?";
            $params[] = $reason;
        }
        $sql   .= " WHERE id = ?";
        $params[] = $id;
        $stmt = self::$pdo->prepare($sql);
        $ok   = $stmt->execute($params);
        if (!$ok) {
            error_log("Template::updateStatus error: " . print_r($stmt->errorInfo(), true));
        }
        return $ok;
    }
    
    /**
     * Actualiza mensajes enviados y tasa de lectura
     */
    public static function updateStats(int $id, int $messages_sent, float $read_rate): bool
    {
        self::init();
        $stmt = self::$pdo->prepare("
            UPDATE " . self::$table . "
            SET messages_sent = ?, read_rate = ?, updated_at = NOW()
            WHERE id = ?
        ");
        $ok = $stmt->execute([$messages_sent, $read_rate, $id]);
        if (!$ok) {
            error_log("Template::updateStats error: " . print_r($stmt->errorInfo(), true));
        }
        return $ok;
    }
    
    /**
     * Actualiza whatsapp_id
     */
    public static function updateWhatsAppId(int $id, string $whatsapp_id): bool
    {
        self::init();
        $stmt = self::$pdo->prepare("
            UPDATE " . self::$table . "
            SET whatsapp_id = ?, updated_at = NOW()
            WHERE id = ?
        ");
        $ok = $stmt->execute([$whatsapp_id, $id]);
        if (!$ok) {
            error_log("Template::updateWhatsAppId error: " . print_r($stmt->errorInfo(), true));
        }
        return $ok;
    }
    
    /**
     * Elimina una plantilla
     */
    public static function delete(int $id): bool
    {
        self::init();
        $stmt = self::$pdo->prepare(
            "DELETE FROM " . self::$table . " WHERE id = ?"
        );
        $ok = $stmt->execute([$id]);
        if (!$ok) {
            error_log("Template::delete error: " . print_r($stmt->errorInfo(), true));
        }
        return $ok;
    }
    
    /**
     * Conteo de plantillas por categoría
     * @return array ['categoria' => count, …]
     */
    public static function getCategoryCounts(): array
    {
        self::init();
        $sql  = "SELECT category, COUNT(*) as count FROM " . self::$table . " GROUP BY category";
        $stmt = self::$pdo->query($sql);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $out  = [];
        foreach ($rows as $r) {
            $out[$r['category']] = (int)$r['count'];
        }
        return $out;
    }
}
