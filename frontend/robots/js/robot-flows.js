/* ============================================================
   Robots · Constructor visual de flujos
   Plataforma WhatsApp · David Ortiz Agencia
   ============================================================ */

/* ---------- Catálogo de tipos de nodo ---------- */
var RB_KINDS = {
    text: {
        label: 'Texto',
        title: 'Mensaje de texto',
        icon: 'fa-comment',
        iconStyle: 'background:#f1f5f9;color:#475569;',
        stepType: 'text'
    },
    image: {
        label: 'Imagen + texto',
        title: 'Imagen con texto',
        icon: 'fa-image',
        iconStyle: 'background:#e0f2fe;color:#0284c7;',
        stepType: 'media',
        mediaType: 'image'
    },
    video: {
        label: 'Video + texto',
        title: 'Video con texto',
        icon: 'fa-video',
        iconStyle: 'background:#ede9fe;color:#7c3aed;',
        stepType: 'media',
        mediaType: 'video'
    },
    document: {
        label: 'Documento + texto',
        title: 'Documento con texto',
        icon: 'fa-file-lines',
        iconStyle: 'background:#fef3c7;color:#b45309;',
        stepType: 'media',
        mediaType: 'document'
    },
    menu: {
        label: 'Opciones',
        title: 'Menú de opciones',
        icon: 'fa-list-ul',
        iconStyle: 'background:#eef2ff;color:#4338ca;',
        stepType: 'menu'
    }
};

/* ---------- Carga de flujos ---------- */
async function loadFlows() {
    try {
        const response = await fetch(`${API_BASE}?path=robot/flows`);
        const result = await response.json();

        if (result.status === 'success') {
            flows = (result.data || []).map(item => ({
                id: item.id,
                name: item.name,
                description: item.description,
                trigger: item.trigger_word,
                steps: Array.isArray(item.steps)
                    ? item.steps
                    : (item.steps ? safeJsonParse(item.steps, []) : []),
                active: item.active == 1,
                created_at: item.created_at,
                updated_at: item.updated_at
            }));
        } else {
            flows = [];
        }
    } catch (error) {
        console.error('Error cargando flujos:', error);
        flows = [];
    }

    renderFlows();
    updateDashboardStats();
}

function safeJsonParse(value, fallback) {
    try {
        const parsed = JSON.parse(value);
        return parsed == null ? fallback : parsed;
    } catch (e) {
        return fallback;
    }
}

/* ---------- Listado de flujos ---------- */
function renderFlows(flowList = flows) {
    const container = document.getElementById('flows-list');
    if (!container) return;

    if (!flowList.length) {
        container.innerHTML = `
            <div class="rb-empty" style="padding:30px 18px;">
                <div class="rb-empty-ic"><i class="fas fa-diagram-project"></i></div>
                <strong style="color:#172033;font-size:.84rem;">Sin flujos todavía</strong>
                <span style="font-size:.74rem;">Crea tu primer flujo para empezar a automatizar.</span>
            </div>
        `;
        return;
    }

    container.innerHTML = flowList.map(flow => `
        <article class="rb-flow-card${currentFlow && Number(currentFlow.id) === Number(flow.id) ? ' is-active' : ''}"
                 data-flow-id="${flow.id}"
                 onclick="editFlow(${flow.id})">
            <h4>
                <i class="fas fa-diagram-project" style="color:#22c55e;font-size:.72rem;"></i>
                <span>${escapeHtml(flow.name)}</span>
            </h4>
            <p class="rb-flow-desc">${escapeHtml(flow.description || 'Sin descripción')}</p>
            <div class="rb-flow-meta">
                <span><i class="fas fa-bolt"></i> ${escapeHtml(flow.trigger || 'Sin disparador')}</span>
                <span>${Array.isArray(flow.steps) ? flow.steps.length : 0} pasos</span>
            </div>
            <div class="rb-flow-foot">
                <span class="rb-chip${flow.active ? '' : ' rb-chip--muted'}">
                    <i class="fas fa-circle" style="font-size:.42rem;"></i>
                    ${flow.active ? 'Activo' : 'Inactivo'}
                </span>
                <span style="display:flex;gap:6px;">
                    <button type="button" class="rb-mini-btn"
                        onclick="event.stopPropagation(); toggleFlowStatus(${flow.id})"
                        title="${flow.active ? 'Desactivar flujo' : 'Activar flujo'}">
                        <i class="fas fa-power-off"></i>
                    </button>
                    <button type="button" class="rb-mini-btn is-danger"
                        onclick="event.stopPropagation(); deleteFlow(${flow.id})"
                        title="Eliminar flujo">
                        <i class="fas fa-trash"></i>
                    </button>
                </span>
            </div>
        </article>
    `).join('');
}

function searchFlows(query) {
    if (!query || !query.trim()) {
        renderFlows(flows);
        return;
    }

    const term = query.toLowerCase().trim();
    const filtered = flows.filter(flow =>
        (flow.name || '').toLowerCase().includes(term) ||
        (flow.description || '').toLowerCase().includes(term) ||
        (flow.trigger || '').toLowerCase().includes(term)
    );

    renderFlows(filtered);
}

/* ---------- Crear flujo ---------- */
function createNewFlow() {
    createModal('Crear nuevo flujo', `
        <form id="new-flow-form" class="rb-form" style="padding:0;">
            <div class="rb-field">
                <label for="flow-name">Nombre del flujo</label>
                <input id="flow-name" type="text" required placeholder="Ej: Bienvenida principal">
            </div>

            <div class="rb-field">
                <label for="flow-description">Descripción</label>
                <textarea id="flow-description" rows="3" placeholder="Describe qué hace este flujo"></textarea>
            </div>

            <div class="rb-field">
                <label for="flow-trigger">Palabras que activan el flujo</label>
                <input id="flow-trigger" type="text" placeholder="Ej: hola, menú, ayuda">
            </div>

            <label style="display:inline-flex;align-items:center;gap:9px;font-size:.78rem;color:#475569;">
                <input id="flow-active" type="checkbox" checked style="width:16px;height:16px;accent-color:#22c55e;">
                Crear como flujo activo
            </label>

            <div style="display:flex;justify-content:flex-end;gap:10px;padding-top:4px;">
                <button type="button" onclick="closeModal()" class="rb-btn rb-btn--ghost">Cancelar</button>
                <button type="submit" class="rb-btn rb-btn--primary">
                    <i class="fas fa-plus"></i> Crear flujo
                </button>
            </div>
        </form>
    `, 'lg');

    const form = document.getElementById('new-flow-form');
    if (!form) return;

    form.addEventListener('submit', async function (e) {
        e.preventDefault();

        const flowData = {
            name: document.getElementById('flow-name').value.trim(),
            description: document.getElementById('flow-description').value.trim(),
            trigger_word: document.getElementById('flow-trigger').value.trim(),
            active: document.getElementById('flow-active').checked ? 1 : 0,
            steps: JSON.stringify([])
        };

        const result = await saveFlow(flowData);

        if (result.success) {
            closeModal();
            showNotification('Flujo creado', 'El flujo se creó correctamente.', 'success');
            await loadFlows();
            if (result.flowId) {
                editFlow(result.flowId);
            }
        } else {
            showNotification('Error', result.message || 'No se pudo crear el flujo.', 'error');
        }
    });
}

/* ---------- Guardar / actualizar flujo ---------- */
async function saveFlow(flowData, flowId = null) {
    try {
        const url = flowId
            ? `${API_BASE}?path=robot/flows/update`
            : `${API_BASE}?path=robot/flows`;

        const payload = flowId ? Object.assign({}, flowData, { id: flowId }) : flowData;

        const response = await fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });

        const result = await response.json();

        if (result.status === 'success') {
            return {
                success: true,
                message: result.message,
                flowId: (result.data && result.data.flow_id) || result.flow_id || flowId
            };
        }

        return {
            success: false,
            message: result.message || 'Error al guardar el flujo'
        };
    } catch (error) {
        console.error('Error guardando flujo:', error);
        return {
            success: false,
            message: error.message
        };
    }
}

/* ---------- Editor de flujo ---------- */
function editFlow(flowId) {
    const flow = flows.find(f => Number(f.id) === Number(flowId));
    if (!flow) return;

    currentFlow = flow;
    renderFlows();

    const editor = document.getElementById('flow-editor');
    if (!editor) return;

    editor.innerHTML = `
        <div class="rb-editor-head">
            <div>
                <h3>
                    <i class="fas fa-diagram-project" style="color:#22c55e;font-size:.82rem;"></i>
                    ${escapeHtml(flow.name)}
                    <span class="rb-chip${flow.active ? '' : ' rb-chip--muted'}">
                        ${flow.active ? 'Activo' : 'Inactivo'}
                    </span>
                </h3>
                <p>${escapeHtml(flow.description || 'Sin descripción')}</p>
                <div style="display:flex;flex-wrap:wrap;gap:6px;margin-top:8px;">
                    <span class="rb-chip rb-chip--muted"><i class="fas fa-bolt"></i> ${escapeHtml(flow.trigger || 'Sin disparador')}</span>
                    <span class="rb-chip rb-chip--muted"><i class="fas fa-hashtag"></i> ID ${flow.id}</span>
                </div>
            </div>

            <div style="display:flex;flex-wrap:wrap;gap:8px;">
                <button type="button" onclick="editFlowInfo(${flow.id})" class="rb-btn rb-btn--ghost rb-btn--sm">
                    <i class="fas fa-pen"></i> Editar info
                </button>
                <button type="button" onclick="toggleFlowStatus(${flow.id})" class="rb-btn rb-btn--ghost rb-btn--sm">
                    <i class="fas fa-power-off"></i> ${flow.active ? 'Desactivar' : 'Activar'}
                </button>
                <button type="button" onclick="closeFlowEditor()" class="rb-btn rb-btn--ghost rb-btn--sm">
                    <i class="fas fa-xmark"></i> Cerrar
                </button>
            </div>
        </div>

        <div class="rb-editor-body">
            <div class="rb-canvas" id="rb-canvas">
                <div class="rb-canvas-inner" id="flow-steps"></div>
            </div>

            <aside class="rb-preview">
                <div class="rb-preview-head">
                    <i class="fab fa-whatsapp"></i> Vista previa
                </div>
                <div class="rb-preview-body" id="rb-preview-body"></div>
                <div class="rb-preview-foot">Así verá el cliente la conversación</div>
            </aside>
        </div>
    `;

    loadFlowSteps(flow.id);
}

function editFlowInfo(flowId) {
    const flow = flows.find(f => Number(f.id) === Number(flowId));
    if (!flow) return;
    createModal('Editar información del flujo', `
        <form id="rb-edit-flow-info-form" class="rb-form-grid">
            <div>
                <label class="rb-field-label">Nombre del flujo</label>
                <input type="text" id="rb-efi-name" class="rb-input" required value="${escapeHtml(flow.name || '')}">
            </div>
            <div>
                <label class="rb-field-label">Descripción</label>
                <input type="text" id="rb-efi-desc" class="rb-input" value="${escapeHtml(flow.description || '')}">
            </div>
            <div>
                <label class="rb-field-label">Disparadores (separados por coma)</label>
                <input type="text" id="rb-efi-trigger" class="rb-input" value="${escapeHtml(flow.trigger || '')}">
            </div>
            <label class="rb-checkline">
                <input type="checkbox" id="rb-efi-active" ${flow.active ? 'checked' : ''}> Flujo activo
            </label>
            <div class="rb-modal-actions">
                <button type="button" onclick="closeModal()" class="rb-btn rb-btn--ghost">Cancelar</button>
                <button type="submit" class="rb-btn rb-btn--primary">Guardar cambios</button>
            </div>
        </form>
    `, '480px');
    document.getElementById('rb-edit-flow-info-form').addEventListener('submit', async (e) => {
        e.preventDefault();
        try {
            const response = await fetch(`${API_BASE}?path=robot/flows/save`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    id: flow.id,
                    name: document.getElementById('rb-efi-name').value.trim(),
                    description: document.getElementById('rb-efi-desc').value.trim(),
                    trigger_word: document.getElementById('rb-efi-trigger').value.trim(),
                    active: document.getElementById('rb-efi-active').checked ? 1 : 0,
                    steps: JSON.stringify(Array.isArray(flow.steps) ? flow.steps : [])
                })
            });
            const result = await response.json();
            if (result.status === 'success') {
                closeModal();
                showNotification('Éxito', 'Información del flujo actualizada.', 'success');
                await loadFlows();
                editFlow(flow.id);
            } else {
                showNotification('Error', result.message || 'No se pudo actualizar el flujo.', 'error');
            }
        } catch (error) {
            console.error('Error actualizando flujo:', error);
            showNotification('Error', 'No se pudo actualizar el flujo.', 'error');
        }
    });
}

function closeFlowEditor() {
    currentFlow = null;
    renderFlows();

    const editor = document.getElementById('flow-editor');
    if (!editor) return;

    editor.innerHTML = `
        <div class="rb-empty" style="min-height:560px;">
            <div class="rb-empty-ic"><i class="fas fa-diagram-project"></i></div>
            <strong style="color:#172033;font-size:.9rem;">Selecciona un flujo</strong>
            <span style="font-size:.78rem;max-width:320px;">Elige un flujo del panel izquierdo o crea uno nuevo para diseñar su conversación.</span>
        </div>
    `;
}

/* ---------- Activar / eliminar flujo ---------- */
async function toggleFlowStatus(flowId) {
    const flow = flows.find(f => Number(f.id) === Number(flowId));
    if (!flow) return;

    const nextState = !flow.active;

    const result = await saveFlow({
        name: flow.name,
        description: flow.description,
        trigger_word: flow.trigger,
        active: nextState ? 1 : 0,
        steps: JSON.stringify(flow.steps || [])
    }, flowId);

    if (result.success) {
        flow.active = nextState;
        showNotification('Estado actualizado', `El flujo ahora está ${nextState ? 'activo' : 'inactivo'}.`, 'success');
        await loadFlows();
        if (currentFlow && Number(currentFlow.id) === Number(flowId)) {
            editFlow(flowId);
        }
    } else {
        showNotification('Error', result.message || 'No se pudo actualizar el flujo.', 'error');
    }
}

async function deleteFlow(flowId) {
    const flow = flows.find(f => Number(f.id) === Number(flowId));
    if (!flow) return;

    if (!confirm(`¿Eliminar el flujo "${flow.name}"?`)) return;

    try {
        const response = await fetch(`${API_BASE}?path=robot/flows/delete`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: flowId })
        });

        const result = await response.json();

        if (result.status === 'success') {
            showNotification('Flujo eliminado', 'El flujo fue eliminado correctamente.', 'success');
            if (currentFlow && Number(currentFlow.id) === Number(flowId)) {
                closeFlowEditor();
            }
            await loadFlows();
        } else {
            showNotification('Error', result.message || 'No se pudo eliminar el flujo.', 'error');
        }
    } catch (error) {
        console.error('Error eliminando flujo:', error);
        showNotification('Error', 'Ocurrió un error al eliminar el flujo.', 'error');
    }
}

/* ---------- Pasos del flujo ---------- */
async function loadFlowSteps(flowId) {
    try {
        const response = await fetch(`${API_BASE}?path=robot/flow/${flowId}/steps`);
        const raw = await response.text();

        let result = {};
        try {
            result = JSON.parse(raw);
        } catch (e) {
            console.error('Respuesta inválida:', raw);
            showNotification('Error', 'El servidor devolvió una respuesta inválida al cargar pasos.', 'error');
            return [];
        }

        if (result.status === 'success') {
            const steps = Array.isArray(result.data && result.data.steps) ? result.data.steps : [];
            if (currentFlow && Number(currentFlow.id) === Number(flowId)) {
                currentFlow.steps = steps;
            }
            renderFlowSteps(steps);
            return steps;
        }

        renderFlowSteps([]);
        return [];
    } catch (error) {
        console.error('Error cargando pasos:', error);
        showNotification('Error', 'No se pudieron cargar los pasos del flujo.', 'error');
        renderFlowSteps([]);
        return [];
    }
}

function stepKind(step) {
    const type = String(step && (step.step_type || step.type) || 'text').toLowerCase();

    if (type === 'menu') return 'menu';

    if (type === 'media') {
        const mediaType = String(step.media_type || step.mediaType || 'image').toLowerCase();
        if (mediaType === 'video') return 'video';
        if (mediaType === 'document' || mediaType === 'file') return 'document';
        return 'image';
    }

    return 'text';
}

function stepKindMeta(step) {
    return RB_KINDS[stepKind(step)] || RB_KINDS.text;
}

function stepOptions(step) {
    let options = step && step.options;
    if (typeof options === 'string') {
        options = safeJsonParse(options, []);
    }
    return Array.isArray(options) ? options : [];
}

function mediaLabel(type, url) {
    const labels = { image: 'Imagen', video: 'Video', document: 'Documento' };
    const icon = type === 'video' ? 'fa-video' : (type === 'document' ? 'fa-file-lines' : 'fa-image');
    const name = String(url || '').split('/').pop() || 'archivo';
    return `<i class="fas ${icon}"></i><span>${labels[type] || 'Archivo'} · ${escapeHtml(name)}</span>`;
}

/* ---------- Canvas visual ---------- */
function renderFlowSteps(steps) {
    const container = document.getElementById('flow-steps');
    if (!container) return;

    steps = Array.isArray(steps) ? steps : [];

    const startNode = `
        <div class="rb-node rb-node--start">
            <div class="rb-node-head">
                <div class="rb-node-ic" style="background:#dcfce7;color:#15803d;">
                    <i class="fas fa-bolt"></i>
                </div>
                <div>
                    <div class="rb-node-type">Disparador</div>
                    <div class="rb-node-title">${escapeHtml((currentFlow && currentFlow.trigger) || 'Sin disparador')}</div>
                </div>
            </div>
        </div>
        <div class="rb-connector"></div>
    `;

    const stepNodes = steps.map((step, index) => {
        const kind = stepKind(step);
        const meta = RB_KINDS[kind] || RB_KINDS.text;
        const options = stepOptions(step);
        const mediaType = kind === 'image' ? 'image' : (kind === 'video' ? 'video' : 'document');
        const isMedia = kind === 'image' || kind === 'video' || kind === 'document';

        const mediaBlock = (isMedia && step.media_url)
            ? `<div class="rb-media">${mediaLabel(mediaType, step.media_url)}</div>`
            : '';

        const contentBlock = step.content
            ? `<div class="rb-node-body">${escapeHtml(step.content)}</div>`
            : '';

        const optionsBlock = options.length
            ? `<div class="rb-options">${options.map(option => `
                    <span class="rb-option">
                        <i class="fas fa-reply" style="font-size:.55rem;"></i>
                        ${escapeHtml(option.text || option.value || '')}
                    </span>
                `).join('')}</div>`
            : '';

        return `
            <div class="rb-node" data-step-id="${step.id}" draggable="true" ondragstart="onStepDragStart(event, ${step.id})" ondragover="onStepDragOver(event)" ondrop="onStepDrop(event, ${step.id})" style="cursor:move;">
                <div class="rb-node-head">
                    <div class="rb-node-ic" style="${meta.iconStyle}">
                        <i class="fas ${meta.icon}"></i>
                    </div>
                    <div>
                        <div class="rb-node-type">${meta.label}</div>
                        <div class="rb-node-title">Paso ${index + 1}</div>
                    </div>
                    <div style="display:flex; gap:4px; margin-left:auto;">
                        <button type="button" class="rb-node-del" style="color:#2563eb;"
                            onclick="editFlowStepById(${step.id})" title="Editar paso">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button type="button" class="rb-node-del"
                            onclick="deleteFlowStep(${step.id})" title="Eliminar paso">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </div>
                ${mediaBlock}
                ${contentBlock}
                ${optionsBlock}
            </div>
            <div class="rb-connector"></div>
        `;
    }).join('');

    const addNode = `
        <div class="rb-node rb-node--add">
            <div class="rb-add-title"><i class="fas fa-plus"></i> Agregar paso</div>
            <div class="rb-add-grid">
                <button type="button" class="rb-add-btn rb-add-btn--text" onclick="addStep('text')">
                    <i class="fas fa-comment"></i> Texto
                </button>
                <button type="button" class="rb-add-btn rb-add-btn--image" onclick="addStep('image')">
                    <i class="fas fa-image"></i> Imagen + texto
                </button>
                <button type="button" class="rb-add-btn rb-add-btn--video" onclick="addStep('video')">
                    <i class="fas fa-video"></i> Video + texto
                </button>
                <button type="button" class="rb-add-btn rb-add-btn--doc" onclick="addStep('document')">
                    <i class="fas fa-file-lines"></i> Documento + texto
                </button>
                <button type="button" class="rb-add-btn rb-add-btn--menu" onclick="addStep('menu')">
                    <i class="fas fa-list-ul"></i> Menú de opciones
                </button>
            </div>
        </div>
        <div class="rb-connector"></div>
    `;

    const endNode = `
        <div class="rb-node rb-node--end">
            <i class="fas fa-flag-checkered" style="margin-right:6px;"></i> Fin del flujo
        </div>
    `;

    container.innerHTML = startNode + stepNodes + addNode + endNode;

    renderPreview(steps);
    updateDashboardStats();
}

/* ---------- Vista previa WhatsApp ---------- */
function renderPreview(steps) {
    const body = document.getElementById('rb-preview-body');
    if (!body) return;

    steps = Array.isArray(steps) ? steps : [];

    const trigger = (currentFlow && currentFlow.trigger) || 'hola';

    let html = `
        <div class="rb-bubble" style="background:#fff;">
            ${escapeHtml(trigger)}
            <small>Cliente</small>
        </div>
    `;

    if (!steps.length) {
        html += `
            <div class="rb-bubble" style="color:#94a3b8;">
                Aún no hay respuestas. Agrega un paso para ver la conversación.
            </div>
        `;
        body.innerHTML = html;
        return;
    }

    steps.forEach(step => {
        const kind = stepKind(step);
        const isMedia = kind === 'image' || kind === 'video' || kind === 'document';
        const options = stepOptions(step);

        let bubble = '<div class="rb-bubble">';

        if (isMedia && step.media_url) {
            bubble += `<div class="rb-bubble-media">${mediaLabel(kind, step.media_url)}</div>`;
        }

        if (step.content) {
            bubble += escapeHtml(step.content);
        }

        if (kind === 'menu' && options.length) {
            bubble += '<div style="margin-top:7px;display:grid;gap:4px;">' + options.map(option => `
                <span style="display:block;padding:5px 8px;border:1px solid #e2e8f0;border-radius:7px;background:#f8fafc;font-size:.7rem;color:#334155;">
                    ${escapeHtml(option.text || option.value || '')}
                </span>
            `).join('') + '</div>';
        }

        if (!step.content && !(isMedia && step.media_url) && !(kind === 'menu' && options.length)) {
            bubble += '<span style="color:#94a3b8;">Paso sin contenido</span>';
        }

        bubble += '</div>';
        html += bubble;
    });

    html += '<div class="rb-reply-chip"><i class="fas fa-check-double"></i> Flujo automático</div>';

    body.innerHTML = html;
}

/* ---------- Agregar paso ---------- */
function addStep(kind) {
    if (!currentFlow || !currentFlow.id) {
        showNotification('Selecciona un flujo', 'Debes seleccionar un flujo antes de agregar pasos.', 'warning');
        return;
    }

    if (kind === 'text') {
        createTextStepPrompt(currentFlow.id);
    } else if (kind === 'menu') {
        createMenuStepPrompt(currentFlow.id);
    } else if (kind === 'image' || kind === 'video' || kind === 'document') {
        createMediaStepPrompt(currentFlow.id, kind);
    }
}

function stepFormButtons(label) {
    return `
        <div style="display:flex;justify-content:flex-end;gap:10px;padding-top:4px;">
            <button type="button" onclick="closeModal()" class="rb-btn rb-btn--ghost">Cancelar</button>
            <button type="submit" class="rb-btn rb-btn--primary">
                <i class="fas fa-plus"></i> ${label}
            </button>
        </div>
    `;
}

function createTextStepPrompt(flowId) {
    createModal('Agregar mensaje de texto', `
        <form id="step-text-form" class="rb-form" style="padding:0;">
            <div class="rb-field">
                <label for="step-text-content">Mensaje</label>
                <textarea id="step-text-content" rows="5" required
                    placeholder="Escribe el texto que enviará el robot"></textarea>
            </div>
            ${stepFormButtons('Agregar texto')}
        </form>
    `);

    const form = document.getElementById('step-text-form');
    if (!form) return;

    form.addEventListener('submit', async function (e) {
        e.preventDefault();
        const content = document.getElementById('step-text-content').value.trim();
        if (!content) return;
        const ok = await createFlowStep(flowId, { type: 'text', content: content });
        if (ok) closeModal();
    });
}

function createMenuStepPrompt(flowId) {
    createModal('Agregar menú de opciones', `
        <form id="step-menu-form" class="rb-form" style="padding:0;">
            <div class="rb-field">
                <label for="step-menu-content">Texto del menú</label>
                <textarea id="step-menu-content" rows="3" required
                    placeholder="Ej: Selecciona una opción"></textarea>
            </div>

            <div class="rb-field">
                <label for="step-menu-options">Opciones (una por línea)</label>
                <textarea id="step-menu-options" rows="4" required
                    placeholder="Ventas&#10;Soporte&#10;Facturación"></textarea>
            </div>
            ${stepFormButtons('Agregar menú')}
        </form>
    `);

    const form = document.getElementById('step-menu-form');
    if (!form) return;

    form.addEventListener('submit', async function (e) {
        e.preventDefault();

        const content = document.getElementById('step-menu-content').value.trim();
        const rows = document.getElementById('step-menu-options').value
            .split('\n')
            .map(v => v.trim())
            .filter(Boolean);

        if (!content || !rows.length) return;

        const options = rows.map(option => ({
            text: option,
            value: option.toLowerCase().replace(/\s+/g, '_')
        }));

        const ok = await createFlowStep(flowId, { type: 'menu', content: content, options: options });
        if (ok) closeModal();
    });
}

function createMediaStepPrompt(flowId, kind) {
    const meta = RB_KINDS[kind] || RB_KINDS.image;
    const mediaType = meta.mediaType || 'image';

    const acceptMap = {
        image: 'image/png,image/jpeg,image/jpg,image/webp,image/gif',
        video: 'video/mp4,video/3gpp,video/webm,video/quicktime',
        document: '.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.csv'
    };
    const accept = acceptMap[mediaType] || '*/*';

    createModal(`Agregar ${meta.title.toLowerCase()}`, `
        <form id="step-media-form" class="rb-form" style="padding:0;">
            <div class="rb-field">
                <label for="step-media-file">Archivo (${meta.label})</label>
                <input id="step-media-file" type="file" accept="${accept}" required>
                <small style="color:#64748b;font-size:.68rem;">Se subirá y se guardará la URL automáticamente.</small>
            </div>

            <div class="rb-field">
                <label for="step-media-content">Texto o caption (opcional)</label>
                <textarea id="step-media-content" rows="4"
                    placeholder="Texto que acompaña el archivo"></textarea>
            </div>
            ${stepFormButtons('Agregar ' + meta.label.toLowerCase())}
        </form>
    `);

    const form = document.getElementById('step-media-form');
    if (!form) return;

    form.addEventListener('submit', async function (e) {
        e.preventDefault();

        const fileInput = document.getElementById('step-media-file');
        const file = fileInput && fileInput.files ? fileInput.files[0] : null;
        const content = document.getElementById('step-media-content').value.trim();
        if (!file) {
            showNotification('Archivo requerido', 'Selecciona un archivo para continuar.', 'warning');
            return;
        }

        const submitBtn = form.querySelector('button[type="submit"]');
        if (submitBtn) { submitBtn.disabled = true; submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Subiendo...'; }

        try {
            const fd = new FormData();
            fd.append('file', file);
            const uploadRes = await fetch((window.API_BASE || API_BASE) + '?path=files/upload', {
                method: 'POST',
                body: fd
            });
            const uploadJson = await uploadRes.json().catch(() => ({}));
            if (!uploadRes.ok || uploadJson.status !== 'success' || !uploadJson.data || !uploadJson.data.url) {
                const msg = (uploadJson && (uploadJson.message || (uploadJson.data && uploadJson.data.message))) || 'No se pudo subir el archivo.';
                showNotification('Error al subir', msg, 'error');
                if (submitBtn) { submitBtn.disabled = false; submitBtn.innerHTML = '<i class="fas fa-plus"></i> Agregar ' + (meta.label || '').toLowerCase(); }
                return;
            }

            const mediaUrl = uploadJson.data.url;
            const ok = await createFlowStep(flowId, {
                type: 'media',
                content: content,
                media_url: mediaUrl,
                media_type: mediaType
            });
            if (ok) closeModal();
        } catch (err) {
            console.error(err);
            showNotification('Error', 'Ocurrió un error al subir el archivo.', 'error');
        } finally {
            if (submitBtn && document.getElementById('step-media-form')) {
                submitBtn.disabled = false;
            }
        }
    });
}

async function createFlowStep(flowId, payload) {
    try {
        const response = await fetch(`${API_BASE}?path=robot/flow/step`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(Object.assign({ flow_id: flowId }, payload))
        });

        const result = await response.json();

        if (result.status === 'success') {
            showNotification('Paso agregado', 'El paso se agregó al flujo.', 'success');
            await refreshAfterStepChange(flowId);
            return true;
        }

        showNotification('Error', result.message || 'No se pudo crear el paso.', 'error');
        return false;
    } catch (error) {
        console.error('Error creando paso:', error);
        showNotification('Error', 'Ocurrió un error al crear el paso.', 'error');
        return false;
    }
}

async function deleteFlowStep(stepId) {
    if (!confirm('¿Eliminar este paso del flujo?')) return;

    try {
        const response = await fetch(`${API_BASE}?path=robot/flow/step/${stepId}`, {
            method: 'DELETE'
        });

        const result = await response.json();

        if (result.status === 'success') {
            showNotification('Paso eliminado', 'El paso fue eliminado correctamente.', 'success');
            if (currentFlow && currentFlow.id) {
                await refreshAfterStepChange(currentFlow.id);
            }
        } else {
            showNotification('Error', result.message || 'No se pudo eliminar el paso.', 'error');
        }
    } catch (error) {
        console.error('Error eliminando paso:', error);
        showNotification('Error', 'Ocurrió un error al eliminar el paso.', 'error');
    }
}

let _dragStepId = null;
function onStepDragStart(e, stepId) { _dragStepId = stepId; e.dataTransfer.effectAllowed = 'move'; }
function onStepDragOver(e) { e.preventDefault(); e.dataTransfer.dropEffect = 'move'; }
async function onStepDrop(e, targetStepId) {
    e.preventDefault();
    if (!_dragStepId || _dragStepId === targetStepId || !currentFlow) return;
    const ids = Array.from(document.querySelectorAll('#flow-steps [data-step-id]')).map(el => Number(el.dataset.stepId));
    const fromIdx = ids.indexOf(Number(_dragStepId));
    const toIdx = ids.indexOf(Number(targetStepId));
    if (fromIdx < 0 || toIdx < 0) return;
    ids.splice(toIdx, 0, ids.splice(fromIdx, 1)[0]);
    try {
        const response = await fetch(`${API_BASE}?path=robot/flow/steps/reorder`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ flow_id: currentFlow.id, step_ids: ids })
        });
        const result = await response.json();
        if (result.status === 'success') { await loadFlowSteps(currentFlow.id); }
        else { showNotification('Error', result.message || 'No se pudo reordenar.', 'error'); }
    } catch (err) { console.error(err); showNotification('Error', 'No se pudo reordenar los pasos.', 'error'); }
};

async function editFlowStepById(stepId) {
    if (!currentFlow || !Array.isArray(currentFlow.steps)) return;
    const step = currentFlow.steps.find(s => Number(s.id) === Number(stepId));
    if (!step) { showNotification('Error', 'Paso no encontrado.', 'error'); return; }
    await editFlowStep(step);
}
window.editFlowStepById = editFlowStepById;

async function editFlowStep(step) {
    if (!step || !step.id) return;
    const kind = stepKind(step);
    const opts = stepOptions(step);
    const optsText = opts.map(o => (o.text || o.value || '')).filter(Boolean).join(', ');

    if (kind === 'text') {
        createModal('Editar mensaje de texto', `
            <form id="rb-edit-step-form" class="rb-form-grid">
                <div>
                    <label class="rb-field-label" style="color:#334155;font-weight:600;">Texto del mensaje</label>
                    <textarea id="rb-est-content" class="rb-input" rows="5" required style="width:100%;min-height:120px;padding:10px 12px;border:1px solid #cbd5e1;border-radius:10px;font-size:14px;color:#0f172a;background:#fff;resize:vertical;">${escapeHtml(step.content || '')}</textarea>
                </div>
                <div>
                    <label class="rb-field-label" style="color:#334155;font-weight:600;">Pausa antes de enviar (segundos)</label>
                    <input type="number" id="rb-est-delay" class="rb-input" min="0" max="3" value="${Number(step.delay || 0)}" style="width:100%;padding:10px 12px;border:1px solid #cbd5e1;border-radius:10px;font-size:14px;color:#0f172a;background:#fff;">
                </div>
                <div class="rb-modal-actions">
                    <button type="button" onclick="closeModal()" class="rb-btn rb-btn--ghost">Cancelar</button>
                    <button type="submit" class="rb-btn rb-btn--primary">Guardar</button>
                </div>
            </form>
        `, '420px');
        document.getElementById('rb-edit-step-form').addEventListener('submit', async (e) => {
            e.preventDefault();
            const payload = {
                id: step.id,
                type: 'text',
                content: document.getElementById('rb-est-content').value.trim(),
                delay: parseInt(document.getElementById('rb-est-delay').value || '0', 10) || 0
            };
            const ok = await window.updateFlowStepApi(payload);
            if (ok) closeModal();
        });
        return;
    }

    if (kind === 'menu') {
        createModal('Editar menú de opciones', `
            <form id="rb-edit-step-form" class="rb-form-grid">
                <div>
                    <label class="rb-field-label" style="color:#334155;font-weight:600;">Mensaje del menú</label>
                    <textarea id="rb-esm-content" class="rb-input" rows="4" required style="width:100%;min-height:100px;padding:10px 12px;border:1px solid #cbd5e1;border-radius:10px;font-size:14px;color:#0f172a;background:#fff;resize:vertical;">${escapeHtml(step.content || '')}</textarea>
                </div>
                <div>
                    <label class="rb-field-label" style="color:#334155;font-weight:600;">Opciones (separadas por coma)</label>
                    <input type="text" id="rb-esm-options" class="rb-input" required value="${escapeHtml(optsText)}" style="width:100%;padding:10px 12px;border:1px solid #cbd5e1;border-radius:10px;font-size:14px;color:#0f172a;background:#fff;">
                </div>
                <div class="rb-modal-actions">
                    <button type="button" onclick="closeModal()" class="rb-btn rb-btn--ghost">Cancelar</button>
                    <button type="submit" class="rb-btn rb-btn--primary">Guardar</button>
                </div>
            </form>
        `, '420px');
        document.getElementById('rb-edit-step-form').addEventListener('submit', async (e) => {
            e.preventDefault();
            const options = document.getElementById('rb-esm-options').value.split(',').map((text, index) => ({
                id: `opt_${index + 1}`,
                text: text.trim(),
                value: text.trim().toLowerCase().replace(/[^a-z0-9]+/g, '_')
            })).filter(opt => opt.text);
            const payload = { id: step.id, type: 'menu', content: document.getElementById('rb-esm-content').value.trim(), options };
            const ok = await window.updateFlowStepApi(payload);
            if (ok) closeModal();
        });
        return;
    }

    // media types
    const meta = RB_KINDS[kind] || RB_KINDS.image;
    createModal(`Editar ${meta.title.toLowerCase()}`, `
        <form id="rb-edit-step-form" class="rb-form-grid">
            <div>
                <label class="rb-field-label" style="color:#334155;font-weight:600;">URL de ${meta.title.toLowerCase()}</label>
                <input type="url" id="rb-esm-media" class="rb-input" value="${escapeHtml(step.media_url || '')}" placeholder="https://..." style="width:100%;padding:10px 12px;border:1px solid #cbd5e1;border-radius:10px;font-size:14px;color:#0f172a;background:#fff;">
            </div>
            <div>
                <label class="rb-field-label" style="color:#334155;font-weight:600;">Texto que acompaña el archivo</label>
                <textarea id="rb-esm-content" class="rb-input" rows="3" style="width:100%;min-height:90px;padding:10px 12px;border:1px solid #cbd5e1;border-radius:10px;font-size:14px;color:#0f172a;background:#fff;resize:vertical;">${escapeHtml(step.content || '')}</textarea>
            </div>
            <div class="rb-modal-actions">
                <button type="button" onclick="closeModal()" class="rb-btn rb-btn--ghost">Cancelar</button>
                <button type="submit" class="rb-btn rb-btn--primary">Guardar</button>
            </div>
        </form>
    `, '480px');
    document.getElementById('rb-edit-step-form').addEventListener('submit', async (e) => {
        e.preventDefault();
        const payload = {
            id: step.id,
            type: 'media',
            content: document.getElementById('rb-esm-content').value.trim(),
            media_url: document.getElementById('rb-esm-media').value.trim(),
            media_type: kind === 'image' ? 'image' : (kind === 'video' ? 'video' : 'document')
        };
        const ok = await window.updateFlowStepApi(payload);
        if (ok) closeModal();
    });
};

async function updateFlowStepApi(payload) {
    try {
        const response = await fetch(`${API_BASE}?path=robot/flow/step/${payload.id}`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });
        const result = await response.json();
        if (result.status === 'success') {
            showNotification('Éxito', 'Paso actualizado correctamente.', 'success');
            if (currentFlow) await loadFlowSteps(currentFlow.id);
            return true;
        }
        showNotification('Error', result.message || 'No se pudo actualizar el paso.', 'error');
        return false;
    } catch (error) {
        console.error('Error actualizando paso:', error);
        showNotification('Error', 'No se pudo actualizar el paso.', 'error');
        return false;
    }
};

async function refreshAfterStepChange(flowId) {
    const steps = await loadFlowSteps(flowId);
    if (currentFlow && Number(currentFlow.id) === Number(flowId)) {
        currentFlow.steps = steps;
        renderFlows();
        renderPreview(steps);
    }
}

// Expose for inline handlers
window.editFlowStepById = editFlowStepById;
window.editFlowStep = editFlowStep;
window.updateFlowStepApi = updateFlowStepApi;
window.onStepDragStart = onStepDragStart;
window.onStepDragOver = onStepDragOver;
window.onStepDrop = onStepDrop;
