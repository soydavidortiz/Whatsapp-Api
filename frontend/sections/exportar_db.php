<?php
/**
 * Exportar base de datos (solo administradores).
 */

defined('ROOT_PATH') or define('ROOT_PATH', realpath(__DIR__ . '/../..'));

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once ROOT_PATH . '/backend/config/db.php';
require_once ROOT_PATH . '/backend/src/Auth.php';

$auth = new Auth();
if (!$auth->isLoggedIn()) {
    echo '<div class="pw-empty" style="padding:72px 24px;"><div class="pw-empty-ic"><i class="fas fa-lock"></i></div><strong>Acceso denegado</strong><span>Debes iniciar sesión.</span></div>';
    return;
}

$pdoExport = getDBConnection();
if (!$pdoExport) {
    echo '<div class="pw-empty" style="padding:72px 24px;"><div class="pw-empty-ic"><i class="fas fa-triangle-exclamation"></i></div><strong>Error de conexión</strong><span>No se pudo conectar a la base de datos.</span></div>';
    return;
}

$isAdmin = false;
try {
    $stmt = $pdoExport->prepare("SELECT is_admin FROM users WHERE id = ? LIMIT 1");
    $stmt->execute([(int)($_SESSION['user_id'] ?? 0)]);
    $isAdmin = ((int)$stmt->fetchColumn() === 1);
} catch (Exception $e) {
    $isAdmin = false;
}

if (!$isAdmin) {
    echo '<div class="pw-empty" style="padding:72px 24px;"><div class="pw-empty-ic"><i class="fas fa-lock"></i></div><strong>Acceso restringido</strong><span>Solo los administradores pueden exportar la base de datos.</span></div>';
    return;
}

$tables = [];
try {
    $stmt = $pdoExport->query("SHOW FULL TABLES");
    while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
        $tables[] = [
            'name' => $row[0],
            'type' => $row[1] ?? 'BASE TABLE',
        ];
    }
} catch (Exception $e) {
    echo '<div class="pw-empty" style="padding:72px 24px;"><div class="pw-empty-ic"><i class="fas fa-triangle-exclamation"></i></div><strong>Error</strong><span>' . htmlspecialchars($e->getMessage()) . '</span></div>';
    return;
}
?>
<style>
.export-db-list {
    list-style: none;
    margin: 0;
    padding: 0;
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    background: #fff;
    max-height: 60vh;
    overflow-y: auto;
}
.export-db-item {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px 14px;
    border-bottom: 1px solid #f1f5f9;
    font-size: 14px;
    color: #334155;
}
.export-db-item:last-child {
    border-bottom: none;
}
.export-db-item:hover {
    background: #f8fafc;
}
.export-db-item input[type="checkbox"] {
    flex-shrink: 0;
    width: 16px;
    height: 16px;
    accent-color: #059669;
}
.export-db-name {
    font-weight: 500;
    word-break: break-all;
}
.export-db-type {
    margin-left: auto;
    font-size: 11px;
    color: #94a3b8;
    white-space: nowrap;
}
.export-db-toolbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    flex-wrap: wrap;
    margin-bottom: 18px;
}
.export-db-checkall {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 14px;
    color: #334155;
    cursor: pointer;
    padding: 2px 0;
}
.export-db-checkall input {
    width: 16px;
    height: 16px;
    accent-color: #059669;
}
.export-db-count {
    font-size: 12px;
    color: #64748b;
}
/* Usar estilo global .pw-btn-create del panel */
.export-db-note {
    margin-top: 14px;
    font-size: 12px;
    color: #64748b;
    line-height: 1.5;
}
</style>

<div class="pw-stack">
    <div class="pw-card">
        <div class="pw-card-head">
            <div class="pw-section-head__main">
                <p class="pw-section-head__kicker">Administración</p>
                <h2 class="pw-section-head__title">Exportar base de datos</h2>
                <p class="pw-section-head__subtitle">Selecciona las tablas que quieres incluir en el archivo SQL. Puedes exportar todo o solo una parte.</p>
            </div>
        </div>
        <div class="pw-card-body">
            <form id="exportDbForm" autocomplete="off">
                <div class="export-db-toolbar">
                    <label class="export-db-checkall">
                        <input type="checkbox" id="exportDbSelectAll">
                        <span>Seleccionar todas</span>
                    </label>
                    <span class="export-db-count" id="exportDbCount"><?php echo count($tables); ?> tablas disponibles</span>
                </div>

                <ul class="export-db-list" id="exportDbList">
                    <?php foreach ($tables as $t): ?>
                        <li class="export-db-item">
                            <input type="checkbox" name="tables[]" value="<?php echo htmlspecialchars($t['name']); ?>" class="export-db-table">
                            <span class="export-db-name"><?php echo htmlspecialchars($t['name']); ?></span>
                            <span class="export-db-type"><?php echo htmlspecialchars($t['type']); ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <div style="display:flex; justify-content:flex-end; margin-top:16px;">
                    <button type="submit" id="exportDbSubmit" class="pw-btn-create">
                        <i class="fas fa-file-export"></i>
                        Descargar SQL
                    </button>
                </div>

                <p class="export-db-note">
                    El archivo se genera en el servidor con la estructura y los datos de las tablas seleccionadas. Si seleccionas muchas tablas o datos grandes, puede tardar unos segundos.
                </p>
            </form>
        </div>
    </div>
</div>

<script>
(function() {
    const form = document.getElementById('exportDbForm');
    const selectAll = document.getElementById('exportDbSelectAll');
    const countEl = document.getElementById('exportDbCount');
    const submitBtn = document.getElementById('exportDbSubmit');

    function getTableCheckboxes() {
        return Array.from(document.querySelectorAll('.export-db-table'));
    }

    function updateCount() {
        const boxes = getTableCheckboxes();
        const checked = boxes.filter(b => b.checked).length;
        if (countEl) {
            countEl.textContent = checked + ' de ' + boxes.length + ' seleccionadas';
        }
        if (selectAll) {
            selectAll.checked = boxes.length > 0 && checked === boxes.length;
            selectAll.indeterminate = checked > 0 && checked < boxes.length;
        }
    }

    if (selectAll) {
        selectAll.addEventListener('change', function() {
            getTableCheckboxes().forEach(b => { b.checked = selectAll.checked; });
            updateCount();
        });
    }

    getTableCheckboxes().forEach(b => {
        b.addEventListener('change', updateCount);
    });
    updateCount();

    if (form) {
        form.addEventListener('submit', async function(e) {
            e.preventDefault();
            const boxes = getTableCheckboxes().filter(b => b.checked);
            const tables = boxes.map(b => b.value);
            if (!tables.length) {
                alert('Selecciona al menos una tabla.');
                return;
            }

            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Generando...';
            }

            try {
                const response = await fetch((window.APP_BASE_PATH || '') + '/backend/routes/export_db.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/sql, application/octet-stream, text/plain, */*'
                    },
                    body: JSON.stringify({ tables: tables })
                });

                if (!response.ok) {
                    let msg = 'No se pudo generar el export.';
                    try {
                        const data = await response.json();
                        if (data && data.message) msg = data.message;
                    } catch (err) {}
                    throw new Error(msg);
                }

                const blob = await response.blob();
                const disposition = response.headers.get('Content-Disposition') || '';
                let filename = 'backup_' + new Date().toISOString().slice(0,19).replace(/[:T]/g, '-') + '.sql';
                const match = disposition.match(/filename="?([^"]+)"?/i);
                if (match && match[1]) filename = match[1];

                const url = window.URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = filename;
                document.body.appendChild(a);
                a.click();
                a.remove();
                window.URL.revokeObjectURL(url);
            } catch (error) {
                alert(error.message || 'Error al exportar la base de datos.');
            } finally {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = '<i class="fas fa-file-export"></i> Descargar SQL';
                }
            }
        });
    }
})();
</script>
