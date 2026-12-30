<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/env.php';

class RobotService {
    private $pdo;

    public function __construct() {
        $this->pdo = getDBConnection();
    }

    public function isEnabled() {
        try {
            if (!$this->pdo) return false;
            $stmt = $this->pdo->prepare("SELECT config_value FROM robot_config WHERE config_key = 'enabled' LIMIT 1");
            $stmt->execute();
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row) return false;
            $v = strtolower(trim($row['config_value']));
            return ($v === '1' || $v === 'true' || $v === 'on');
        } catch (Exception $e) {
            return false;
        }
    }
}
