<?php
require_once __DIR__ . '/../config/db.php';

class Contact {
    private static $pdo = null;
    private static $table = 'contacts';
    
    public static function init() {
        if (self::$pdo === null) {
            self::$pdo = getDBConnection();
        }
    }
    
    public static function createOrUpdate($data) {
        self::init();
        try {
            $stmt = self::$pdo->prepare("SELECT id FROM " . self::$table . " WHERE wa_id = ?");
            $stmt->execute([$data['wa_id']]);
            $existing = $stmt->fetch();
            if ($existing) {
                $stmt = self::$pdo->prepare("
                    UPDATE " . self::$table . " 
                    SET name = ?, phone = ?, notes = ?, updated_at = NOW() 
                    WHERE wa_id = ?
                ");
                $result = $stmt->execute([
                    $data['name'],
                    $data['phone'] ?? $data['wa_id'],
                    $data['notes'] ?? '',
                    $data['wa_id']
                ]);
                return $existing['id'];
            } else {
                $stmt = self::$pdo->prepare("
                    INSERT INTO " . self::$table . " (wa_id, name, last_name, email, phone, labels, notes, company, position, created_at) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
                ");
                $result = $stmt->execute([
                    $data['wa_id'],                    // 1 - wa_id
                    $data['name'],                     // 2 - name  
                    $data['last_name'] ?? '',          // 3 - last_name
                    $data['email'] ?? '',              // 4 - email
                    $data['phone'] ?? $data['wa_id'],  // 5 - phone
                    $data['labels'] ?? '',             // 6 - labels
                    $data['notes'] ?? '',              // 7 - notes
                    $data['company'] ?? '',            // 8 - company
                    $data['position'] ?? '',           // 9 - position
                    // created_at se maneja con NOW()   // 10 - created_at
                ]);
            }
        } catch (Exception $e) {
            error_log("Error en createOrUpdate: " . $e->getMessage());
            return false;
        }
    }
    
    public static function search($query) {
        self::init();
        $stmt = self::$pdo->prepare("
            SELECT * FROM " . self::$table . " 
            WHERE name LIKE ? OR phone LIKE ? OR wa_id LIKE ?
            ORDER BY name
        ");
        $searchTerm = "%$query%";
        $stmt->execute([$searchTerm, $searchTerm, $searchTerm]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public static function getAllLabels() {
        global $pdo; 
        if (!$pdo) {
            error_log("Error: Conexión PDO no disponible en Contact::getAllLabels");
            return [];
        }
        try {
            $stmt = $pdo->query("SELECT DISTINCT labels FROM contacts WHERE labels IS NOT NULL AND labels != ''");
            $results = $stmt->fetchAll(PDO::FETCH_COLUMN);
            $allLabels = [];
            foreach ($results as $labelString) {
                $labelsInString = explode(',', $labelString);
                foreach ($labelsInString as $label) {
                    $trimmedLabel = trim($label);
                    if (!empty($trimmedLabel) && !in_array($trimmedLabel, $allLabels)) {
                        $allLabels[] = $trimmedLabel;
                    }
                }
            }
            sort($allLabels); 
            return $allLabels;
        } catch (PDOException $e) {
            error_log("Error DB en Contact::getAllLabels: " . $e->getMessage());
            return [];
        }
    }

    public static function getByLabels(array $selectedLabels) {
        self::init();
        if (empty($selectedLabels)) {
             error_log("Advertencia: No se proporcionaron etiquetas válidas en Contact::getByLabels");
            return [];
        }
        try {
            $conditions = [];
            $params = [];
            foreach ($selectedLabels as $index => $label) {
                 $conditions[] = "FIND_IN_SET(:label" . $index . ", labels) > 0";
                 $params[":label" . $index] = trim($label);
            }
            $whereClause = implode(' OR ', $conditions);
            $sql = "SELECT id, name, phone, labels FROM contacts WHERE " . $whereClause . " ORDER BY name ASC";
            $stmt = self::$pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error DB en Contact::getByLabels: " . $e->getMessage());
            return [];
        }
    }

    public static function getById(int $id) {
        self::init();
        try {
            $stmt = self::$pdo->prepare("SELECT id, name, phone, labels FROM contacts WHERE id = :id");
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error DB en Contact::getById: " . $e->getMessage());
            return false;
        }
    }

}
?>