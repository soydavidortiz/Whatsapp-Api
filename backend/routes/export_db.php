<?php
/**
 * Exporta tablas seleccionadas como archivo SQL.
 * Solo para administradores.
 */

require_once __DIR__ . '/../config/env.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../src/Auth.php';

$displayErrors = env('DISPLAY_ERRORS', '0');
error_reporting(E_ALL);
ini_set('display_errors', $displayErrors === '1' ? 1 : 0);
ini_set('log_errors', 1);
date_default_timezone_set('America/Bogota');

if (ob_get_level()) {
    ob_end_clean();
}
ob_start();

$corsOrigin = trim((string) env('CORS_ALLOWED_ORIGIN', '*'));
if ($corsOrigin === '' || substr_count($corsOrigin, '/') > 2) {
    $corsOrigin = '*';
}
header("Access-Control-Allow-Origin: " . $corsOrigin);
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, Accept, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

$auth = new Auth();
if (!$auth->isLoggedIn()) {
    http_response_code(401);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['status' => 'error', 'message' => 'No autenticado']);
    exit();
}

$pdo = getDBConnection();
if (!$pdo) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['status' => 'error', 'message' => 'Error de conexión a la base de datos']);
    exit();
}

$isAdmin = false;
try {
    $stmt = $pdo->prepare("SELECT is_admin FROM users WHERE id = ? LIMIT 1");
    $stmt->execute([(int)($_SESSION['user_id'] ?? 0)]);
    $isAdmin = ((int)$stmt->fetchColumn() === 1);
} catch (Exception $e) {
    $isAdmin = false;
}

if (!$isAdmin) {
    http_response_code(403);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['status' => 'error', 'message' => 'Solo los administradores pueden exportar la base de datos']);
    exit();
}

$raw = file_get_contents('php://input');
$data = json_decode((string)$raw, true);
$tables = [];

if (is_array($data) && isset($data['tables']) && is_array($data['tables'])) {
    $tables = $data['tables'];
} elseif (isset($_POST['tables']) && is_array($_POST['tables'])) {
    $tables = $_POST['tables'];
}

$tables = array_values(array_filter(array_map(function ($t) {
    $t = trim((string)$t);
    // Solo permitir nombres de tabla seguros (letras, números, guion bajo)
    if ($t === '' || !preg_match('/^[A-Za-z0-9_]+$/', $t)) {
        return null;
    }
    return $t;
}, $tables)));

if (empty($tables)) {
    http_response_code(400);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['status' => 'error', 'message' => 'No se enviaron tablas válidas para exportar']);
    exit();
}

// Validar que las tablas existan
$existingTables = [];
try {
    $stmt = $pdo->query("SHOW TABLES");
    while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
        $existingTables[] = $row[0];
    }
} catch (Exception $e) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['status' => 'error', 'message' => 'No se pudieron leer las tablas']);
    exit();
}

$tables = array_values(array_intersect($tables, $existingTables));
if (empty($tables)) {
    http_response_code(400);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['status' => 'error', 'message' => 'Las tablas seleccionadas no existen']);
    exit();
}

function exportSqlEscape($pdo, $value) {
    if ($value === null) {
        return 'NULL';
    }
    if (is_int($value) || is_float($value)) {
        return (string)$value;
    }
    if (is_bool($value)) {
        return $value ? '1' : '0';
    }
    return $pdo->quote((string)$value);
}

$filename = 'backup_' . date('Y-m-d_H-i-s') . '.sql';
header('Content-Type: application/sql; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

echo "-- Export generado el " . date('Y-m-d H:i:s') . "\n";
echo "-- Base de datos: " . (defined('DB_NAME') ? DB_NAME : 'desconocida') . "\n";
echo "SET FOREIGN_KEY_CHECKS=0;\n";
echo "SET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n";
echo "SET time_zone = '+00:00';\n\n";

try {
    foreach ($tables as $table) {
        // CREATE TABLE
        $stmt = $pdo->query("SHOW CREATE TABLE `" . str_replace('`', '``', $table) . "`");
        $row = $stmt->fetch(PDO::FETCH_NUM);
        if (!$row || !isset($row[1])) {
            continue;
        }
        echo "-- ----------------------------\n";
        echo "-- Estructura de tabla: `{$table}`\n";
        echo "-- ----------------------------\n";
        echo "DROP TABLE IF EXISTS `" . str_replace('`', '``', $table) . "`;\n";
        echo $row[1] . ";\n\n";

        // DATA
        $stmt = $pdo->query("SELECT * FROM `" . str_replace('`', '``', $table) . "`");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (empty($rows)) {
            continue;
        }

        $columns = array_keys($rows[0]);
        $quotedCols = array_map(function ($c) {
            return '`' . str_replace('`', '``', $c) . '`';
        }, $columns);

        echo "-- ----------------------------\n";
        echo "-- Datos de tabla: `{$table}`\n";
        echo "-- ----------------------------\n";

        $batch = [];
        $batchSize = 100;
        foreach ($rows as $r) {
            $values = [];
            foreach ($columns as $col) {
                $values[] = exportSqlEscape($pdo, $r[$col]);
            }
            $batch[] = '(' . implode(', ', $values) . ')';
            if (count($batch) >= $batchSize) {
                echo "INSERT INTO `" . str_replace('`', '``', $table) . "` (" . implode(', ', $quotedCols) . ") VALUES\n";
                echo implode(",\n", $batch) . ";\n";
                $batch = [];
            }
        }
        if (!empty($batch)) {
            echo "INSERT INTO `" . str_replace('`', '``', $table) . "` (" . implode(', ', $quotedCols) . ") VALUES\n";
            echo implode(",\n", $batch) . ";\n";
        }
        echo "\n";
    }
} catch (Exception $e) {
    // Si ya se enviaron headers, no podemos cambiar a JSON; escribir comentario en el SQL
    echo "\n-- ERROR durante la exportación: " . str_replace('--', '', $e->getMessage()) . "\n";
}

echo "SET FOREIGN_KEY_CHECKS=1;\n";
exit();
