(function resolveApiBases() {
    if (window.API_BASE && window.GROUPS_API_BASE && window.CHAT_PUBLIC_BASE) {
        return;
    }
    let base = '';
    try {
        const src = (document.currentScript && document.currentScript.src) || '';
        if (src) {
            const path = new URL(src, window.location.href).pathname;
            const idx = path.indexOf('/frontend/');
            base = idx >= 0 ? path.substring(0, idx) : '';
        }
    } catch (e) {
        base = '';
    }
    window.API_BASE = window.API_BASE || (base + '/backend/routes/api.php');
    window.GROUPS_API_BASE = window.GROUPS_API_BASE || (base + '/backend/routes/groups.php');
    window.CHAT_PUBLIC_BASE = window.CHAT_PUBLIC_BASE || (base + '/frontend/chat/');
})();

const API_BASE = window.API_BASE;
const GROUPS_API_BASE = window.GROUPS_API_BASE;
const CHAT_PUBLIC_BASE = window.CHAT_PUBLIC_BASE;

let contacts = new Map();
let allChats = [];
let handoffsByPhone = new Map();
let assignmentsByPhone = new Map();
let chatGatingEnabled = false;
let chatIsolationEnabled = true;
let chatShowAll = false;
let chatMe = null;
let chatAreas = [];
let chatAdvisors = [];
let chatNotifications = [];
let notificationIds = new Set();
let notificationsPrimed = false;
let notificationsInterval = null;
let currentChat = null;
let selectedContact = null;
let messages = [];
let currentTab = 'todos';
let unreadChats = new Set();
let favoriteChats = new Set();
let refreshInterval = null;
let searchTimeout = null;
let notificationPermission = false;
let isPageVisible = true;
let unreadCount = 0;
let originalTitle = 'WhatsApp API Messenger';
let contactsRouteWarned = false;
let sendingMessage = false;
let selectedFile = null;
// === Para los grupos
let groups = [];
let currentGroup = null;
let groupAvailableContacts = [];
let selectedGroupMemberIds = new Set();
let groupMembersSearchTimeout = null;



document.addEventListener('DOMContentLoaded', async function() {
    console.log('🚀 Iniciando chat...');

    setupEventListeners();
    setupTabEventListeners();
    setupVisibilityHandlers();
    initializeNotifications();
    setupMediaDelegation();
    setupGroupEventListeners();
    setupNewChatEventListeners();
    setupNotificationsEventListeners();
    toggleGroupActionButtons(false);


    await Promise.all([
        loadContacts(),
        loadGroups()
    ]);

    startAutoRefresh();
    startNotificationsPolling();
    checkPhoneParameter();

    console.log('✅ Chat iniciado');
});


function setupEventListeners() {
    const messageInput = document.getElementById('message-input');
    const sendBtn = document.getElementById('send-button');
    const searchInput = document.getElementById('search-input');
    const fileInput = document.getElementById('file-input');

    if (messageInput) {
        messageInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                sendMessage();
            }
        });
    }

    if (sendBtn) {
        sendBtn.addEventListener('click', sendMessage);
    }

    if (searchInput) {
        searchInput.addEventListener('input', function(e) {
            const term = e.target.value.trim();
            if (searchTimeout) clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                filterChatsByTab(currentTab, term);
            }, 250);
        });
    }

    if (fileInput) {
        fileInput.addEventListener('change', handleFileSelection);
    }

    document.getElementById('menu-campanas')?.addEventListener('click', function() {
        window.location.href = (window.PANEL_URL || 'dashboard.php') + '?section=templates';
    });
}

function setupTabEventListeners() {
    document.querySelectorAll('[data-tab]').forEach(btn => {
        btn.addEventListener('click', function() {
            switchTab(this.dataset.tab);
        });
    });
}


/*
function setupGroupEventListeners() {
    const openBtn = document.getElementById('open-create-group-modal');
    const closeBtn = document.getElementById('close-create-group-modal');
    const cancelBtn = document.getElementById('cancel-create-group');
    const modal = document.getElementById('create-group-modal');
    const form = document.getElementById('create-group-form');

    if (openBtn) {
        openBtn.addEventListener('click', openCreateGroupModal);
    }

    if (closeBtn) {
        closeBtn.addEventListener('click', closeCreateGroupModal);
    }

    if (cancelBtn) {
        cancelBtn.addEventListener('click', closeCreateGroupModal);
    }

    if (modal) {
        modal.addEventListener('click', function(e) {
            if (e.target === modal) {
                closeCreateGroupModal();
            }
        });
    }

    if (form) {
        form.addEventListener('submit', async function(e) {
            e.preventDefault();
            await submitCreateGroupForm();
        });
    }
}
*/

function setupGroupEventListeners() {
    const openBtn = document.getElementById('open-create-group-modal');
    const closeBtn = document.getElementById('close-create-group-modal');
    const cancelBtn = document.getElementById('cancel-create-group');
    const modal = document.getElementById('create-group-modal');
    const form = document.getElementById('create-group-form');

    const groupAddMembersBtn = document.getElementById('group-add-members-btn');
    const groupMembersModal = document.getElementById('group-members-modal');
    const groupMembersCloseBtn = document.getElementById('close-group-members-modal');
    const groupMembersCancelBtn = document.getElementById('cancel-group-members-modal');
    const groupMembersSaveBtn = document.getElementById('save-group-members-btn');
    const groupMembersSearch = document.getElementById('group-members-search');

    if (openBtn) {
        openBtn.addEventListener('click', openCreateGroupModal);
    }

    if (closeBtn) {
        closeBtn.addEventListener('click', closeCreateGroupModal);
    }

    if (cancelBtn) {
        cancelBtn.addEventListener('click', closeCreateGroupModal);
    }

    if (modal) {
        modal.addEventListener('click', function(e) {
            if (e.target === modal) {
                closeCreateGroupModal();
            }
        });
    }

    if (form) {
        form.addEventListener('submit', async function(e) {
            e.preventDefault();
            await submitCreateGroupForm();
        });
    }

    if (groupAddMembersBtn) {
        groupAddMembersBtn.addEventListener('click', openGroupMembersModal);
    }

    if (groupMembersCloseBtn) {
        groupMembersCloseBtn.addEventListener('click', closeGroupMembersModal);
    }

    if (groupMembersCancelBtn) {
        groupMembersCancelBtn.addEventListener('click', closeGroupMembersModal);
    }

    if (groupMembersModal) {
        groupMembersModal.addEventListener('click', function(e) {
            if (e.target === groupMembersModal) {
                closeGroupMembersModal();
            }
        });
    }

    if (groupMembersSaveBtn) {
        groupMembersSaveBtn.addEventListener('click', saveSelectedGroupMembers);
    }

    if (groupMembersSearch) {
        groupMembersSearch.addEventListener('input', function(e) {
            const term = e.target.value.trim();

            if (groupMembersSearchTimeout) {
                clearTimeout(groupMembersSearchTimeout);
            }

            groupMembersSearchTimeout = setTimeout(() => {
                loadAvailableContactsForGroup(currentGroup, term);
            }, 250);
        });
    }
}





function openCreateGroupModal() {
    const modal = document.getElementById('create-group-modal');
    if (!modal) return;

    modal.classList.remove('hidden');
    modal.classList.add('flex');

    const input = document.getElementById('group-name');
    if (input) {
        setTimeout(() => input.focus(), 50);
    }
}

function closeCreateGroupModal() {
    const modal = document.getElementById('create-group-modal');
    if (!modal) return;

    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

async function submitCreateGroupForm() {
    const form = document.getElementById('create-group-form');
    const colorInput = document.getElementById('group-color');

    if (!form) return;

    const formData = new FormData(form);

    try {
        const response = await fetch(`${GROUPS_API_BASE}?action=create`, {
            method: 'POST',
            body: formData,
            credentials: 'include'
        });

        const result = await response.json();

        if (!result.success) {
            throw new Error(result.message || 'No se pudo crear el grupo');
        }

        form.reset();

        if (colorInput) {
            colorInput.value = '#10b981';
        }

        closeCreateGroupModal();
        showTemporaryToast('Grupo creado correctamente', 'success');
        await loadGroups();

        if (currentTab === 'grupos') {
            filterChatsByTab('grupos', document.getElementById('search-input')?.value.trim() || '');
        }
    } catch (error) {
        console.error('❌ Error creando grupo:', error);
        showTemporaryToast(error.message || 'Error creando grupo', 'error');
    }
}

async function loadGroups() {
    try {
        const response = await fetch(`${GROUPS_API_BASE}?action=list`, {
            method: 'GET',
            headers: {
                'Accept': 'application/json'
            },
            credentials: 'include'
        });

        if (!response.ok) {
            throw new Error(`HTTP ${response.status}: ${response.statusText}`);
        }

        const result = await response.json();

        if (!result.success) {
            throw new Error(result.message || 'No se pudieron cargar los grupos');
        }

        groups = Array.isArray(result.groups) ? result.groups : [];
    } catch (error) {
        console.error('❌ Error cargando grupos:', error);
        groups = [];
    }
}

function renderGroups(groupsList) {
    const chatList = document.getElementById('chat-list');
    if (!chatList) return;

    if (!groupsList || groupsList.length === 0) {
        chatList.innerHTML = `
            <div class="p-6 text-center text-gray-500">
                <div class="text-4xl mb-4">👥</div>
                <p>No hay grupos creados</p>
            </div>
        `;
        return;
    }

    chatList.innerHTML = groupsList.map(group => {
        const isActive = currentGroup === String(group.id);
        const color = group.color || '#10b981';
        const initials = getGroupInitials(group.name || 'Grupo');
        const membersCount = parseInt(group.members_count || 0, 10);

        return `
            <div
                class="group-item px-3 py-3 border-b border-gray-100 hover:bg-[#f7f8f8] cursor-pointer transition ${isActive ? 'bg-[#f0f2f5] border-l-4 border-l-[#00a884]' : 'bg-white'}"
                data-group-id="${escapeHtml(String(group.id))}"
                onclick="selectGroup('${escapeJs(String(group.id))}')"
            >
                <div class="flex items-center gap-3">
                    <div class="flex-shrink-0 w-12 h-12 rounded-full flex items-center justify-center text-white font-semibold text-lg" style="background:${escapeAttr(color)};">
                        ${escapeHtml(initials)}
                    </div>

                    <div class="flex-1 min-w-0">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0 flex-1">
                                <h3 class="truncate text-[15px] leading-5 text-[#111b21] font-medium">
                                    ${escapeHtml(group.name || 'Grupo')}
                                </h3>
                                <p class="text-[13px] text-[#667781] truncate mt-0.5">
                                    ${escapeHtml(group.description || 'Sin descripción')}
                                </p>
                            </div>

                            <div class="flex flex-col items-end flex-shrink-0">
                                <span class="mt-1 min-w-[22px] px-2 h-[22px] inline-flex items-center justify-center rounded-full bg-[#e7fcef] text-[#00a884] text-[11px] font-semibold">
                                    ${membersCount} miembros
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        `;
    }).join('');
}

function getGroupInitials(name) {
    const text = String(name || '').trim();
    if (!text) return 'G';

    const parts = text.split(/\s+/).filter(Boolean);
    if (parts.length === 1) {
        return parts[0].substring(0, 2).toUpperCase();
    }

    return (parts[0][0] + parts[1][0]).toUpperCase();
}

/*
function selectGroup(groupId) {
    currentGroup = String(groupId);
    currentChat = null;
    selectedContact = null;

    updateGroupSelection(groupId);
    updateGroupHeader(groupId);

    const messageInputArea = document.getElementById('message-input-area');
    if (messageInputArea) {
        messageInputArea.classList.add('hidden');
        messageInputArea.classList.remove('block');
    }

    const chatMessages = document.getElementById('chat-messages');
    if (chatMessages) {
        const group = groups.find(g => String(g.id) === String(groupId));

        chatMessages.innerHTML = `
            <div class="flex items-center justify-center h-full text-gray-500">
                <div class="text-center max-w-md bg-white/90 rounded-2xl shadow-wa-soft p-8">
                    <div class="w-16 h-16 rounded-full mx-auto mb-4 flex items-center justify-center text-white text-2xl font-bold" style="background:${escapeAttr(group?.color || '#10b981')}">
                        ${escapeHtml(getGroupInitials(group?.name || 'Grupo'))}
                    </div>
                    <h3 class="text-xl font-semibold mb-2">${escapeHtml(group?.name || 'Grupo')}</h3>
                    <p class="text-sm text-wa-muted mb-2">${escapeHtml(group?.description || 'Sin descripción')}</p>
                    <p class="text-sm text-gray-500">Próximo paso: agregar miembros y habilitar envío grupal.</p>
                </div>
            </div>
        `;
    }

    const welcome = document.getElementById('chat-welcome');
    if (welcome) welcome.style.display = 'none';

    if (window.innerWidth < 768) {
        document.getElementById('chat-list-panel')?.classList.add('hidden');
        const panel = document.getElementById('chat-conversation-panel');
        panel?.classList.remove('hidden');
        panel?.classList.add('flex');
    }
}
*/

/*
async function selectGroup(groupId) {
    currentGroup = String(groupId);
    currentChat = null;
    selectedContact = null;

    updateGroupSelection(groupId);
    updateGroupHeader(groupId);
    toggleGroupActionButtons(true);

    const messageInputArea = document.getElementById('message-input-area');
    if (messageInputArea) {
        messageInputArea.classList.add('hidden');
        messageInputArea.classList.remove('block');
    }

    const welcome = document.getElementById('chat-welcome');
    if (welcome) welcome.style.display = 'none';

    await refreshCurrentGroupView();

    if (window.innerWidth < 768) {
        document.getElementById('chat-list-panel')?.classList.add('hidden');
        const panel = document.getElementById('chat-conversation-panel');
        panel?.classList.remove('hidden');
        panel?.classList.add('flex');
    }
}
*/

async function selectGroup(groupId) {
    currentGroup = String(groupId);
    currentChat = null;
    selectedContact = null;

    updateGroupSelection(groupId);
    updateGroupHeader(groupId);
    toggleGroupActionButtons(true);

    // ✅ Mostrar input de chat para grupo
    const messageInputArea = document.getElementById('message-input-area');
    if (messageInputArea) {
        messageInputArea.classList.remove('hidden');
        messageInputArea.classList.add('block');
    }

    const welcome = document.getElementById('chat-welcome');
    if (welcome) welcome.style.display = 'none';

    await refreshCurrentGroupView(); // sigue mostrando miembros

    // ✅ cargar historial del grupo en el mismo contenedor de mensajes
    await loadGroupMessages(currentGroup);

    if (window.innerWidth < 768) {
        document.getElementById('chat-list-panel')?.classList.add('hidden');
        const panel = document.getElementById('chat-conversation-panel');
        panel?.classList.remove('hidden');
        panel?.classList.add('flex');
    }

    // focus al input
    const input = document.getElementById('message-input');
    if (input) input.focus();
}


async function loadGroupMessages(groupId) {
    try {
        const response = await fetch(`${API_BASE}?path=messages&group_id=${encodeURIComponent(groupId)}`, {
            method: 'GET',
            headers: { 'Accept': 'application/json' }
        });

        if (!response.ok) {
            throw new Error(`HTTP ${response.status}: ${response.statusText}`);
        }

        const result = await response.json();

        // backend esperado: { status:'success', data:[...] }
        const msgs = (result.status === 'success' && Array.isArray(result.data)) ? result.data : [];
        messages = msgs;

        renderMessages(msgs);
    } catch (error) {
        console.error('❌ Error cargando mensajes del grupo:', error);
        messages = [];
        renderMessages([]);
    }
}


async function openGroupMembersModal() {
    if (!currentGroup) {
        showTemporaryToast('Primero selecciona un grupo', 'warning');
        return;
    }

    selectedGroupMemberIds = new Set();

    const modal = document.getElementById('group-members-modal');
    const subtitle = document.getElementById('group-members-modal-subtitle');
    const searchInput = document.getElementById('group-members-search');

    const group = groups.find(g => String(g.id) === String(currentGroup));

    if (subtitle) {
        subtitle.textContent = `Selecciona contactos para "${group?.name || 'Grupo'}"`;
    }

    if (searchInput) {
        searchInput.value = '';
    }

    if (modal) {
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    updateSelectedGroupMembersCount();
    await loadAvailableContactsForGroup(currentGroup, '');

    if (searchInput) {
        setTimeout(() => searchInput.focus(), 50);
    }
}

function toggleGroupActionButtons(show) {
    const addMembersBtn = document.getElementById('group-add-members-btn');
    if (!addMembersBtn) return;

    if (show) {
        addMembersBtn.classList.remove('hidden');
        addMembersBtn.classList.add('inline-flex');
    } else {
        addMembersBtn.classList.add('hidden');
        addMembersBtn.classList.remove('inline-flex');
    }
}




function closeGroupMembersModal() {
    const modal = document.getElementById('group-members-modal');
    if (!modal) return;

    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

async function loadAvailableContactsForGroup(groupId, search = '') {
    const list = document.getElementById('group-members-list');
    if (!list || !groupId) return;

    list.innerHTML = `<div class="p-6 text-center text-gray-500">Cargando contactos...</div>`;

    try {
        const response = await fetch(`${GROUPS_API_BASE}?action=available-contacts&group_id=${encodeURIComponent(groupId)}&search=${encodeURIComponent(search)}`, {
            method: 'GET',
            headers: {
                'Accept': 'application/json'
            },
            credentials: 'include'
        });

        if (!response.ok) {
            throw new Error(`HTTP ${response.status}: ${response.statusText}`);
        }

        const result = await response.json();

        if (!result.success) {
            throw new Error(result.message || 'No se pudieron cargar los contactos');
        }

        groupAvailableContacts = Array.isArray(result.contacts) ? result.contacts : [];
        renderAvailableContactsForGroup(groupAvailableContacts);
    } catch (error) {
        console.error('❌ Error cargando contactos para grupo:', error);
        list.innerHTML = `<div class="p-6 text-center text-red-500">Error cargando contactos</div>`;
    }
}

function renderAvailableContactsForGroup(contactsList) {
    const list = document.getElementById('group-members-list');
    if (!list) return;

    if (!contactsList || contactsList.length === 0) {
        list.innerHTML = `
            <div class="p-6 text-center text-gray-500">
                No hay contactos disponibles
            </div>
        `;
        return;
    }

    list.innerHTML = contactsList.map(contact => {
        const contactId = String(contact.id);
        const fullName = `${contact.name || ''} ${contact.last_name || ''}`.trim() || `+${contact.phone || contact.wa_id || ''}`;
        const subtitle = contact.company || contact.phone || contact.wa_id || '';
        const initials = getInitials(contact.name || 'U', contact.last_name || '');
        const checked = selectedGroupMemberIds.has(contactId);
        const alreadyMember = parseInt(contact.is_member || 0, 10) === 1;

        return `
            <label class="flex items-center gap-3 px-4 py-3 border-b border-gray-100 ${alreadyMember ? 'bg-gray-50 opacity-70 cursor-not-allowed' : 'hover:bg-gray-50 cursor-pointer'}">
                <input
                    type="checkbox"
                    class="group-member-checkbox"
                    value="${escapeAttr(contactId)}"
                    ${checked ? 'checked' : ''}
                    ${alreadyMember ? 'disabled' : ''}
                >

                <div class="w-11 h-11 rounded-full bg-green-100 text-green-700 font-semibold flex items-center justify-center flex-shrink-0">
                    ${escapeHtml(initials)}
                </div>

                <div class="flex-1 min-w-0">
                    <div class="text-sm font-medium text-gray-800 truncate">
                        ${escapeHtml(fullName)}
                    </div>
                    <div class="text-xs text-gray-500 truncate">
                        ${escapeHtml(subtitle)}
                    </div>
                    ${alreadyMember ? `
                        <div class="text-xs text-wa-green mt-1 font-medium">Ya pertenece al grupo</div>
                    ` : ''}
                </div>
            </label>
        `;
    }).join('');

    bindGroupMemberCheckboxes();
}

function bindGroupMemberCheckboxes() {
    document.querySelectorAll('.group-member-checkbox').forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            const value = String(this.value);

            if (this.checked) {
                selectedGroupMemberIds.add(value);
            } else {
                selectedGroupMemberIds.delete(value);
            }

            updateSelectedGroupMembersCount();
        });
    });
}

function updateSelectedGroupMembersCount() {
    const countEl = document.getElementById('group-members-selected-count');
    if (!countEl) return;

    const total = selectedGroupMemberIds.size;
    countEl.textContent = `${total} seleccionado${total === 1 ? '' : 's'}`;
}

/*
async function saveSelectedGroupMembers() {
    if (!currentGroup) {
        showTemporaryToast('No hay grupo seleccionado', 'warning');
        return;
    }

    const contactIds = Array.from(selectedGroupMemberIds);

    if (contactIds.length === 0) {
        showTemporaryToast('Selecciona al menos un contacto', 'warning');
        return;
    }

    const saveBtn = document.getElementById('save-group-members-btn');
    const originalText = saveBtn ? saveBtn.innerHTML : '';

    try {
        if (saveBtn) {
            saveBtn.disabled = true;
            saveBtn.innerHTML = 'Guardando...';
        }

        const response = await fetch(`${GROUPS_API_BASE}?action=add-members`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            credentials: 'include',
            body: JSON.stringify({
                group_id: parseInt(currentGroup, 10),
                contact_ids: contactIds.map(id => parseInt(id, 10))
            })
        });

        if (!response.ok) {
            throw new Error(`HTTP ${response.status}: ${response.statusText}`);
        }

        const result = await response.json();

        if (!result.success) {
            throw new Error(result.message || 'No se pudieron agregar miembros');
        }

        showTemporaryToast(result.message || 'Miembros agregados correctamente', 'success');
        closeGroupMembersModal();

        await loadGroups();

        if (currentTab === 'grupos') {
            filterChatsByTab('grupos', document.getElementById('search-input')?.value.trim() || '');
        }

        updateGroupHeader(currentGroup);
        await refreshCurrentGroupView();
    } catch (error) {
        console.error('❌ Error agregando miembros:', error);
        showTemporaryToast(error.message || 'Error agregando miembros', 'error');
    } finally {
        if (saveBtn) {
            saveBtn.disabled = false;
            saveBtn.innerHTML = originalText;
        }
    }
}
*/

async function saveSelectedGroupMembers() {
    if (!currentGroup) {
        showTemporaryToast('No hay grupo seleccionado', 'warning');
        return;
    }

    const contactIds = Array.from(selectedGroupMemberIds);

    if (contactIds.length === 0) {
        showTemporaryToast('Selecciona al menos un contacto', 'warning');
        return;
    }

    const groupIdInt = parseInt(currentGroup, 10);
    const contactIdsInt = contactIds
        .map(id => parseInt(id, 10))
        .filter(n => Number.isInteger(n) && n > 0);

    if (!groupIdInt || contactIdsInt.length === 0) {
        showTemporaryToast('Datos inválidos para guardar miembros', 'error');
        console.error('saveSelectedGroupMembers: datos inválidos', {
            currentGroup,
            contactIds,
            groupIdInt,
            contactIdsInt
        });
        return;
    }

    const saveBtn = document.getElementById('save-group-members-btn');
    const originalText = saveBtn ? saveBtn.innerHTML : '';

    try {
        if (saveBtn) {
            saveBtn.disabled = true;
            saveBtn.innerHTML = 'Guardando...';
        }

        // Debug clave
        console.log('🧾 saveSelectedGroupMembers payload', {
            group_id: groupIdInt,
            contact_ids: contactIdsInt
        });

        const response = await fetch(`${GROUPS_API_BASE}?action=add-members`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            credentials: 'include',
            body: JSON.stringify({
                group_id: groupIdInt,
                contact_ids: contactIdsInt
            })
        });

        const rawText = await response.text();

        // Debug respuesta
        console.log('📩 add-members response', {
            ok: response.ok,
            status: response.status,
            rawText
        });

        let result = null;
        try {
            result = rawText ? JSON.parse(rawText) : null;
        } catch (e) {
            // Si backend responde HTML/strings por error fatal, igual lo mostramos
            result = null;
        }

        if (!response.ok) {
            throw new Error(`HTTP ${response.status}: ${response.statusText} | ${rawText}`);
        }

        if (!result || result.success !== true) {
            throw new Error((result && (result.message || result.error)) || 'No se pudieron agregar miembros');
        }

        showTemporaryToast(result.message || 'Miembros agregados correctamente', 'success');
        closeGroupMembersModal();

        await loadGroups();

        if (currentTab === 'grupos') {
            filterChatsByTab('grupos', document.getElementById('search-input')?.value.trim() || '');
        }

        updateGroupHeader(currentGroup);
        await refreshCurrentGroupView();
    } catch (error) {
        console.error('❌ Error agregando miembros:', error);
        showTemporaryToast(error.message || 'Error agregando miembros', 'error');
    } finally {
        if (saveBtn) {
            saveBtn.disabled = false;
            saveBtn.innerHTML = originalText;
        }
    }
}


async function refreshCurrentGroupView() {
    if (!currentGroup) return;

    try {
        const response = await fetch(`${GROUPS_API_BASE}?action=members&group_id=${encodeURIComponent(currentGroup)}`, {
            method: 'GET',
            headers: {
                'Accept': 'application/json'
            },
            credentials: 'include'
        });

        if (!response.ok) {
            throw new Error(`HTTP ${response.status}`);
        }

        const result = await response.json();

        if (!result.success) {
            throw new Error(result.message || 'No se pudo obtener la información del grupo');
        }

        renderCurrentGroupMembersView(result.group, result.members || []);
    } catch (error) {
        console.error('❌ Error refrescando grupo:', error);
    }
}

function renderCurrentGroupMembersView(group, members) {
    const chatMessages = document.getElementById('chat-messages');
    if (!chatMessages) return;

    const membersHtml = members.length > 0
        ? `
            <div class="mt-6 text-left">
                <h4 class="text-sm font-semibold text-gray-700 mb-3">Miembros del grupo</h4>
                <div class="space-y-2 max-h-[280px] overflow-y-auto pr-1">
                    ${members.map(member => {
                        const fullName = `${member.name || ''} ${member.last_name || ''}`.trim() || `+${member.phone || member.wa_id || ''}`;
                        const subtitle = member.company || member.phone || member.wa_id || '';
                        const initials = getInitials(member.name || 'U', member.last_name || '');

                        return `
                            <div class="flex items-center gap-3 p-3 rounded-xl bg-gray-50 border border-gray-100">
                                <div class="w-10 h-10 rounded-full bg-green-100 text-green-700 font-semibold flex items-center justify-center flex-shrink-0">
                                    ${escapeHtml(initials)}
                                </div>
                                <div class="min-w-0">
                                    <div class="text-sm font-medium text-gray-800 truncate">
                                        ${escapeHtml(fullName)}
                                    </div>
                                    <div class="text-xs text-gray-500 truncate">
                                        ${escapeHtml(subtitle)}
                                    </div>
                                </div>
                            </div>
                        `;
                    }).join('')}
                </div>
            </div>
        `
        : `
            <div class="mt-6 text-sm text-gray-500">
                Este grupo aún no tiene miembros.
            </div>
        `;

    chatMessages.innerHTML = `
        <div class="flex items-center justify-center h-full text-gray-500 py-8">
            <div class="text-center max-w-xl bg-white/90 rounded-2xl shadow-wa-soft p-8">
                <div class="w-16 h-16 rounded-full mx-auto mb-4 flex items-center justify-center text-white text-2xl font-bold" style="background:${escapeAttr(group?.color || '#10b981')}">
                    ${escapeHtml(getGroupInitials(group?.name || 'Grupo'))}
                </div>
                <h3 class="text-xl font-semibold mb-2">${escapeHtml(group?.name || 'Grupo')}</h3>
                <p class="text-sm text-wa-muted mb-2">${escapeHtml(group?.description || 'Sin descripción')}</p>
                <p class="text-sm text-gray-500">${members.length} miembro${members.length === 1 ? '' : 's'} en el grupo</p>
                ${membersHtml}
            </div>
        </div>
    `;
}



function updateGroupSelection(groupId) {
    document.querySelectorAll('.group-item').forEach(item => {
        item.classList.remove('bg-[#f0f2f5]', 'border-l-4', 'border-l-wa-green');
    });

    const selected = document.querySelector(`.group-item[data-group-id="${CSS.escape(String(groupId))}"]`);
    if (selected) {
        selected.classList.add('bg-[#f0f2f5]', 'border-l-4', 'border-l-wa-green');
    }
}

function updateGroupHeader(groupId) {
    const group = groups.find(g => String(g.id) === String(groupId));

    const nameEl = document.getElementById('chat-header-name');
    const statusEl = document.getElementById('chat-header-status');
    const avatarEl = document.getElementById('chat-header-avatar');

    if (nameEl) {
        nameEl.textContent = group?.name || 'Grupo';
    }

    if (statusEl) {
        statusEl.textContent = `${parseInt(group?.members_count || 0, 10)} miembros`;
    }

    if (avatarEl) {
        avatarEl.innerHTML = `<span class="text-white font-semibold">${escapeHtml(getGroupInitials(group?.name || 'Grupo'))}</span>`;
        avatarEl.className = 'w-10 h-10 rounded-full flex items-center justify-center mr-3 flex-shrink-0 text-white';
        avatarEl.style.background = group?.color || '#10b981';
    }
}


function setupVisibilityHandlers() {
    document.addEventListener('visibilitychange', function() {
        isPageVisible = !document.hidden;
        if (isPageVisible) {
            unreadCount = 0;
            document.title = originalTitle;
        }
    });
}

function initializeNotifications() {
    if (!('Notification' in window)) return;
    if (Notification.permission === 'granted') {
        notificationPermission = true;
    } else if (Notification.permission !== 'denied') {
        Notification.requestPermission().then(permission => {
            notificationPermission = permission === 'granted';
        });
    }
}

function setupMediaDelegation() {
    document.addEventListener('click', function(e) {
        const imageTrigger = e.target.closest('[data-media-action="open-image"]');
        if (imageTrigger) {
            e.preventDefault();
            const url = imageTrigger.getAttribute('data-media-url') || '';
            const alt = imageTrigger.getAttribute('data-media-alt') || 'Imagen';
            openImageInModal(url, alt);
            return;
        }

        const videoTrigger = e.target.closest('[data-media-action="open-video"]');
        if (videoTrigger) {
            e.preventDefault();
            const url = videoTrigger.getAttribute('data-media-url') || '';
            const mime = videoTrigger.getAttribute('data-media-mime') || 'video/mp4';
            openVideoInModal(url, mime);
            return;
        }

        const documentTrigger = e.target.closest('[data-media-action="open-document"]');
        if (documentTrigger) {
            e.preventDefault();
            const url = documentTrigger.getAttribute('data-media-url') || '';
            const title = documentTrigger.getAttribute('data-media-title') || 'Documento';
            openDocumentInModal(url, title);
            return;
        }

        const downloadTrigger = e.target.closest('[data-media-action="download-file"]');
        if (downloadTrigger) {
            e.preventDefault();
            const url = documentTriggerSafeUrl(downloadTrigger.getAttribute('data-media-url') || '');
            const fileName = downloadTrigger.getAttribute('data-media-title') || 'archivo';
            forceDownloadFile(url, fileName);
        }
    });
}

function parseAppDate(value) {
    if (!value) return null;

    if (value instanceof Date) {
        return isNaN(value.getTime()) ? null : value;
    }

    if (typeof value === 'number') {
        const date = new Date(value);
        return isNaN(date.getTime()) ? null : date;
    }

    const str = String(value).trim();
    if (!str) return null;

    const mysqlMatch = str.match(/^(\d{4})-(\d{2})-(\d{2})[ T](\d{2}):(\d{2})(?::(\d{2}))?$/);
    if (mysqlMatch) {
        const [, y, m, d, h, i, s = '00'] = mysqlMatch;
        const date = new Date(
            Number(y),
            Number(m) - 1,
            Number(d),
            Number(h),
            Number(i),
            Number(s)
        );
        return isNaN(date.getTime()) ? null : date;
    }

    const parsed = new Date(str);
    return isNaN(parsed.getTime()) ? null : parsed;
}

function getTimestampMs(value) {
    const date = parseAppDate(value);
    return date ? date.getTime() : 0;
}

function normalizeChatPhone(waId) {
    return String(waId || '').replace(/^\+/, '').replace(/[^\d]/g, '').trim();
}

function getHandoffForPhone(waId) {
    return handoffsByPhone.get(normalizeChatPhone(waId)) || null;
}

function getAssignmentForPhone(waId) {
    return assignmentsByPhone.get(normalizeChatPhone(waId)) || null;
}

function isAdminReadOnly(waId) {
    if (!chatMe || !chatMe.is_admin) return false;
    const assignment = getAssignmentForPhone(waId);
    if (assignment && assignment.assigned_user_id) {
        const assignedToMe = Number(assignment.assigned_user_id) === Number(chatMe.id);
        if (!assignedToMe) return true;
    }
    const handoff = getHandoffForPhone(waId);
    if (handoff && handoff.assigned_user_id) {
        const assignedToMe = Number(handoff.assigned_user_id) === Number(chatMe.id);
        if (!assignedToMe) return true;
    }
    return false;
}

async function takeChatControl(handoffId) {
    try {
        const response = await fetch(`${API_BASE}?path=chat/assignment/takeover`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
            body: JSON.stringify({ handoff_id: handoffId })
        });
        const result = await response.json();
        if (result.status !== 'success') {
            showTemporaryToast(result.message || 'No se pudo tomar el control.', 'error');
            return false;
        }
        await loadChatAccess();
        if (currentChat) {
            await loadHandoffBanner(currentChat);
            const waIdForInput = currentChat;
            const inputReadOnlyAfter = waIdForInput ? isAdminReadOnly(waIdForInput) : false;
            const messageInputEl2 = document.getElementById('message-input');
            const sendBtnEl2 = document.getElementById('send-button');
            if (messageInputEl2) messageInputEl2.disabled = !!inputReadOnlyAfter;
            if (sendBtnEl2) sendBtnEl2.disabled = !!inputReadOnlyAfter;
        }
        return true;
    } catch (error) {
        console.error('Error tomando control:', error);
        showTemporaryToast('Error tomando control.', 'error');
        return false;
    }
}

function renderAssignmentChip(assignment) {
    if (!assignment) return '';
    const status = String(assignment.status || '').toLowerCase();
    const isMine = chatMe && Number(assignment.assigned_user_id) === Number(chatMe.id);
    const advisor = assignment.advisor_name || assignment.assigned_user_name || '';
    const area = assignment.area_name || 'General';

    if (status === 'queued' || !assignment.assigned_user_id) {
        return `<span class="mt-1 inline-flex items-center gap-1 text-[11px] px-2 py-0.5 rounded-full border bg-amber-50 text-amber-700 border-amber-100">
            <i class="fas fa-clock"></i> En cola · ${escapeHtml(area)}
        </span>`;
    }

    const label = isMine ? 'Asignado a ti' : (advisor ? `Asignado a ${advisor}` : 'Asignado');
    const classes = status === 'closed'
        ? 'bg-slate-100 text-slate-500 border-slate-200'
        : 'bg-emerald-50 text-emerald-700 border-emerald-100';

    return `<span class="mt-1 inline-flex items-center gap-1 text-[11px] px-2 py-0.5 rounded-full border ${classes}">
        <i class="fas fa-user-check"></i> ${escapeHtml(label)} · ${escapeHtml(area)}
    </span>`;
}

function renderHandoffChip(handoff) {
    if (!handoff) return '';
    const status = String(handoff.status || '').toLowerCase();
    const labels = {
        assigned: 'Entregada',
        pending: 'Sin asesor',
        closed: 'Atendida'
    };
    const classes = {
        assigned: 'bg-emerald-50 text-emerald-700 border-emerald-100',
        pending: 'bg-amber-50 text-amber-700 border-amber-100',
        closed: 'bg-slate-100 text-slate-500 border-slate-200'
    };
    const area = handoff.area_name || 'General';
    return `<span class="mt-1 inline-flex items-center gap-1 text-[11px] px-2 py-0.5 rounded-full border ${classes[status] || classes.closed}">
        <i class="fas fa-robot"></i> ${escapeHtml(labels[status] || 'Entregada')} · ${escapeHtml(area)}
    </span>`;
}

async function loadChatAccess() {
    try {
        const response = await fetch(`${API_BASE}?path=chat/access`, {
            method: 'GET',
            headers: { 'Accept': 'application/json' }
        });
        if (!response.ok) throw new Error('HTTP ' + response.status);
        const result = await response.json();
        if (result.status !== 'success') {
            throw new Error(result.message || 'No se pudo cargar el acceso');
        }
        const payload = result.data || {};
        chatGatingEnabled = !!payload.gating;
        chatIsolationEnabled = payload.isolation !== false;
        chatShowAll = !!payload.show_all;
        chatMe = payload.me || null;
        chatAreas = Array.isArray(payload.areas) ? payload.areas : [];
        chatAdvisors = Array.isArray(payload.advisors) ? payload.advisors : [];

        handoffsByPhone = new Map();
        (payload.handoffs || []).forEach(handoff => {
            const key = normalizeChatPhone(handoff.phone);
            if (key && !handoffsByPhone.has(key)) {
                handoffsByPhone.set(key, handoff);
            }
        });

        assignmentsByPhone = new Map();
        (payload.assignments || []).forEach(assignment => {
            const key = normalizeChatPhone(assignment.phone);
            if (key) {
                assignmentsByPhone.set(key, assignment);
            }
        });

        if (typeof payload.unread_notifications === 'number') {
            updateNotificationsBadge(payload.unread_notifications);
        }
    } catch (error) {
        console.warn('No se pudo cargar el acceso de chat; se ocultan conversaciones por seguridad.', error);
        // Si falla la consulta de acceso, no mostramos todo: se falla cerrado.
        chatIsolationEnabled = true;
        chatShowAll = false;
        assignmentsByPhone = new Map();
        handoffsByPhone = new Map();
    }
}

function hideHandoffBanner() {
    const banner = document.getElementById('chat-handoff-banner');
    if (!banner) return;
    banner.innerHTML = '';
    banner.classList.add('hidden');
}

async function loadHandoffBanner(waId) {
    const banner = document.getElementById('chat-handoff-banner');
    if (!banner) return;

    try {
        const response = await fetch(`${API_BASE}?path=chat/handoff&phone=${encodeURIComponent(waId)}`, {
            method: 'GET',
            headers: { 'Accept': 'application/json' }
        });
        const result = await response.json();
        const handoff = result.data;

        if (!handoff || !handoff.id) {
            hideHandoffBanner();
            return;
        }

        const status = String(handoff.status || '').toLowerCase();
        const statusLabel = status === 'assigned' ? 'Entregada al asesor'
            : status === 'pending' ? 'Pendiente de asesor'
            : 'Conversación atendida';
        const statusClass = status === 'assigned' ? 'bg-emerald-100 text-emerald-700'
            : status === 'pending' ? 'bg-amber-100 text-amber-700'
            : 'bg-slate-100 text-slate-500';
        const area = handoff.area_name || 'General';
        const advisor = handoff.advisor_name ? `${handoff.advisor_name}${handoff.advisor_username ? ' (@' + handoff.advisor_username + ')' : ''}` : 'Sin asesor asignado';
        const summary = escapeHtml(handoff.summary || 'Sin resumen disponible.');

        banner.innerHTML = `
            <div class="flex flex-wrap items-start justify-between gap-3 max-w-5xl mx-auto">
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold ${statusClass}">
                            <i class="fas fa-robot"></i> ${escapeHtml(statusLabel)}
                        </span>
                        <span class="text-[12px] text-slate-600"><b>Área:</b> ${escapeHtml(area)}</span>
                        <span class="text-[12px] text-slate-600"><b>Asesor:</b> ${escapeHtml(advisor)}</span>
                    </div>
                    <details class="mt-1">
                        <summary class="cursor-pointer text-[12px] font-medium text-emerald-700">Ver resumen privado de la conversación</summary>
                        <pre class="mt-1 whitespace-pre-wrap text-[12px] leading-5 text-slate-600 bg-white/70 border border-emerald-100 rounded-lg p-2 max-h-40 overflow-y-auto">${summary}</pre>
                    </details>
                </div>
                <div class="flex items-center gap-2">
                    ${status !== 'closed' && chatMe && chatMe.is_admin ? `<button type="button" onclick="takeChatControl(${Number(handoff.id)})" class="px-3 py-1.5 rounded-lg bg-emerald-600 text-white text-[12px] font-medium hover:bg-emerald-700">
                        <i class="fas fa-user-check mr-1"></i> Tomar control
                    </button>` : ''}
                    ${status !== 'closed' ? `<button type="button" onclick="setHandoffStatus(${Number(handoff.id)}, 'closed')" class="px-3 py-1.5 rounded-lg bg-white border border-emerald-200 text-emerald-700 text-[12px] font-medium hover:bg-emerald-50">
                        <i class="fas fa-check mr-1"></i> Marcar atendida
                    </button>` : ''}
                    ${status === 'pending' ? `<button type="button" onclick="setHandoffStatus(${Number(handoff.id)}, 'assigned')" class="px-3 py-1.5 rounded-lg bg-emerald-600 text-white text-[12px] font-medium hover:bg-emerald-700">
                        <i class="fas fa-user-check mr-1"></i> Asignar
                    </button>` : ''}
                </div>
            </div>
        `;
        banner.classList.remove('hidden');
    } catch (error) {
        console.warn('No se pudo cargar el resumen de la entrega', error);
        hideHandoffBanner();
    }
}

async function setHandoffStatus(id, status) {
    try {
        const response = await fetch(`${API_BASE}?path=chat/handoff/status`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
            body: JSON.stringify({ id, status })
        });
        const result = await response.json();
        if (result.status !== 'success') {
            alert(result.message || 'No se pudo actualizar la entrega.');
            return;
        }
        await loadChatAccess();
        if (currentChat) {
            await loadHandoffBanner(currentChat);
        }
        filterChatsByTab(currentTab, document.getElementById('search-input')?.value.trim() || '');
    } catch (error) {
        console.error(error);
        alert('Error de conexión al actualizar la entrega.');
    }
}

async function loadContacts() {
    try {
        console.log('📞 Cargando contactos guardados...');
        const response = await fetch(`${API_BASE}?path=contacts/list`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                page: 1,
                limit: 500,
                search: '',
                label: '',
                status: ''
            })
        });

        if (!response.ok) {
            throw new Error(`HTTP ${response.status}: ${response.statusText}`);
        }

        const result = await response.json();
        console.log('📦 Respuesta contacts/list:', result);

        if (result.status !== 'success') {
            throw new Error(result.message || 'No se pudieron cargar los contactos');
        }

        const contactsArray = result.data?.contacts || [];
        contacts.clear();

        contactsArray.forEach(contact => {
            const waId = (contact.wa_id || contact.phone || '').toString().trim();
            const phone = (contact.phone || '').toString().trim();

            if (waId) {
                contacts.set(waId, contact);
                contacts.set(waId.replace(/^\+/, ''), contact);
            }

            if (phone) {
                contacts.set(phone, contact);
                contacts.set(phone.replace(/^\+/, ''), contact);
            }
        });

        await loadChatAccess();
        await mergeContactsWithChats();
        filterChatsByTab(currentTab);

    } catch (error) {
        console.error('❌ Error cargando contactos:', error);
        showError('Error cargando contactos: ' + error.message);
    }
}

async function mergeContactsWithChats() {
    let chatMap = new Map();

    try {
        const response = await fetch(`${API_BASE}?path=contacts`, {
            method: 'GET',
            headers: {
                'Accept': 'application/json'
            }
        });

        if (response.ok) {
            const result = await response.json();
            if (result.status === 'success' && Array.isArray(result.data)) {
                result.data.forEach(chat => {
                    const id = (chat.wa_id || chat.phone || '').toString().trim();
                    if (id) chatMap.set(id.replace(/^\+/, ''), chat);
                });
                contactsRouteWarned = false;
            } else if (!contactsRouteWarned) {
                contactsRouteWarned = true;
                console.warn('⚠️ La ruta contacts no devolvió datos válidos.');
            }
        } else if (!contactsRouteWarned) {
            contactsRouteWarned = true;
            console.warn(`⚠️ Ruta contacts no disponible: HTTP ${response.status}`);
        }
    } catch (error) {
        if (!contactsRouteWarned) {
            contactsRouteWarned = true;
            console.warn('⚠️ No se pudieron cargar chats recientes; se usarán solo contactos base.');
        }
    }

    const uniqueContacts = new Map();

    contacts.forEach(contact => {
        const id = normalizeChatPhone(contact.wa_id || contact.phone);
        if (!id || uniqueContacts.has(id)) return;

        const assignment = assignmentsByPhone.get(id) || null;
        const canSee = chatShowAll
            || !chatIsolationEnabled
            || assignmentsByPhone.has(id)
            || handoffsByPhone.has(id);
        if (!canSee) return;

        const chatData = chatMap.get(id) || {};
        uniqueContacts.set(id, {
            wa_id: contact.wa_id || contact.phone || id,
            phone: contact.phone || contact.wa_id || id,
            contact_name: `${contact.name || ''} ${contact.last_name || ''}`.trim(),
            name: contact.name || 'Usuario',
            last_name: contact.last_name || '',
            last_message: chatData.last_message || contact.last_message || '',
            last_message_time: assignment?.last_message_at || chatData.last_message_time || contact.last_message_time || null,
            unread_count: parseInt(chatData.unread_count || contact.unread_count || 0),
            message_count: parseInt(chatData.message_count || contact.message_count || 0),
            type: chatData.type || contact.type || '',
            assignment,
            assignment_status: assignment?.status || null,
            assigned_user_id: assignment?.assigned_user_id || null,
            advisor_name: assignment?.advisor_name || null,
            area_name: assignment?.area_name || null
        });
    });

    allChats = Array.from(uniqueContacts.values()).sort((a, b) => {
        const ta = getTimestampMs(a.last_message_time);
        const tb = getTimestampMs(b.last_message_time);
        return tb - ta;
    });

    unreadChats.clear();
    allChats.forEach(chat => {
        const chatId = chat.wa_id || chat.phone;
        if (parseInt(chat.unread_count || 0) > 0) {
            unreadChats.add(chatId);
        }
    });
}

function renderChats(chats) {
    const chatList = document.getElementById('chat-list');
    if (!chatList) return;

    if (!chats || chats.length === 0) {
        chatList.innerHTML = `
            <div class="p-6 text-center text-gray-500">
                <div class="text-4xl mb-4">📭</div>
                <p>No hay contactos disponibles</p>
            </div>
        `;
        return;
    }

    chatList.innerHTML = chats.map(chat => {
        const contactInfo = getContactInfo(chat.wa_id || chat.phone);
        const waId = chat.wa_id || chat.phone;
        const displayName = buildDisplayName(contactInfo, waId);
        const unreadCountValue = parseInt(chat.unread_count || 0);
        const time = chat.last_message_time ? formatTime(chat.last_message_time) : '';
        const isActive = currentChat === waId;
        const initials = getInitials(contactInfo.name, contactInfo.last_name);
        const preview = formatChatPreview(chat);
        const hasUnread = unreadCountValue > 0;

        return `
            <div
                class="chat-item px-3 py-3 border-b border-gray-100 hover:bg-[#f7f8f8] cursor-pointer transition ${isActive ? 'bg-[#f0f2f5] border-l-4 border-l-[#00a884]' : 'bg-white'}"
                data-wa-id="${escapeHtml(waId)}"
                onclick="selectChat('${escapeJs(waId)}')"
            >
                <div class="flex items-center gap-3">
                    <div class="flex-shrink-0 w-12 h-12 rounded-full bg-green-100 flex items-center justify-center">
                        <span class="text-green-700 font-semibold text-lg">${escapeHtml(initials)}</span>
                    </div>

                    <div class="flex-1 min-w-0">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0 flex-1">
                                <h3 class="truncate text-[15px] leading-5 text-[#111b21] ${hasUnread ? 'font-semibold' : 'font-medium'}">
                                    ${escapeHtml(displayName)}
                                </h3>
                                <p class="text-[13px] text-[#667781] truncate mt-0.5">
                                    +${escapeHtml((waId || '').replace(/^\+/, ''))}
                                </p>
                            </div>

                            <div class="flex flex-col items-end flex-shrink-0">
                                ${time ? `<span class="text-[12px] ${hasUnread ? 'text-[#00a884] font-medium' : 'text-[#667781] font-normal'}">${time}</span>` : ''}
                                ${hasUnread ? `
                                    <span class="mt-1 min-w-[22px] h-[22px] px-1.5 inline-flex items-center justify-center rounded-full bg-[#25d366] text-white text-[11px] font-semibold">
                                        ${unreadCountValue > 99 ? '99+' : unreadCountValue}
                                    </span>
                                ` : ''}
                            </div>
                        </div>

                        <div class="mt-1">
                            <p class="text-[13px] truncate ${hasUnread ? 'text-[#111b21] font-normal' : 'text-[#667781] font-normal'}">
                                ${preview}
                            </p>
                            <div class="flex flex-wrap gap-1">
                                ${renderAssignmentChip(chat.assignment || getAssignmentForPhone(waId))}
                                ${renderHandoffChip(getHandoffForPhone(waId))}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        `;
    }).join('');
}

function formatChatPreview(chat) {
    const msgType = String(chat.type || '').toLowerCase();
    const lastMessage = chat.last_message ? escapeHtml(chat.last_message) : '';

    if (msgType === 'image') return '<i class="fas fa-image mr-1 text-xs"></i> Imagen';
    if (msgType === 'audio') return '<i class="fas fa-microphone mr-1 text-xs"></i> Audio';
    if (msgType === 'video') return '<i class="fas fa-video mr-1 text-xs"></i> Video';
    if (msgType === 'document') return '<i class="fas fa-file-alt mr-1 text-xs"></i> Documento';
    if (msgType === 'sticker') return '<i class="fas fa-face-smile mr-1 text-xs"></i> Sticker';

    return lastMessage || 'Sin mensajes aún';
}

function switchTab(tabName) {
    currentTab = tabName;
    updateTabStyles(tabName);

    const searchInput = document.getElementById('search-input');
    const term = searchInput ? searchInput.value.trim() : '';
    filterChatsByTab(tabName, term);
}

function updateTabStyles(activeTab) {
    document.querySelectorAll('[data-tab]').forEach(tab => {
        tab.classList.remove('text-wa-green', 'border-b-2', 'border-wa-green');
        tab.classList.add('text-wa-tab');
    });

    const active = document.querySelector(`[data-tab="${activeTab}"]`);
    if (active) {
        active.classList.remove('text-wa-tab');
        active.classList.add('text-wa-green', 'border-b-2', 'border-wa-green');
    }
}

function filterChatsByTab(tabName, searchTerm = '') {
    if (tabName === 'grupos') {
        let filteredGroups = [...groups];

        if (searchTerm) {
            const normalized = normalizeSearchTerm(searchTerm);
            filteredGroups = filteredGroups.filter(group => {
                const fields = [
                    group.name || '',
                    group.description || ''
                ];

                return fields.some(field =>
                    normalizeSearchTerm(String(field)).includes(normalized)
                );
            });
        }

        renderGroups(filteredGroups);
        updateUnreadCounter();
        return;
    }

    let filtered = [...allChats];

    if (searchTerm) {
        const normalized = normalizeSearchTerm(searchTerm);
        filtered = filtered.filter(chat => matchesSearchTerm(chat, normalized));
    }

    if (tabName === 'no-leidos') {
        filtered = filtered.filter(chat => unreadChats.has(chat.wa_id || chat.phone) || parseInt(chat.unread_count || 0) > 0);
    } else if (tabName === 'favoritos') {
        filtered = filtered.filter(chat => favoriteChats.has(chat.wa_id || chat.phone));
    }

    renderChats(filtered);
    updateUnreadCounter();

    if (filtered.length === 0) {
        showEmptyMessage(searchTerm);
    }
}


function showEmptyMessage(searchTerm) {
    const chatList = document.getElementById('chat-list');
    if (!chatList) return;

    const icon = currentTab === 'grupos' ? '👥' : '🔍';
    const text = (chatGatingEnabled && allChats.length === 0 && currentTab !== 'grupos')
        ? 'El robot está atendiendo las conversaciones. Aparecerán aquí cuando las entregue a un asesor.'
        : (currentTab === 'grupos'
            ? 'No se encontraron grupos'
            : 'No se encontraron resultados');

    chatList.innerHTML = `
        <div class="p-6 text-center text-gray-500">
            <div class="text-4xl mb-4">${icon}</div>
            <p>${text}</p>
            ${searchTerm ? `<p class="text-sm mt-2">No hay coincidencias con "${escapeHtml(searchTerm)}"</p>` : ''}
        </div>
    `;
}


function updateUnreadCounter() {
    const tab = document.querySelector('[data-tab="no-leidos"]');
    if (!tab) return;

    const old = tab.querySelector('.unread-counter');
    if (old) old.remove();

    const totalUnread = Array.from(allChats).filter(chat =>
        unreadChats.has(chat.wa_id || chat.phone) || parseInt(chat.unread_count || 0) > 0
    ).length;

    if (totalUnread > 0) {
        const badge = document.createElement('span');
        badge.className = 'unread-counter ml-2 inline-flex min-w-[20px] h-[20px] items-center justify-center rounded-full bg-red-500 text-white text-[11px] px-1.5';
        badge.textContent = totalUnread > 99 ? '99+' : totalUnread;
        tab.appendChild(badge);
    }
}

async function selectChat(waId) {
    currentChat = waId;
    currentGroup = null;
    toggleGroupActionButtons(false);
    selectedContact = waId;
    markChatAsRead(waId);
    markNotificationsForPhone(waId);
    updateChatSelection(waId);
    await loadMessages(waId);
    await loadHandoffBanner(waId);

    const messageInputArea = document.getElementById('message-input-area');
    if (messageInputArea) {
        messageInputArea.classList.remove('hidden');
        messageInputArea.classList.add('block');
    }

    const waIdForInput = currentChat;
    const inputReadOnly = waIdForInput ? isAdminReadOnly(waIdForInput) : false;
    const messageInputEl = document.getElementById('message-input');
    const sendBtnEl = document.getElementById('send-button');
    if (messageInputEl) messageInputEl.disabled = !!inputReadOnly;
    if (sendBtnEl) sendBtnEl.disabled = !!inputReadOnly;

    const welcome = document.getElementById('chat-welcome');
    if (welcome) welcome.style.display = 'none';

    const input = document.getElementById('message-input');
    if (input) input.focus();

    if (window.innerWidth < 768) {
        document.getElementById('chat-list-panel')?.classList.add('hidden');
        const panel = document.getElementById('chat-conversation-panel');
        panel?.classList.remove('hidden');
        panel?.classList.add('flex');
    }
}

function updateChatSelection(waId) {
    document.querySelectorAll('.chat-item').forEach(item => {
        item.classList.remove('bg-[#f0f2f5]', 'border-l-4', 'border-l-wa-green');
    });

    const selected = document.querySelector(`.chat-item[data-wa-id="${CSS.escape(waId)}"]`);
    if (selected) {
        selected.classList.add('bg-[#f0f2f5]', 'border-l-4', 'border-l-wa-green');
    }

    updateChatHeader(waId);
}

function updateChatHeader(waId) {
    const contactInfo = getContactInfo(waId);
    const displayName = buildDisplayName(contactInfo, waId);

    const nameEl = document.getElementById('chat-header-name');
    const statusEl = document.getElementById('chat-header-status');
    const avatarEl = document.getElementById('chat-header-avatar');

    const assignment = getAssignmentForPhone(waId);
    if (nameEl) nameEl.textContent = displayName;
    if (statusEl) {
        let subtitle = `+${(waId || '').replace(/^\+/, '')}`;
        if (assignment && assignment.area_name) {
            subtitle += ` · ${assignment.area_name}`;
        }
        if (assignment && assignment.advisor_name) {
            subtitle += ` · ${assignment.advisor_name}`;
        }
        statusEl.textContent = subtitle;
    }
    if (avatarEl) {
        avatarEl.innerHTML = `<span class="text-green-700 font-semibold">${escapeHtml(getInitials(contactInfo.name, contactInfo.last_name))}</span>`;
        avatarEl.className = 'w-10 h-10 rounded-full bg-green-100 flex items-center justify-center mr-3 flex-shrink-0';
    }
}

async function loadMessages(waId) {
    try {
        const response = await fetch(`${API_BASE}?path=messages&wa_id=${encodeURIComponent(waId)}`, {
            method: 'GET',
            headers: { 'Accept': 'application/json' }
        });

        if (!response.ok) {
            throw new Error(`HTTP ${response.status}: ${response.statusText}`);
        }

        const result = await response.json();
        messages = result.status === 'success' && Array.isArray(result.data) ? result.data : [];
        renderMessages(messages);
    } catch (error) {
        console.error('❌ Error cargando mensajes:', error);
        messages = [];
        renderMessages([]);
    }
}

function renderMessages(messagesList) {
    const chatMessages = document.getElementById('chat-messages');
    if (!chatMessages) return;

    if (!messagesList || messagesList.length === 0) {
        chatMessages.innerHTML = `
            <div class="flex items-center justify-center h-full text-gray-500">
                <div class="text-center">
                    <div class="text-4xl mb-3">💬</div>
                    <p>No hay mensajes en esta conversación</p>
                </div>
            </div>
        `;
        return;
    }

    const sorted = [...messagesList].sort((a, b) => {
        const ta = getTimestampMs(a.timestamp || a.created_at || a.date);
        const tb = getTimestampMs(b.timestamp || b.created_at || b.date);
        return ta - tb;
    });

    chatMessages.innerHTML = `
        <div class="max-w-5xl mx-auto space-y-1">
            ${sorted.map(msg => renderSingleMessage(msg)).join('')}
        </div>
    `;

    setTimeout(() => {
        chatMessages.scrollTop = chatMessages.scrollHeight;
    }, 50);
}

function renderSingleMessage(msg) {
    const isOutgoing = msg.outgoing == 1 || msg.outgoing === true || msg.from_me == 1 || msg.from_me === true || msg.direction === 'outbound';
    const body = escapeHtml(msg.body || msg.text || msg.content || msg.caption || msg.message || '');
    const caption = escapeHtml(msg.caption || '');
    const time = formatTime(msg.timestamp || msg.created_at || msg.date);
    const status = String(msg.status || '').toLowerCase();
    const ticks = isOutgoing ? renderMessageStatus(status) : '';
    const msgType = detectMessageType(msg);
    const mediaUrl = getMessageMediaUrl(msg);
    const mimeType = String(msg.media_mime_type || msg.mime_type || '').toLowerCase();

    let contentHtml = '';

    if (msgType === 'image') {
        contentHtml = `
            <div class="space-y-2">
                ${mediaUrl ? `
                    <button
                        type="button"
                        class="block"
                        data-media-action="open-image"
                        data-media-url="${escapeHtml(mediaUrl)}"
                        data-media-alt="Imagen"
                    >
                        <img src="${escapeHtml(mediaUrl)}" alt="Imagen" class="chat-media-image rounded-xl border border-black/5">
                    </button>
                ` : ''}
                ${caption ? `<p class="chat-caption">${caption}</p>` : ''}
                ${body && body !== '[Imagen]' ? `<p class="text-[14px] whitespace-pre-wrap break-words">${body}</p>` : ''}
            </div>
        `;
    } else if (msgType === 'sticker') {
        contentHtml = `
            <div class="space-y-2">
                ${mediaUrl ? `
                    <img src="${escapeHtml(mediaUrl)}" alt="Sticker" class="chat-media-sticker">
                ` : '<p class="text-sm opacity-70">Sticker no disponible</p>'}
            </div>
        `;
    } else if (msgType === 'audio') {
        contentHtml = `
            <div class="min-w-[240px]">
                <div class="flex items-center gap-3 mb-2">
                    <i class="fas fa-microphone text-sm ${isOutgoing ? 'text-green-800' : 'text-wa-green'}"></i>
                    <span class="text-sm font-medium">Mensaje de audio</span>
                </div>
                ${mediaUrl ? `
                    <audio controls preload="metadata" class="chat-media-audio w-full">
                        <source src="${escapeHtml(mediaUrl)}" type="${escapeHtml(mimeType || 'audio/ogg')}">
                        Tu navegador no soporta audio.
                    </audio>
                ` : '<p class="text-sm opacity-70">Audio no disponible</p>'}
                ${caption ? `<p class="chat-caption">${caption}</p>` : ''}
                ${body && body !== '[Mensaje de audio]' ? `<p class="text-[13px] mt-2 whitespace-pre-wrap break-words">${body}</p>` : ''}
            </div>
        `;
    } else if (msgType === 'video') {
        contentHtml = `
            <div class="space-y-2 min-w-[240px]">
                ${mediaUrl ? `
                    <button
                        type="button"
                        class="block"
                        data-media-action="open-video"
                        data-media-url="${escapeHtml(mediaUrl)}"
                        data-media-mime="${escapeHtml(mimeType || 'video/mp4')}"
                    >
                        <video class="chat-media-video rounded-xl border border-black/5" preload="metadata">
                            <source src="${escapeHtml(mediaUrl)}" type="${escapeHtml(mimeType || 'video/mp4')}">
                        </video>
                    </button>
                ` : '<p class="text-sm opacity-70">Video no disponible</p>'}
                ${caption ? `<p class="chat-caption">${caption}</p>` : ''}
                ${body && body !== '[Video]' ? `<p class="text-[14px] whitespace-pre-wrap break-words">${body}</p>` : ''}
            </div>
        `;
    } else if (msgType === 'document') {
        const fileName = escapeHtml(getDocumentName(msg));
        contentHtml = `
            <div class="min-w-[240px]">
                <div class="chat-document-card">
                    <div class="chat-document-card__left">
                        <div class="chat-document-card__icon">
                            <i class="fas fa-file-alt"></i>
                        </div>
                        <div class="chat-document-card__meta">
                            <p class="chat-document-card__title">${fileName}</p>
                            <p class="chat-document-card__subtitle">Documento adjunto</p>
                        </div>
                    </div>

                    <div class="chat-document-card__actions">
                        ${mediaUrl ? `
                            <button
                                type="button"
                                class="chat-document-btn"
                                data-media-action="open-document"
                                data-media-url="${escapeHtml(mediaUrl)}"
                                data-media-title="${fileName}"
                            >
                                Abrir
                            </button>
                            <button
                                type="button"
                                class="chat-document-btn"
                                data-media-action="download-file"
                                data-media-url="${escapeHtml(mediaUrl)}"
                                data-media-title="${fileName}"
                            >
                                Descargar
                            </button>
                        ` : ''}
                    </div>
                </div>
                ${caption ? `<p class="chat-caption">${caption}</p>` : ''}
                ${body && !body.startsWith('[Documento:') ? `<p class="text-[13px] mt-2 whitespace-pre-wrap break-words">${body}</p>` : ''}
            </div>
        `;
    } else {
        contentHtml = `<p class="text-[14px] whitespace-pre-wrap break-words">${body || '[Mensaje sin texto]'}</p>`;
    }

    return `
        <div class="flex ${isOutgoing ? 'justify-end' : 'justify-start'} px-1 py-1">
            <div class="max-w-[85%] sm:max-w-[75%] lg:max-w-[62%]">
                <div class="${isOutgoing ? 'bg-wa-sent' : 'bg-white'} rounded-xl px-3 py-2 shadow-sm border border-black/5">
                    ${contentHtml}
                    <div class="mt-1 text-[11px] ${isOutgoing ? 'text-[#667781]' : 'text-wa-muted'} text-right flex items-center justify-end gap-1">
                        <span>${time}</span>
                        ${ticks}
                    </div>
                </div>
            </div>
        </div>
    `;
}

function detectMessageType(msg) {
    const rawType = String(msg.type || msg.message_type || '').toLowerCase();
    const mediaUrl = getMessageMediaUrl(msg);
    const mime = String(msg.media_mime_type || msg.mime_type || '').toLowerCase();
    const fileName = String(msg.file_name || msg.filename || '').toLowerCase();
    const body = String(msg.body || '').toLowerCase();

    if (rawType) {
        if (['image', 'audio', 'video', 'document', 'sticker'].includes(rawType)) return rawType;
    }

    if (rawType === 'document') return 'document';
    if (rawType === 'sticker') return 'sticker';

    if (mime === 'image/webp' && (body.includes('[sticker]') || rawType === 'sticker')) return 'sticker';
    if (mime.startsWith('image/')) return 'image';
    if (mime.startsWith('audio/')) return 'audio';
    if (mime.startsWith('video/')) return 'video';

    if (
        mime.includes('pdf') ||
        mime.includes('word') ||
        mime.includes('excel') ||
        mime.includes('powerpoint') ||
        mime.includes('officedocument') ||
        mime.includes('text/plain') ||
        mime.includes('application/') ||
        fileName.endsWith('.pdf') ||
        fileName.endsWith('.doc') ||
        fileName.endsWith('.docx') ||
        fileName.endsWith('.xls') ||
        fileName.endsWith('.xlsx') ||
        fileName.endsWith('.ppt') ||
        fileName.endsWith('.pptx') ||
        fileName.endsWith('.txt') ||
        body.startsWith('[documento:')
    ) {
        return 'document';
    }

    if (body === '[sticker]') return 'sticker';
    if (body === '[imagen]') return 'image';
    if (body === '[video]') return 'video';
    if (body === '[mensaje de audio]') return 'audio';

    if (mediaUrl) return 'document';

    return 'text';
}

function getMessageMediaUrl(msg) {
    const rawUrl = msg.media_url || msg.file_url || msg.document_url || msg.image_url || msg.audio_url || msg.video_url || msg.url || '';
    return resolveMediaUrl(rawUrl);
}

function resolveMediaUrl(rawUrl) {
    if (!rawUrl) return '';

    const value = String(rawUrl).trim();
    if (!value) return '';

    if (/^https?:\/\//i.test(value)) {
        return value;
    }

    if (value.startsWith('/')) {
        return `${window.location.origin}${value}`;
    }

    return `${CHAT_PUBLIC_BASE}${value.replace(/^\.?\//, '')}`;
}

function documentTriggerSafeUrl(url) {
    return resolveMediaUrl(url);
}

function getDocumentName(msg) {
    const explicitName = msg.file_name || msg.filename || msg.document_name || '';
    if (explicitName) return explicitName;

    const body = String(msg.body || '');
    const match = body.match(/\[Documento:\s*(.*?)\]/i);
    if (match && match[1]) return match[1].trim();

    return 'Documento';
}

function renderMessageStatus(status) {
    if (status === 'read') {
        return `<span class="text-[#53bdeb] font-bold tracking-tight">✓✓</span>`;
    }
    if (status === 'delivered') {
        return `<span class="text-[#8696a0] font-bold tracking-tight">✓✓</span>`;
    }
    if (status === 'sent' || status === 'queued' || status === 'accepted') {
        return `<span class="text-[#8696a0] font-bold tracking-tight">✓</span>`;
    }
    if (status === 'failed' || status === 'error') {
        return `<span class="text-red-500 font-bold" title="Error al enviar">!</span>`;
    }
    return `<span class="text-[#8696a0] font-bold tracking-tight">✓</span>`;
}

/*
async function sendMessage() {
    const input = document.getElementById('message-input');
    const sendBtn = document.getElementById('send-button');

    if (!currentChat || sendingMessage) return;

    const messageText = input ? input.value.trim() : '';

    if (!messageText && !selectedFile) return;

    sendingMessage = true;
    if (input) input.disabled = true;
    if (sendBtn) sendBtn.disabled = true;

    try {
        if (selectedFile) {
            await sendFileMessage(currentChat, selectedFile, messageText);
            clearSelectedFile();
            if (input) input.value = '';
        } else {
            const response = await fetch(`${API_BASE}?path=messages/send`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    to: currentChat,
                    message: messageText,
                    type: 'text'
                })
            });

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}: ${response.statusText}`);
            }

            const result = await response.json();

            if (result.status !== 'success') {
                throw new Error(result.message || 'No se pudo enviar el mensaje');
            }

            if (input) input.value = '';
        }

        await loadMessages(currentChat);
        await loadContacts();

    } catch (error) {
        console.error('❌ Error enviando mensaje:', error);
        showTemporaryToast('Error enviando mensaje: ' + error.message, 'error');
    } finally {
        sendingMessage = false;
        if (input) input.disabled = false;
        if (sendBtn) sendBtn.disabled = false;
        if (input) input.focus();
    }
}
*/

async function sendMessage() {
    const input = document.getElementById('message-input');
    const sendBtn = document.getElementById('send-button');

    // ✅ permitir envío en grupo o individual
    if ((!currentChat && !currentGroup) || sendingMessage) return;

    const activeChatIdForSend = currentGroup ? null : currentChat;
    if (activeChatIdForSend && isAdminReadOnly(activeChatIdForSend)) {
        showTemporaryToast('Solo lectura: el administrador puede responder solo tomando control.', 'warning');
        return;
    }

    const messageText = input ? input.value.trim() : '';

    if (!messageText && !selectedFile) return;

    sendingMessage = true;
    if (input) input.disabled = true;
    if (sendBtn) sendBtn.disabled = true;

    try {
        // Por ahora: si adjuntas, solo lo dejamos para individual (para no romper tu flujo actual)
        if (selectedFile) {
            if (currentGroup) {
                showTemporaryToast('Adjuntos en grupos aún no implementados', 'warning');
                return;
            }
            await sendFileMessage(currentChat, selectedFile, messageText);
            clearSelectedFile();
            if (input) input.value = '';
        } else {
            let payload = null;

            // ✅ MODO GRUPO
            if (currentGroup) {
                payload = {
                    group_id: parseInt(currentGroup, 10),
                    message: messageText,
                    type: 'text'
                };
            } else {
                // ✅ MODO INDIVIDUAL (original)
                payload = {
                    to: currentChat,
                    message: messageText,
                    type: 'text'
                };
            }

            const response = await fetch(`${API_BASE}?path=messages/send`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify(payload)
            });

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}: ${response.statusText}`);
            }

            const result = await response.json();

            if (result.status !== 'success') {
                throw new Error(result.message || 'No se pudo enviar el mensaje');
            }

            if (input) input.value = '';
        }

        // ✅ Recargar según modo
        if (currentGroup) {
            await loadGroupMessages(currentGroup);
        } else {
            await loadMessages(currentChat);
            await loadContacts();
        }

    } catch (error) {
        console.error('❌ Error enviando mensaje:', error);
        showTemporaryToast('Error enviando mensaje: ' + error.message, 'error');
    } finally {
        sendingMessage = false;
        if (input) input.disabled = false;
        if (sendBtn) sendBtn.disabled = false;
        if (input) input.focus();
    }
}


async function sendFileMessage(chatId, file, caption = '') {
    const extension = (file.name.split('.').pop() || '').toLowerCase();
    const mime = (file.type || '').toLowerCase();

    let mediaType = 'document';

    if (mime.startsWith('image/')) {
        mediaType = 'image';
    } else if (mime.startsWith('audio/')) {
        mediaType = 'audio';
    } else if (mime.startsWith('video/')) {
        mediaType = 'video';
    } else if (
        extension === 'pdf' || extension === 'doc' || extension === 'docx' ||
        extension === 'xls' || extension === 'xlsx' ||
        extension === 'ppt' || extension === 'pptx'
    ) {
        mediaType = 'document';
    }

    if (!window.uploadFileAndGetUrl) {
        throw new Error('Falta implementar el cargador de archivos al servidor (uploadFileAndGetUrl).');
    }

    const uploadResult = await window.uploadFileAndGetUrl(file);

    const response = await fetch(`${API_BASE}?path=whatsapp/send/media`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json'
        },
        body: JSON.stringify({
            phone: chatId,
            media_url: uploadResult.url,
            media_type: uploadResult.media_type || mediaType,
            caption: caption || '',
            mime_type: uploadResult.mime_type || file.type || '',
            file_name: uploadResult.file_name || file.name || ''
        })
    });

    if (!response.ok) {
        throw new Error(`HTTP ${response.status}: ${response.statusText}`);
    }

    const result = await response.json();

    if (result.status !== 'success') {
        throw new Error(result.message || 'No se pudo enviar el archivo');
    }
}

function handleFileSelection(event) {
    const file = event.target.files?.[0] || null;
    selectedFile = file;
    renderFilePreview();
}

function renderFilePreview() {
    const preview = document.getElementById('file-preview');
    if (!preview) return;

    if (!selectedFile) {
        preview.classList.add('hidden');
        preview.innerHTML = '';
        return;
    }

    preview.classList.remove('hidden');
    preview.innerHTML = `
        <div class="mt-2 rounded-xl border border-gray-200 bg-white p-3 flex items-center justify-between gap-3">
            <div class="min-w-0 flex items-center gap-3">
                <div class="w-10 h-10 rounded-lg bg-blue-100 text-blue-600 flex items-center justify-center">
                    <i class="fas ${getFileIcon(selectedFile)}"></i>
                </div>
                <div class="min-w-0">
                    <p class="text-sm font-medium text-gray-800 truncate">${escapeHtml(selectedFile.name)}</p>
                    <p class="text-xs text-gray-500">${formatBytes(selectedFile.size)}</p>
                </div>
            </div>
            <button onclick="clearSelectedFile()" class="text-red-500 hover:text-red-700 text-sm font-medium">
                Quitar
            </button>
        </div>
    `;
}

function clearSelectedFile() {
    selectedFile = null;

    const fileInput = document.getElementById('file-input');
    if (fileInput) fileInput.value = '';

    renderFilePreview();
}

function getFileIcon(file) {
    const mime = (file.type || '').toLowerCase();
    const name = (file.name || '').toLowerCase();

    if (mime.startsWith('image/')) return 'fa-image';
    if (mime.startsWith('audio/')) return 'fa-microphone';
    if (mime.startsWith('video/')) return 'fa-video';
    if (name.endsWith('.pdf')) return 'fa-file-pdf';
    if (name.endsWith('.doc') || name.endsWith('.docx')) return 'fa-file-word';
    if (name.endsWith('.xls') || name.endsWith('.xlsx')) return 'fa-file-excel';
    if (name.endsWith('.ppt') || name.endsWith('.pptx')) return 'fa-file-powerpoint';
    return 'fa-file-alt';
}

function formatBytes(bytes) {
    if (!bytes && bytes !== 0) return '';
    const sizes = ['B', 'KB', 'MB', 'GB'];
    if (bytes === 0) return '0 B';
    const i = Math.floor(Math.log(bytes) / Math.log(1024));
    return `${(bytes / Math.pow(1024, i)).toFixed(1)} ${sizes[i]}`;
}
/*
function startAutoRefresh() {
    if (refreshInterval) clearInterval(refreshInterval);
    refreshInterval = setInterval(async () => {
        const activeChat = currentChat;
        await loadContacts();
        if (activeChat) {
            await loadMessages(activeChat);
        }
    }, 5000);
}
*/

function startAutoRefresh() {
    if (refreshInterval) clearInterval(refreshInterval);
    refreshInterval = setInterval(async () => {
        if (document.hidden) return;
        const groupId = currentGroup;
        const chatId = currentChat;

        // Snapshot de no leídos antes de actualizar
        const beforeUnread = new Map();
        allChats.forEach(c => {
            const key = c.wa_id || c.phone;
            beforeUnread.set(key, c.unread_count || 0);
        });

        await loadContacts();

        // Detectar chats con mensajes nuevos y notificar
        allChats.forEach(c => {
            const key = c.wa_id || c.phone;
            const prev = beforeUnread.get(key) || 0;
            const now = c.unread_count || 0;
            if (now > prev && key !== chatId) {
                showNewMessageNotification(c);
            }
        });

        if (groupId) {
            await loadGroupMessages(groupId);
            return;
        }
        if (chatId) {
            await loadMessages(chatId);
        }
    }, 5000);
}




function markChatAsRead(waId) {
    unreadChats.delete(waId);

    const chat = allChats.find(c => (c.wa_id || c.phone) === waId);
    if (chat) {
        chat.unread_count = 0;
    }

    updateUnreadCounter();
    filterChatsByTab(currentTab, document.getElementById('search-input')?.value.trim() || '');

    // Marcar como leído en BD (contador)
    fetch(`${API_BASE}?path=contacts/mark-read`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json'
        },
        body: JSON.stringify({ wa_id: waId })
    }).catch(error => {
        console.warn('No se pudo marcar el chat como leído:', error);
    });

    // Enviar acuse de lectura a Meta (genera el check azul en el teléfono del cliente)
    fetch(`${API_BASE}?path=messages/mark-read`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json'
        },
        body: JSON.stringify({ wa_id: waId })
    }).then(r => r.json()).then(res => {
        if (res && res.status === 'success') {
            console.log('Mensajes marcados como leídos en Meta:', res.data?.marked ?? 0);
        }
    }).catch(error => {
        console.warn('No se pudo enviar el acuse de lectura a Meta:', error);
    });
}

function getContactInfo(phoneNumber) {
    const cleanPhone = (phoneNumber || '').replace(/[^\d]/g, '');
    const variations = [
        phoneNumber,
        cleanPhone,
        '+' + cleanPhone,
        '57' + cleanPhone.slice(-10),
        '+57' + cleanPhone.slice(-10)
    ];

    for (const variation of variations) {
        if (contacts.has(variation)) {
            return contacts.get(variation);
        }
    }

    return {
        name: 'Usuario',
        last_name: '',
        phone: phoneNumber,
        wa_id: phoneNumber
    };
}

function buildDisplayName(contactInfo, waId) {
    if (contactInfo.name && contactInfo.name !== 'Usuario') {
        return `${contactInfo.name} ${contactInfo.last_name || ''}`.trim();
    }
    return `+${(waId || '').replace(/^\+/, '')}`;
}

function normalizeSearchTerm(term) {
    return term.toLowerCase()
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .replace(/[^\w\s]/g, '')
        .trim();
}

function matchesSearchTerm(chat, normalizedSearch) {
    const contactInfo = getContactInfo(chat.wa_id || chat.phone);

    const fields = [
        contactInfo.name || '',
        contactInfo.last_name || '',
        `${contactInfo.name || ''} ${contactInfo.last_name || ''}`.trim(),
        chat.wa_id || '',
        chat.phone || '',
        chat.last_message || ''
    ];

    return fields.some(field => normalizeSearchTerm(String(field)).includes(normalizedSearch));
}

function formatTime(timestamp) {
    if (!timestamp) return '';
    try {
        const date = parseAppDate(timestamp);
        if (!date) return '';

        const now = new Date();
        const today = new Date(now.getFullYear(), now.getMonth(), now.getDate());
        const messageDay = new Date(date.getFullYear(), date.getMonth(), date.getDate());

        if (today.getTime() === messageDay.getTime()) {
            return date.toLocaleTimeString('es-CO', {
                hour: '2-digit',
                minute: '2-digit',
                hour12: true
            });
        }

        return date.toLocaleDateString('es-CO', {
            day: '2-digit',
            month: '2-digit'
        });
    } catch {
        return '';
    }
}

function getInitials(name, lastName) {
    if (!name || name === 'Usuario') return '?';
    return `${name.charAt(0)}${lastName ? lastName.charAt(0) : ''}`.toUpperCase();
}

function escapeHtml(text) {
    if (text === null || text === undefined) return '';
    const div = document.createElement('div');
    div.textContent = String(text);
    return div.innerHTML;
}

function escapeJs(text) {
    return String(text)
        .replace(/\\/g, '\\\\')
        .replace(/'/g, "\\'")
        .replace(/"/g, '\\"')
        .replace(/\n/g, '\\n')
        .replace(/\r/g, '\\r');
}

function escapeAttr(text) {
    return escapeHtml(String(text ?? ''));
}

function showError(message) {
    console.error(message);

    const chatList = document.getElementById('chat-list');
    if (!chatList) return;

    chatList.innerHTML = `
        <div class="p-4 text-red-500 border-l-4 border-red-500 bg-red-50">
            <div class="font-bold flex items-center">
                <span class="mr-2">⚠️</span> Error
            </div>
            <div class="text-sm mt-1">${escapeHtml(message)}</div>
        </div>
    `;
}

function showNewMessageNotification(chat) {
    const name = chat.name || chat.wa_id || chat.phone || 'Contacto';
    const preview = chat.last_message || 'Nuevo mensaje';

    // Notificación del navegador (si está permitida)
    if ('Notification' in window && Notification.permission === 'granted') {
        try {
            const n = new Notification(`Nuevo mensaje de ${name}`, {
                body: preview,
                icon: 'assets/icons/escudopng.png',
                tag: 'chat-' + (chat.wa_id || chat.phone)
            });
            n.onclick = () => { window.focus(); selectChat(chat.wa_id || chat.phone); n.close(); };
        } catch (e) {}
    }

    // Toast en la app con botón "Abrir"
    const existing = document.getElementById('new-message-toast');
    if (existing) existing.remove();

    const toast = document.createElement('div');
    toast.id = 'new-message-toast';
    toast.className = 'fixed top-4 right-4 z-50 bg-white rounded-xl shadow-2xl border border-gray-200 p-4 max-w-sm flex items-start gap-3';
    toast.innerHTML = `
        <div class="w-10 h-10 rounded-full bg-wa-green text-white flex items-center justify-center shrink-0">
            <i class="fas fa-comment-dots"></i>
        </div>
        <div class="min-w-0 flex-1">
            <p class="text-sm font-semibold text-gray-900 truncate">${escapeHtml(name)}</p>
            <p class="text-xs text-gray-500 truncate">${escapeHtml(preview)}</p>
            <button type="button" class="mt-2 text-xs font-semibold text-wa-green hover:underline" data-open-chat="${escapeHtml(chat.wa_id || chat.phone)}">
                Abrir chat
            </button>
        </div>
        <button type="button" class="text-gray-400 hover:text-gray-600" data-close-toast>
            <i class="fas fa-times"></i>
        </button>
    `;
    document.body.appendChild(toast);

    toast.querySelector('[data-open-chat]')?.addEventListener('click', (e) => {
        const waId = e.currentTarget.getAttribute('data-open-chat');
        selectChat(waId);
        toast.remove();
    });
    toast.querySelector('[data-close-toast]')?.addEventListener('click', () => toast.remove());

    setTimeout(() => {
        if (toast.parentNode) {
            toast.classList.add('opacity-0', 'transition-opacity', 'duration-300');
            setTimeout(() => toast.remove(), 300);
        }
    }, 6000);
}

// ============================================================
// NOTIFICACIONES DE ASIGNACIÓN Y MENSAJES
// ============================================================

function setupNotificationsEventListeners() {
    const bell = document.getElementById('chat-notifications-button');
    const panel = document.getElementById('chat-notifications-panel');

    if (bell) {
        bell.addEventListener('click', (event) => {
            event.stopPropagation();
            toggleNotificationsPanel();
        });
    }

    if (panel) {
        panel.addEventListener('click', (event) => event.stopPropagation());
    }

    document.addEventListener('click', () => toggleNotificationsPanel(false));
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') toggleNotificationsPanel(false);
    });
}

function startNotificationsPolling() {
    if (notificationsInterval) clearInterval(notificationsInterval);
    loadChatNotifications(true);
    notificationsInterval = setInterval(() => {
        if (!document.hidden) loadChatNotifications(false);
    }, 15000);
}

async function loadChatNotifications(initial = false) {
    try {
        const response = await fetch(`${API_BASE}?path=chat/notifications&limit=40`, {
            method: 'GET',
            headers: { 'Accept': 'application/json' }
        });
        if (!response.ok) return;
        const result = await response.json();
        if (result.status !== 'success') return;

        const payload = result.data || {};
        chatNotifications = Array.isArray(payload.notifications) ? payload.notifications : [];
        updateNotificationsBadge(parseInt(payload.unread_count || 0, 10));

        if (initial || !notificationsPrimed) {
            chatNotifications.forEach(notification => {
                if (!notification.read_at) {
                    notificationIds.add(Number(notification.id));
                }
            });
            notificationsPrimed = true;
        } else {
            chatNotifications.forEach(notification => {
                const id = Number(notification.id);
                if (!notification.read_at && !notificationIds.has(id)) {
                    notificationIds.add(id);
                    showChatNotification(notification);
                }
            });
        }

        renderNotificationsPanel();
    } catch (error) {
        console.warn('No se pudieron cargar las notificaciones', error);
    }
}

function updateNotificationsBadge(count) {
    const badge = document.getElementById('chat-notifications-count');
    if (!badge) return;
    const total = parseInt(count || 0, 10);
    if (total > 0) {
        badge.textContent = total > 99 ? '99+' : String(total);
        badge.classList.remove('hidden');
    } else {
        badge.textContent = '';
        badge.classList.add('hidden');
    }
}

function renderNotificationsPanel() {
    const list = document.getElementById('chat-notifications-list');
    if (!list) return;

    if (!chatNotifications.length) {
        list.innerHTML = `
            <div class="px-4 py-8 text-center text-sm text-slate-500">
                <i class="fas fa-bell-slash text-2xl mb-2 text-slate-300"></i>
                <p>Sin notificaciones por ahora.</p>
            </div>
        `;
        return;
    }

    list.innerHTML = chatNotifications.map(notification => {
        const unread = !notification.read_at;
        const name = notification.contact_name || notification.phone || 'Contacto';
        const body = notification.body || 'Nuevo mensaje';
        const time = formatTime(notification.updated_at || notification.created_at);
        return `
            <button type="button"
                class="w-full text-left px-4 py-3 border-b border-slate-100 hover:bg-slate-50 transition ${unread ? 'bg-emerald-50/40' : ''}"
                onclick="openNotificationChat('${escapeJs(notification.phone)}', ${Number(notification.id)})">
                <div class="flex items-start gap-3">
                    <div class="w-9 h-9 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center flex-shrink-0">
                        <i class="fas ${notification.type === 'assigned' ? 'fa-user-check' : 'fa-comment-dots'} text-sm"></i>
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-start justify-between gap-2">
                            <p class="text-[13px] font-semibold text-slate-900 truncate">${escapeHtml(notification.title || name)}</p>
                            <span class="text-[11px] text-slate-400 flex-shrink-0">${escapeHtml(time)}</span>
                        </div>
                        <p class="text-[12px] text-slate-600 truncate mt-0.5">${escapeHtml(body)}</p>
                        <p class="text-[11px] text-slate-400 truncate mt-0.5">${escapeHtml(name)} · +${escapeHtml((notification.phone || '').replace(/^\+/, ''))}${Number(notification.count) > 1 ? ' · ' + Number(notification.count) + ' mensajes' : ''}</p>
                    </div>
                    ${unread ? '<span class="w-2 h-2 rounded-full bg-emerald-500 mt-2 flex-shrink-0"></span>' : ''}
                </div>
            </button>
        `;
    }).join('');
}

function toggleNotificationsPanel(force) {
    const panel = document.getElementById('chat-notifications-panel');
    if (!panel) return;
    const shouldOpen = typeof force === 'boolean' ? force : panel.classList.contains('hidden');
    panel.classList.toggle('hidden', !shouldOpen);
    if (shouldOpen) {
        renderNotificationsPanel();
    }
}

function showChatNotification(notification) {
    const title = notification.title || 'Nuevo mensaje';
    const body = notification.body || 'Tienes una conversación nueva.';
    const phone = notification.phone || '';

    playNotificationSound();

    if ('Notification' in window && Notification.permission === 'granted') {
        try {
            const browserNotification = new Notification(title, {
                body,
                icon: CHAT_PUBLIC_BASE + 'assets/icons/escudopng.png',
                tag: 'chat-notification-' + (notification.id || phone)
            });
            browserNotification.onclick = () => {
                window.focus();
                openNotificationChat(phone, notification.id);
                browserNotification.close();
            };
        } catch (e) {}
    }

    const existing = document.getElementById('assignment-notification-toast');
    if (existing) existing.remove();

    const toast = document.createElement('div');
    toast.id = 'assignment-notification-toast';
    toast.className = 'fixed top-4 right-4 z-[60] bg-white rounded-xl shadow-2xl border border-emerald-100 p-4 max-w-sm flex items-start gap-3';
    toast.innerHTML = `
        <div class="w-10 h-10 rounded-full bg-emerald-600 text-white flex items-center justify-center shrink-0">
            <i class="fas ${notification.type === 'assigned' ? 'fa-user-check' : 'fa-comment-dots'}"></i>
        </div>
        <div class="min-w-0 flex-1">
            <p class="text-sm font-semibold text-gray-900 truncate">${escapeHtml(title)}</p>
            <p class="text-xs text-gray-500 truncate">${escapeHtml(body)}</p>
            <button type="button" class="mt-2 text-xs font-semibold text-emerald-700 hover:underline" data-open-notification>
                Abrir chat
            </button>
        </div>
        <button type="button" class="text-gray-400 hover:text-gray-600" data-close-notification>
            <i class="fas fa-times"></i>
        </button>
    `;
    document.body.appendChild(toast);

    toast.querySelector('[data-open-notification]')?.addEventListener('click', () => {
        openNotificationChat(phone, notification.id);
        toast.remove();
    });
    toast.querySelector('[data-close-notification]')?.addEventListener('click', () => toast.remove());

    setTimeout(() => {
        if (toast.parentNode) {
            toast.classList.add('opacity-0', 'transition-opacity', 'duration-300');
            setTimeout(() => toast.remove(), 300);
        }
    }, 8000);
}

function playNotificationSound() {
    try {
        const audio = new Audio(CHAT_PUBLIC_BASE + 'assets/notification.mp3');
        audio.volume = 0.6;
        const playPromise = audio.play();
        if (playPromise && typeof playPromise.catch === 'function') {
            playPromise.catch(() => {});
        }
    } catch (e) {}
}

function openNotificationChat(phone, notificationId = 0) {
    const waId = normalizeChatPhone(phone);
    if (!waId) return;

    if (notificationId) {
        markNotificationRead(notificationId);
    }
    markNotificationsForPhone(waId);
    selectChat(waId);
    toggleNotificationsPanel(false);
}

async function markNotificationRead(id) {
    const numericId = Number(id || 0);
    if (!numericId) return;
    try {
        await fetch(`${API_BASE}?path=chat/notifications/read`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
            body: JSON.stringify({ id: numericId })
        });
        const notification = chatNotifications.find(item => Number(item.id) === numericId);
        if (notification) notification.read_at = new Date().toISOString();
    } catch (error) {}
}

async function markNotificationsForPhone(phone) {
    const waId = normalizeChatPhone(phone);
    if (!waId) return;

    const hasUnread = chatNotifications.some(notification =>
        !notification.read_at && normalizeChatPhone(notification.phone) === waId
    );
    if (!hasUnread) return;

    try {
        const response = await fetch(`${API_BASE}?path=chat/notifications/read`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
            body: JSON.stringify({ phone: waId })
        });
        const result = await response.json();
        if (result.status === 'success') {
            chatNotifications.forEach(notification => {
                if (normalizeChatPhone(notification.phone) === waId) {
                    notification.read_at = notification.read_at || new Date().toISOString();
                }
            });
            updateNotificationsBadge(parseInt(result.data?.unread_count || 0, 10));
            renderNotificationsPanel();
        }
    } catch (error) {}
}

async function markAllNotificationsRead() {
    try {
        const response = await fetch(`${API_BASE}?path=chat/notifications/read`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
            body: JSON.stringify({})
        });
        const result = await response.json();
        if (result.status === 'success') {
            const now = new Date().toISOString();
            chatNotifications.forEach(notification => {
                notification.read_at = notification.read_at || now;
            });
            updateNotificationsBadge(parseInt(result.data?.unread_count || 0, 10));
            renderNotificationsPanel();
        }
    } catch (error) {}
}

// ============================================================
// NUEVO CHAT / CONTACTO
// ============================================================

function setupNewChatEventListeners() {
    document.getElementById('open-new-chat-modal')?.addEventListener('click', openNewChatModal);
    document.getElementById('close-new-chat-modal')?.addEventListener('click', closeNewChatModal);
    document.getElementById('cancel-new-chat')?.addEventListener('click', closeNewChatModal);
    document.getElementById('new-chat-form')?.addEventListener('submit', submitNewChatForm);

    const modal = document.getElementById('new-chat-modal');
    if (modal) {
        modal.addEventListener('click', (event) => {
            if (event.target === modal) closeNewChatModal();
        });
    }
}

function openNewChatModal() {
    const modal = document.getElementById('new-chat-modal');
    if (!modal) return;

    const form = document.getElementById('new-chat-form');
    if (form) form.reset();

    const sendCheckbox = document.getElementById('new-chat-send');
    if (sendCheckbox) sendCheckbox.checked = true;

    populateNewChatOptions();

    const adminFields = document.getElementById('new-chat-admin-fields');
    if (adminFields) {
        adminFields.classList.toggle('hidden', !(chatMe && chatMe.is_admin));
    }

    modal.classList.remove('hidden');
    modal.classList.add('flex');
    setTimeout(() => document.getElementById('new-chat-name')?.focus(), 60);
}

function closeNewChatModal() {
    const modal = document.getElementById('new-chat-modal');
    if (!modal) return;
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

function populateNewChatOptions() {
    const areaSelect = document.getElementById('new-chat-area');
    if (areaSelect) {
        const options = ['<option value="0">Sin área específica</option>'];
        chatAreas.forEach(area => {
            options.push(`<option value="${Number(area.id)}">${escapeHtml(area.name)}</option>`);
        });
        areaSelect.innerHTML = options.join('');
        if (chatMe && !chatMe.is_admin && chatMe.role_id) {
            areaSelect.value = String(chatMe.role_id);
        }
    }

    const advisorSelect = document.getElementById('new-chat-advisor');
    if (advisorSelect) {
        const options = ['<option value="0">Automático (round-robin)</option>'];
        chatAdvisors.forEach(advisor => {
            const area = advisor.area_name ? ` · ${advisor.area_name}` : '';
            const admin = Number(advisor.is_admin) === 1 ? ' · Admin' : '';
            options.push(`<option value="${Number(advisor.id)}">${escapeHtml(advisor.name)}${escapeHtml(area)}${escapeHtml(admin)}</option>`);
        });
        advisorSelect.innerHTML = options.join('');
    }
}

async function submitNewChatForm(event) {
    event.preventDefault();

    const phone = normalizeChatPhone(document.getElementById('new-chat-phone')?.value || '');
    const name = (document.getElementById('new-chat-name')?.value || '').trim();
    const message = (document.getElementById('new-chat-message')?.value || '').trim();
    const sendMessage = !!document.getElementById('new-chat-send')?.checked;

    if (phone.length < 7) {
        showTemporaryToast('Escribe un teléfono válido con indicativo de país.', 'warning');
        return;
    }
    if (name === '') {
        showTemporaryToast('Escribe el nombre del contacto.', 'warning');
        return;
    }

    const isAdmin = !!(chatMe && chatMe.is_admin);
    const payload = {
        phone,
        name,
        message,
        send_message: sendMessage ? 1 : 0,
        area_id: isAdmin ? parseInt(document.getElementById('new-chat-area')?.value || '0', 10) : parseInt(chatMe?.role_id || 0, 10),
        assigned_user_id: isAdmin ? parseInt(document.getElementById('new-chat-advisor')?.value || '0', 10) : parseInt(chatMe?.id || 0, 10)
    };

    const submitButton = document.querySelector('#new-chat-form button[type="submit"]');
    if (submitButton) {
        submitButton.disabled = true;
        submitButton.classList.add('opacity-60', 'cursor-not-allowed');
    }

    try {
        const response = await fetch(`${API_BASE}?path=chat/assignment/save`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
            body: JSON.stringify(payload)
        });
        const result = await response.json();
        if (result.status !== 'success') {
            throw new Error(result.message || 'No se pudo crear el chat.');
        }

        closeNewChatModal();
        await loadContacts();
        await loadChatNotifications(false);
        selectChat(phone);
        showTemporaryToast('Chat creado y asignado correctamente.', 'success');
    } catch (error) {
        showTemporaryToast(error.message || 'Error de conexión al crear el chat.', 'error');
    } finally {
        if (submitButton) {
            submitButton.disabled = false;
            submitButton.classList.remove('opacity-60', 'cursor-not-allowed');
        }
    }
}

// Solicitar permiso de notificaciones del navegador
if ('Notification' in window && Notification.permission === 'default') {
    // Se solicita tras la primera interacción del usuario (evita bloqueo automático)
    document.addEventListener('click', function requestNotifOnce() {
        Notification.requestPermission().catch(() => {});
        document.removeEventListener('click', requestNotifOnce);
    }, { once: true });
}
function showTemporaryToast(message, type = 'info') {
    const existing = document.getElementById('temporary-toast');
    if (existing) existing.remove();

    const colors = {
        info: 'bg-blue-600',
        success: 'bg-green-600',
        error: 'bg-red-600',
        warning: 'bg-yellow-500 text-black'
    };

    const toast = document.createElement('div');
    toast.id = 'temporary-toast';
    toast.className = `fixed bottom-4 right-4 z-50 px-4 py-3 rounded-lg shadow-lg text-white text-sm ${colors[type] || colors.info}`;
    toast.textContent = message;

    document.body.appendChild(toast);

    setTimeout(() => {
        toast.classList.add('opacity-0', 'transition-opacity', 'duration-300');
        setTimeout(() => toast.remove(), 300);
    }, 2500);
}

function checkPhoneParameter() {
    const params = new URLSearchParams(window.location.search);
    let phone = params.get('phone');

    // Fallback: contacto pasado por sessionStorage (desde la lista de contactos)
    if (!phone) {
        try {
            const stored = sessionStorage.getItem('currentChatContact');
            if (stored) {
                const parsed = JSON.parse(stored);
                phone = parsed.phone || parsed.wa_id || '';
                sessionStorage.removeItem('currentChatContact');
            }
        } catch (e) {}
    }

    if (phone) {
        setTimeout(() => {
            selectChat(phone);
        }, 800);
    }
}

async function toggleRobot() {
    try {
        const response = await fetch(`${API_BASE}?path=robot/config`, {
            method: 'GET',
            headers: { 'Accept': 'application/json' }
        });

        if (!response.ok) {
            throw new Error(`HTTP ${response.status}`);
        }

        const result = await response.json();
        const enabled = !!(result.data && result.data.enabled);

        showTemporaryToast(
            enabled ? 'Robot actualmente activo' : 'Robot actualmente inactivo',
            enabled ? 'success' : 'info'
        );
    } catch (error) {
        console.error('Error consultando robot:', error);
        showTemporaryToast('No se pudo consultar el estado del robot', 'error');
    }
}

function goBackToList() {
    if (window.innerWidth < 768) {
        document.getElementById('chat-list-panel')?.classList.remove('hidden');
        document.getElementById('chat-conversation-panel')?.classList.add('hidden');
        document.getElementById('chat-conversation-panel')?.classList.remove('flex');
    }
}

window.uploadFileAndGetUrl = async function(file) {
    const formData = new FormData();
    formData.append('file', file);

    const response = await fetch(`${API_BASE}?path=files/upload`, {
        method: 'POST',
        body: formData
    });

    if (!response.ok) {
        let errorText = '';
        try {
            errorText = await response.text();
        } catch (e) {
            errorText = '';
        }
        throw new Error(`HTTP ${response.status}: ${errorText || response.statusText}`);
    }

    const result = await response.json();

    if (result.status !== 'success') {
        throw new Error(result.message || 'No se pudo subir el archivo');
    }

    if (!result.data?.url) {
        throw new Error('La API no devolvió la URL pública del archivo');
    }

    return {
        url: result.data.url,
        mime_type: result.data.mime_type || file.type || '',
        file_name: result.data.original_name || result.data.file_name || file.name || '',
        media_type: result.data.media_type || 'document'
    };
};

function openImageInModal(url, alt = 'Imagen') {
    const safeUrl = resolveMediaUrl(url);
    if (!safeUrl || typeof window.openChatMediaModal !== 'function') {
        window.open(safeUrl, '_blank');
        return;
    }

    window.openChatMediaModal(`
        <img src="${escapeAttr(safeUrl)}" alt="${escapeAttr(alt)}">
    `);
}

function openVideoInModal(url, mime = 'video/mp4') {
    const safeUrl = resolveMediaUrl(url);
    if (!safeUrl || typeof window.openChatMediaModal !== 'function') {
        window.open(safeUrl, '_blank');
        return;
    }

    window.openChatMediaModal(`
        <video controls autoplay class="max-w-full max-h-full bg-black">
            <source src="${escapeAttr(safeUrl)}" type="${escapeAttr(mime)}">
            Tu navegador no soporta video.
        </video>
    `);
}

function openDocumentInModal(url, title = 'Documento') {
    const safeUrl = resolveMediaUrl(url);
    if (!safeUrl || typeof window.openChatMediaModal !== 'function') {
        window.open(safeUrl, '_blank');
        return;
    }

    const lower = safeUrl.toLowerCase();
    const canEmbed =
        lower.endsWith('.pdf') ||
        lower.includes('.pdf?');

    if (canEmbed) {
        window.openChatMediaModal(`
            <iframe
                src="${escapeAttr(safeUrl)}"
                title="${escapeAttr(title)}"
                style="width: 92vw; height: 90vh; border: 0; background: white;"
            ></iframe>
        `);
        return;
    }

    forceDownloadFile(safeUrl, title);
}

function forceDownloadFile(url, fileName = 'archivo') {
    const safeUrl = resolveMediaUrl(url);
    if (!safeUrl) return;

    const link = document.createElement('a');
    link.href = safeUrl;
    link.download = fileName;
    link.rel = 'noopener';
    document.body.appendChild(link);
    link.click();
    link.remove();
}

window.selectChat = selectChat;
window.switchTab = switchTab;
window.goBackToList = goBackToList;
window.toggleRobot = toggleRobot;
window.clearSelectedFile = clearSelectedFile;
window.selectGroup = selectGroup;


window.addEventListener('beforeunload', function() {
    if (refreshInterval) clearInterval(refreshInterval);
});
