<?php
/**
 * Panel principal · Plataforma WhatsApp
 * Diseñada por David Ortiz Agencia
 *
 * Único punto de entrada del panel. Cada módulo vive en su propia carpeta,
 * pero se renderiza aquí dentro según ?section=chat|contacts|...
 * No se usan iframes.
 */
define('ROOT_PATH', realpath(__DIR__ . '/..'));

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once ROOT_PATH . '/backend/config/db.php';
require_once ROOT_PATH . '/backend/src/Auth.php';

$auth = new Auth();
if (!$auth->isLoggedIn()) {
    header('Location: login.php');
    exit();
}

$userPermissions = $auth->getUserPermissions();
$username = $auth->getUsername();
$username = htmlspecialchars($username);
$userInitial = strtoupper(mb_substr(trim($username), 0, 1));

$isAdminUser = false;
try {
    $pdoDash = getDBConnection();
    if ($pdoDash && isset($_SESSION['user_id'])) {
        $stmtAdmin = $pdoDash->prepare("SELECT is_admin FROM users WHERE id = ? LIMIT 1");
        $stmtAdmin->execute([(int)$_SESSION['user_id']]);
        $isAdminUser = ((int)$stmtAdmin->fetchColumn() === 1);
    }
} catch (Exception $e) {
    $isAdminUser = false;
}

$basePath = rtrim(app_base_path(), '/');

/* ------------------------------------------------------------
   Registro de secciones
   ------------------------------------------------------------ */
$sections = [
    'inicio' => [
        'label'    => 'Inicio rápido',
        'title'    => 'Inicio rápido',
        'subtitle' => 'Resumen operativo de conversaciones, plantillas y campañas.',
        'icon'     => 'fas fa-house',
        'view'     => 'sections/inicio.php',
        'perm'     => null,
        'group'    => 'Principal',
    ],
    'chat' => [
        'label'    => 'Chat',
        'title'    => 'Chat',
        'subtitle' => 'Conversaciones de WhatsApp en tiempo real.',
        'icon'     => 'fas fa-comments',
        'view'     => 'sections/chat.php',
        'perm'     => 'chat',
        'group'    => 'Principal',
        'flush'    => true,
    ],
    'contacts' => [
        'label'    => 'Contactos',
        'title'    => 'Contactos',
        'subtitle' => 'Base de contactos, etiquetas y segmentos.',
        'icon'     => 'fas fa-address-book',
        'view'     => 'sections/contacts.php',
        'perm'     => 'contacts',
        'group'    => 'Principal',
    ],
    'templates' => [
        'label'    => 'Plantillas',
        'title'    => 'Plantillas',
        'subtitle' => 'Plantillas aprobadas por Meta, calidad y estado.',
        'icon'     => 'fas fa-copy',
        'view'     => 'sections/templates.php',
        'perm'     => 'templates',
        'group'    => 'Gestión',
    ],
    'masivo' => [
        'label'    => 'Envíos masivos',
        'title'    => 'Envío masivo',
        'subtitle' => 'Envía una plantilla aprobada a un segmento de contactos.',
        'icon'     => 'fas fa-paper-plane',
        'view'     => 'sections/masivo.php',
        'perm'     => 'templates',
        'group'    => 'Gestión',
        'hidden'   => true,
    ],
    'reportes' => [
        'label'    => 'Reportes',
        'title'    => 'Reportes de campañas',
        'subtitle' => 'Entregas, lecturas y clics sincronizados con Meta.',
        'icon'     => 'fas fa-chart-pie',
        'view'     => 'sections/reportes.php',
        'perm'     => 'templates',
        'group'    => 'Gestión',
    ],
    'robots' => [
        'label'    => 'Robots',
        'title'    => 'Robots',
        'subtitle' => 'Flujos automáticos, historial y entrenamiento.',
        'icon'     => 'fas fa-robot',
        'view'     => 'sections/robots.php',
        'perm'     => 'robots',
        'group'    => 'Gestión',
    ],
    'embudos' => [
        'label'    => 'Embudos',
        'title'    => 'Embudos',
        'subtitle' => 'Del primer mensaje al asesor: robot, preguntas y entregas.',
        'icon'     => 'fas fa-filter',
        'view'     => 'sections/embudos.php',
        'perm'     => null,
        'group'    => 'Gestión',
    ],
    'equipo' => [
        'label'    => 'Equipo',
        'title'    => 'Equipo',
        'subtitle' => 'Usuarios, roles y permisos por módulo.',
        'icon'     => 'fas fa-users',
        'view'     => 'sections/equipo.php',
        'perm'     => null,
        'group'    => 'Administración',
    ],
    'exportar-db' => [
        'label'    => 'Exportar BD',
        'title'    => 'Exportar base de datos',
        'subtitle' => 'Descarga una copia SQL de las tablas que elijas.',
        'icon'     => 'fas fa-database',
        'view'     => 'sections/exportar_db.php',
        'perm'     => null,
        'group'    => 'Administración',
        'admin_only' => true,
    ],
];

/* Alias heredados */
$aliases = ['reposts' => 'inicio', 'reportes' => 'reportes', 'templates' => 'templates'];
$requested = isset($_GET['section']) ? strtolower(trim((string)$_GET['section'])) : 'inicio';
$sectionKey = $aliases[$requested] ?? $requested;

if (!isset($sections[$sectionKey])) {
    $sectionKey = 'inicio';
}

$active = $sections[$sectionKey];

function pw_can_access(array $section, array $permissions): bool
{
    return $section['perm'] === null || !empty($permissions[$section['perm']]);
}

$hasAccess = pw_can_access($active, $userPermissions);
if (!empty($active['admin_only']) && empty($isAdminUser)) {
    $hasAccess = false;
}

/* ------------------------------------------------------------
   Render del módulo (capturado para inyectar sus estilos en <head>)
   ------------------------------------------------------------ */
$sectionHtml = '';
$sectionHead = '';
$sectionError = null;

if ($hasAccess) {
    $viewFile = __DIR__ . '/' . $active['view'];
    if (is_file($viewFile)) {
        $SECTION_TITLE = $active['title'];
        $SECTION_SUBTITLE = $active['subtitle'];

        ob_start();
        try {
            require $viewFile;
            $sectionHtml = ob_get_clean();
        } catch (Throwable $e) {
            ob_end_clean();
            $sectionError = $e->getMessage();
            error_log('Error cargando la sección ' . $sectionKey . ': ' . $e->getMessage());
        }

        $sectionHead = $SECTION_HEAD ?? '';
    } else {
        $sectionError = 'No se encontró la vista del módulo.';
    }
}

/* Agrupación de la navegación */
$navGroups = [];
foreach ($sections as $key => $sec) {
    if (!empty($sec['hidden'])) {
        continue;
    }
    if (!empty($sec['admin_only']) && empty($isAdminUser)) {
        continue;
    }
    $navGroups[$sec['group']][] = ['key' => $key] + $sec;
}

$currentTitle = $hasAccess ? $active['title'] : 'Acceso restringido';
$currentSubtitle = $hasAccess ? $active['subtitle'] : 'Tu usuario no tiene permisos para este módulo.';
$isFlush = !empty($active['flush']) && $hasAccess && $sectionError === null;

header('Content-Type: text/html; charset=UTF-8');
$basePath = $basePath ?? app_base_path();
$sectionUrlMap = [
    'inicio' => $basePath . '/frontend/',
    'chat' => $basePath . '/frontend/chat/',
    'contacts' => $basePath . '/frontend/contacts/',
    'templates' => $basePath . '/frontend/templates/',
    'masivo' => $basePath . '/frontend/templates/masivo.php',
    'reportes' => $basePath . '/frontend/reports/',
    'robots' => $basePath . '/frontend/robots/',
    'equipo' => $basePath . '/frontend/equipo/',
    'exportar-db' => $basePath . '/frontend/dashboard.php?section=exportar-db',
];
$panelUrl = $basePath . '/frontend/dashboard.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($currentTitle); ?> · Plataforma WhatsApp</title>
    <meta name="description" content="Plataforma WhatsApp · Diseñada por David Ortiz Agencia">
    <link rel="icon" href="<?php echo htmlspecialchars($basePath); ?>/frontend/assets/img/logo_circulo.png" type="image/png">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer">
    <link rel="stylesheet" href="<?php echo htmlspecialchars($basePath); ?>/frontend/assets/css/panel.css?v=8">

    <script>
        window.PANEL_URL = <?php echo json_encode($panelUrl); ?>;
        window.PANEL_SECTION = <?php echo json_encode($sectionKey); ?>;
        window.APP_BASE_PATH = <?php echo json_encode($basePath); ?>;
        window.API_BASE = <?php echo json_encode($basePath . '/backend/routes/api.php'); ?>;
    </script>

    <?php echo $sectionHead; ?>
</head>
<body class="panel-body">

<div class="pw-overlay" id="pwOverlay" hidden></div>

<div class="pw-app">
    <!-- ===================== SIDEBAR ===================== -->
    <aside class="pw-sidebar" id="pwSidebar" aria-label="Navegación principal">
        <a class="pw-brand" href="<?php echo htmlspecialchars($sectionUrlMap['inicio'] ?? ($basePath . '/frontend/')); ?>" aria-label="Ir al inicio rápido">
            <span class="pw-brand-plate">
                <img src="<?php echo htmlspecialchars($basePath); ?>/frontend/assets/img/logo_horizontal.png" alt="David Ortiz Agencia">
            </span>
            <img class="pw-brand-circle" src="<?php echo htmlspecialchars($basePath); ?>/frontend/assets/img/logo_circulo.png" alt="David Ortiz Agencia">
        </a>

        <nav class="pw-nav" aria-label="Módulos">
            <?php foreach ($navGroups as $groupName => $items): ?>
                <p class="pw-nav-label"><?php echo htmlspecialchars($groupName); ?></p>
                <?php foreach ($items as $item): ?>
                    <?php $allowed = pw_can_access($item, $userPermissions); ?>
                    <?php if ($allowed): ?>
                        <a class="pw-nav-link<?php echo $item['key'] === $sectionKey ? ' is-active' : ''; ?>"
                           href="<?php echo htmlspecialchars($sectionUrlMap[$item['key']] ?? ($panelUrl . '?section=' . $item['key'])); ?>"
                           data-label="<?php echo htmlspecialchars($item['label']); ?>"
                           <?php echo $item['key'] === $sectionKey ? 'aria-current="page"' : ''; ?>>
                            <span class="pw-nav-ic"><i class="<?php echo $item['icon']; ?>"></i></span>
                            <span class="pw-nav-text"><?php echo htmlspecialchars($item['label']); ?></span>
                            <?php if ($item['key'] === 'robots'): ?><span class="pw-nav-badge">Bot</span><?php endif; ?>
                        </a>
                    <?php else: ?>
                        <span class="pw-nav-link is-disabled" data-label="<?php echo htmlspecialchars($item['label']); ?>">
                            <span class="pw-nav-ic"><i class="<?php echo $item['icon']; ?>"></i></span>
                            <span class="pw-nav-text"><?php echo htmlspecialchars($item['label']); ?></span>
                        </span>
                    <?php endif; ?>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </nav>

        <div class="pw-sidebar-foot">
            <form action="<?php echo htmlspecialchars($basePath); ?>/frontend/auth_process.php" method="POST">
                <button type="submit" name="action" value="logout" class="pw-logout" data-label="Cerrar sesión">
                    <i class="fas fa-right-from-bracket"></i>
                    <span class="pw-nav-text">Cerrar sesión</span>
                </button>
            </form>
            <p class="pw-copy">&copy; <?php echo date('Y'); ?> Plataforma WhatsApp<br><strong>David Ortiz Agencia</strong></p>
        </div>
    </aside>

    <!-- ===================== CONTENIDO ===================== -->
    <div class="pw-main">
        <header class="pw-header">
            <div class="pw-header-left">
                <button type="button" class="pw-icon-btn" id="pwMobileToggle" aria-label="Abrir menú">
                    <i class="fas fa-bars"></i>
                </button>
                <button type="button" class="pw-icon-btn" id="pwDesktopToggle" aria-label="Contraer menú" aria-expanded="true">
                    <i class="fas fa-bars-staggered"></i>
                </button>
                <div class="pw-header-title" style="display:none;">
                    <h1><?php echo htmlspecialchars($currentTitle); ?></h1>
                    <p><?php echo htmlspecialchars($currentSubtitle); ?></p>
                </div>
            </div>

            <div class="pw-header-right">
                <span class="pw-header-chip">
                    <span class="dot"></span> Meta Cloud API
                </span>
                <div class="pw-user">
                    <span class="pw-avatar" aria-hidden="true"><?php echo htmlspecialchars($userInitial); ?></span>
                    <span class="pw-user-meta">
                        <strong><?php echo $username; ?></strong>
                        <span>Usuario autenticado</span>
                    </span>
                </div>
            </div>
        </header>

        <main class="pw-content<?php echo $isFlush ? ' pw-content--flush' : ''; ?>" id="pwContent">
            <div class="pw-section<?php echo $isFlush ? ' pw-section--full' : ''; ?>">
                <?php if ($sectionError !== null): ?>
                    <div class="pw-empty" style="padding:72px 24px;">
                        <div class="pw-empty-ic"><i class="fas fa-triangle-exclamation"></i></div>
                        <strong>No fue posible cargar el módulo</strong>
                        <span><?php echo htmlspecialchars($sectionError); ?></span>
                    </div>
                <?php elseif (!$hasAccess): ?>
                    <div class="pw-empty" style="padding:72px 24px;">
                        <div class="pw-empty-ic"><i class="fas fa-lock"></i></div>
                        <strong>Acceso restringido</strong>
                        <span>Tu usuario no tiene permisos para el módulo de <?php echo htmlspecialchars($active['label']); ?>. Solicita acceso al administrador.</span>
                    </div>
                <?php else: ?>
                    <?php echo $sectionHtml; ?>
                <?php endif; ?>
            </div>
        </main>
    </div>
</div>

<script src="<?php echo htmlspecialchars($basePath); ?>/frontend/js/dashboard.js?v=8"></script>
</body>
</html>
