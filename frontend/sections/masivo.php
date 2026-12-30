<?php
/**
 * Sección: Envío masivo · Plataforma WhatsApp
 * Vista encapsulada por dashboard.php (sin iframes).
 */

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if (!defined('ROOT_PATH')) {
    define('ROOT_PATH', realpath(__DIR__ . '/../../'));
}
require_once ROOT_PATH . '/backend/config/db.php';
require_once ROOT_PATH . '/backend/models/Template.php';
require_once ROOT_PATH . '/backend/models/Contact.php';

$template_id = filter_input(INPUT_GET, 'template_id', FILTER_VALIDATE_INT);
$template = null;
$allLabels = [];
$error_message = null;
$needs_template = false;

global $pdo;

if (!isset($pdo) || !$pdo) {
    try {
        require_once ROOT_PATH . '/backend/config/db_config.php';

        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        $error_message = "❌ Error de conexión a la base de datos: " . $e->getMessage();
        die($error_message);
    } catch (Exception $e) {
        $error_message = "❌ Error al cargar configuración de BD: " . $e->getMessage();
        die($error_message);
    }
}

if (!$error_message && $template_id) {
    $template = Template::getById($template_id);

    if (!$template) {
        $error_message = "Plantilla no encontrada con ID: " . htmlspecialchars($template_id);
    } else {
        if ($pdo) {
            $allLabels = Contact::getAllLabels();
        } else {
            $error_message = "No se pudo conectar a la BD para obtener etiquetas.";
        }

        if ($template['status'] !== 'PENDING' && $template['status'] !== 'APPROVED') {
            $error_message = "Esta plantilla no está en estado PENDIENTE o APROBADA.";
            $template = null;
        }
    }
} elseif (!$template_id) {
    $needs_template = true;
}

function statusBadgeClass($status) {
    switch (strtoupper($status ?? '')) {
        case 'APPROVED':
            return 'bg-emerald-50 text-emerald-700 border border-emerald-200';
        case 'PENDING':
            return 'bg-amber-50 text-amber-700 border border-amber-200';
        case 'REJECTED':
            return 'bg-red-50 text-red-700 border border-red-200';
        default:
            return 'bg-slate-50 text-slate-700 border border-slate-200';
    }
}

$SECTION_TITLE = 'Envío masivo';
$SECTION_SUBTITLE = 'Envía una plantilla aprobada a un segmento de contactos.';

ob_start();
?>
<script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: {
                            50: '#f0fdf4',
                            100: '#dcfce7',
                            500: '#22c55e',
                            600: '#16a34a',
                            700: '#15803d'
                        }
                    },
                    boxShadow: {
                        soft: '0 6px 20px rgba(15, 23, 42, 0.06)',
                        panel: '0 10px 30px rgba(15, 23, 42, 0.08)'
                    }
                }
            }
        }
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/toastify-js/src/toastify.min.css">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="templates/assets/css/masivo.css">

    <style>
        html, body {
            overflow-x: hidden;
            font-family: 'Poppins', sans-serif;
        }

        .select2-container {
            width: 100% !important;
        }

        .select2-container .select2-selection--multiple {
            min-height: 54px;
            border-radius: 16px !important;
            border: 1px solid rgb(226 232 240) !important;
            padding: 8px 10px !important;
            background: white !important;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
        }

        .select2-container--default .select2-selection--multiple .select2-selection__choice {
            background: rgb(240 253 244) !important;
            border: 1px solid rgb(187 247 208) !important;
            color: rgb(21 128 61) !important;
            border-radius: 9999px !important;
            padding: 4px 10px !important;
            font-size: 12px;
            font-weight: 600;
        }

        .select2-dropdown {
            border-radius: 16px !important;
            border: 1px solid rgb(226 232 240) !important;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.08);
        }

        .custom-scroll::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }

        .custom-scroll::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 999px;
        }

        .custom-scroll::-webkit-scrollbar-track {
            background: #f8fafc;
        }
    </style>
<?php
$SECTION_HEAD = ob_get_clean();
?>

<div class="section-root bg-slate-50 text-slate-800">
<div class="w-full px-3 sm:px-4 lg:px-5 py-4">
        <div class="mb-4">
            <nav class="flex items-center text-sm text-slate-500 gap-2 flex-wrap">
                <a href="dashboard.php?section=templates" class="hover:text-slate-700 transition">
                    <i class="bi bi-grid me-1"></i>Plantillas
                </a>
                <span>/</span>
                <span class="text-slate-700 font-medium">Envío masivo</span>
            </nav>
        </div>

        <?php if ($needs_template): ?>
            <div class="rounded-3xl border border-emerald-100 bg-white px-6 py-12 text-center shadow-soft">
                <div class="w-16 h-16 mx-auto rounded-2xl bg-emerald-50 text-emerald-600 border border-emerald-100 flex items-center justify-center mb-4">
                    <i class="bi bi-send-check text-2xl"></i>
                </div>
                <h2 class="text-xl font-semibold text-slate-900">Elige una plantilla para enviar</h2>
                <p class="text-sm text-slate-500 mt-2 max-w-md mx-auto">
                    El envío masivo parte de una plantilla aprobada. Selecciona una en el listado de plantillas y abre su envío masivo.
                </p>
                <a href="dashboard.php?section=templates"
                   class="inline-flex items-center gap-2 mt-5 px-5 py-2.5 rounded-xl bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700 transition">
                    <i class="bi bi-grid"></i> Ir a plantillas
                </a>
            </div>
        <?php elseif ($error_message): ?>
            <div class="rounded-2xl border border-red-200 bg-red-50 text-red-700 px-5 py-4 shadow-soft">
                <div class="flex items-start gap-3">
                    <i class="bi bi-exclamation-triangle-fill text-red-500 text-lg"></i>
                    <div><?php echo $error_message; ?></div>
                </div>
            </div>
        <?php elseif ($template): ?>

            <!-- HERO DE PLANTILLA -->
            <div class="relative overflow-hidden bg-gradient-to-br from-emerald-700 via-emerald-600 to-green-500 rounded-3xl shadow-panel px-6 py-7 mb-5 text-white">
                <div class="absolute -top-20 -right-16 w-64 h-64 bg-white/10 rounded-full"></div>
                <div class="absolute -bottom-24 -left-8 w-56 h-56 bg-emerald-400/20 rounded-full"></div>

                <div class="relative flex flex-col md:flex-row md:items-center md:justify-between gap-5">
                    <div class="min-w-0">
                        <a href="dashboard.php?section=templates" class="inline-flex items-center gap-1 text-sm font-medium text-emerald-100 hover:text-white transition">
                            <i class="bi bi-arrow-left"></i> Volver a plantillas
                        </a>
                        <h1 class="text-2xl font-bold mt-2 break-words leading-8"><?php echo htmlspecialchars($template['name']); ?></h1>
                        <p class="text-emerald-50 text-sm mt-1 break-words">
                            <?php echo !empty($template['body']) ? htmlspecialchars(mb_strimwidth($template['body'], 0, 200, '...')) : 'Sin cuerpo definido'; ?>
                        </p>
                        <div class="flex flex-wrap items-center gap-2 mt-3">
                            <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold bg-white/20 text-white border border-white/30 backdrop-blur-sm">
                                <?php echo htmlspecialchars($template['status']); ?>
                            </span>
                            <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold bg-white/15 text-white border border-white/25">
                                <?php echo htmlspecialchars($template['category']); ?>
                            </span>
                            <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold bg-white/15 text-white border border-white/25">
                                <?php echo htmlspecialchars($template['language']); ?>
                            </span>
                        </div>
                    </div>

                    <div class="shrink-0">
                        <div class="bg-white/15 border border-white/25 rounded-2xl px-5 py-3 text-center backdrop-blur-sm">
                            <div class="text-2xl font-bold"><?php echo (int)($template['messages_sent'] ?? 0); ?></div>
                            <div class="text-xs text-emerald-50 font-medium">Envios previos</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start">
                <!-- IZQUIERDA -->
                <div class="xl:col-span-7 space-y-5">
                    <div class="bg-white rounded-3xl border border-slate-200 shadow-soft overflow-hidden">
                        <div class="px-5 lg:px-6 py-4 border-b border-slate-100 bg-gradient-to-r from-white to-slate-50">
                            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
                                <div>
                                    <h2 class="text-xl font-semibold text-slate-900">Configurar envío masivo</h2>
                                    <p class="text-sm text-slate-500 mt-1">
                                        Filtra por etiquetas, valida destinatarios y ejecuta la campaña desde este panel.
                                    </p>
                                </div>
                                <div class="inline-flex items-center gap-2 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 px-3 py-1.5 text-xs font-semibold">
                                    <i class="bi bi-lightning-charge-fill"></i>
                                    Modo campaña
                                </div>
                            </div>
                        </div>

                        <div class="p-5 lg:p-6">
                            <form id="bulk-send-form" class="space-y-6">
                                <input type="hidden" id="template_id" value="<?php echo htmlspecialchars($template['id']); ?>">

                                <div>
                                    <label for="label-select" class="block text-base font-semibold text-slate-800 mb-3">
                                        1. Selecciona las etiquetas destino
                                    </label>

                                    <select
                                        id="label-select"
                                        multiple="multiple"
                                        data-placeholder="Escribe o selecciona etiquetas..."
                                    >
                                        <?php foreach ($allLabels as $label): ?>
                                            <option value="<?php echo htmlspecialchars($label); ?>"><?php echo htmlspecialchars($label); ?></option>
                                        <?php endforeach; ?>
                                    </select>

                                    <p class="mt-3 text-sm text-slate-500">
                                        Elige una o varias etiquetas para construir automáticamente la audiencia de la campaña.
                                    </p>
                                </div>

                                <div id="contact-list-container" class="hidden">
                                    <div class="rounded-2xl border border-slate-200 bg-slate-50/80 p-4 lg:p-5">
                                        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-4">
                                            <div>
                                                <h3 class="text-base font-semibold text-slate-900">2. Revisa los contactos encontrados</h3>
                                                <p class="text-sm text-slate-500">Puedes desmarcar destinatarios antes de iniciar el envío.</p>
                                            </div>

                                            <div class="flex flex-wrap items-center gap-3">
                                                <label for="select-all-contacts" class="inline-flex items-center gap-2 text-sm font-medium text-slate-700 cursor-pointer">
                                                    <input
                                                        class="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                                                        type="checkbox"
                                                        value=""
                                                        id="select-all-contacts"
                                                        checked
                                                    >
                                                    Seleccionar todos
                                                </label>

                                                <span class="inline-flex items-center rounded-full bg-white border border-slate-200 px-3 py-1 text-sm font-medium text-slate-700 shadow-sm">
                                                    <span id="contact-count">0</span>&nbsp;contactos
                                                </span>
                                            </div>
                                        </div>

                                        <div id="loading-indicator" class="hidden rounded-2xl border border-slate-200 bg-white p-5 text-center mb-4">
                                            <div class="inline-flex items-center justify-center w-10 h-10 rounded-full bg-emerald-100 text-emerald-600 mb-2">
                                                <i class="bi bi-arrow-repeat animate-spin text-lg"></i>
                                            </div>
                                            <p class="text-sm text-slate-600 mb-0">Cargando contactos asociados...</p>
                                        </div>

                                        <div class="rounded-2xl border border-slate-200 overflow-hidden bg-white shadow-sm">
                                            <div class="grid grid-cols-12 gap-2 px-4 py-3 bg-slate-100/80 border-b border-slate-200 text-xs font-semibold uppercase tracking-wide text-slate-500">
                                                <div class="col-span-1">Sel</div>
                                                <div class="col-span-5">Nombre</div>
                                                <div class="col-span-4">Teléfono</div>
                                                <div class="col-span-2 text-right">ID</div>
                                            </div>

                                            <div id="contact-list" class="max-h-[420px] overflow-y-auto divide-y divide-slate-100 custom-scroll">
                                                <div class="p-6 text-center text-slate-400 text-sm" id="no-contacts-message">
                                                    No se han encontrado contactos para las etiquetas seleccionadas.
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="pt-1">
                                    <button
                                        type="button"
                                        id="send-button"
                                        class="w-full inline-flex items-center justify-center gap-2 rounded-2xl bg-gradient-to-r from-emerald-600 to-green-500 text-white px-5 py-4 font-semibold shadow-lg shadow-emerald-100 transition hover:from-emerald-700 hover:to-green-600 disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:from-emerald-600 disabled:hover:to-green-500"
                                        disabled
                                    >
                                        <i class="bi bi-send-fill"></i>
                                        Lanzar campaña a <span id="selected-count">0</span> contactos
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- DERECHA -->
                <div class="xl:col-span-5 space-y-5">
                    <div class="bg-white rounded-3xl border border-slate-200 shadow-soft overflow-hidden">
                        <div class="px-5 py-4 border-b border-slate-100">
                            <h2 class="text-lg font-semibold text-slate-900">Resumen</h2>
                        </div>

                        <div class="p-5 space-y-3">
                            <div class="rounded-2xl bg-slate-50 border border-slate-200 p-4">
                                <div class="text-xs uppercase tracking-wide text-slate-500 font-semibold mb-1">Nombre</div>
                                <div class="font-semibold text-slate-900 break-words"><?php echo htmlspecialchars($template['name']); ?></div>
                            </div>

                            <div class="grid grid-cols-2 gap-3">
                                <div class="rounded-2xl bg-slate-50 border border-slate-200 p-4">
                                    <div class="text-xs uppercase tracking-wide text-slate-500 font-semibold mb-1">Estado</div>
                                    <div class="font-semibold text-slate-900 text-sm"><?php echo htmlspecialchars($template['status']); ?></div>
                                </div>
                                <div class="rounded-2xl bg-slate-50 border border-slate-200 p-4">
                                    <div class="text-xs uppercase tracking-wide text-slate-500 font-semibold mb-1">Idioma</div>
                                    <div class="font-semibold text-slate-900 text-sm"><?php echo htmlspecialchars($template['language']); ?></div>
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-3">
                                <div class="rounded-2xl bg-slate-50 border border-slate-200 p-4">
                                    <div class="text-xs uppercase tracking-wide text-slate-500 font-semibold mb-1">Seleccionados</div>
                                    <div class="text-2xl font-bold text-emerald-600" id="selected-count-card">0</div>
                                </div>
                                <div class="rounded-2xl bg-slate-50 border border-slate-200 p-4">
                                    <div class="text-xs uppercase tracking-wide text-slate-500 font-semibold mb-1">Disponibles</div>
                                    <div class="text-2xl font-bold text-slate-800" id="contact-count-card">0</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white rounded-3xl border border-slate-200 shadow-soft overflow-hidden">
                        <div class="px-5 py-4 border-b border-slate-100 bg-gradient-to-r from-white to-slate-50">
                            <h2 class="text-lg font-semibold text-slate-900">Vista previa</h2>
                            <p class="text-sm text-slate-500 mt-1">Así se verá el mensaje en el chat del destinatario.</p>
                        </div>

                        <div class="p-5">
                            <div class="preview-phone-frame">
                                <div class="preview-phone-screen">
                                    <div class="preview-phone-screen-header">
                                        <div class="preview-phone-avatar">W</div>
                                        <div class="min-w-0">
                                            <div class="preview-phone-screen-title">WhatsApp Business</div>
                                            <div class="preview-phone-screen-sub">encriptado</div>
                                        </div>
                                    </div>
                                    <div class="preview-phone-screen-body">
                                        <div class="preview-bubble">
                                            <?php
                                            $headerType = strtoupper((string)($template['header_type'] ?? ''));
                                            $headerText = (string)($template['header_content'] ?? '');
                                            $headerMediaUrl = $headerType === 'IMAGE'
                                                ? (function_exists('media_url_if_exists') ? media_url_if_exists($template['header_image_url'] ?? '') : (string)($template['header_image_url'] ?? ''))
                                                : (string)($template['header_content'] ?? $template['header_image_url'] ?? '');
                                            $footerText = (string)($template['footer'] ?? '');
                                            $bodyText = (string)($template['body'] ?? '');
                                            $previewBody = preg_replace('/\{\{\s*(\d+)\s*\}\}/', '<span class="preview-var">${1}</span>', $bodyText);
                                            $buttons = is_array($template['buttons'] ?? null) ? $template['buttons'] : [];
                                            ?>
                                            <?php if ($headerType === 'TEXT' && $headerText): ?>
                                                <div class="preview-bubble-header"><?php echo htmlspecialchars($headerText); ?></div>
                                            <?php elseif ($headerType === 'IMAGE' && $headerMediaUrl): ?>
                                                <div class="preview-bubble-header preview-bubble-header-media">
                                                    <img src="<?php echo htmlspecialchars($headerMediaUrl); ?>" alt="Header" class="preview-bubble-image">
                                                </div>
                                            <?php elseif ($headerType === 'VIDEO' && $headerMediaUrl): ?>
                                                <div class="preview-bubble-header preview-bubble-header-media preview-bubble-media-placeholder">
                                                    <i class="bi bi-camera-reels"></i>
                                                    <span>Video</span>
                                                </div>
                                            <?php elseif ($headerType === 'DOCUMENT' && $headerMediaUrl): ?>
                                                <div class="preview-bubble-header preview-bubble-header-media preview-bubble-media-placeholder">
                                                    <i class="bi bi-file-earmark-pdf"></i>
                                                    <span>Documento</span>
                                                </div>
                                            <?php endif; ?>
                                            <?php if (!empty($previewBody)): ?>
                                                <div class="preview-bubble-body"><?php echo $previewBody; ?></div>
                                            <?php endif; ?>
                                            <?php if (!empty($footerText)): ?>
                                                <div class="preview-bubble-footer"><?php echo htmlspecialchars($footerText); ?></div>
                                            <?php endif; ?>
                                            <?php if (!empty($buttons)): ?>
                                                <div class="preview-buttons">
                                                    <?php foreach ($buttons as $btn): ?>
                                                        <?php
                                                        $bType = strtoupper((string)($btn['type'] ?? ''));
                                                        $bText = (string)($btn['text'] ?? '');
                                                        if ($bText === '') { continue; }
                                                        if ($bType === 'QUICK_REPLY') {
                                                            echo '<div class="preview-quick-reply">' . htmlspecialchars($bText) . '</div>';
                                                        } else {
                                                            echo '<div class="preview-url-btn">' . htmlspecialchars($bText) . '</div>';
                                                        }
                                                        ?>
                                                    <?php endforeach; ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- REGISTRO DE ENVÍOS -->
                    <div class="bg-white rounded-3xl border border-slate-200 shadow-soft overflow-hidden">
                        <div class="px-5 py-4 border-b border-slate-100 bg-gradient-to-r from-white to-slate-50">
                            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                                <div>
                                    <h2 class="text-lg font-semibold text-slate-900">Registro de envíos</h2>
                                    <p class="text-sm text-slate-500 mt-1">Monitorea el progreso en tiempo real de cada contacto.</p>
                                </div>

                                <div class="flex items-center gap-3">
                                    <button type="button" id="clear-status-btn" class="btn btn-sm btn-outline-secondary">
                                        <i class="bi bi-trash"></i> Limpiar
                                    </button>

                                    <span class="inline-flex items-center gap-2 rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-600">
                                        <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                                        Tiempo real
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="p-5">
                            <div id="status-log" class="rounded-2xl bg-slate-950 text-slate-200 border border-slate-800 p-4 text-sm font-mono max-h-[360px] overflow-y-auto leading-6 shadow-inner custom-scroll">
                                <p class="text-slate-400 mb-0">El estado de los envíos aparecerá aquí...</p>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-3xl border border-slate-200 bg-white shadow-soft p-5">
                        <div class="flex items-start gap-3">
                            <div class="h-10 w-10 rounded-full bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                                <i class="bi bi-info-circle"></i>
                            </div>
                            <div>
                                <h3 class="font-semibold text-slate-900 mb-1">Recomendación</h3>
                                <p class="text-sm text-slate-500 leading-6">
                                    Verifica primero una campaña de prueba con pocos contactos antes de lanzar el envío completo.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/jquery@3.6.0/dist/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/toastify-js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <script>
        $(document).ready(function() {
            const apiUrl = <?php echo json_encode(app_base_path() . '/backend/routes/api.php'); ?>;
            const templateId = $('#template_id').val();
            const $labelSelect = $('#label-select');
            const $contactListContainer = $('#contact-list-container');
            const $contactList = $('#contact-list');
            const $selectAllCheckbox = $('#select-all-contacts');
            const $sendButton = $('#send-button');
            const $statusLog = $('#status-log');
            const $clearStatusBtn = $('#clear-status-btn');
            const $contactCountSpan = $('#contact-count');
            const $selectedCountSpan = $('#selected-count');
            const $selectedCountCard = $('#selected-count-card');
            const $contactCountCard = $('#contact-count-card');
            const $loadingIndicator = $('#loading-indicator');

            $clearStatusBtn.on('click', function() {
                $('#status-log').empty();
                $('#status-log').append(`<p class="text-slate-400 mb-0">El estado de los envíos aparecerá aquí...</p>`);
            });

            if ($labelSelect.length) {
                $labelSelect.select2({
                    width: '100%',
                    placeholder: $labelSelect.data('placeholder'),
                    closeOnSelect: false
                });
            }

            function showToast(message, type = 'info') {
                let backgroundColor;
                switch (type) {
                    case 'success':
                        backgroundColor = 'linear-gradient(to right, #059669, #10b981)';
                        break;
                    case 'error':
                        backgroundColor = 'linear-gradient(to right, #dc2626, #ef4444)';
                        break;
                    case 'warning':
                        backgroundColor = 'linear-gradient(to right, #d97706, #f59e0b)';
                        break;
                    default:
                        backgroundColor = 'linear-gradient(to right, #2563eb, #06b6d4)';
                }

                Toastify({
                    text: message,
                    duration: 3500,
                    gravity: "top",
                    position: "right",
                    style: { background: backgroundColor },
                    stopOnFocus: true
                }).showToast();
            }

            function updateSendButtonState() {
                const selectedCount = $contactList.find('.contact-checkbox:checked').length;
                $selectedCountSpan.text(selectedCount);
                $selectedCountCard.text(selectedCount);

                if (selectedCount > 0) {
                    $sendButton.prop('disabled', false);
                    $sendButton.find('i').removeClass('bi-slash-circle').addClass('bi-send-fill');
                } else {
                    $sendButton.prop('disabled', true);
                    $sendButton.find('i').removeClass('bi-send-fill').addClass('bi-slash-circle');
                }
            }

            $labelSelect.on('change', function() {
                const selectedLabels = $(this).val();

                $contactList.empty();
                $contactListContainer.addClass('hidden');
                $sendButton.prop('disabled', true);
                $selectedCountSpan.text(0);
                $selectedCountCard.text(0);
                $contactCountSpan.text(0);
                $contactCountCard.text(0);
                $selectAllCheckbox.prop('checked', false);

                if (selectedLabels && selectedLabels.length > 0) {
                    $contactListContainer.removeClass('hidden');
                    $loadingIndicator.removeClass('hidden');

                    $.ajax({
                        url: `${apiUrl}?path=contacts/by-label`,
                        method: 'GET',
                        data: {
                            labels: selectedLabels.join(',')
                        },
                        dataType: 'json',
                        success: function(response) {
                            $loadingIndicator.addClass('hidden');

                            if (response.status === 'success' && response.data && response.data.length > 0) {
                                $contactList.empty();

                                response.data.forEach(contact => {
                                    const safeName = contact.name || 'Sin Nombre';
                                    const safePhone = contact.phone || 'Sin Teléfono';

                                    const listItem = `
                                        <label class="grid grid-cols-12 gap-2 items-center px-4 py-3 hover:bg-slate-50 transition cursor-pointer">
                                            <div class="col-span-1">
                                                <input
                                                    class="contact-checkbox h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                                                    type="checkbox"
                                                    value="${contact.id}"
                                                    data-name="${String(safeName).replace(/"/g, '&quot;')}"
                                                    data-phone="${String(safePhone).replace(/"/g, '&quot;')}"
                                                    checked
                                                >
                                            </div>
                                            <div class="col-span-5 min-w-0">
                                                <div class="font-medium text-slate-900 truncate">${safeName}</div>
                                                <div class="text-xs text-slate-400 truncate">${contact.labels || ''}</div>
                                            </div>
                                            <div class="col-span-4 min-w-0">
                                                <div class="text-sm text-slate-600 truncate">${safePhone}</div>
                                            </div>
                                            <div class="col-span-2 text-right text-xs text-slate-400 truncate">
                                                ${contact.id}
                                            </div>
                                        </label>`;
                                    $contactList.append(listItem);
                                });

                                $contactCountSpan.text(response.data.length);
                                $contactCountCard.text(response.data.length);
                                $selectAllCheckbox.prop('checked', true);
                            } else if (response.status === 'success') {
                                $contactList.html(`
                                    <div class="p-6 text-center text-slate-400 text-sm">
                                        No se encontraron contactos para las etiquetas seleccionadas.
                                    </div>
                                `);
                            } else {
                                showToast('Error al cargar contactos: ' + (response.message || 'Error desconocido'), 'error');
                                $contactList.html(`
                                    <div class="p-6 text-center text-red-500 text-sm">
                                        Error al cargar contactos.
                                    </div>
                                `);
                            }

                            updateSendButtonState();
                        },
                        error: function(jqXHR, textStatus, errorThrown) {
                            $loadingIndicator.addClass('hidden');
                            showToast('Error de red o servidor al cargar contactos.', 'error');
                            console.error("AJAX Error:", textStatus, errorThrown, jqXHR.responseText);

                            $contactList.html(`
                                <div class="p-6 text-center text-red-500 text-sm">
                                    Error de red al cargar contactos.
                                </div>
                            `);

                            updateSendButtonState();
                        }
                    });
                } else {
                    $contactListContainer.addClass('hidden');
                }
            });

            $selectAllCheckbox.on('change', function() {
                const isChecked = $(this).prop('checked');
                $contactList.find('.contact-checkbox').prop('checked', isChecked);
                updateSendButtonState();
            });

            $contactList.on('change', '.contact-checkbox', function() {
                const totalCheckboxes = $contactList.find('.contact-checkbox').length;
                const checkedCheckboxes = $contactList.find('.contact-checkbox:checked').length;
                $selectAllCheckbox.prop('checked', totalCheckboxes > 0 && totalCheckboxes === checkedCheckboxes);
                updateSendButtonState();
            });

            $sendButton.on('click', async function() {
                const $button = $(this);
                const selectedContacts = $contactList.find('.contact-checkbox:checked');

                if (selectedContacts.length === 0) {
                    showToast('Debes seleccionar al menos un contacto.', 'warning');
                    return;
                }

                $button.prop('disabled', true).html(`
                    <span class="inline-flex items-center gap-2">
                        <i class="bi bi-arrow-repeat animate-spin"></i>
                        Ejecutando campaña...
                    </span>
                `);

                $statusLog.html(`<p class="text-sky-300">[${new Date().toLocaleTimeString()}] Iniciando campaña...</p>`);

                let successCount = 0;
                let errorCount = 0;

                for (let i = 0; i < selectedContacts.length; i++) {
                    const checkbox = selectedContacts[i];
                    const contactId = $(checkbox).val();
                    const contactName = $(checkbox).data('name');
                    const contactPhone = $(checkbox).data('phone');
                    const logLineId = `log-${contactId}-${Date.now()}-${i}`;

                    $statusLog.append(`
                        <div id="${logLineId}" class="mb-2">
                            <span class="text-slate-500">[${new Date().toLocaleTimeString()}]</span>
                            <span class="text-amber-300">[Enviando]</span>
                            ${contactName} (${contactPhone})
                        </div>
                    `);
                    $statusLog.scrollTop($statusLog[0].scrollHeight);

                    try {
                        const response = await $.ajax({
                            url: `${apiUrl}?path=templates/send-to-contact`,
                            method: 'POST',
                            data: {
                                template_id: templateId,
                                contact_id: contactId
                            },
                            dataType: 'json'
                        });

                        if (response.status === 'success') {
                            $(`#${logLineId}`).html(`
                                <span class="text-slate-500">[${new Date().toLocaleTimeString()}]</span>
                                <span class="text-emerald-400 font-bold">[OK]</span>
                                ${contactName} (${contactPhone})
                            `);
                            successCount++;
                        } else {
                            $(`#${logLineId}`).html(`
                                <span class="text-slate-500">[${new Date().toLocaleTimeString()}]</span>
                                <span class="text-red-400 font-bold">[ERROR]</span>
                                ${contactName} (${contactPhone}) - ${response.message || 'Error desconocido'}
                            `);
                            errorCount++;
                        }
                    } catch (error) {
                        console.error("AJAX Error on send:", error.statusText, error.responseText);
                        $(`#${logLineId}`).html(`
                            <span class="text-slate-500">[${new Date().toLocaleTimeString()}]</span>
                            <span class="text-red-400 font-bold">[RED/SERVIDOR]</span>
                            ${contactName} (${contactPhone}) - ${error.statusText || 'Fallo en la comunicación'}
                        `);
                        errorCount++;
                    }

                    $statusLog.scrollTop($statusLog[0].scrollHeight);
                }

                $statusLog.append(`
                    <hr class="my-3 border-slate-700">
                    <p class="font-bold text-slate-100">
                        [${new Date().toLocaleTimeString()}] Campaña finalizada: ${successCount} enviados correctamente, ${errorCount} con errores.
                    </p>
                `);
                $statusLog.scrollTop($statusLog[0].scrollHeight);

                $button.prop('disabled', false).html(`
                    <i class="bi bi-send-fill"></i>
                    Lanzar campaña a <span id="selected-count">${selectedContacts.length}</span> contactos
                `);

                updateSendButtonState();

                showToast(
                    `Envío completado. Éxitos: ${successCount}, Errores: ${errorCount}`,
                    (errorCount > 0 ? 'warning' : 'success')
                );
            });
        });
    </script>
</div>
