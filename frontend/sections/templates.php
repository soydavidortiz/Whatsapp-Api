<?php
/**
 * Sección: Plantillas · Plataforma WhatsApp
 * Vista encapsulada por dashboard.php (sin iframes).
 */

if (!defined('ROOT_PATH')) {
    define('ROOT_PATH', realpath(__DIR__ . '/../../'));
}

require_once ROOT_PATH . '/backend/config/db.php';
require_once ROOT_PATH . '/backend/src/Auth.php';
require_once ROOT_PATH . '/backend/models/TemplateMessage.php';
require_once ROOT_PATH . '/backend/services/WhatsAppService.php';

if (!function_exists('tpl_header_image_src')) {
    /**
     * URL utilizable para la imagen de cabecera (delegada al helper global).
     */
    function tpl_header_image_src($url) {
        return function_exists('media_url_if_exists')
            ? media_url_if_exists($url)
            : trim((string) $url);
    }
}

$auth = new Auth();


if (!file_exists(ROOT_PATH . '/backend/config/db.php')) {
    die("Error: db.php no encontrado en " . ROOT_PATH . '/backend/config/');
}

try {
    $templates = TemplateMessage::getAllTemplates();
    $categories = ['MARKETING', 'UTILITY', 'AUTHENTICATION'];

    // Reescribir URLs de media viejas (aliados.cajasan.com) al dominio actual
    foreach ($templates as &$tpl) {
        foreach (['header_image_url', 'header_video_url', 'header_document_url'] as $field) {
            if (!empty($tpl[$field]) && is_string($tpl[$field])) {
                $tpl[$field] = preg_replace('#https?://[^/]+/whatsapp/#', app_base_url() . '/', $tpl[$field]);
            }
        }
    }
    unset($tpl);

    $lastSyncTs = 0;
    foreach ($templates as $tplSync) {
        $syncTs = !empty($tplSync['last_synced_at']) ? strtotime($tplSync['last_synced_at']) : 0;
        if ($syncTs > $lastSyncTs) {
            $lastSyncTs = $syncTs;
        }
    }
} catch (Exception $e) {
    error_log("Error al cargar plantillas: " . $e->getMessage());
    $templates = [];
    $categories = [];
}

$SECTION_TITLE = 'Plantillas';
$SECTION_SUBTITLE = 'Plantillas aprobadas por Meta, calidad y estado.';

ob_start();
?>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/toastify-js/src/toastify.min.css">
<link rel="stylesheet" href="<?php echo htmlspecialchars(app_base_path()); ?>/frontend/templates/assets/css/home.css?v=3">
<link rel="stylesheet" href="<?php echo htmlspecialchars(app_base_path()); ?>/frontend/templates/assets/css/templates-table.css?v=3">
<?php
$SECTION_HEAD = ob_get_clean();
?>

<div class="section-root bg-white">
    <div class="container-fluid mt-0 px-0 pb-5">
        <div class="meta-panel">
            <div class="pw-section-head">
                    <h2 class="pw-section-head__title"><svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path d="M17.5 14.4c-.3-.2-1.8-.9-2.1-1-.3-.1-.5-.2-.7.2-.2.3-.8 1-.9 1.2-.2.2-.3.2-.6.1-1.5-.7-2.5-1.3-3.5-2.9-.3-.5.3-.5.8-1.5.1-.2 0-.4 0-.5 0-.2-.7-1.7-.9-2.3-.2-.6-.5-.5-.7-.5h-.6c-.2 0-.5.1-.8.4-.3.3-1 1-1 2.5s1.1 2.9 1.2 3.1c.2.2 2.1 3.2 5.1 4.5.7.3 1.3.5 1.7.6.7.2 1.4.2 1.9.1.6-.1 1.8-.7 2-1.4.2-.7.2-1.3.2-1.4-.1-.1-.3-.2-.6-.3zM12 2C6.5 2 2 6.5 2 12c0 1.8.5 3.4 1.3 4.9L2 22l5.3-1.3c1.4.8 3 1.2 4.7 1.2 5.5 0 10-4.5 10-10S17.5 2 12 2zm0 18c-1.5 0-2.9-.4-4.1-1.2l-.3-.2-3.1.8.8-3-.2-.3C4.4 14.9 4 13.5 4 12c0-4.4 3.6-8 8-8s8 3.6 8 8-3.6 8-8 8z"/></svg><span>Gestor de Plantillas</span></h2>
                    <div class="pw-section-head__actions">
                        <button type="button" class="pw-btn-create" data-bs-toggle="modal" data-bs-target="#createTemplateModal">
                            <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path d="M19 13h-6v6h-2v-6H5v-2h6V5h2v6h6v2z"/></svg>
                            Crear plantilla
                        </button>
                    </div>
                </div>
            <div class="meta-toolbar">
                <div class="meta-search">
                    <i class="bi bi-search"></i>
                    <input type="text" id="searchTemplateInput" class="form-control" placeholder="Buscar por nombre, texto o idioma...">
                </div>

                <select class="form-select meta-filter" id="categoryFilter">
                    <option value="">Todas las categorías</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= htmlspecialchars($cat) ?>"><?= htmlspecialchars(ucfirst(strtolower($cat))) ?></option>
                    <?php endforeach; ?>
                </select>

                <select class="form-select meta-filter" id="statusFilter">
                    <option value="">Todos los estados</option>
                    <option value="APPROVED">Aprobadas</option>
                    <option value="PENDING">En revisión</option>
                    <option value="REJECTED">Rechazadas</option>
                    <option value="DRAFT">Borradores</option>
                    <option value="PAUSED">Pausadas</option>
                    <option value="DISABLED">Deshabilitadas</option>
                    <option value="IN_APPEAL">En apelación</option>
                </select>

                <select class="form-select meta-filter" id="timeFilter">
                    <option value="">Todo el tiempo</option>
                    <option value="7">Últimos 7 días</option>
                    <option value="30">Últimos 30 días</option>
                    <option value="90">Últimos 90 días</option>
                </select>

                <button type="button" class="btn btn-light meta-clear" id="syncTemplatesBtn" title="Actualizar estados y calidad desde Meta">
                    <i class="bi bi-arrow-repeat"></i>
                </button>

                <button type="button" class="btn btn-light meta-clear" id="clearFiltersBtn" title="Limpiar filtros">
                    <i class="bi bi-arrow-counterclockwise"></i>
                </button>
            </div>

            <div class="table-responsive">
                <table class="table meta-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="th-template">Plantilla</th>
                            <th>Categoría</th>
                            <th>Estado</th>
                            <th class="d-none d-lg-table-cell">Calidad</th>
                            <th class="d-none d-md-table-cell">Última modificación</th>
                            <th class="text-end th-actions">Acciones</th>
                        </tr>
                    </thead>
                    <tbody id="templatesTableBody">
                        <?php foreach ($templates as $template): ?>
                            <?php
                                $previewText = isset($template['components']) ? TemplateMessage::getPreviewText($template['components']) : ($template['body'] ?? '');
                                $previewText = trim(strip_tags((string)$previewText));
                                if ($previewText === '') { $previewText = 'Sin contenido de vista previa'; }
                                $searchBlob = mb_strtolower(
                                    ($template['name'] ?? '') . ' ' .
                                    ($template['language'] ?? '') . ' ' .
                                    ($template['category'] ?? '') . ' ' .
                                    ($template['status'] ?? '') . ' ' .
                                    $previewText
                                );
                                $tplStatus = strtoupper($template['status'] ?? '');
                                $statusLabel = [
                                    'APPROVED'  => 'Aprobada',
                                    'PENDING'   => 'En revisión',
                                    'REJECTED'  => 'Rechazada',
                                    'DRAFT'     => 'Borrador',
                                    'DELETED'   => 'Eliminada',
                                    'PAUSED'    => 'Pausada',
                                    'DISABLED'  => 'Deshabilitada',
                                    'IN_APPEAL' => 'En apelación',
                                ][$tplStatus] ?? ($tplStatus ?: 'Sin estado');
                                $statusClass = [
                                    'APPROVED'  => 'st-approved',
                                    'PENDING'   => 'st-pending',
                                    'REJECTED'  => 'st-rejected',
                                    'DRAFT'     => 'st-draft',
                                    'DELETED'   => 'st-rejected',
                                    'PAUSED'    => 'st-paused',
                                    'DISABLED'  => 'st-disabled',
                                    'IN_APPEAL' => 'st-appeal',
                                ][$tplStatus] ?? 'st-draft';
                                $quality = strtoupper(trim((string)($template['quality_score'] ?? '')));
                                $qualityMap = [
                                    'GREEN'  => ['Alta', 'q-green'],
                                    'YELLOW' => ['Media', 'q-yellow'],
                                    'RED'    => ['Baja', 'q-red'],
                                ];
                                $qualityLabel = $qualityMap[$quality][0] ?? 'Sin datos';
                                $qualityClass = $qualityMap[$quality][1] ?? 'q-none';
                                $qualityTitle = isset($qualityMap[$quality])
                                    ? 'Calidad reportada por Meta'
                                    : 'Meta aún no reporta la calidad de esta plantilla';
                                $catClass = ($template['category'] ?? '') === 'MARKETING' ? 'cat-marketing' : ((($template['category'] ?? '') === 'UTILITY') ? 'cat-utility' : 'cat-auth');
                                $ht = strtoupper($template['header_type'] ?? '');
                                $updatedTs = !empty($template['updated_at']) ? strtotime($template['updated_at']) : (!empty($template['created_at']) ? strtotime($template['created_at']) : 0);
                                $createdTs = !empty($template['created_at']) ? strtotime($template['created_at']) : 0;
                                $headerImageSrc = function_exists('tpl_header_image_src')
                                    ? tpl_header_image_src($template['header_image_url'] ?? '')
                                    : ($template['header_image_url'] ?? '');
                            ?>
                            <tr class="template-row"
                                data-category="<?= htmlspecialchars($template['category'] ?? '') ?>"
                                data-status="<?= htmlspecialchars($tplStatus) ?>"
                                data-date="<?= $createdTs ?>"
                                data-search="<?= htmlspecialchars($searchBlob, ENT_QUOTES, 'UTF-8') ?>">

                                <td>
                                    <div class="tpl-cell">
                                        <div class="tpl-thumb">
                                            <?php if ($ht === 'IMAGE'): ?>
                                                <?php if ($headerImageSrc !== ''): ?>
                                                    <div class="tpl-thumb-ph"><i class="bi bi-image"></i></div>
                                                    <img src="<?= htmlspecialchars($headerImageSrc) ?>" alt="Header" loading="lazy" onerror="this.style.display='none';">
                                                <?php else: ?>
                                                    <div class="tpl-thumb-ph"><i class="bi bi-image"></i></div>
                                                <?php endif; ?>
                                            <?php elseif ($ht === 'VIDEO' && !empty($template['header_video_url'])): ?>
                                                <div class="tpl-thumb-ph"><i class="bi bi-play-btn-fill"></i></div>
                                            <?php elseif ($ht === 'DOCUMENT' && !empty($template['header_document_url'])): ?>
                                                <div class="tpl-thumb-ph"><i class="bi bi-file-earmark-text"></i></div>
                                            <?php elseif ($ht === 'LOCATION'): ?>
                                                <div class="tpl-thumb-ph"><i class="bi bi-geo-alt-fill"></i></div>
                                            <?php elseif ($ht === 'TEXT' && !empty($template['header_content'])): ?>
                                                <div class="tpl-thumb-ph tpl-thumb-text">Aa</div>
                                            <?php else: ?>
                                                <div class="tpl-thumb-ph"><i class="bi bi-chat-left-text"></i></div>
                                            <?php endif; ?>
                                        </div>

                                        <div class="tpl-info">
                                            <div class="tpl-name-row">
                                                <span class="tpl-name" title="<?= htmlspecialchars($template['name'] ?? '') ?>">
                                                    <?= htmlspecialchars($template['name'] ?? '') ?>
                                                </span>
                                                <span class="tpl-lang"><?= htmlspecialchars($template['language'] ?? 'es_MX') ?></span>
                                            </div>
                                            <div class="tpl-snippet" title="<?= htmlspecialchars($previewText) ?>">
                                                <?= htmlspecialchars($previewText) ?>
                                            </div>
                                        </div>
                                    </div>
                                </td>

                                <td>
                                    <span class="cat-badge <?= $catClass ?>">
                                        <?= htmlspecialchars(ucfirst(strtolower($template['category'] ?? ''))) ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="st-badge <?= $statusClass ?>">
                                        <span class="st-dot"></span><?= htmlspecialchars($statusLabel) ?>
                                    </span>
                                </td>

                                <td class="d-none d-lg-table-cell">
                                    <span class="quality-pill <?= $qualityClass ?>" title="<?= htmlspecialchars($qualityTitle) ?>">
                                        <span class="q-dot"></span><?= htmlspecialchars($qualityLabel) ?>
                                    </span>
                                </td>

                                <td class="d-none d-md-table-cell">
                                    <div class="tpl-date"><?= $updatedTs ? date('d M Y', $updatedTs) : '—' ?></div>
                                    <div class="tpl-date-sub"><?= $updatedTs ? date('H:i', $updatedTs) : '' ?></div>
                                </td>

                                <td class="text-end">
                                    <div class="tpl-actions">
                                        <?php $masivoUrl = htmlspecialchars(app_base_path()) . '/frontend/templates/masivo.php?template_id=' . htmlspecialchars($template['id']); ?>
                                        <?php if ($tplStatus === 'APPROVED' || $tplStatus === 'PENDING'): ?>
                                            <a href="<?= $masivoUrl ?>"
                                               class="btn-icon btn-send"
                                               title="Enviar masivo">
                                                <i class="bi bi-send-fill"></i>
                                            </a>
                                        <?php endif; ?>

                                        <button type="button" class="btn-icon btn-edit edit-btn" data-id="<?= htmlspecialchars($template['id']) ?>" title="Editar">
                                            <i class="bi bi-pencil-square"></i>
                                        </button>

                                        <button type="button" class="btn-icon preview-btn" data-id="<?= htmlspecialchars($template['id']) ?>" title="Ver">
                                            <i class="bi bi-eye"></i>
                                        </button>

                                        <button type="button" class="btn-icon btn-delete delete-btn" data-id="<?= htmlspecialchars($template['id']) ?>" title="Borrar">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div id="emptyTemplatesState" class="meta-empty d-none">
                <i class="bi bi-inbox"></i>
                <h5 class="mb-2">No se encontraron plantillas</h5>
                <p class="text-muted mb-0">Prueba cambiando los filtros o limpiando la búsqueda.</p>
            </div>

            <div class="meta-footer">
                <span id="templatesSummaryText">
                    Mostrando <?= count($templates) ?> plantillas (Total: <?= count($templates) ?> de 6000)
                </span>
                <span class="meta-sync-info" title="Última sincronización con la API de Meta">
                    <i class="bi bi-cloud-check"></i>
                    Meta:
                    <span id="lastSyncText"><?= $lastSyncTs ? date('d M Y H:i', $lastSyncTs) : 'sin sincronizar' ?></span>
                </span>
            </div>
        </div>
    </div>

    <!-- Modal para crear plantilla -->
    <div class="modal fade" id="createTemplateModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Crear nueva plantilla</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <form id="templateForm" enctype="multipart/form-data" method="POST" action="<?php echo htmlspecialchars(app_base_path()); ?>/backend/controllers/TemplateController.php?action=create">
                    <input type="hidden" name="template_id" id="template_id" value="">
                    <div class="modal-body">
                        <div class="row g-4">
                            <div class="col-lg-7">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Nombre de la plantilla</label>
                                            <input type="text" class="form-control" name="name" required maxlength="512">
                                            <small class="text-muted">Máximo 512 caracteres</small>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label">Categoría</label>
                                            <select class="form-select" name="category" required>
                                                <option value="">Seleccionar categoría</option>
                                                <option value="MARKETING">Marketing</option>
                                                <option value="UTILITY">Utilidad</option>
                                                <option value="AUTHENTICATION">Autenticación</option>
                                            </select>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label">Idioma</label>
                                            <select class="form-select" name="language" required>
                                                <option value="es_MX">Español</option>
                                                <option value="en_US">English</option>
                                            </select>
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <div class="card h-100">
                                            <div class="card-header bg-light">
                                                <h6 class="mb-0">Vista previa en vivo</h6>
                                            </div>
                                            <div class="card-body" id="dynamicPreview">
                                                <p class="text-muted mb-0">La vista previa se actualizará automáticamente</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <hr>
                                <h5 class="section-heading mb-3">Contenido de la plantilla</h5>

                                <div class="card mb-3">
                                    <div class="card-header bg-light">
                                        <h6 class="mb-0">Encabezado (Opcional)</h6>
                                    </div>
                                    <div class="card-body">
                                        <div class="mb-3">
                                            <label class="form-label">Tipo</label>
                                            <select class="form-select" name="header_type">
                                                <option value="">Seleccionar tipo</option>
                                                <option value="TEXT">Texto</option>
                                                <option value="IMAGE">Imagen</option>
                                                <option value="VIDEO">Video</option>
                                                <option value="DOCUMENT">Documento</option>
                                                <option value="LOCATION">Ubicación</option>
                                            </select>
                                        </div>

                                        <div class="mb-3" id="headerTextContainer" style="display: none;">
                                            <label class="form-label">Contenido de Texto</label>
                                            <textarea class="form-control header-content" name="header_content" rows="2" maxlength="60"></textarea>
                                            <small class="text-muted">Máximo 60 caracteres. Puedes usar 1 variable {{1}}.</small>
                                        </div>

                                        <div class="mb-3" id="headerImageContainer" style="display: none;">
                                            <label class="form-label">Archivo de Imagen</label>
                                            <input type="file" class="form-control" name="header_image_file" accept="image/png, image/jpeg, image/jpg, image/webp">
                                            <small class="text-muted">Imagen JPG, PNG o WEBP. Máximo 5MB.</small>
                                        </div>

                                        <div class="mb-3" id="headerVideoContainer" style="display: none;">
                                            <label class="form-label">Archivo de Video</label>
                                            <input type="file" class="form-control" name="header_video_file" accept="video/mp4,video/3gpp">
                                            <small class="text-muted">Video MP4 o 3GPP. Máximo 16MB.</small>
                                        </div>

                                        <div class="mb-3" id="headerDocumentContainer" style="display: none;">
                                            <label class="form-label">Archivo de Documento</label>
                                            <input type="file" class="form-control" name="header_document_file" accept=".pdf,.doc,.docx,.txt,.ppt,.pptx,.xls,.xlsx">
                                            <small class="text-muted">Documento permitido por Meta, por ejemplo PDF o DOCX.</small>
                                        </div>

                                        <div class="mb-3" id="headerLocationContainer" style="display: none;">
                                            <label class="form-label">Ubicación (se envía al momento del envío)</label>
                                            <small class="text-muted d-block mb-2">El encabezado de ubicación no requiere archivo; la ubicación se define al enviar la plantilla.</small>
                                        </div>
                                    </div>
                                </div>

                                <div class="card mb-3">
                                    <div class="card-header bg-light">
                                        <h6 class="mb-0">Cuerpo (Requerido)</h6>
                                    </div>
                                    <div class="card-body">
                                        <div class="mb-3">
                                            <label class="form-label">Texto</label>
                                            <textarea class="form-control body" name="body" rows="4" required maxlength="1024"></textarea>
                                            <small class="text-muted">Puedes usar variables como {{1}}, {{2}}, etc.</small>
                                        </div>
                                    </div>
                                </div>

                                <div class="card mb-3">
                                    <div class="card-header bg-light">
                                        <h6 class="mb-0">Pie de página (Opcional)</h6>
                                    </div>
                                    <div class="card-body">
                                        <div class="mb-3 mb-0">
                                            <label class="form-label">Texto</label>
                                            <textarea class="form-control footer" name="footer" rows="2" maxlength="60"></textarea>
                                        </div>
                                    </div>
                                </div>

                                <div class="card mb-3">
                                    <div class="card-header bg-light">
                                        <h6 class="mb-0">Botones (Opcional)</h6>
                                    </div>
                                    <div class="card-body">
                                        <div id="buttonsContainer"></div>
                                        <button type="button" class="btn btn-sm btn-outline-primary mt-2" id="addButtonBtn">
                                            <i class="bi bi-plus-circle"></i> Agregar botón
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div class="col-lg-5">
                                <div class="glass-panel p-3">
                                    <h6 class="fw-bold mb-3">Vista previa estilo chat</h6>
                                    <div id="livePhonePreview" class="preview-phone">
                                        <div class="preview-bubble">
                                            <div class="text-muted">La vista previa se actualizará automáticamente</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" name="action" value="draft" class="btn btn-outline-primary">
                            <i class="bi bi-save"></i> Guardar borrador
                        </button>
                        <button type="submit" name="action" value="submit" class="btn btn-success">
                            <i class="bi bi-send"></i> Enviar para revisión
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Preview Modal -->
<div class="modal fade" id="previewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Vista previa de plantilla</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="previewContent">
                    <div class="text-center py-4 text-muted">
                        <div class="spinner-border spinner-border-sm me-2"></div>
                        Cargando vista previa...
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Variables Modal -->
    <div class="modal fade" id="variablesModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Agregar variable</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nombre de la variable</label>
                        <input type="text" class="form-control" id="variableName" placeholder="Ej: nombre, fecha, codigo">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Tipo</label>
                        <select class="form-select" id="variableType">
                            <option value="text">Texto</option>
                            <option value="number">Número</option>
                            <option value="date">Fecha</option>
                            <option value="currency">Moneda</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" id="insertVariable">Insertar</button>
                </div>
            </div>
        </div>
    </div>

    <script type="text/template" id="buttonTemplate">
        <div class="card mb-3 button-item">
            <div class="card-body">
                <div class="row g-2 align-items-start">
                    <div class="col-md-4">
                        <select class="form-select button_type" required>
                            <option value="">Tipo de botón</option>
                            <option value="URL">Enlace</option>
                            <option value="PHONE_NUMBER">Teléfono</option>
                            <option value="QUICK_REPLY">Respuesta rápida</option>
                            <option value="COPY_CODE">Copiar código</option>
                            <option value="OTP">OTP (autenticación)</option>
                            <option value="CATALOG">Catálogo</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <input type="text" class="form-control text" placeholder="Texto del botón" required>
                    </div>
                    <div class="col-md-3 url-field" style="display:none;">
                        <input type="url" class="form-control url_example" placeholder="Ejemplo: https://...">
                    </div>
                    <div class="col-md-3 phone-field" style="display:none;">
                        <input type="tel" class="form-control phone_number" placeholder="Número con código">
                    </div>
                    <div class="col-md-3 copycode-field" style="display:none;">
                        <input type="text" class="form-control example" placeholder="Ej: 123456">
                    </div>
                    <div class="col-md-3 otp-field" style="display:none;">
                        <select class="form-select otp_type">
                            <option value="COPY_CODE">Copiar código</option>
                            <option value="ONE_TAP">Un toque</option>
                        </select>
                    </div>
                    <div class="col-md-1">
                        <button type="button" class="btn btn-sm btn-outline-danger remove-button">
                            <i class="bi bi-trash"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/toastify-js"></script>

    <script>
    $(document).ready(function () {

        const TEMPLATE_CONTROLLER_URL = <?php echo json_encode(app_base_path() . '/backend/controllers/TemplateController.php'); ?>;
        let clickedSubmitAction = 'draft';
        let clickedSubmitButton = null;

        $('#templateForm button[type="submit"]').on('click', function () {
            clickedSubmitAction = $(this).val();
            clickedSubmitButton = $(this);
        });

        let currentTargetField = null;
        let buttonCounter = 0;

        const headerTypeSelect = $('select[name="header_type"]');
        const textContainer = $('#headerTextContainer');
        const imageContainer = $('#headerImageContainer');
        const videoContainer = $('#headerVideoContainer');
        const documentContainer = $('#headerDocumentContainer');
const locationContainer = $('#headerLocationContainer');

        function toggleHeaderInputs() {
            const selectedType = headerTypeSelect.val();

            textContainer.hide().find('textarea, input').prop('disabled', true);
            imageContainer.hide().find('input[type="file"], input, textarea').prop('disabled', true);
            videoContainer.hide().find('input[type="file"], input, textarea').prop('disabled', true);
            documentContainer.hide().find('input[type="file"], input, textarea').prop('disabled', true);
            locationContainer.hide();

            if (selectedType === 'TEXT') {
                textContainer.show().find('textarea, input').prop('disabled', false);
            } else if (selectedType === 'IMAGE') {
                imageContainer.show().find('input[type="file"], input, textarea').prop('disabled', false);
            } else if (selectedType === 'VIDEO') {
                videoContainer.show().find('input[type="file"], input, textarea').prop('disabled', false);
            } else if (selectedType === 'DOCUMENT') {
                documentContainer.show().find('input[type="file"], input, textarea').prop('disabled', false);
            } else if (selectedType === 'LOCATION') {
                locationContainer.show();
            }
        }

        toggleHeaderInputs();
        headerTypeSelect.on('change', function () {
            toggleHeaderInputs();
            updatePreview();
        });

        $('#addButtonBtn').on('click', function () {
            const templateHtml = $('#buttonTemplate').html();
            $('#buttonsContainer').append(templateHtml);
            updatePreview();
        });

        $('#buttonsContainer').on('change', '.button_type', function () {
            const parent = $(this).closest('.button-item');
            const type = $(this).val();

            parent.find('.url-field').hide();
            parent.find('.phone-field').hide();
            parent.find('.copycode-field').hide();
            parent.find('.otp-field').hide();
            parent.find('.url_example').val('');
            parent.find('.phone_number').val('');
            parent.find('.example').val('');

            if (type === 'URL') {
                parent.find('.url-field').show();
            } else if (type === 'PHONE_NUMBER') {
                parent.find('.phone-field').show();
            } else if (type === 'COPY_CODE') {
                parent.find('.copycode-field').show();
            } else if (type === 'OTP') {
                parent.find('.otp-field').show();
            }

            updatePreview();
        });

        $('#buttonsContainer').on('click', '.remove-button', function () {
            $(this).closest('.button-item').remove();
            updatePreview();
        });

        $('#templateForm').on('submit', function (e) {
            e.preventDefault();

            const form = $(this);
            const submitBtn = clickedSubmitButton || form.find('button[type="submit"][value="draft"]');
            const action = clickedSubmitAction || 'draft';

            const formData = new FormData();

            formData.append('template_id', $('#template_id').val() || '');

            formData.append('name', $('input[name="name"]').val());
            formData.append('category', $('select[name="category"]').val());
            formData.append('language', $('select[name="language"]').val());
            formData.append('type', 'PERSONAL');
            formData.append('action', action);

            formData.append('header_type', $('select[name="header_type"]').val());
            formData.append('header_content', $('textarea[name="header_content"]').val());
            formData.append('body', $('textarea[name="body"]').val());
            formData.append('footer', $('textarea[name="footer"]').val());

            const imageInput = $('input[name="header_image_file"]')[0];
            if (imageInput && imageInput.files.length > 0) {
                formData.append('header_image_file', imageInput.files[0]);
            }

            const videoInput = $('input[name="header_video_file"]')[0];
            if (videoInput && videoInput.files.length > 0) {
                formData.append('header_video_file', videoInput.files[0]);
            }

            const documentInput = $('input[name="header_document_file"]')[0];
            if (documentInput && documentInput.files.length > 0) {
                formData.append('header_document_file', documentInput.files[0]);
            }

            const bodyText = $('textarea[name="body"]').val();
            const variables = [...bodyText.matchAll(/\{\{(.*?)\}\}/g)].map(m => m[1]);
            formData.append('variables', JSON.stringify(variables));

            const buttons = [];
            $('#buttonsContainer .button-item').each(function () {
                const btn = {
                    type: $(this).find('.button_type').val(),
                    text: $(this).find('.text').val(),
                    url_example: $(this).find('.url_example').val() || null,
                    phone_number: $(this).find('.phone_number').val() || null,
                    example: $(this).find('.example').val() || null,
                    otp_type: $(this).find('.otp_type').val() || null
                };

                if (btn.type && btn.text) {
                    buttons.push(btn);
                }
            });

            formData.append('components[BUTTONS]', JSON.stringify(buttons));
            formData.append('status', action === 'submit' ? 'PENDING' : 'DRAFT');

            submitBtn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span> Procesando...');

            $.ajax({
                url: form.attr('action'),
                method: 'POST',
                data: formData,
                contentType: false,
                processData: false,
                dataType: 'json',
                success: function (response) {
                    if (response.success) {
                        $('#createTemplateModal').modal('hide');
                        showToast('✅ ' + response.message, 'success');
                        setTimeout(() => location.reload(), 1200);
                    } else {
                        showError(response.message || 'Error desconocido');
                    }
                },
                error: function (xhr) {
                    let errorMsg = 'Error en la solicitud';
                    try {
                        const response = JSON.parse(xhr.responseText);
                        errorMsg = response.message || response.error || errorMsg;
                    } catch (e) {
                        errorMsg = xhr.statusText || errorMsg;
                    }
                    showError(errorMsg);
                },
                complete: function () {
                    submitBtn.prop('disabled', false).html(
                        action === 'submit'
                            ? '<i class="bi bi-send"></i> Enviar para revisión'
                            : '<i class="bi bi-save"></i> Guardar borrador'
                    );
                }
            });
        });

        $('.preview-btn').click(function() {
            const templateId = $(this).data('id');
            $('#previewContent').html(`
                <div class="text-center py-4 text-muted">
                    <div class="spinner-border spinner-border-sm me-2"></div>
                    Cargando vista previa...
                </div>
            `);

            const previewModal = new bootstrap.Modal(document.getElementById('previewModal'));
            previewModal.show();

            $.ajax({
                url: `${TEMPLATE_CONTROLLER_URL}?action=preview&id=${templateId}`,
                method: 'GET',
                dataType: 'html',
                success: function(data) {
                    $('#previewContent').html(data);
                },
                error: function(xhr) {
                    $('#previewContent').html(`
                        <div class="alert alert-danger mb-0">
                            No se pudo cargar la vista previa de la plantilla.
                        </div>
                    `);
                }
            });
        });

        $('.submit-btn').click(function () {
            if (confirm('¿Estás seguro de enviar esta plantilla para revisión?')) {
                const templateId = $(this).data('id');
                $.post(`${TEMPLATE_CONTROLLER_URL}?action=submit`,
                    { id: templateId },
                    function (response) {
                        if (response.success) {
                            showToast('✅ Plantilla enviada correctamente');
                            setTimeout(() => location.reload(), 1200);
                        } else {
                            alert('Error: ' + (response.error || 'Ocurrió un error al enviar a revisión'));
                        }
                    },
                    'json'
                ).fail(function (xhr) {
                    let msg = 'Error de conexión al enviar a revisión.';
                    try {
                        const r = JSON.parse(xhr.responseText);
                        if (r && r.error) msg = r.error;
                        else if (r && r.message) msg = r.message;
                    } catch (e) {}
                    alert('Error: ' + msg);
                });
            }
        });

        $('.edit-btn').click(function () {
            const templateId = $(this).data('id');
            if (!templateId) return;

            $.get(`${TEMPLATE_CONTROLLER_URL}?action=get&id=${templateId}`, function (response) {
                if (!response.success || !response.data) {
                    alert('Error cargando plantilla: ' + (response.error || 'Error desconocido'));
                    return;
                }
                const t = response.data;

                // Resetear formulario
                $('#templateForm')[0].reset();
                $('#template_id').val(t.id);
                $('#templateForm').attr('action', `${TEMPLATE_CONTROLLER_URL}?action=update`);

                // Llenar campos básicos
                $('input[name="name"]').val(t.name || '');
                $('select[name="category"]').val(t.category || '');
                $('select[name="language"]').val(t.language || 'es_MX');

                // Header
                const headerType = (t.header_type || '').toUpperCase();
                $('select[name="header_type"]').val(headerType).trigger('change');

                if (headerType === 'TEXT') {
                    $('textarea[name="header_content"]').val(t.header_content || '');
                }

                // Body, footer
                $('textarea[name="body"]').val(t.body || '');
                $('textarea[name="footer"]').val(t.footer || '');

                // Variables
                // (se dejan vacías; el usuario puede re-agregar)

                // Botones
                $('#buttonsContainer').empty();
                const buttons = Array.isArray(t.buttons) ? t.buttons : (function () { try { return JSON.parse(t.buttons || '[]'); } catch (e) { return []; } })();
                buttons.forEach(btn => {
                    $('#addButtonBtn').trigger('click');
                    const last = $('#buttonsContainer .button-item').last();
                    last.find('.button_type').val(btn.type || '').trigger('change');
                    last.find('.text').val(btn.text || '');
                    if (btn.type === 'URL') last.find('.url_example').val(btn.url_example || btn.url || '');
                    if (btn.type === 'PHONE_NUMBER') last.find('.phone_number').val(btn.phone_number || '');
                    if (btn.type === 'COPY_CODE') last.find('.example').val(btn.example || '');
                    if (btn.type === 'OTP') last.find('.otp_type').val(btn.otp_type || 'COPY_CODE');
                });

                // Cambiar título del modal
                $('#createTemplateModal .modal-title').text('Editar plantilla');

                // Mostrar modal
                const modal = new bootstrap.Modal(document.getElementById('createTemplateModal'));
                modal.show();
            }, 'json').fail(function (xhr) {
                let msg = 'Error de conexión al cargar plantilla.';
                try {
                    const r = JSON.parse(xhr.responseText);
                    if (r && r.error) msg = r.error;
                    else if (r && r.message) msg = r.message;
                } catch (e) {}
                alert('Error: ' + msg);
            });
        });

        // Resetear modal al cerrar (para que "Crear" vuelva a ser create)
        $('#createTemplateModal').on('hidden.bs.modal', function () {
            $('#templateForm').attr('action', `${TEMPLATE_CONTROLLER_URL}?action=create`);
            $('#template_id').val('');
            $('#templateForm')[0].reset();
            $('#createTemplateModal .modal-title').text('Crear nueva plantilla');
            $('#buttonsContainer').empty();
            toggleHeaderInputs();
        });
        $('.delete-btn').click(function () {
            if (confirm('¿Estás seguro de eliminar esta plantilla permanentemente?')) {
                const templateId = $(this).data('id');
                $.post(`${TEMPLATE_CONTROLLER_URL}?action=delete`,
                    { id: templateId },
                    function(response) {
                        if (response.success) {
                            location.reload();
                        } else {
                            alert('Error: ' + (response.error || 'No se pudo eliminar'));
                        }
                    },
                    'json'
                ).fail(function (xhr) {
                    let msg = 'Error de conexión al eliminar.';
                    try {
                        const r = JSON.parse(xhr.responseText);
                        if (r && r.error) msg = r.error;
                        else if (r && r.message) msg = r.message;
                    } catch (e) {}
                    alert('Error: ' + msg);
                });
            }
        });

        // Duplicar plantilla
        $('.dup-btn').click(function () {
            const templateId = $(this).data('id');
            if (!templateId) return;
            const $btn = $(this);
            $btn.prop('disabled', true);
            $.post(`${TEMPLATE_CONTROLLER_URL}?action=duplicate`,
                { id: templateId },
                function (response) {
                    if (response && response.success) {
                        showToast('✅ Plantilla duplicada como borrador');
                        setTimeout(() => location.reload(), 900);
                    } else {
                        alert('Error: ' + ((response && response.error) || 'No se pudo duplicar'));
                    }
                },
                'json'
            ).fail(function (xhr) {
                let msg = 'Error de conexión al duplicar.';
                try {
                    const r = JSON.parse(xhr.responseText);
                    if (r && r.error) msg = r.error;
                } catch (e) {}
                alert('Error: ' + msg);
            }).always(function () {
                $btn.prop('disabled', false);
            });
        });

        // Copiar ID de Meta al portapapeles
        $('.copy-id-btn').click(function () {
            const waId = String($(this).data('waid') || '');
            if (!waId) return;
            const done = () => showToast('ID copiado al portapapeles');
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(waId).then(done).catch(function () {
                    alert(waId);
                });
            } else {
                const $tmp = $('<textarea>').val(waId).appendTo('body').select();
                document.execCommand('copy');
                $tmp.remove();
                done();
            }
        });

        function escapeHtml(text) {
            return $('<div>').text(text || '').html();
        }

        function renderLivePhonePreview() {
            const selectedHeaderType = $('select[name="header_type"]').val();
            const headerText = $('.header-content').val();
            const bodyText = $('.body').val();
            const footerText = $('.footer').val();

            let html = '<div class="preview-bubble">';

            if (selectedHeaderType === 'TEXT' && headerText) {
                html += `
                    <div class="preview-section-label">Encabezado</div>
                    <div class="fw-bold mb-2">${escapeHtml(headerText).replace(/\{\{.*?\}\}/g, '<span class="badge bg-primary">VAR</span>')}</div>
                `;
            } else if (selectedHeaderType === 'IMAGE') {
                const imageInput = $('input[name="header_image_file"]')[0];
                const imageName = imageInput && imageInput.files.length > 0 ? imageInput.files[0].name : 'Sin archivo seleccionado';
                html += `
                    <div class="preview-media-box">
                        <i class="bi bi-image fs-3 d-block mb-2"></i>
                        <strong>Imagen</strong><br>
                        <small>${escapeHtml(imageName)}</small>
                    </div>
                `;
            } else if (selectedHeaderType === 'VIDEO') {
                const videoInput = $('input[name="header_video_file"]')[0];
                const videoName = videoInput && videoInput.files.length > 0 ? videoInput.files[0].name : 'Sin archivo seleccionado';
                html += `
                    <div class="preview-media-box">
                        <i class="bi bi-camera-reels fs-3 d-block mb-2"></i>
                        <strong>Video</strong><br>
                        <small>${escapeHtml(videoName)}</small>
                    </div>
                `;
            } else if (selectedHeaderType === 'DOCUMENT') {
                const documentInput = $('input[name="header_document_file"]')[0];
                const documentName = documentInput && documentInput.files.length > 0 ? documentInput.files[0].name : 'Sin archivo seleccionado';
                html += `
                    <div class="preview-media-box">
                        <i class="bi bi-file-earmark-text fs-3 d-block mb-2"></i>
                        <strong>Documento</strong><br>
                        <small>${escapeHtml(documentName)}</small>
                    </div>
                `;
            }

            if (bodyText) {
                html += `
                    <div>${escapeHtml(bodyText)
                        .replace(/\n/g, '<br>')
                        .replace(/\{\{.*?\}\}/g, '<span class="badge bg-primary">VAR</span>')}</div>
                `;
            } else {
                html += `<div class="text-muted">Escribe el cuerpo del mensaje para ver la vista previa.</div>`;
            }

            if (footerText) {
                html += `<div class="preview-footer">${escapeHtml(footerText)}</div>`;
            }

            const buttonItems = [];
            $('#buttonsContainer .button-item').each(function() {
                const text = $(this).find('.text').val();
                const type = $(this).find('.button_type').val();
                if (text && type) {
                    buttonItems.push({
                        text,
                        type
                    });
                }
            });

            if (buttonItems.length > 0) {
                html += `<div class="preview-buttons">`;
                buttonItems.forEach(btn => {
                    html += `<button type="button" class="btn btn-sm btn-outline-primary" disabled>${escapeHtml(btn.text)}</button>`;
                });
                html += `</div>`;
            }

            html += '</div>';

            $('#livePhonePreview').html(html);
        }

        function updatePreview() {
            const selectedHeaderType = $('select[name="header_type"]').val();
            const h = $('.header-content').val();
            const b = $('.body').val();
            const f = $('.footer').val();

            let html = '';

            if (selectedHeaderType === 'TEXT' && h) {
                html += `<div class="mb-3"><small class="text-muted fw-bold d-block mb-1">ENCABEZADO</small><div class="bg-white p-3 rounded border">${escapeHtml(h).replace(/\{\{.*?\}\}/g, '<span class="badge bg-primary">VAR</span>')}</div></div>`;
            } else if (selectedHeaderType === 'IMAGE') {
                const imageInput = $('input[name="header_image_file"]')[0];
                const imageName = imageInput && imageInput.files.length > 0 ? imageInput.files[0].name : 'Sin archivo';
                html += `<div class="mb-3"><small class="text-muted fw-bold d-block mb-1">ENCABEZADO</small><div class="bg-white p-3 rounded border"><i class="bi bi-image me-2"></i>[Imagen] ${escapeHtml(imageName)}</div></div>`;
            } else if (selectedHeaderType === 'VIDEO') {
                const videoInput = $('input[name="header_video_file"]')[0];
                const videoName = videoInput && videoInput.files.length > 0 ? videoInput.files[0].name : 'Sin archivo';
                html += `<div class="mb-3"><small class="text-muted fw-bold d-block mb-1">ENCABEZADO</small><div class="bg-white p-3 rounded border"><i class="bi bi-camera-reels me-2"></i>[Video] ${escapeHtml(videoName)}</div></div>`;
            } else if (selectedHeaderType === 'DOCUMENT') {
                const documentInput = $('input[name="header_document_file"]')[0];
                const documentName = documentInput && documentInput.files.length > 0 ? documentInput.files[0].name : 'Sin archivo';
                html += `<div class="mb-3"><small class="text-muted fw-bold d-block mb-1">ENCABEZADO</small><div class="bg-white p-3 rounded border"><i class="bi bi-file-earmark-text me-2"></i>[Documento] ${escapeHtml(documentName)}</div></div>`;
            }

            if (b) {
                html += `<div class="mb-3"><small class="text-muted fw-bold d-block mb-1">CUERPO</small><div class="bg-white p-3 rounded border">${escapeHtml(b).replace(/\n/g, '<br>').replace(/\{\{.*?\}\}/g, '<span class="badge bg-primary">VAR</span>')}</div></div>`;
            }

            if (f) {
                html += `<div class="mb-3"><small class="text-muted fw-bold d-block mb-1">PIE DE PÁGINA</small><div class="bg-white p-3 rounded border">${escapeHtml(f)}</div></div>`;
            }

            $('#buttonsContainer .button-item').each(function() {
                const text = $(this).find('.text').val();
                const type = $(this).find('.button_type').val();

                if (text && type) {
                    let extraInfo = '';

                    if (type === 'URL') {
                        const url = $(this).find('.url_example').val();
                        extraInfo = url ? `<br><small>URL: ${escapeHtml(url)}</small>` : '';
                    } else if (type === 'PHONE_NUMBER') {
                        const phone = $(this).find('.phone_number').val();
                        extraInfo = phone ? `<br><small>Tel: ${escapeHtml(phone)}</small>` : '';
                    }

                    html += `<div class="mb-3"><small class="text-muted fw-bold d-block mb-1">BOTÓN (${escapeHtml(type.replace('_', ' '))})</small><div class="bg-white p-3 rounded border">${escapeHtml(text)}${extraInfo}</div></div>`;
                }
            });

            $('#dynamicPreview').html(html || '<p class="text-muted mb-0">La vista previa se actualizará automáticamente</p>');
            renderLivePhonePreview();
        }

        function applyFilters() {
            const searchText = ($('#searchTemplateInput').val() || '').toLowerCase().trim();
            const category = $('#categoryFilter').val();
            const status = $('#statusFilter').val();
            const timeValue = $('#timeFilter').val();

            const now = Math.floor(Date.now() / 1000);
            let visibleCount = 0;

            $('.template-row').each(function() {
                const item = $(this);
                const itemCategory = item.data('category') || '';
                const itemStatus = item.data('status') || '';
                const itemDate = parseInt(item.data('date') || 0, 10);
                const itemSearch = (item.data('search') || '').toString().toLowerCase();

                let visible = true;

                if (searchText && !itemSearch.includes(searchText)) {
                    visible = false;
                }

                if (category && itemCategory !== category) {
                    visible = false;
                }

                if (status && itemStatus !== status) {
                    visible = false;
                }

                if (timeValue) {
                    const days = parseInt(timeValue, 10);
                    const diffDays = (now - itemDate) / 86400;
                    if (!itemDate || diffDays > days) {
                        visible = false;
                    }
                }

                item.toggleClass('hidden-by-filter', !visible);

                if (visible) {
                    visibleCount++;
                }
            });

            const vt = document.getElementById('visibleTemplatesCount');
            if (vt) vt.textContent = visibleCount;
            $('#templatesSummaryText').text(`Mostrando ${visibleCount} plantillas (Total: ${$('.template-row').length} de 6000)`);

            if (visibleCount === 0) {
                $('#emptyTemplatesState').removeClass('d-none');
            } else {
                $('#emptyTemplatesState').addClass('d-none');
            }
        }

        $('#searchTemplateInput').on('input', applyFilters);
        $('#categoryFilter, #statusFilter, #timeFilter').on('change', applyFilters);

        $('#clearFiltersBtn').on('click', function() {
            $('#searchTemplateInput').val('');
            $('#categoryFilter').val('');
            $('#statusFilter').val('');
            $('#timeFilter').val('');
            applyFilters();
        });

        /* ---------- Sincronización de estados/calidad con Meta ---------- */
        let syncingTemplates = false;

        function syncTemplatesWithMeta(manual) {
            if (syncingTemplates) return;
            syncingTemplates = true;

            const $btn = $('#syncTemplatesBtn').addClass('spinning');

            $.ajax({
                url: `${TEMPLATE_CONTROLLER_URL}?action=sync&_=${Date.now()}`,
                method: 'GET',
                dataType: 'json'
            }).done(function (response) {
                if (!response || !response.success) {
                    if (manual) showToast(response && response.error ? response.error : 'No se pudo sincronizar con Meta', 'error');
                    return;
                }

                const data = response.data || {};
                const now = new Date();
                const stamp = now.toLocaleDateString('es-CO', { day: '2-digit', month: 'short', year: 'numeric' }) +
                    ' ' + now.toLocaleTimeString('es-CO', { hour: '2-digit', minute: '2-digit' });
                $('#lastSyncText').text(stamp);

                if (data.updated > 0) {
                    showToast(`✅ ${data.updated} plantilla(s) actualizadas desde Meta`);
                    setTimeout(function () { location.reload(); }, 900);
                } else if (manual) {
                    showToast('Estados y calidad al día con Meta');
                }
            }).fail(function (xhr) {
                if (!manual) return;
                let msg = 'No se pudo sincronizar con Meta.';
                try {
                    const r = JSON.parse(xhr.responseText);
                    if (r && r.error) msg = r.error;
                } catch (e) {}
                showToast(msg, 'error');
            }).always(function () {
                syncingTemplates = false;
                $btn.removeClass('spinning');
            });
        }

        $('#syncTemplatesBtn').on('click', function () {
            syncTemplatesWithMeta(true);
        });

        // Sincronización automática al abrir la página (una sola vez por carga)
        setTimeout(function () { syncTemplatesWithMeta(false); }, 700);

        $('.header-content, .body, .footer').on('input', updatePreview);
        $('input[name="header_image_file"], input[name="header_video_file"], input[name="header_document_file"]').on('change', updatePreview);
        $('#buttonsContainer').on('input change', '.text, .url_example, .phone_number, .button_type', updatePreview);

        $('#createTemplateModal').on('hidden.bs.modal', function() {
            $('#templateForm')[0].reset();
            $('#buttonsContainer').empty();
            $('#formErrorAlert').remove();
            clickedSubmitAction = 'draft';
            clickedSubmitButton = null;
            toggleHeaderInputs();
            updatePreview();
        });

        function showError(message) {
            $('#formErrorAlert').remove();
            const alert = $(`
                <div id="formErrorAlert" class="alert alert-danger alert-dismissible fade show mb-3">
                    ${message}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            `);
            $('#templateForm .modal-body').prepend(alert);
        }

        function showToast(message, type = 'success') {
            const bgColor = type === 'success' ? '#198754' : '#dc3545';
            Toastify({
                text: message,
                duration: 3000,
                gravity: "top",
                position: "right",
                backgroundColor: bgColor
            }).showToast();
        }

        updatePreview();
        applyFilters();
    });
    </script>
</div>
