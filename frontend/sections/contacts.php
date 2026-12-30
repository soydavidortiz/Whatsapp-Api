<?php
/**
 * Sección: Contactos · Plataforma WhatsApp
 * Vista encapsulada por dashboard.php (sin iframes).
 */

require_once ROOT_PATH . '/backend/src/Auth.php';
require_once ROOT_PATH . '/backend/config/db.php';

$auth = new Auth();

$SECTION_TITLE = 'Contactos';
$SECTION_SUBTITLE = 'Base de contactos, etiquetas y segmentos.';

ob_start();
?>
<script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="<?php echo htmlspecialchars(app_base_path()); ?>/frontend/contacts/assets/css/styles.css?v=2">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/toastify-js/src/toastify.min.css">

    <script>
        window.API_BASE = <?php echo json_encode(app_base_path() . '/backend/routes/api.php'); ?>;
        window.GROUPS_API_BASE = <?php echo json_encode(app_base_path() . '/backend/routes/groups.php'); ?>;
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#172033',
                        accent: '#22c55e',
                        line: '#e5e7eb',
                        muted: '#667085'
                    },
                    boxShadow: {
                        soft: '0 8px 24px rgba(15, 23, 42, 0.06)'
                    }
                }
            }
        }
    </script>
<?php
$SECTION_HEAD = ob_get_clean();
?>

<div class="section-root bg-slate-50 text-slate-800">
<div class="w-full px-0 py-0">
        <section class="bg-white border-x border-b border-slate-200 rounded-none shadow-none overflow-hidden">
            <!-- Header -->
    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm" style="position:relative; z-index:1;">
        <div class="container-fluid px-3 px-lg-4">
            <a class="navbar-brand" href="#">
                <i class="bi bi-whatsapp me-2" style="color: var(--whatsapp-green);"></i>
                Gestor de Contactos
            </a>
            <div class="ms-auto d-flex align-items-center gap-2">
                <button type="button" id="newContactBtnTop" onclick="openCreateContactModal()" class="btn btn-success"> 
                    <i class="bi bi-plus-lg me-1"></i> Crear contacto
                </button>
                <button type="button" id="manageLabelsBtn" class="btn btn-primary" style="background-color:#2563eb; border-color:#2563eb;">
                    <i class="bi bi-tags me-1"></i> Crear etiquetas
                </button>
            </div>
        </div>
    </nav>

                        <!-- Filtros (una sola linea) -->
            <div class="contacts-toolbar">
                <div class="ct-search">
                    <i class="fas fa-search"></i>
                    <input type="text" id="searchInput" placeholder="Buscar por nombre, correo, teléfono o WhatsApp">
                </div>

                <select id="labelFilter" class="ct-select">
                    <option value="">Etiquetas</option>
                    <option value="cliente">Cliente</option>
                    <option value="proveedor">Proveedor</option>
                    <option value="personal">Personal</option>
                    <option value="colaborador">Colaborador</option>
                </select>

                <select id="statusFilter" class="ct-select">
                    <option value="">Estados</option>
                    <option value="active">Activo</option>
                    <option value="inactive">Inactivo</option>
                    <option value="blocked">Bloqueado</option>
                </select>

                <select id="resultsPerPage" class="ct-select">
                    <option value="25">25</option>
                    <option value="50">50</option>
                    <option value="100">100</option>
                </select>

                <button id="clearFilters" class="ct-btn" title="Limpiar filtros"><i class="fas fa-eraser"></i></button>
                <button id="exportExcelBtn" class="ct-btn" title="Exportar a Excel"><i class="fas fa-file-excel"></i> Excel</button>
                <button id="exportPdfBtn" class="ct-btn" title="Generar PDF"><i class="fas fa-file-pdf"></i> PDF</button>

                <div class="dropdown">
                    <button id="moreOptionsBtn" class="ct-btn" title="Más opciones"><i class="fas fa-ellipsis-vertical"></i></button>
                    <div id="moreOptionsMenu" class="dropdown-menu hidden">
                        <a href="#" id="exportCsvItem" class="dropdown-item"><i class="fas fa-file-csv"></i> Exportar CSV</a>
                        <a href="#" id="deleteSelectedBtn" class="dropdown-item" style="color:#b91c1c;"><i class="fas fa-trash"></i> Eliminar seleccionados</a>
                    </div>
                </div>
            </div>
<!-- Tabla desktop -->
            <div class="desktop-contacts-table overflow-hidden">
                <div class="overflow-x-auto compact-scroll">
                    <div class="min-w-[1080px]">
                        <div class="px-4 py-3 border-b border-slate-200 bg-slate-50/80">
                            <div class="table-head-grid text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                <div class="flex justify-center">
                                    <input type="checkbox" id="selectAll" class="rounded border-slate-300 text-green-600 focus:ring-green-500">
                                </div>
                                <div>Contacto</div>
                                <div>Teléfono</div>
                                <div>Etiquetas</div>
                                <div>Creado</div>
                                <div>Estado</div>
                                <div class="text-right pr-2">Acciones</div>
                            </div>
                        </div>

                        <div id="contactsTableBody" class="divide-y divide-slate-100">
                            <div id="loadingState" class="flex items-center justify-center py-12">
                                <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-green-600"></div>
                                <span class="ml-3 text-slate-600">Cargando contactos...</span>
                            </div>

                            <div id="emptyState" class="hidden text-center py-14">
                                <div class="mx-auto h-20 w-20 rounded-full bg-slate-100 text-slate-400 mb-4 flex items-center justify-center">
                                    <i class="fas fa-address-book text-3xl"></i>
                                </div>
                                <h3 class="text-lg font-semibold text-slate-900 mb-2">No se encontraron contactos</h3>
                                <p class="text-slate-500 mb-6">Crea un contacto para comenzar a enviar mensajes.</p>
                                <button onclick="openCreateContactModal()" class="bg-green-600 hover:bg-green-700 text-white px-5 py-2.5 rounded-xl text-sm">
                                    <i class="fas fa-plus mr-2"></i>Crear contacto
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Paginación -->
            <div id="pagination" class="hidden px-4 py-3 border-t border-slate-200 bg-slate-50/70">
                <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                    <div class="text-sm text-slate-600">
                        Mostrando <span id="showingFrom">0</span> a <span id="showingTo">0</span> de <span id="totalRecords">0</span> registros
                    </div>

                    <div class="flex items-center gap-2 flex-wrap">
                        <button id="prevPage" class="px-3 py-2 text-sm border border-slate-300 rounded-xl hover:bg-white disabled:opacity-50 disabled:cursor-not-allowed">
                            <i class="fas fa-chevron-left"></i>
                        </button>

                        <div id="pageNumbers" class="flex flex-wrap gap-1"></div>

                        <button id="nextPage" class="px-3 py-2 text-sm border border-slate-300 rounded-xl hover:bg-white disabled:opacity-50 disabled:cursor-not-allowed">
                            <i class="fas fa-chevron-right"></i>
                        </button>
                    </div>
                </div>
            </div>
        </section>
    </div>

    <!-- Modal -->
    <div id="contactModal" class="hidden fixed inset-0 bg-slate-900/50 backdrop-blur-sm flex items-center justify-center z-[9999] p-4 overflow-y-auto">
        <div class="bg-white rounded-2xl w-full max-w-2xl shadow-2xl max-h-[calc(100vh-2rem)] flex flex-col my-auto">
            <div class="flex items-center justify-between px-5 py-4 border-b border-slate-200 bg-slate-50 rounded-t-2xl flex-shrink-0">
                <h3 id="modalTitle" class="text-lg font-semibold text-slate-900 m-0">Nuevo Contacto</h3>
                <button id="closeModal" type="button" class="w-10 h-10 rounded-xl hover:bg-slate-200 text-slate-600 hover:text-slate-800 transition border-0 bg-transparent" style="line-height:1;">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <form id="contactForm" class="p-5 space-y-4 overflow-y-auto flex-1 min-h-0">
                <input type="hidden" id="contactId" name="id">

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="min-w-0">
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">
                            Nombre <span class="text-red-500">*</span>
                        </label>
                        <input type="text" id="contactName" name="name" required
                               class="w-full h-11 px-3 border border-slate-300 rounded-xl focus:ring-2 focus:ring-green-500 focus:border-transparent outline-none box-border"
                               placeholder="Juan">
                    </div>

                    <div class="min-w-0">
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Apellido</label>
                        <input type="text" id="contactLastName" name="last_name"
                               class="w-full h-11 px-3 border border-slate-300 rounded-xl focus:ring-2 focus:ring-green-500 focus:border-transparent outline-none box-border"
                               placeholder="Pérez">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="min-w-0">
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Correo electrónico</label>
                        <input type="email" id="contactEmail" name="email"
                               class="w-full h-11 px-3 border border-slate-300 rounded-xl focus:ring-2 focus:ring-green-500 focus:border-transparent outline-none box-border"
                               placeholder="correo@empresa.com">
                    </div>

                    <div class="min-w-0">
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">
                            Teléfono <span class="text-red-500">*</span>
                        </label>
                        <div class="flex w-full min-w-0">
                            <select id="countryCode" class="h-11 px-2 border border-slate-300 rounded-l-xl bg-slate-50 focus:ring-2 focus:ring-green-500 focus:border-transparent outline-none flex-shrink-0" style="max-width:110px;">
                                <option value="+57">CO +57</option>
                                <option value="+1">US +1</option>
                                <option value="+52">MX +52</option>
                                <option value="+34">ES +34</option>
                            </select>
                            <input type="tel" id="contactPhone" name="phone" required
                                   class="flex-1 min-w-0 h-11 px-3 border border-l-0 border-slate-300 rounded-r-xl focus:ring-2 focus:ring-green-500 focus:border-transparent outline-none box-border"
                                   placeholder="3001234567">
                        </div>
                        <p class="text-xs text-slate-500 mt-1">Ingresa el número sin espacios ni código de país.</p>
                    </div>
                </div>

                <div class="min-w-0">
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Etiquetas</label>
                    <select id="contactLabels" name="labels" multiple
                            class="w-full min-h-[100px] px-3 py-2 border border-slate-300 rounded-xl focus:ring-2 focus:ring-green-500 focus:border-transparent outline-none box-border">
                        <option value="colaborador">Colaborador</option>
                        <option value="proveedor">Proveedor</option>
                        <option value="cliente">Cliente</option>
                        <option value="personal">Personal</option>
                    </select>
                    <p class="text-xs text-slate-500 mt-1">Mantén presionada la tecla Ctrl o Cmd para seleccionar varias.</p>
                </div>

                <div class="border-t border-slate-200 pt-4 min-w-0">
                    <button type="button" id="toggleCustomFields" class="flex items-center justify-between w-full text-left text-sm font-medium text-slate-700 hover:text-slate-900">
                        <span>Campos adicionales</span>
                        <i class="fas fa-chevron-down transform transition-transform"></i>
                    </button>

                    <div id="customFields" class="hidden mt-4 grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="md:col-span-2 min-w-0">
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Notas</label>
                            <textarea id="contactNotes" name="notes" rows="3"
                                      class="w-full px-3 py-2 border border-slate-300 rounded-xl focus:ring-2 focus:ring-green-500 focus:border-transparent outline-none box-border"
                                      placeholder="Información adicional sobre el contacto..."></textarea>
                        </div>

                        <div class="min-w-0">
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Empresa</label>
                            <input type="text" id="contactCompany" name="company"
                                   class="w-full h-11 px-3 border border-slate-300 rounded-xl focus:ring-2 focus:ring-green-500 focus:border-transparent outline-none box-border"
                                   placeholder="Nombre de empresa">
                        </div>

                        <div class="min-w-0">
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">Cargo</label>
                            <input type="text" id="contactPosition" name="position"
                                   class="w-full h-11 px-3 border border-slate-300 rounded-xl focus:ring-2 focus:ring-green-500 focus:border-transparent outline-none box-border"
                                   placeholder="Cargo del contacto">
                        </div>
                    </div>
                </div>
            </form>

            <div class="flex justify-end gap-3 px-5 py-4 border-t border-slate-200 bg-slate-50 rounded-b-2xl flex-shrink-0">
                <button type="button" id="cancelBtn"
                        class="px-4 py-2.5 text-sm font-medium text-slate-700 bg-white border border-slate-300 rounded-xl hover:bg-slate-50 transition">
                    Cancelar
                </button>
                <button type="submit" form="contactForm" id="saveBtn"
                        class="px-4 py-2.5 text-sm font-medium text-white bg-green-600 rounded-xl hover:bg-green-700 transition">
                    <i class="fas fa-save mr-2"></i>
                    <span id="saveBtnText">Guardar</span>
                </button>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.8.2/jspdf.plugin.autotable.min.js"></script>
    <script src="<?php echo htmlspecialchars(app_base_path()); ?>/frontend/contacts/js/main.js?v=4"></script>
    <script>
    (function(){
        async function loadLabelsForContactModal() {
            try {
                const apiBase = window.API_BASE || ((window.APP_BASE_PATH || '') + '/backend/routes/api.php');
                const res = await fetch(apiBase + '?path=contacts/labels');
                if (!res.ok) return;
                const data = await res.json();
                const labels = (data.status === 'success' && Array.isArray(data.data)) ? data.data : [];
                const select = document.getElementById('contactLabels');
                if (!select) return;
                const selected = Array.from(select.selectedOptions || []).map(o => o.value);
                select.innerHTML = '';
                labels.forEach(l => {
                    const opt = document.createElement('option');
                    opt.value = l; opt.textContent = l;
                    if (selected.includes(l)) opt.selected = true;
                    select.appendChild(opt);
                });
                selected.forEach(l => { if (!labels.includes(l)) { const opt = document.createElement('option'); opt.value = l; opt.textContent = l; opt.selected = true; select.appendChild(opt); } });
            } catch(e) { console.warn('Error cargando etiquetas', e); }
        }
        function addLabelFromInput() {
            const input = document.getElementById('newLabelInput');
            const select = document.getElementById('contactLabels');
            if (!input || !select) return;
            const v = (input.value || '').trim();
            if (!v) return;
            const exists = Array.from(select.options).some(o => o.value.toLowerCase() === v.toLowerCase());
            if (exists) { Array.from(select.options).forEach(o => { if (o.value.toLowerCase() === v.toLowerCase()) o.selected = true; }); }
            else { const opt = document.createElement('option'); opt.value = v; opt.textContent = v; opt.selected = true; select.appendChild(opt); }
            input.value = '';
        }
        document.getElementById('addLabelBtn')?.addEventListener('click', addLabelFromInput);
        document.getElementById('newLabelInput')?.addEventListener('keydown', function(e){ if(e.key==='Enter'){ e.preventDefault(); addLabelFromInput(); }});
        document.getElementById('manageLabelsBtn')?.addEventListener('click', function(){
            if (typeof openCreateContactModal === 'function') {
                openCreateContactModal();
                setTimeout(function(){
                    const ni = document.getElementById('newLabelInput');
                    if (ni) ni.focus();
                }, 400);
            } else {
                alert('Abre el formulario de crear contacto y usa el campo "Nueva etiqueta".');
            }
        });
        window.loadLabelsForContactModal = loadLabelsForContactModal;
        window.loadContactLabels = loadLabelsForContactModal; // alias para compatibilidad con main.js
        loadLabelsForContactModal();
    })();
    </script>
</div>
