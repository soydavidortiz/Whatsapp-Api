/* API base: dashboard.php ya define window.API_BASE.
   Si el módulo se abriera de forma aislada, se deduce desde el <script>. */
var API_BASE = (function () {
    if (window.API_BASE) return window.API_BASE;

    var base = '';
    try {
        var src = (document.currentScript && document.currentScript.src) || '';
        if (src) {
            var path = new URL(src, window.location.href).pathname;
            var idx = path.indexOf('/frontend/');
            base = idx >= 0 ? path.substring(0, idx) : '';
        }
    } catch (e) {
        base = '';
    }

    return base + '/backend/routes/api.php';
})();

let currentTab = 'flows';
let robotEnabled = false;
let flowDirectOnly = false;
let trainingMinScore = 3;
let flows = [];
let currentFlow = null;
let pollingInterval = null;

document.addEventListener('DOMContentLoaded', async function () {
    initializeRobot();
});

async function initializeRobot() {
    setupCoreEvents();

    const healthy = await checkBackendHealth();

    if (!healthy) {
        showNotification('Backend no disponible', 'El backend no respondió correctamente.', 'warning');
    }

    await loadRobotConfig();
    await loadFlows();
    updateDashboardStats();

    if (robotEnabled) {
        startMessagePolling();
    }
}

function setupCoreEvents() {
    const flowSearch = document.getElementById('flow-search');
    if (flowSearch) {
        flowSearch.addEventListener('input', function () {
            searchFlows(this.value);
        });
    }
}

function switchTab(tabName) {
    currentTab = tabName;

    document.querySelectorAll('.tab-content').forEach(tab => {
        tab.classList.add('hidden');
    });

    const activeContent = document.getElementById(`content-${tabName}`);
    if (activeContent) {
        activeContent.classList.remove('hidden');
    }

    document.querySelectorAll('.tab-button').forEach(btn => {
        btn.classList.remove('tab-active');
        btn.classList.add('tab-inactive');
    });

    const activeButton = document.getElementById(`tab-${tabName}`);
    if (activeButton) {
        activeButton.classList.remove('tab-inactive');
        activeButton.classList.add('tab-active');
    }

    if (tabName === 'history' && typeof loadRobotHistory === 'function') {
        loadRobotHistory();
    }

    if (tabName === 'training' && typeof loadTraining === 'function') {
        loadTraining({ reset: true });
    }

    if (tabName === 'pending' && typeof loadPendingQuestions === 'function') {
        loadPendingQuestions();
    }
}

function toggleRobot() {
    robotEnabled = !robotEnabled;
    updateRobotUI();

    if (robotEnabled) {
        startMessagePolling();
        showNotification('Robot activado', 'El robot comenzará a procesar mensajes.', 'success');
    } else {
        stopMessagePolling();
        showNotification('Robot desactivado', 'El robot dejó de procesar mensajes.', 'warning');
    }

    saveRobotConfig();
}

function updateRobotUI() {
    const toggle = document.getElementById('robot-toggle');
    const toggleButton = document.getElementById('robot-toggle-button');
    const status = document.getElementById('robot-status');

    if (!toggle || !toggleButton || !status) return;

    if (robotEnabled) {
        toggle.classList.remove('bg-slate-300');
        toggle.classList.add('bg-green-500');
        toggleButton.classList.remove('translate-x-1');
        toggleButton.classList.add('translate-x-6');
        status.textContent = 'Activado';
        status.classList.remove('text-red-600');
        status.classList.add('text-green-600');
    } else {
        toggle.classList.remove('bg-green-500');
        toggle.classList.add('bg-slate-300');
        toggleButton.classList.remove('translate-x-6');
        toggleButton.classList.add('translate-x-1');
        status.textContent = 'Desactivado';
        status.classList.remove('text-green-600');
        status.classList.add('text-red-600');
    }
}

async function checkBackendHealth() {
    try {
        const response = await fetch(`${API_BASE}?path=status`);
        if (!response.ok) return false;

        const result = await response.json();
        return result.status === 'operational' || result.status === 'success';
    } catch (error) {
        console.error('Error verificando backend:', error);
        return false;
    }
}

async function loadRobotConfig() {
    try {
        const response = await fetch(`${API_BASE}?path=robot/config`);

        if (!response.ok) {
            robotEnabled = false;
            updateRobotUI();
            return;
        }

        const result = await response.json();

        if (result.status === 'success' && result.data) {
            robotEnabled = !!result.data.enabled;
            flowDirectOnly = !!(result.data.configs && (result.data.configs.flow_direct_only === '1' || result.data.configs.flow_direct_only === true || result.data.configs.flow_direct_only_bool));
            if (result.data.configs && result.data.configs.training_min_score) {
                trainingMinScore = parseInt(result.data.configs.training_min_score, 10) || 3;
            }
        } else {
            robotEnabled = false;
            flowDirectOnly = false;
        }

        updateRobotUI();
    } catch (error) {
        console.warn('No se pudo cargar robot/config:', error);
        robotEnabled = false;
        updateRobotUI();
    }
}

async function saveRobotConfig() {
    try {
        await fetch(`${API_BASE}?path=robot/config`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ enabled: robotEnabled ? 1 : 0, flow_direct_only: flowDirectOnly ? 1 : 0, training_min_score: trainingMinScore })
        });
    } catch (error) {
        console.warn('No se pudo guardar robot/config:', error);
    }
}

function updateDashboardStats() {
    const total = flows.length;
    const active = flows.filter(f => f.active).length;

    const heroTotal = document.getElementById('hero-total-flows');
    const heroActive = document.getElementById('hero-active-flows');

    if (heroTotal) heroTotal.textContent = total;
    if (heroActive) heroActive.textContent = active;
}

function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function formatDate(dateString) {
    if (!dateString) return 'N/A';
    try {
        const date = new Date(dateString);
        return date.toLocaleDateString('es-CO', {
            year: 'numeric',
            month: 'short',
            day: 'numeric'
        });
    } catch (error) {
        return 'Fecha inválida';
    }
}

function showNotification(title, message, type = 'info') {
    const colors = {
        success: 'border-green-400 text-green-600',
        error: 'border-red-400 text-red-600',
        warning: 'border-amber-400 text-amber-600',
        info: 'border-blue-400 text-blue-600'
    };

    const icons = {
        success: 'fa-check-circle',
        error: 'fa-circle-exclamation',
        warning: 'fa-triangle-exclamation',
        info: 'fa-circle-info'
    };

    const notification = document.createElement('div');
    notification.className = 'fixed top-4 right-4 z-50 max-w-sm w-full translate-x-full transition duration-300';

    notification.innerHTML = `
        <div class="bg-white border-l-4 ${colors[type] || colors.info} rounded-2xl shadow-2xl p-4">
            <div class="flex items-start gap-3">
                <div class="pt-0.5">
                    <i class="fas ${icons[type] || icons.info}"></i>
                </div>
                <div class="flex-1">
                    <div class="text-sm font-semibold text-slate-900">${escapeHtml(title)}</div>
                    <div class="text-sm text-slate-500 mt-1">${escapeHtml(message)}</div>
                </div>
                <button onclick="this.closest('.fixed').remove()" class="text-slate-400 hover:text-slate-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>
    `;

    document.body.appendChild(notification);

    setTimeout(() => {
        notification.classList.remove('translate-x-full');
    }, 50);

    setTimeout(() => {
        notification.classList.add('translate-x-full');
        setTimeout(() => notification.remove(), 300);
    }, 4000);
}

function createModal(title, content, size = 'lg') {
    closeModal();

    const sizes = {
        md: 'max-w-xl',
        lg: 'max-w-2xl',
        xl: 'max-w-4xl'
    };

    const wrapper = document.createElement('div');
    wrapper.id = 'robot-modal';
    wrapper.className = 'fixed inset-0 z-50';

    wrapper.innerHTML = `
        <div class="absolute inset-0 bg-slate-900/50" onclick="closeModal()"></div>
        <div class="relative min-h-screen flex items-center justify-center p-4">
            <div class="w-full ${sizes[size] || sizes.lg} bg-white rounded-3xl shadow-2xl overflow-hidden flex flex-col max-h-[calc(100vh-2rem)]">
                <div class="px-6 py-5 border-b border-slate-200 flex items-center justify-between flex-shrink-0">
                    <h3 class="text-lg font-semibold text-slate-900">${escapeHtml(title)}</h3>
                    <button onclick="closeModal()" class="w-10 h-10 rounded-xl hover:bg-slate-100 text-slate-500">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div class="p-6 overflow-y-auto flex-1 min-h-0">
                    ${content}
                </div>
            </div>
        </div>
    `;

    document.body.appendChild(wrapper);
    return wrapper;
}

function closeModal() {
    const modal = document.getElementById('robot-modal');
    if (modal) modal.remove();
}

async function showSettings() {
    // Reutiliza el estilo nativo de modales del panel (.rb-modal / .rb-modal-box)
    const overlay = document.createElement('div');
    overlay.className = 'rb-modal is-open';
    overlay.style.zIndex = '99999';
    overlay.innerHTML = `
        <div class="rb-modal-box" style="max-width:720px;">
            <div class="rb-modal-head">
                <div>
                    <h3>Configuración del robot</h3>
                    <p>Activa respuestas directas y revisa la bitácora de rutas.</p>
                </div>
                <button type="button" class="rb-mini-btn" id="cfg-close" title="Cerrar">
                    <i class="fas fa-xmark"></i>
                </button>
            </div>
            <div class="rb-modal-body" style="padding:18px 20px;">
                <div class="rb-field" style="margin-bottom:16px;">
                    <label style="display:flex;align-items:flex-start;gap:12px;cursor:pointer;">
                        <input type="checkbox" id="cfg-flow-direct" ${flowDirectOnly ? 'checked' : ''} style="margin-top:4px;">
                        <span>
                            <strong style="display:block;color:#166534;">Respuestas directas (sin menús)</strong>
                            <small style="color:#15803d;">Omite los pasos de menú en los flujos para no dar opciones extra al usuario. Las respuestas de texto y media sí se envían.</small>
                        </span>
                    </label>
                </div>
                <div class="rb-field" style="margin-bottom:16px;">
                    <label for="cfg-training-min" style="display:block;margin-bottom:6px;">Umbral de entrenamiento (training_min_score)</label>
                    <input type="number" id="cfg-training-min" min="1" max="10" value="${trainingMinScore}" style="width:90px;padding:6px 8px;border:1px solid #e2e8f0;border-radius:8px;font-size:13px;">
                    <small style="display:block;color:#64748b;margin-top:4px;">Puntaje mínimo para aceptar una respuesta de entrenamiento. Menor = más permisivo. Default 3 (2 para mensajes cortos).</small>
                </div>
                <div class="rb-field">
                    <label>Bitácora de rutas (últimas 50)</label>
                    <div id="route-log-body" style="max-height:280px;overflow:auto;border:1px solid #eef2f7;border-radius:12px;padding:8px;background:#f8fafc;font-size:12px;">Cargando...</div>
                </div>
            </div>
            <div class="rb-modal-actions" style="padding:14px 20px 18px;">
                <button type="button" class="rb-btn rb-btn--ghost" id="cfg-cancel">Cerrar</button>
                <button type="button" class="rb-btn rb-btn--primary" id="cfg-save-btn">Guardar</button>
            </div>
        </div>
    `;
    document.body.appendChild(overlay);

    const close = () => overlay.remove();
    overlay.addEventListener('click', (e) => { if (e.target === overlay) close(); });
    overlay.querySelector('#cfg-close').addEventListener('click', close);
    overlay.querySelector('#cfg-cancel').addEventListener('click', close);

    // cargar bitácora
    try {
        const res = await fetch(`${API_BASE}?path=robot/route_log&limit=50`);
        const data = await res.json();
        const rows = (data && data.data) ? data.data : [];
        const body = overlay.querySelector('#route-log-body');
        if (!rows.length) {
            body.textContent = 'Sin registros.';
        } else {
            body.innerHTML = rows.map(r => {
                const when = r.created_at || '';
                const phone = r.phone || '-';
                const route = (r.route || '-').toUpperCase();
                const detail = r.detail ? ' — ' + escapeHtml(r.detail) : '';
                const msg = r.message ? escapeHtml(r.message) : '';
                const routeColor = route === 'FLOW' ? '#2563eb' : (route === 'TRAINING' ? '#16a34a' : (route === 'FALLBACK' ? '#dc2626' : '#6b7280'));
                return `<div style="padding:6px 4px;border-bottom:1px solid #eef2f7;">
                    <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                        <span style="background:${routeColor};color:#fff;padding:1px 7px;border-radius:4px;font-size:10px;font-weight:700;">${escapeHtml(route)}</span>
                        <span style="font-weight:600;color:#172033;">${escapeHtml(phone)}</span>
                        <span style="color:#94a3b8;font-size:11px;">${escapeHtml(when)}</span>
                    </div>
                    ${detail ? `<div style="color:#475569;font-size:11px;margin-top:2px;">${detail}</div>` : ''}
                    ${msg ? `<div style="color:#334155;margin-top:2px;word-break:break-word;">${msg}</div>` : ''}
                </div>`;
            }).join('');
        }
    } catch (e) {
        const body = overlay.querySelector('#route-log-body');
        if (body) body.textContent = 'Error cargando bitácora.';
    }

    overlay.querySelector('#cfg-save-btn').addEventListener('click', async () => {
        flowDirectOnly = overlay.querySelector('#cfg-flow-direct').checked;
        const minInput = overlay.querySelector('#cfg-training-min');
        if (minInput) {
            const v = parseInt(minInput.value, 10);
            trainingMinScore = isNaN(v) ? 3 : Math.max(1, Math.min(10, v));
        }
        await saveRobotConfig();
        showNotification('Configuración', 'Guardada correctamente.', 'success');
        overlay.remove();
    });
}

function createQuickResponse() {
    showNotification('Próximamente', 'Módulo de respuestas rápidas en construcción.', 'info');
}

function createKeyword() {
    showNotification('Próximamente', 'Módulo de palabras clave en construcción.', 'info');
}

function toggleChatPreview() {
    const preview = document.getElementById('chat-preview');
    if (!preview) return;
    preview.classList.toggle('hidden');
}

function sendPreviewMessage() {
    const input = document.getElementById('preview-input');
    const container = document.getElementById('preview-messages');

    if (!input || !container) return;

    const text = input.value.trim();
    if (!text) return;

    container.innerHTML += `
        <div class="flex justify-end mb-3">
            <div class="bg-green-500 text-white rounded-2xl rounded-br-md px-4 py-2 text-sm max-w-[80%]">
                ${escapeHtml(text)}
            </div>
        </div>
    `;

    input.value = '';
    container.scrollTop = container.scrollHeight;
}
