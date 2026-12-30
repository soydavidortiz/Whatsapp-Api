<?php
require_once __DIR__ . '/../config/db.php';

class ConfigManager {
    private $pdo;
    
    public function __construct() {
        $this->pdo = getDBConnection();
    }
    
    /**
     * ✅ OBTENER CONFIGURACIÓN
     */
    public function getConfig($key, $default = null) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT config_value 
                FROM robot_config 
                WHERE config_key = ? 
                ORDER BY updated_at DESC 
                LIMIT 1
            ");
            $stmt->execute([$key]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($result) {
                return $this->parseValue($result['config_value']);
            }
            
            return $default;
            
        } catch (Exception $e) {
            error_log("Error obteniendo configuración '$key': " . $e->getMessage());
            return $default;
        }
    }
    
    /**
     * ✅ ESTABLECER CONFIGURACIÓN
     */
    public function setConfig($key, $value) {
        try {
            // Verificar si existe
            $stmt = $this->pdo->prepare("SELECT id FROM robot_config WHERE config_key = ? LIMIT 1");
            $stmt->execute([$key]);
            $exists = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($exists) {
                // Actualizar existente
                $stmt = $this->pdo->prepare("
                    UPDATE robot_config 
                    SET config_value = ?, updated_at = NOW() 
                    WHERE config_key = ?
                ");
                $stmt->execute([$value, $key]);
            } else {
                // Crear nuevo
                $stmt = $this->pdo->prepare("
                    INSERT INTO robot_config (config_key, config_value, updated_at) 
                    VALUES (?, ?, NOW())
                ");
                $stmt->execute([$key, $value]);
            }
            
            return true;
            
        } catch (Exception $e) {
            error_log("Error estableciendo configuración '$key': " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * ✅ LIMPIAR DUPLICADOS
     */
    public function cleanDuplicates() {
        try {
            // Obtener configuraciones únicas
            $stmt = $this->pdo->query("
                SELECT config_key, MAX(id) as max_id 
                FROM robot_config 
                GROUP BY config_key
            ");
            $keepIds = $stmt->fetchAll(PDO::FETCH_COLUMN, 1);
            
            if (!empty($keepIds)) {
                $placeholders = str_repeat('?,', count($keepIds) - 1) . '?';
                $stmt = $this->pdo->prepare("DELETE FROM robot_config WHERE id NOT IN ($placeholders)");
                $stmt->execute($keepIds);
                
                return $this->pdo->rowCount();
            }
            
            return 0;
            
        } catch (Exception $e) {
            error_log("Error limpiando duplicados: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * ✅ PARSEAR VALORES
     */
    private function parseValue($value) {
        $value = trim($value);
        
        // Boolean
        if (in_array(strtolower($value), ['true', '1', 'on', 'yes'])) {
            return true;
        }
        if (in_array(strtolower($value), ['false', '0', 'off', 'no'])) {
            return false;
        }
        
        // Número
        if (is_numeric($value)) {
            return strpos($value, '.') !== false ? (float)$value : (int)$value;
        }
        
        // String
        return $value;
    }
    
    /**
     * ✅ VERIFICAR SI EL ROBOT ESTÁ HABILITADO
     */
    public function isRobotEnabled() {
        return $this->getConfig('enabled', false) === true;
    }
}
?>
