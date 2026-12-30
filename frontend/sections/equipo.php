<?php
/**
 * Sección: Equipo · Plataforma WhatsApp
 * Vista encapsulada por dashboard.php (sin iframes).
 */

require_once ROOT_PATH . '/backend/src/Auth.php';
require_once ROOT_PATH . '/backend/config/db.php';
$auth = new Auth();


$pdo = getDBConnection();
ensureAdvisorSchema($pdo);
$users = [];
$areas = [];
try {
    $stmt = $pdo->query("
        SELECT u.id, u.name, u.email, u.username, u.whatsapp, u.created_at, u.active,
               u.role_id, u.is_admin, a.name AS role_name,
               p.chat_access, p.contacts_access, p.templates_access, p.robots_access
        FROM users u
        LEFT JOIN user_permissions p ON p.user_id = u.id
        LEFT JOIN roles_areas a ON a.id = u.role_id
        ORDER BY u.id ASC
    ");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    error_log("Error cargando usuarios: " . $e->getMessage());
}
try {
    $areas = $pdo->query("
        SELECT a.*,
            (SELECT GROUP_CONCAT(CONCAT(u.name, ' (@', u.username, ')') SEPARATOR ', ')
             FROM users u WHERE u.role_id = a.id AND u.active = 1) AS advisors
        FROM roles_areas a
        ORDER BY a.active DESC, a.id ASC
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    error_log("Error cargando áreas: " . $e->getMessage());
}

$SECTION_TITLE = 'Equipo';
$SECTION_SUBTITLE = 'Usuarios, roles y permisos por módulo.';

ob_start();
?>
<script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<?php
$SECTION_HEAD = ob_get_clean();
?>

<div class="section-root bg-slate-50">
    <div class="pw-section-head">
        <h2 class="pw-section-head__title"><svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path d="M17.5 14.4c-.3-.2-1.8-.9-2.1-1-.3-.1-.5-.2-.7.2-.2.3-.8 1-.9 1.2-.2.2-.3.2-.6.1-1.5-.7-2.5-1.3-3.5-2.9-.3-.5.3-.5.8-1.5.1-.2 0-.4 0-.5 0-.2-.7-1.7-.9-2.3-.2-.6-.5-.5-.7-.5h-.6c-.2 0-.5.1-.8.4-.3.3-1 1-1 2.5s1.1 2.9 1.2 3.1c.2.2 2.1 3.2 5.1 4.5.7.3 1.3.5 1.7.6.7.2 1.4.2 1.9.1.6-.1 1.8-.7 2-1.4.2-.7.2-1.3.2-1.4-.1-.1-.3-.2-.6-.3zM12 2C6.5 2 2 6.5 2 12c0 1.8.5 3.4 1.3 4.9L2 22l5.3-1.3c1.4.8 3 1.2 4.7 1.2 5.5 0 10-4.5 10-10S17.5 2 12 2zm0 18c-1.5 0-2.9-.4-4.1-1.2l-.3-.2-3.1.8.8-3-.2-.3C4.4 14.9 4 13.5 4 12c0-4.4 3.6-8 8-8s8 3.6 8 8-3.6 8-8 8z"/></svg><span>Gestor de Equipo</span></h2>
        <div class="pw-section-head__actions"><button type="button" onclick="openCreateModal()" class="pw-btn-create">
                <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path d="M19 13h-6v6h-2v-6H5v-2h6V5h2v6h6v2z"/></svg>
                Nuevo Usuario
            </button></div>
    </div>
    <main class="w-full px-0 py-0">
        <div class="bg-white overflow-hidden">
            <div class="px-4 sm:px-6 lg:px-8 py-3 border-b border-slate-200" style="display:flex;flex-wrap:wrap;gap:12px;align-items:center;">
                <input id="equipoSearch" type="text" placeholder="Buscar usuario, email o WhatsApp..." class="w-full max-w-md px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500" style="flex:1 1 320px;max-width:420px;" oninput="filterEquipoTable()">
                <select id="equipoPermisoFilter" class="px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500" style="min-width:190px;" onchange="filterEquipoTable()" aria-label="Filtrar por permiso">
                    <option value="todos">Todos los permisos</option>
                    <option value="chat">Chat</option>
                    <option value="contactos">Contactos</option>
                    <option value="plantillas">Plantillas</option>
                    <option value="robots">Robots</option>
                    <option value="sin-permisos">Sin permisos</option>
                </select>
                <select id="equipoEstadoFilter" class="px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500" style="min-width:170px;" onchange="filterEquipoTable()" aria-label="Filtrar por estado">
                    <option value="todos">Todos los estados</option>
                    <option value="activo">Activos</option>
                    <option value="inactivo">Inactivos</option>
                </select>
            </div>
            <div class="overflow-x-auto px-0">
                <table class="w-full" id="equipoTable">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">ID</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Usuario</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Contacto</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Área</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Permisos</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Estado</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Fecha</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-slate-500 uppercase tracking-wider">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-slate-200" id="equipoTableBody">
                        <?php foreach ($users as $user): ?>
                        <tr class="hover:bg-slate-50 equipo-row" data-permisos="<?php echo implode(' ', array_filter([$user['chat_access'] ? 'chat' : null, $user['contacts_access'] ? 'contactos' : null, $user['templates_access'] ? 'plantillas' : null, $user['robots_access'] ? 'robots' : null])) ?: 'sin-permisos'; ?>" data-estado="<?php echo ((int)($user['active'] ?? 1) === 1) ? 'activo' : 'inactivo'; ?>">
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-mono text-slate-700"><?php echo (int)$user['id']; ?></td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center">
                                    <div class="w-10 h-10 rounded-full bg-emerald-100 flex items-center justify-center">
                                        <span class="text-emerald-700 font-medium text-sm"><?php echo strtoupper(substr($user['name'], 0, 2)); ?></span>
                                    </div>
                                    <div class="ml-4">
                                        <div class="text-sm font-medium text-slate-900">
                                            <?php echo htmlspecialchars($user['name']); ?>
                                            <?php if (!empty($user['is_admin'])): ?>
                                                <span class="ml-2 px-2 py-0.5 text-[10px] rounded-full bg-amber-50 text-amber-700 border border-amber-100">Admin</span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="text-sm text-slate-500">@<?php echo htmlspecialchars($user['username']); ?></div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-slate-900"><?php echo htmlspecialchars($user['email']); ?></div>
                                <div class="text-sm text-slate-500"><?php echo htmlspecialchars($user['whatsapp'] ?? ''); ?></div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <?php if (!empty($user['role_name'])): ?>
                                    <span class="px-2 py-1 text-xs rounded-full bg-emerald-50 text-emerald-700 border border-emerald-100"><?php echo htmlspecialchars($user['role_name']); ?></span>
                                <?php else: ?>
                                    <span class="text-xs text-slate-400">Sin área</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex flex-wrap gap-1">
                                    <?php if ($user['chat_access']): ?><span class="px-2 py-1 text-xs rounded-full bg-blue-100 text-blue-700">Chat</span><?php endif; ?>
                                    <?php if ($user['contacts_access']): ?><span class="px-2 py-1 text-xs rounded-full bg-green-100 text-green-700">Contactos</span><?php endif; ?>
                                    <?php if ($user['templates_access']): ?><span class="px-2 py-1 text-xs rounded-full bg-purple-100 text-purple-700">Plantillas</span><?php endif; ?>
                                    <?php if ($user['robots_access']): ?><span class="px-2 py-1 text-xs rounded-full bg-orange-100 text-orange-700">Robots</span><?php endif; ?>
                                    <?php if (!$user['chat_access'] && !$user['contacts_access'] && !$user['templates_access'] && !$user['robots_access']): ?><span class="text-xs text-slate-400">Sin permisos</span><?php endif; ?>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <?php if ((int)($user['active'] ?? 1) === 1): ?>
                                    <span class="px-2 py-1 text-xs rounded-full bg-green-100 text-green-700">Activo</span>
                                <?php else: ?>
                                    <span class="px-2 py-1 text-xs rounded-full bg-slate-100 text-slate-500">Inactivo</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-500">
                                <?php echo $user['created_at'] ? date('d/m/Y', strtotime($user['created_at'])) : '-'; ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                <button onclick="viewUser(<?php echo htmlspecialchars(json_encode($user), ENT_QUOTES, 'UTF-8'); ?>)" title="Ver" style="color:#2563eb;margin-right:10px;">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <button onclick="editUser(<?php echo htmlspecialchars(json_encode($user), ENT_QUOTES, 'UTF-8'); ?>)" title="Editar" style="color:#2563eb;margin-right:10px;">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button onclick="deleteUser(<?php echo (int)$user['id']; ?>, <?php echo htmlspecialchars(json_encode($user['name']), ENT_QUOTES, 'UTF-8'); ?>)" title="Borrar" style="color:#dc2626;margin-right:10px;">
                                    <i class="fas fa-trash"></i>
                                </button>
                                <?php $__activo = ((int)($user['active'] ?? 1) === 1); ?>
                                <button onclick="toggleUser(<?php echo (int)$user['id']; ?>, <?php echo $__activo ? 1 : 0; ?>)" title="<?php echo $__activo ? 'Inactivar' : 'Activar'; ?>" style="color:<?php echo $__activo ? '#6b7280' : '#198754'; ?>;">
                                    <i class="fas <?php echo $__activo ? 'fa-user-slash' : 'fa-user-check'; ?>"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <tr id="equipoEmptyRow" style="display:none;">
                            <td colspan="8" class="px-6 py-10 text-center text-sm text-slate-400">No hay usuarios que coincidan con el filtro.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <!-- Áreas / roles -->
    <section class="w-full px-0 py-0 mt-6">
        <div class="bg-white overflow-hidden rounded-xl border border-slate-200">
            <div class="px-4 sm:px-6 py-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="text-base font-semibold text-slate-900">Áreas / roles</h3>
                    <p class="text-sm text-slate-500">El robot detecta el área por palabras clave y entrega la conversación a su asesor.</p>
                </div>
                <button type="button" onclick="openAreaModal()" class="px-4 py-2 bg-emerald-600 text-white rounded-lg hover:bg-emerald-700 text-sm font-medium">
                    <i class="fas fa-plus mr-1"></i> Nueva área
                </button>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full" id="areasTable">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Área</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Palabras clave</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Asesores</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Estado</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-slate-500 uppercase tracking-wider">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-slate-200">
                        <?php if (empty($areas)): ?>
                            <tr><td colspan="5" class="px-6 py-8 text-center text-sm text-slate-400">Aún no hay áreas. Crea la primera (ej. Diseño web, Reservas, Diseño gráfico).</td></tr>
                        <?php endif; ?>
                        <?php foreach ($areas as $area): ?>
                            <tr class="hover:bg-slate-50">
                                <td class="px-6 py-4">
                                    <div class="text-sm font-medium text-slate-900"><?php echo htmlspecialchars($area['name']); ?></div>
                                    <?php if (!empty($area['description'])): ?>
                                        <div class="text-xs text-slate-500"><?php echo htmlspecialchars($area['description']); ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 text-sm text-slate-600 max-w-xs"><?php echo htmlspecialchars($area['keywords']); ?></td>
                                <td class="px-6 py-4 text-sm text-slate-600"><?php echo htmlspecialchars($area['advisors'] ?: 'Sin asesor asignado'); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <?php if ((int)$area['active'] === 1): ?>
                                        <span class="px-2 py-1 text-xs rounded-full bg-green-100 text-green-700">Activa</span>
                                    <?php else: ?>
                                        <span class="px-2 py-1 text-xs rounded-full bg-slate-100 text-slate-500">Inactiva</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                    <button onclick="editArea(<?php echo htmlspecialchars(json_encode($area), ENT_QUOTES, 'UTF-8'); ?>)" title="Editar" style="color:#2563eb;margin-right:10px;">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button onclick="deleteArea(<?php echo (int)$area['id']; ?>, <?php echo htmlspecialchars(json_encode($area['name']), ENT_QUOTES, 'UTF-8'); ?>)" title="Eliminar" style="color:#dc2626;">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <!-- Modal -->
    <div id="userModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
        <div class="bg-white rounded-xl shadow-xl max-w-md w-full mx-4 max-h-[90vh] overflow-y-auto">
            <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
                <h3 class="text-lg font-semibold text-slate-900" id="modalTitle">Nuevo Usuario</h3>
                <button onclick="closeModal()" class="text-slate-400 hover:text-slate-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form id="userForm" class="p-6 space-y-4">
                <input type="hidden" id="userId" value="">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Nombre completo</label>
                    <input type="text" id="name" required class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Usuario</label>
                    <input type="text" id="username" required class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Email</label>
                    <input type="email" id="email" required class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">WhatsApp</label>
                    <input type="text" id="whatsapp" class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
                </div>
                <div id="passwordDiv">
                    <label class="block text-sm font-medium text-slate-700 mb-1">Contraseña</label>
                    <input type="password" id="password" class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Área / rol</label>
                    <select id="role_id" class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
                        <option value="0">Sin área asignada</option>
                        <?php foreach ($areas as $area): ?>
                            <option value="<?php echo (int)$area['id']; ?>"><?php echo htmlspecialchars($area['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <p class="text-xs text-slate-500 mt-1">El robot entrega las conversaciones al asesor del área detectada.</p>
                </div>
                <div class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-3">
                    <label class="flex items-start gap-2">
                        <input type="checkbox" id="is_admin" class="mt-0.5 rounded border-amber-300 text-amber-600 focus:ring-amber-500">
                        <span>
                            <span class="block text-sm font-medium text-amber-900">Administrador</span>
                            <span class="block text-xs text-amber-700">Puede ver todas las conversaciones y reasignarlas. Los asesores solo ven las suyas y la cola de su área.</span>
                        </span>
                    </label>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-2">Permisos</label>
                    <div class="space-y-2">
                        <label class="flex items-center">
                            <input type="checkbox" id="chat_access" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                            <span class="ml-2 text-sm text-slate-700">Acceso a Chat</span>
                        </label>
                        <label class="flex items-center">
                            <input type="checkbox" id="contacts_access" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                            <span class="ml-2 text-sm text-slate-700">Acceso a Contactos</span>
                        </label>
                        <label class="flex items-center">
                            <input type="checkbox" id="templates_access" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                            <span class="ml-2 text-sm text-slate-700">Acceso a Plantillas</span>
                        </label>
                        <label class="flex items-center">
                            <input type="checkbox" id="robots_access" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                            <span class="ml-2 text-sm text-slate-700">Acceso a Robots</span>
                        </label>
                    </div>
                </div>
                <div class="flex gap-3 pt-4">
                    <button type="button" onclick="closeModal()" class="flex-1 px-4 py-2 border border-slate-300 text-slate-700 rounded-lg hover:bg-slate-50">Cancelar</button>
                    <button type="submit" class="flex-1 px-4 py-2 bg-emerald-600 text-white rounded-lg hover:bg-emerald-700">Guardar</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal de áreas -->
    <div id="areaModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
        <div class="bg-white rounded-xl shadow-xl max-w-md w-full mx-4 max-h-[90vh] overflow-y-auto">
            <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
                <h3 class="text-lg font-semibold text-slate-900" id="areaModalTitle">Nueva área</h3>
                <button onclick="closeAreaModal()" class="text-slate-400 hover:text-slate-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form id="areaForm" class="p-6 space-y-4">
                <input type="hidden" id="areaId" value="">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Nombre del área</label>
                    <input type="text" id="areaName" required placeholder="Ej: Diseño web" class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Palabras clave</label>
                    <input type="text" id="areaKeywords" required placeholder="pagina web, sitio web, diseño web, landing" class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
                    <p class="text-xs text-slate-500 mt-1">Separadas por coma. El robot entrega la conversación cuando detecta una de ellas.</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Descripción (opcional)</label>
                    <input type="text" id="areaDescription" placeholder="Qué cubre esta área" class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
                </div>
                <label class="flex items-center">
                    <input type="checkbox" id="areaActive" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500" checked>
                    <span class="ml-2 text-sm text-slate-700">Área activa</span>
                </label>
                <div class="flex gap-3 pt-4">
                    <button type="button" onclick="closeAreaModal()" class="flex-1 px-4 py-2 border border-slate-300 text-slate-700 rounded-lg hover:bg-slate-50">Cancelar</button>
                    <button type="submit" class="flex-1 px-4 py-2 bg-emerald-600 text-white rounded-lg hover:bg-emerald-700">Guardar área</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const API_BASE = <?php echo json_encode(app_base_path() . '/backend/routes/api.php'); ?>;
        let editingId = null;

        function openCreateModal() {
            editingId = null;
            document.getElementById('modalTitle').textContent = 'Nuevo Usuario';
            document.getElementById('userForm').reset();
            document.getElementById('userId').value = '';
            document.getElementById('passwordDiv').style.display = 'block';
            document.getElementById('password').required = true;
            document.getElementById('userModal').classList.remove('hidden');
            document.getElementById('userModal').classList.add('flex');
        }

        function editUser(user) {
            editingId = user.id;
            document.getElementById('modalTitle').textContent = 'Editar Usuario';
            document.getElementById('userId').value = user.id;
            document.getElementById('name').value = user.name || '';
            document.getElementById('username').value = user.username || '';
            document.getElementById('email').value = user.email || '';
            document.getElementById('whatsapp').value = user.whatsapp || '';
            document.getElementById('role_id').value = user.role_id ? String(user.role_id) : '0';
            document.getElementById('is_admin').checked = Number(user.is_admin) === 1;
            document.getElementById('chat_access').checked = user.chat_access == 1;
            document.getElementById('contacts_access').checked = user.contacts_access == 1;
            document.getElementById('templates_access').checked = user.templates_access == 1;
            document.getElementById('robots_access').checked = user.robots_access == 1;
            document.getElementById('passwordDiv').style.display = 'none';
            document.getElementById('password').required = false;
            document.getElementById('userModal').classList.remove('hidden');
            document.getElementById('userModal').classList.add('flex');
        }

        function closeModal() {
            document.getElementById('userModal').classList.add('hidden');
            document.getElementById('userModal').classList.remove('flex');
        }


        function viewUser(user) {
            Swal.fire({
                title: user.name || 'Usuario',
                html: `<div style="text-align:left;font-size:14px;line-height:1.7;">
                    <p><b>Usuario:</b> @${user.username || ''}</p>
                    <p><b>Email:</b> ${user.email || ''}</p>
                    <p><b>WhatsApp:</b> ${user.whatsapp || '-'}</p>
                    <p><b>Estado:</b> ${Number(user.active) === 1 ? 'Activo' : 'Inactivo'}</p>
                    <p><b>Área:</b> ${user.role_name || 'Sin área'}</p>
                    <p><b>Rol:</b> ${Number(user.is_admin) === 1 ? 'Administrador' : 'Asesor'}</p>
                    <p><b>Permisos:</b> ${[user.chat_access == 1 ? 'Chat' : null, user.contacts_access == 1 ? 'Contactos' : null, user.templates_access == 1 ? 'Plantillas' : null, user.robots_access == 1 ? 'Robots' : null].filter(Boolean).join(', ') || 'Sin permisos'}</p>
                    </div>`,
                showCloseButton: true,
                confirmButtonColor: '#25D366'
            });
        }

        async function deleteUser(id, name) {
            const r = await Swal.fire({ title: '¿Eliminar usuario?', text: 'Se eliminará ' + (name || ''), icon: 'warning', showCancelButton: true, confirmButtonColor: '#dc2626', cancelButtonColor: '#6b7280', confirmButtonText: 'Eliminar' });
            if (!r.isConfirmed) return;
            try {
                const res = await fetch(`${API_BASE}?path=users/delete`, { method: 'POST', headers: {'Content-Type': 'application/json'}, body: JSON.stringify({ id }) });
                const data = await res.json();
                if (data.status === 'success') { Swal.fire('Eliminado', data.message, 'success').then(() => location.reload()); }
                else { Swal.fire('Error', data.message, 'error'); }
            } catch (e) { Swal.fire('Error', 'Error de conexión', 'error'); }
        }

        async function toggleUser(id, active) {
            const vaActivar = Number(active) !== 1;
            const r = await Swal.fire({
                title: vaActivar ? '\u00bfActivar usuario?' : '\u00bfInactivar usuario?',
                text: vaActivar ? 'El usuario podr\u00e1 volver a iniciar sesi\u00f3n.' : 'El usuario quedar\u00e1 bloqueado para iniciar sesi\u00f3n.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#198754',
                cancelButtonColor: '#6b7280',
                confirmButtonText: vaActivar ? 'Activar' : 'Inactivar'
            });
            if (!r.isConfirmed) return;
            try {
                const res = await fetch(`${API_BASE}?path=users/toggle`, { method: 'POST', headers: {'Content-Type': 'application/json'}, body: JSON.stringify({ id }) });
                const data = await res.json();
                if (data.status === 'success') { Swal.fire('Listo', data.message, 'success').then(() => location.reload()); }
                else { Swal.fire('Error', data.message, 'error'); }
            } catch (e) { Swal.fire('Error', 'Error de conexi\u00f3n', 'error'); }
        }

        function filterEquipoTable() {
            const q = (document.getElementById('equipoSearch').value || '').toLowerCase().trim();
            const permiso = document.getElementById('equipoPermisoFilter').value;
            const estado = document.getElementById('equipoEstadoFilter').value;
            let visibles = 0;
            document.querySelectorAll('#equipoTableBody tr.equipo-row').forEach(row => {
                const coincideTexto = !q || row.textContent.toLowerCase().includes(q);
                const tokens = (row.dataset.permisos || '').split(' ').filter(Boolean);
                const coincidePermiso = (permiso === 'todos') || tokens.includes(permiso);
                const coincideEstado = (estado === 'todos') || (row.dataset.estado === estado);
                const visible = coincideTexto && coincidePermiso && coincideEstado;
                row.style.display = visible ? '' : 'none';
                if (visible) visibles++;
            });
            const empty = document.getElementById('equipoEmptyRow');
            if (empty) empty.style.display = visibles === 0 ? '' : 'none';
        }

        document.getElementById('userForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const data = {
                name: document.getElementById('name').value,
                username: document.getElementById('username').value,
                email: document.getElementById('email').value,
                whatsapp: document.getElementById('whatsapp').value,
                role_id: document.getElementById('role_id').value,
                is_admin: document.getElementById('is_admin').checked ? 1 : 0,
                chat_access: document.getElementById('chat_access').checked ? 1 : 0,
                contacts_access: document.getElementById('contacts_access').checked ? 1 : 0,
                templates_access: document.getElementById('templates_access').checked ? 1 : 0,
                robots_access: document.getElementById('robots_access').checked ? 1 : 0
            };
            if (!editingId) {
                data.password = document.getElementById('password').value;
            } else {
                data.id = editingId;
            }
            try {
                const endpoint = editingId ? 'users/update' : 'users/create';
                const res = await fetch(`${API_BASE}?path=${endpoint}`, {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify(data)
                });
                const result = await res.json();
                if (result.status === 'success') {
                    Swal.fire('Éxito', result.message, 'success').then(() => location.reload());
                } else {
                    Swal.fire('Error', result.message, 'error');
                }
            } catch (err) {
                Swal.fire('Error', 'Error de conexión', 'error');
            }
        });

        /* ---------- Áreas / roles ---------- */
        function openAreaModal() {
            document.getElementById('areaModalTitle').textContent = 'Nueva área';
            document.getElementById('areaForm').reset();
            document.getElementById('areaId').value = '';
            document.getElementById('areaActive').checked = true;
            document.getElementById('areaModal').classList.remove('hidden');
            document.getElementById('areaModal').classList.add('flex');
        }

        function editArea(area) {
            document.getElementById('areaModalTitle').textContent = 'Editar área';
            document.getElementById('areaId').value = area.id || '';
            document.getElementById('areaName').value = area.name || '';
            document.getElementById('areaKeywords').value = area.keywords || '';
            document.getElementById('areaDescription').value = area.description || '';
            document.getElementById('areaActive').checked = Number(area.active) === 1;
            document.getElementById('areaModal').classList.remove('hidden');
            document.getElementById('areaModal').classList.add('flex');
        }

        function closeAreaModal() {
            document.getElementById('areaModal').classList.add('hidden');
            document.getElementById('areaModal').classList.remove('flex');
        }

        async function deleteArea(id, name) {
            const r = await Swal.fire({
                title: '¿Eliminar área?',
                text: 'Se eliminará "' + (name || '') + '". Los usuarios quedarán sin área.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc2626',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Eliminar'
            });
            if (!r.isConfirmed) return;
            try {
                const res = await fetch(`${API_BASE}?path=robot/areas/delete`, {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({ id })
                });
                const data = await res.json();
                if (data.status === 'success') {
                    Swal.fire('Eliminada', data.message, 'success').then(() => location.reload());
                } else {
                    Swal.fire('Error', data.message, 'error');
                }
            } catch (e) {
                Swal.fire('Error', 'Error de conexión', 'error');
            }
        }

        document.getElementById('areaForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const id = document.getElementById('areaId').value;
            const payload = {
                name: document.getElementById('areaName').value,
                keywords: document.getElementById('areaKeywords').value,
                description: document.getElementById('areaDescription').value,
                active: document.getElementById('areaActive').checked ? 1 : 0
            };
            if (id) payload.id = id;

            try {
                const res = await fetch(`${API_BASE}?path=robot/areas/save`, {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify(payload)
                });
                const result = await res.json();
                if (result.status === 'success') {
                    Swal.fire('Éxito', result.message, 'success').then(() => location.reload());
                } else {
                    Swal.fire('Error', result.message, 'error');
                }
            } catch (err) {
                Swal.fire('Error', 'Error de conexión', 'error');
            }
        });
    </script>
</div>
