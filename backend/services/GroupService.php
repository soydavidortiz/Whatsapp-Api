<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/env.php';

class GroupService {
    private $pdo;

    public function __construct() {
        $this->pdo = getDBConnection();
    }

    public function getGroupMembersWaIds($groupId) {
        try {
            if (!$this->pdo) return [];
            $stmt = $this->pdo->prepare("
                SELECT DISTINCT c.wa_id
                FROM contact_group_members gm
                INNER JOIN contacts c ON c.id = gm.contact_id
                WHERE gm.group_id = :gid
                  AND c.wa_id IS NOT NULL AND c.wa_id <> ''
            ");
            $stmt->execute([':gid' => $groupId]);
            return $stmt->fetchAll(PDO::FETCH_COLUMN, 0) ?: [];
        } catch (Exception $e) {
            return [];
        }
    }
}
