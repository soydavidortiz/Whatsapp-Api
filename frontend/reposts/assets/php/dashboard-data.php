<?php
if (!headers_sent()) {
    header('Content-Type: text/html; charset=UTF-8');
}
if (!defined('ROOT_PATH')) {
    define('ROOT_PATH', realpath(__DIR__ . '/../../../../'));
}

if (!file_exists(ROOT_PATH . '/backend/config/db.php')) {
    die("Error: db.php no encontrado en " . ROOT_PATH . '/backend/config/');
}

require_once(ROOT_PATH . '/backend/config/db.php');

function safeQueryValue(PDO $pdo, string $sql, array $params = [], $default = 0) {
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $value = $stmt->fetchColumn();
        return $value !== false ? $value : $default;
    } catch (Throwable $e) {
        return $default;
    }
}

function safeQueryAll(PDO $pdo, string $sql, array $params = []): array {
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Throwable $e) {
        return [];
    }
}

function tableExists(PDO $pdo, string $table): bool {
    try {
        $stmt = $pdo->prepare("SHOW TABLES LIKE ?");
        $stmt->execute([$table]);
        return (bool)$stmt->fetchColumn();
    } catch (Throwable $e) {
        return false;
    }
}

function columnExists(PDO $pdo, string $table, string $column): bool {
    try {
        $stmt = $pdo->prepare("SHOW COLUMNS FROM `$table` LIKE ?");
        $stmt->execute([$column]);
        return (bool)$stmt->fetch(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        return false;
    }
}

function fmt($n): string {
    return number_format((float)$n, 0, ',', '.');
}

function pct($part, $total): string {
    if ((float)$total <= 0) return '0%';
    return number_format((((float)$part / (float)$total) * 100), 1, ',', '.') . '%';
}

try {
    if (function_exists('getDBConnection')) {
        $pdo = getDBConnection();
    } elseif (class_exists('Database') && method_exists('Database', 'getConnection')) {
        $pdo = Database::getConnection();
    } else {
        throw new Exception('No existe getDBConnection() ni Database::getConnection()');
    }

    $contactsTable = tableExists($pdo, 'contacts');
    $messagesTable = tableExists($pdo, 'messages');
    $templatesTable = tableExists($pdo, 'templates');
    $usersTable = tableExists($pdo, 'users');

    $contacts = $contactsTable ? safeQueryValue($pdo, "SELECT COUNT(*) FROM contacts") : 0;
    $messages = $messagesTable ? safeQueryValue($pdo, "SELECT COUNT(*) FROM messages") : 0;
    $templates = $templatesTable ? safeQueryValue($pdo, "SELECT COUNT(*) FROM templates") : 0;
    $users = $usersTable ? safeQueryValue($pdo, "SELECT COUNT(*) FROM users") : 0;

    $outgoingCol = $messagesTable && columnExists($pdo, 'messages', 'outgoing');
    $statusCol = $messagesTable && columnExists($pdo, 'messages', 'status');
    $typeCol = $messagesTable && columnExists($pdo, 'messages', 'type');
    $timestampCol = $messagesTable && columnExists($pdo, 'messages', 'timestamp');
    $createdAtCol = $messagesTable && columnExists($pdo, 'messages', 'created_at');
    $waIdCol = $messagesTable && columnExists($pdo, 'messages', 'wa_id');
    $bodyCol = $messagesTable && columnExists($pdo, 'messages', 'body');
    
    $contactNameCol = $contactsTable && columnExists($pdo, 'contacts', 'name');
    $contactWaIdCol = $contactsTable && columnExists($pdo, 'contacts', 'wa_id');
    $contactPhoneCol = $contactsTable && columnExists($pdo, 'contacts', 'phone');
    $contactCityCol = $contactsTable && columnExists($pdo, 'contacts', 'city');


    $incomingMessages = ($messagesTable && $outgoingCol)
        ? safeQueryValue($pdo, "SELECT COUNT(*) FROM messages WHERE outgoing = 0")
        : 0;

    $outgoingMessages = ($messagesTable && $outgoingCol)
        ? safeQueryValue($pdo, "SELECT COUNT(*) FROM messages WHERE outgoing = 1")
        : 0;

    $deliveredMessages = ($messagesTable && $statusCol)
        ? safeQueryValue($pdo, "SELECT COUNT(*) FROM messages WHERE status = 'delivered'")
        : 0;

    $readMessages = ($messagesTable && $statusCol)
        ? safeQueryValue($pdo, "SELECT COUNT(*) FROM messages WHERE status = 'read'")
        : 0;

    $failedMessages = ($messagesTable && $statusCol)
        ? safeQueryValue($pdo, "SELECT COUNT(*) FROM messages WHERE status IN ('failed','error')")
        : 0;

    $todayMessages = 0;
    if ($messagesTable) {
        if ($timestampCol) {
            $todayMessages = safeQueryValue($pdo, "SELECT COUNT(*) FROM messages WHERE DATE(`timestamp`) = CURDATE()");
        } elseif ($createdAtCol) {
            $todayMessages = safeQueryValue($pdo, "SELECT COUNT(*) FROM messages WHERE DATE(created_at) = CURDATE()");
        }
    }

    $messagesByType = [];
    if ($messagesTable && $typeCol) {
        $messagesByType = safeQueryAll($pdo, "
            SELECT type, COUNT(*) AS total
            FROM messages
            GROUP BY type
            ORDER BY total DESC
        ");
    }

    $dailyVolume = [];
    if ($messagesTable) {
        if ($timestampCol) {
            $dailyVolume = safeQueryAll($pdo, "
                SELECT DATE(`timestamp`) AS day, COUNT(*) AS total
                FROM messages
                WHERE `timestamp` >= DATE_SUB(CURDATE(), INTERVAL 13 DAY)
                GROUP BY DATE(`timestamp`)
                ORDER BY day ASC
            ");
        } elseif ($createdAtCol) {
            $dailyVolume = safeQueryAll($pdo, "
                SELECT DATE(created_at) AS day, COUNT(*) AS total
                FROM messages
                WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 13 DAY)
                GROUP BY DATE(created_at)
                ORDER BY day ASC
            ");
        }
    }
/*
    $recentMessages = [];
    if ($messagesTable) {
        $dateField = $timestampCol ? '`timestamp`' : ($createdAtCol ? 'created_at' : 'NULL');
        $typeField = $typeCol ? 'type' : "'N/D' AS type";
        $statusField = $statusCol ? 'status' : "'N/D' AS status";
        $waField = $waIdCol ? 'wa_id' : "'N/D' AS wa_id";
        $bodyField = $bodyCol ? 'body' : "'' AS body";

        if ($dateField !== 'NULL') {
            $recentMessages = safeQueryAll($pdo, "
                SELECT $waField, $typeField, $bodyField, $statusField, $dateField AS fecha
                FROM messages
                ORDER BY $dateField DESC
                LIMIT 200
            ");
        }
    }
*/

    $recentMessages = [];
    if ($messagesTable) {
        $dateField = $timestampCol ? 'm.`timestamp`' : ($createdAtCol ? 'm.created_at' : 'NULL');
        $typeField = $typeCol ? 'm.type' : "'N/D' AS type";
        $statusField = $statusCol ? 'm.status' : "'N/D' AS status";
        $waField = $waIdCol ? 'm.wa_id' : "'N/D' AS wa_id";
        $bodyField = $bodyCol ? 'm.body' : "'' AS body";

        $selectName = "'Sin nombre' AS contact_name";
        $selectNumber = "$waField AS contact_number";
        $selectCity = "'N/D' AS contact_city";
        $joinContacts = '';

        if ($contactsTable && $contactWaIdCol) {
            $selectName = $contactNameCol ? "COALESCE(c.name, 'Sin nombre') AS contact_name" : "'Sin nombre' AS contact_name";
            $selectNumber = $contactPhoneCol
                ? "COALESCE(c.phone, $waField) AS contact_number"
                : "$waField AS contact_number";
            $selectCity = $contactCityCol
                ? "COALESCE(c.city, 'N/D') AS contact_city"
                : "'N/D' AS contact_city";

            $joinContacts = "LEFT JOIN contacts c ON c.wa_id = m.wa_id";
        }

        if ($dateField !== 'NULL') {
            $recentMessages = safeQueryAll($pdo, "
                SELECT
                    $waField AS wa_id,
                    $typeField AS type,
                    $bodyField AS body,
                    $statusField AS status,
                    $dateField AS fecha,
                    $selectName,
                    $selectNumber,
                    $selectCity
                FROM messages m
                $joinContacts
                ORDER BY $dateField DESC
                LIMIT 200
            ");
        }
    }


/*
    $topContacts = [];
    if ($messagesTable && $waIdCol) {
        $dateField = $timestampCol ? '`timestamp`' : ($createdAtCol ? 'created_at' : null);
        $dateSelect = $dateField ? ", MAX($dateField) AS ultima_fecha" : "";

        $topContacts = safeQueryAll($pdo, "
            SELECT wa_id, COUNT(*) AS total $dateSelect
            FROM messages
            GROUP BY wa_id
            ORDER BY total DESC
            LIMIT 200
        ");
    }
*/

    $topContacts = [];
    if ($messagesTable && $waIdCol) {
        $dateField = $timestampCol ? 'm.`timestamp`' : ($createdAtCol ? 'm.created_at' : null);
        $dateSelect = $dateField ? ", MAX($dateField) AS ultima_fecha" : "";

        $selectName = "'Sin nombre' AS contact_name";
        $selectNumber = "m.wa_id AS contact_number";
        $selectCity = "'N/D' AS contact_city";
        $joinContacts = '';

        if ($contactsTable && $contactWaIdCol) {
            $selectName = $contactNameCol ? "COALESCE(c.name, 'Sin nombre') AS contact_name" : "'Sin nombre' AS contact_name";
            $selectNumber = $contactPhoneCol
                ? "COALESCE(c.phone, m.wa_id) AS contact_number"
                : "m.wa_id AS contact_number";
            $selectCity = $contactCityCol
                ? "COALESCE(c.city, 'N/D') AS contact_city"
                : "'N/D' AS contact_city";

            $joinContacts = "LEFT JOIN contacts c ON c.wa_id = m.wa_id";
        }

        $topContacts = safeQueryAll($pdo, "
            SELECT
                m.wa_id,
                COUNT(*) AS total
                $dateSelect,
                $selectName,
                $selectNumber,
                $selectCity
            FROM messages m
            $joinContacts
            GROUP BY m.wa_id
            ORDER BY total DESC
            LIMIT 200
        ");
    }



    $statusSummary = [];
    if ($messagesTable && $statusCol) {
        $statusSummary = safeQueryAll($pdo, "
            SELECT status, COUNT(*) AS total
            FROM messages
            GROUP BY status
            ORDER BY total DESC
        ");
    }

    $typeLabels = [];
    $typeValues = [];
    foreach ($messagesByType as $row) {
        $typeLabels[] = $row['type'] ?: 'sin_tipo';
        $typeValues[] = (int)$row['total'];
    }

    $dailyMap = [];
    foreach ($dailyVolume as $row) {
        $dailyMap[$row['day']] = (int)$row['total'];
    }

    $dailyLabels = [];
    $dailyValues = [];
    for ($i = 13; $i >= 0; $i--) {
        $day = date('Y-m-d', strtotime("-$i days"));
        $dailyLabels[] = date('d/m', strtotime($day));
        $dailyValues[] = $dailyMap[$day] ?? 0;
    }

    $statusLabels = [];
    $statusValues = [];
    foreach ($statusSummary as $row) {
        $statusLabels[] = $row['status'] ?: 'sin_estado';
        $statusValues[] = (int)$row['total'];
    }

    $deliveryRate = ($outgoingMessages > 0) ? (($deliveredMessages + $readMessages) / $outgoingMessages) * 100 : 0;
    $errorRate = ($messages > 0) ? ($failedMessages / $messages) * 100 : 0;

} catch (Throwable $e) {
    http_response_code(500);
    die("Error de conexión o consulta: " . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
}
