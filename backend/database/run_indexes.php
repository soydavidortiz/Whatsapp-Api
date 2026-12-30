<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/env.php';

$pdo = getDBConnection();
if (!$pdo) {
    die("No DB connection\n");
}

$indexes = [
    "CREATE INDEX idx_messages_wa_id_timestamp ON messages (wa_id, timestamp)",
    "CREATE INDEX idx_messages_wam_id ON messages (wam_id)",
    "CREATE INDEX idx_messages_group_id ON messages (group_id)",
    "CREATE INDEX idx_contacts_wa_id ON contacts (wa_id)",
    "CREATE INDEX idx_contacts_phone ON contacts (phone)",
    "CREATE INDEX idx_cgm_group_contact ON contact_group_members (group_id, contact_id)",
    "CREATE INDEX idx_cgm_contact_id ON contact_group_members (contact_id)",
];

foreach ($indexes as $sql) {
    try {
        $pdo->exec($sql);
        echo "OK: $sql\n";
    } catch (Exception $e) {
        echo "SKIP/ERR: " . $e->getMessage() . "\n";
    }
}
echo "Done\n";
