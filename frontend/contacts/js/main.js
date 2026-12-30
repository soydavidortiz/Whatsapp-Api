if (typeof API_BASE === 'undefined') {
    var API_BASE = (typeof window.API_BASE !== 'undefined') ? window.API_BASE : '/whatsapp/backend/routes/api.php';
} else if (typeof window.API_BASE !== 'undefined' && API_BASE !== window.API_BASE) {
    // mantener el existente
}

// ==================== VARIABLES GLOBALES ====================
let currentPage = 1;
let totalPages = 1;
let totalRecords = 0;
let resultsPerPage = 25;
let currentFilters = {
    search: '',
    label: '',
    status: ''
};
let allContacts = [];
let isEditing = false;
let currentEditId = null;

// ==================== INICIALIZACIÓN ====================
document.addEventListener('DOMContentLoaded', function() {
    console.log('🚀 Iniciando gestión de contactos...');
    initializeEventListeners();
    loadContacts();
});

// ==================== EVENT LISTENERS ====================
function initializeEventListeners() {
    // Modal
    document.getElementById('newContactBtn')?.addEventListener('click', openCreateContactModal);
    document.getElementById('closeModal')?.addEventListener('click', closeContactModal);
    document.getElementById('cancelBtn')?.addEventListener('click', closeContactModal);
    document.getElementById('contactForm')?.addEventListener('submit', handleFormSubmit);
    
    // Búsqueda y filtros
    const searchInput = document.getElementById('searchInput');
    if (searchInput) {
        searchInput.addEventListener('input', debounce(handleSearch, 300));
    }
    
    document.getElementById('labelFilter')?.addEventListener('change', handleFilterChange);
    document.getElementById('statusFilter')?.addEventListener('change', handleFilterChange);
    document.getElementById('clearFilters')?.addEventListener('click', clearFilters);

    document.getElementById('exportExcelBtn')?.addEventListener('click', exportContactsExcel);
    document.getElementById('exportPdfBtn')?.addEventListener('click', exportContactsPdf);
    document.getElementById('exportCsvItem')?.addEventListener('click', function(e){ e.preventDefault(); exportContactsCsv(); });
    
    // Tabla y paginación
    document.getElementById('contactsTableBody')?.addEventListener('click', handleContactActions);
    document.getElementById('resultsPerPage')?.addEventListener('change', handleResultsPerPageChange);
    document.getElementById('selectAll')?.addEventListener('change', handleSelectAll);
    
    // Opciones
    document.getElementById('toggleCustomFields')?.addEventListener('click', toggleCustomFields);
    document.getElementById('moreOptionsBtn')?.addEventListener('click', toggleMoreOptions);
    
    // Cerrar modal con ESC
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeContactModal();
        }
    });
    
    // Cerrar modal al hacer click fuera
    const modal = document.getElementById('contactModal');
    if (modal) {
        modal.addEventListener('click', function(e) {
            if (e.target === this) {
                closeContactModal();
            }
        });
    }
    
    // Cerrar dropdowns al hacer click fuera
    document.addEventListener('click', function(e) {
        if (!e.target.closest('#moreOptionsBtn')) {
            const menu = document.getElementById('moreOptionsMenu');
            if (menu) {
                menu.classList.add('hidden');
            }
        }
    });
}

// ==================== CARGAR CONTACTOS ====================
async function loadContacts() {
    try {
        showLoadingState();
        console.log('📞 Cargando contactos...');
        
        const requestData = {
            page: currentPage,
            limit: resultsPerPage,
            search: currentFilters.search,
            label: currentFilters.label,
            status: currentFilters.status
        };
        
        console.log('📤 Enviando datos:', requestData);
        
        const response = await fetch(`${API_BASE}?path=contacts/list`, {
            method: 'POST',
            headers: { 
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify(requestData)
        });
        
        console.log('📡 Respuesta HTTP:', response.status, response.statusText);
        
        if (!response.ok) {
            throw new Error(`HTTP ${response.status}: ${response.statusText}`);
        }
        
        const result = await response.json();
        console.log('📋 Contactos recibidos:', result);
        
        if (result.status === 'success') {
            allContacts = result.data?.contacts || [];
            totalRecords = result.data?.total || 0;
            totalPages = Math.ceil(totalRecords / resultsPerPage);
            
            renderContacts();
            updatePagination();
            hideLoadingState();
            
            if (allContacts.length === 0) {
                showEmptyState();
            }
        } else {
            console.error('❌ Error del servidor:', result.message);
            showError('Error cargando contactos: ' + (result.message || 'Error desconocido'));
        }
    } catch (error) {
        console.error('❌ Error en loadContacts:', error);
        hideLoadingState();
        showError('Error de conexión al cargar contactos: ' + error.message);
    }
}

// ==================== RENDERIZAR CONTACTOS ====================
function renderContacts() {
    const tbody = document.getElementById('contactsTableBody');
    const mobileList = document.getElementById('contactsMobileList');

    if (!tbody) return;

    // Ocultar estados previos
    document.getElementById('emptyState')?.classList.add('hidden');
    document.getElementById('emptyStateMobile')?.classList.add('hidden');
    document.getElementById('loadingState')?.classList.add('hidden');
    document.getElementById('loadingStateMobile')?.classList.add('hidden');

    if (allContacts.length === 0) {
        tbody.innerHTML = '';
        if (mobileList) mobileList.innerHTML = '';
        showEmptyState();
        return;
    }

    tbody.innerHTML = allContacts.map(contact => {
        const labels = contact.labels
            ? contact.labels.split(',').map(label => `
                <span class="inline-flex items-center rounded-full bg-slate-100 text-slate-600 px-2 py-0.5 text-xs font-medium mr-1 mb-1">
                    ${escapeHtml(label.trim())}
                </span>
            `).join('')
            : '<span class="text-slate-400 text-sm">Sin etiquetas</span>';

        const statusClass = {
            active: 'bg-green-100 text-green-700',
            inactive: 'bg-slate-100 text-slate-600',
            blocked: 'bg-red-100 text-red-700'
        }[String(contact.status || '').toLowerCase()] || 'bg-slate-100 text-slate-600';

        const statusText = {
            active: 'Activo',
            inactive: 'Inactivo',
            blocked: 'Bloqueado'
        }[String(contact.status || '').toLowerCase()] || 'Inactivo';

        const fullName = `${contact.name || ''} ${contact.last_name || ''}`.trim() || 'Sin nombre';
        const email = contact.email || 'Sin email';
        const phone = formatPhoneNumber(contact.phone || '');
        const waId = escapeHtml(contact.wa_id || contact.phone || '');
        const createdAt = formatDate(contact.created_at);

        return `
            <div class="contact-row px-4 py-3 hover:bg-slate-50 transition-colors">
                <div class="table-row-grid">
                    <div class="flex justify-center">
                        <input
                            type="checkbox"
                            class="contact-checkbox rounded border-slate-300 text-green-600 focus:ring-green-500"
                            value="${contact.id}"
                        >
                    </div>

                    <div class="min-w-0">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="flex-shrink-0 w-10 h-10 rounded-full bg-green-100 flex items-center justify-center">
                                <span class="text-sm font-semibold text-green-700">
                                    ${getInitials(contact.name, contact.last_name)}
                                </span>
                            </div>

                            <div class="min-w-0">
                                <div class="text-sm font-medium text-slate-900 truncate">
                                    ${escapeHtml(fullName)}
                                </div>
                                <div class="text-xs text-slate-500 truncate">
                                    ${escapeHtml(email)}
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="min-w-0">
                        <div class="text-sm text-slate-900 truncate">${phone}</div>
                        <div class="text-xs text-slate-500 truncate">WhatsApp: ${waId}</div>
                    </div>

                    <div class="min-w-0">
                        <div class="flex flex-wrap">
                            ${labels}
                        </div>
                    </div>

                    <div class="min-w-0">
                        <div class="text-sm text-slate-700">${createdAt}</div>
                    </div>

                    <div class="min-w-0">
                        <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium ${statusClass}">
                            ${statusText}
                        </span>
                    </div>

                    <div class="flex items-center justify-end gap-2 pr-2">
                        <button
                            onclick="editContact(${contact.id})"
                            class="w-8 h-8 inline-flex items-center justify-center rounded-lg text-blue-600 hover:bg-blue-50 hover:text-blue-700 transition"
                            title="Editar"
                        >
                            <i class="fas fa-edit text-sm"></i>
                        </button>

                        <button
                            onclick="deleteContact(${contact.id})"
                            class="w-8 h-8 inline-flex items-center justify-center rounded-lg text-red-600 hover:bg-red-50 hover:text-red-700 transition"
                            title="Eliminar"
                        >
                            <i class="fas fa-trash text-sm"></i>
                        </button>

                        <button
                            onclick='startChatWithContact(${JSON.stringify(contact).replace(/'/g, '&#39;')})'
                            class="w-8 h-8 inline-flex items-center justify-center rounded-lg text-green-600 hover:bg-green-50 hover:text-green-700 transition"
                            title="Enviar mensaje"
                        >
                            <i class="fab fa-whatsapp text-sm"></i>
                        </button>
                    </div>
                </div>
            </div>
        `;
    }).join('');

    if (mobileList) {
        mobileList.classList.remove('hidden');
        mobileList.innerHTML = allContacts.map(contact => {
            const labels = contact.labels
                ? contact.labels.split(',').map(label => `
                    <span class="inline-flex items-center rounded-full bg-slate-100 text-slate-600 px-2 py-0.5 text-xs font-medium">
                        ${escapeHtml(label.trim())}
                    </span>
                `).join(' ')
                : '<span class="text-slate-400 text-xs">Sin etiquetas</span>';

            const statusClass = {
                active: 'bg-green-100 text-green-700',
                inactive: 'bg-slate-100 text-slate-600',
                blocked: 'bg-red-100 text-red-700'
            }[String(contact.status || '').toLowerCase()] || 'bg-slate-100 text-slate-600';

            const statusText = {
                active: 'Activo',
                inactive: 'Inactivo',
                blocked: 'Bloqueado'
            }[String(contact.status || '').toLowerCase()] || 'Inactivo';

            const fullName = `${contact.name || ''} ${contact.last_name || ''}`.trim() || 'Sin nombre';

            return `
                <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-soft">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-11 h-11 rounded-full bg-green-100 flex items-center justify-center shrink-0">
                                <span class="text-sm font-semibold text-green-700">
                                    ${getInitials(contact.name, contact.last_name)}
                                </span>
                            </div>
                            <div class="min-w-0">
                                <div class="text-sm font-semibold text-slate-900 truncate">${escapeHtml(fullName)}</div>
                                <div class="text-xs text-slate-500 truncate">${escapeHtml(contact.email || 'Sin email')}</div>
                            </div>
                        </div>
                        <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium ${statusClass}">
                            ${statusText}
                        </span>
                    </div>

                    <div class="mt-3 space-y-2 text-sm">
                        <div>
                            <span class="text-slate-500">Teléfono:</span>
                            <span class="text-slate-800">${formatPhoneNumber(contact.phone || '')}</span>
                        </div>
                        <div>
                            <span class="text-slate-500">WhatsApp:</span>
                            <span class="text-slate-800">${escapeHtml(contact.wa_id || contact.phone || '')}</span>
                        </div>
                        <div>
                            <span class="text-slate-500">Creado:</span>
                            <span class="text-slate-800">${formatDate(contact.created_at)}</span>
                        </div>
                        <div class="flex flex-wrap gap-1 pt-1">
                            ${labels}
                        </div>
                    </div>

                    <div class="mt-4 flex items-center justify-end gap-2">
                        <button
                            onclick="editContact(${contact.id})"
                            class="w-9 h-9 inline-flex items-center justify-center rounded-xl text-blue-600 hover:bg-blue-50"
                            title="Editar"
                        >
                            <i class="fas fa-edit"></i>
                        </button>

                        <button
                            onclick="deleteContact(${contact.id})"
                            class="w-9 h-9 inline-flex items-center justify-center rounded-xl text-red-600 hover:bg-red-50"
                            title="Eliminar"
                        >
                            <i class="fas fa-trash"></i>
                        </button>

                        <button
                            onclick='startChatWithContact(${JSON.stringify(contact).replace(/'/g, '&#39;')})'
                            class="w-9 h-9 inline-flex items-center justify-center rounded-xl text-green-600 hover:bg-green-50"
                            title="Enviar mensaje"
                        >
                            <i class="fab fa-whatsapp"></i>
                        </button>
                    </div>
                </div>
            `;
        }).join('');
    }
}

// ==================== MODAL DE CONTACTO ====================
function openCreateContactModal() {
    isEditing = false;
    currentEditId = null;
    
    const modalTitle = document.getElementById('modalTitle');
    const saveBtnText = document.getElementById('saveBtnText');
    const contactForm = document.getElementById('contactForm');
    const contactId = document.getElementById('contactId');
    
    if (modalTitle) modalTitle.textContent = 'Nuevo Contacto';
    if (saveBtnText) saveBtnText.textContent = 'Guardar';
    if (contactForm) contactForm.reset();
    if (contactId) contactId.value = '';
    
    const newLabelInput = document.getElementById('newLabelInput');
    if (newLabelInput) newLabelInput.value = '';
    
    // Cargar etiquetas y limpiar selección
    loadContactLabels().then(() => {
        const labelSelect = document.getElementById('contactLabels');
        if (labelSelect) {
            Array.from(labelSelect.options).forEach(opt => { opt.selected = false; });
        }
    });
    
    const modal = document.getElementById('contactModal');
    if (modal) {
        modal.classList.remove('hidden');
        modal.classList.add('show');
        
        setTimeout(() => {
            const nameField = document.getElementById('contactName');
            if (nameField) nameField.focus();
        }, 100);
    }
}

function closeContactModal() {
    const modal = document.getElementById('contactModal');
    if (!modal) return;
    
    modal.classList.add('hide');
    
    setTimeout(() => {
        modal.classList.remove('show', 'hide');
        modal.classList.add('hidden');
    }, 300);
}

// ==================== EDITAR CONTACTO ====================
async function editContact(id) {
    try {
        console.log('✏️ Editando contacto:', id);
        
        const response = await fetch(`${API_BASE}?path=contacts/get&id=${id}`, {
            method: 'GET',
            headers: { 
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            }
        });
        
        if (!response.ok) {
            throw new Error(`HTTP ${response.status}: ${response.statusText}`);
        }
        
        const result = await response.json();
        console.log('📋 Datos del contacto:', result);
        
        if (result.status === 'success') {
            const contact = result.data;
            
            isEditing = true;
            currentEditId = id;
            
            // Llenar formulario
            const fields = {
                'contactId': contact.id,
                'contactName': contact.name || '',
                'contactLastName': contact.last_name || '',
                'contactEmail': contact.email || '',
                'contactPhone': contact.phone || '',
                'contactNotes': contact.notes || '',
                'contactCompany': contact.company || '',
                'contactPosition': contact.position || ''
            };
            
            Object.entries(fields).forEach(([fieldId, value]) => {
                const field = document.getElementById(fieldId);
                if (field) field.value = value;
            });
            
            // Seleccionar código de país
            if (contact.country_code) {
                const countryCodeSelect = document.getElementById('countryCode');
                if (countryCodeSelect) {
                    countryCodeSelect.value = contact.country_code;
                }
            }
            
            // Seleccionar etiquetas
            if (contact.labels) {
                const labels = contact.labels.split(',').map(l => l.trim());
                const labelSelect = document.getElementById('contactLabels');
                if (labelSelect) {
                    Array.from(labelSelect.options).forEach(option => {
                        option.selected = labels.includes(option.value);
                    });
                }
            }
            
            // Cambiar título del modal
            const modalTitle = document.getElementById('modalTitle');
            const saveBtnText = document.getElementById('saveBtnText');
            
            if (modalTitle) modalTitle.textContent = 'Editar Contacto';
            if (saveBtnText) saveBtnText.textContent = 'Actualizar';
            
            // Mostrar modal
            const modal = document.getElementById('contactModal');
            if (modal) {
                modal.classList.remove('hidden');
                modal.classList.add('show');
                
                setTimeout(() => {
                    const nameField = document.getElementById('contactName');
                    if (nameField) nameField.focus();
                }, 100);
            }
            
        } else {
            showNotification('Error cargando contacto: ' + (result.message || 'Error desconocido'), 'error');
        }
    } catch (error) {
        console.error('❌ Error editando contacto:', error);
        showNotification('Error de conexión: ' + error.message, 'error');
    }
}

// ==================== ELIMINAR CONTACTO ====================
async function deleteContact(id) {
    if (!confirm('¿Estás seguro de que quieres eliminar este contacto?')) {
        return;
    }
    
    try {
        console.log('🗑️ Eliminando contacto:', id);
        
        const response = await fetch(`${API_BASE}?path=contacts/delete`, {
            method: 'POST',
            headers: { 
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify({ id: id })
        });
        
        if (!response.ok) {
            throw new Error(`HTTP ${response.status}: ${response.statusText}`);
        }
        
        const result = await response.json();
        
        if (result.status === 'success') {
            showNotification('✅ Contacto eliminado exitosamente', 'success');
            loadContacts();
        } else {
            showNotification('Error eliminando contacto: ' + (result.message || 'Error desconocido'), 'error');
        }
    } catch (error) {
        console.error('❌ Error eliminando contacto:', error);
        showNotification('Error de conexión: ' + error.message, 'error');
    }
}

// ==================== GUARDAR CONTACTO ====================
 async function handleFormSubmit(e) {
    e.preventDefault();

    try {
        const formData = new FormData(e.target);
        const data = Object.fromEntries(formData);

        console.log('📝 Datos del formulario originales:', data);

        // Eliminar id si está vacío
        if (!data.id || data.id === '') {
            delete data.id;
        }

        // Limpiar strings
        data.name = (data.name || '').trim();
        data.last_name = (data.last_name || '').trim();
        data.email = (data.email || '').trim();
        data.notes = (data.notes || '').trim();
        data.company = (data.company || '').trim();
        data.position = (data.position || '').trim();

        // Validaciones
        if (!data.name) {
            showNotification('El nombre es obligatorio', 'error');
            return;
        }

        if (!data.phone || !String(data.phone).trim()) {
            showNotification('El teléfono es obligatorio', 'error');
            return;
        }

        // Procesar teléfono
        const countryCode = document.getElementById('countryCode')?.value || '+57';
        const cleanCountryCode = countryCode.replace(/[^0-9]/g, '');
        let cleanPhone = String(data.phone || '').replace(/[^0-9]/g, '');

        if (!cleanPhone) {
            showNotification('El teléfono no es válido', 'error');
            return;
        }

        // Detectar si ya viene internacional
        const knownCountryPrefixes = ['1', '34', '51', '52', '54', '57', '58'];
        const startsWithKnownPrefix = knownCountryPrefixes.some(prefix => cleanPhone.startsWith(prefix));

        let finalWaId = '';
        if (startsWithKnownPrefix) {
            finalWaId = cleanPhone;
        } else {
            finalWaId = cleanCountryCode + cleanPhone;
        }

        // Guardar identidad unificada
        data.wa_id = finalWaId;
        data.phone = finalWaId;

        // Ajustar country_code según el número final
        if (finalWaId.startsWith('34')) {
            data.country_code = '+34';
        } else if (finalWaId.startsWith('57')) {
            data.country_code = '+57';
        } else if (finalWaId.startsWith('1')) {
            data.country_code = '+1';
        } else if (finalWaId.startsWith('52')) {
            data.country_code = '+52';
        } else if (finalWaId.startsWith('51')) {
            data.country_code = '+51';
        } else if (finalWaId.startsWith('54')) {
            data.country_code = '+54';
        } else if (finalWaId.startsWith('58')) {
            data.country_code = '+58';
        } else {
            data.country_code = countryCode;
        }

        // Procesar etiquetas
        const labelSelect = document.getElementById('contactLabels');
        if (labelSelect) {
            const selectedLabels = Array.from(labelSelect.selectedOptions).map(option => option.value);
            data.labels = selectedLabels.join(',');
        }

        console.log('💾 Datos finales a guardar:', data);

        // Verificación extra para detectar problema de llenado del modal
        if (!data.name || data.name.toLowerCase() === 'sin nombre') {
            console.warn('⚠️ El campo name llega vacío o como "Sin nombre". Revisa la función que llena el modal al editar.');
        }

        const isCreating = !data.id;
        const url = isCreating
            ? `${API_BASE}?path=contacts/create`
            : `${API_BASE}?path=contacts/update`;

        console.log('🌐 URL:', url);
        console.log('📦 Body:', JSON.stringify(data));

        const response = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify(data)
        });

        console.log('📡 Respuesta HTTP:', response.status);

        const responseText = await response.text();
        console.log('📡 Respuesta Cruda:', responseText);

        if (!response.ok) {
            throw new Error(`HTTP ${response.status}: ${responseText}`);
        }

        if (!responseText || responseText.trim() === '') {
            throw new Error('El servidor devolvió una respuesta vacía');
        }

        let result;
        try {
            result = JSON.parse(responseText);
        } catch (parseError) {
            console.error('❌ Error parseando JSON:', parseError);
            throw new Error('Respuesta inválida del servidor');
        }

        console.log('📋 Resultado:', result);

        if (result.status === 'success') {
            const action = isCreating ? 'creado' : 'actualizado';
            showNotification(`✅ Contacto ${action} exitosamente`, 'success');
            closeContactModal();
            await loadContacts();
        } else {
            showNotification('Error guardando contacto: ' + (result.message || 'Error desconocido'), 'error');
        }

    } catch (error) {
        console.error('❌ Error en handleFormSubmit:', error);
        showNotification('Error: ' + error.message, 'error');
    }
}


// ==================== CHAT ====================
function startChatWithContact(contact) {
    console.log('🚀 Iniciando chat con:', contact);

    const phone = contact.phone || contact.wa_id || '';
    const name = `${contact.name || ''} ${contact.last_name || ''}`.trim();

    sessionStorage.setItem('currentChatContact', JSON.stringify({
        phone: phone,
        wa_id: contact.wa_id || phone,
        name: name
    }));

    // Redirigir pasando el teléfono por URL para que el chat lo seleccione de inmediato
    window.location.href = (window.PANEL_URL || 'dashboard.php') + '?section=chat&phone=' + encodeURIComponent(phone);
}

// ==================== BÚSQUEDA Y FILTROS ====================
function handleSearch(e) {
    currentFilters.search = e.target.value.trim();
    currentPage = 1;
    loadContacts();
}

function handleFilterChange(e) {
    const filterId = e.target.id;
    const value = e.target.value;
    
    if (filterId === 'labelFilter') {
        currentFilters.label = value;
    } else if (filterId === 'statusFilter') {
        currentFilters.status = value;
    }
    
    currentPage = 1;
    loadContacts();
}

function clearFilters() {
    currentFilters = { search: '', label: '', status: '' };
    
    const searchInput = document.getElementById('searchInput');
    const labelFilter = document.getElementById('labelFilter');
    const statusFilter = document.getElementById('statusFilter');
    
    if (searchInput) searchInput.value = '';
    if (labelFilter) labelFilter.value = '';
    if (statusFilter) statusFilter.value = '';
    
    currentPage = 1;
    loadContacts();
}

// ==================== PAGINACIÓN ====================
function updatePagination() {
    const pagination = document.getElementById('pagination');
    const showingFrom = document.getElementById('showingFrom');
    const showingTo = document.getElementById('showingTo');
    const totalRecordsSpan = document.getElementById('totalRecords');
    
    if (!pagination) return;
    
    if (totalRecords === 0) {
        pagination.classList.add('hidden');
        return;
    }
    
    pagination.classList.remove('hidden');
    
    const from = ((currentPage - 1) * resultsPerPage) + 1;
    const to = Math.min(currentPage * resultsPerPage, totalRecords);
    
    if (showingFrom) showingFrom.textContent = from;
    if (showingTo) showingTo.textContent = to;
    if (totalRecordsSpan) totalRecordsSpan.textContent = totalRecords;
    
    // Botones anterior/siguiente
    const prevBtn = document.getElementById('prevPage');
    const nextBtn = document.getElementById('nextPage');
    
    if (prevBtn) {
        prevBtn.disabled = currentPage === 1;
        prevBtn.onclick = () => {
            if (currentPage > 1) {
                currentPage--;
                loadContacts();
            }
        };
    }
    
    if (nextBtn) {
        nextBtn.disabled = currentPage === totalPages;
        nextBtn.onclick = () => {
            if (currentPage < totalPages) {
                currentPage++;
                loadContacts();
            }
        };
    }
    
    renderPageNumbers();
}

function renderPageNumbers() {
    const pageNumbers = document.getElementById('pageNumbers');
    if (!pageNumbers) return;
    
    const maxPages = 5;
    let startPage = Math.max(1, currentPage - Math.floor(maxPages / 2));
    let endPage = Math.min(totalPages, startPage + maxPages - 1);
    
    if (endPage - startPage < maxPages - 1) {
        startPage = Math.max(1, endPage - maxPages + 1);
    }
    
    pageNumbers.innerHTML = '';
    
    for (let i = startPage; i <= endPage; i++) {
        const button = document.createElement('button');
        button.className = `px-3 py-2 text-sm border rounded transition-colors ${
            i === currentPage 
                ? 'bg-green-600 text-white border-green-600' 
                : 'border-gray-300 hover:bg-gray-50'
        }`;
        button.textContent = i;
        button.onclick = () => {
            currentPage = i;
            loadContacts();
        };
        pageNumbers.appendChild(button);
    }
}

function handleResultsPerPageChange(e) {
    resultsPerPage = parseInt(e.target.value) || 25;
    currentPage = 1;
    loadContacts();
}

// ==================== ACCIONES DE TABLA ====================
function handleContactActions(event) {
    const target = event.target;
    
    if (target.classList.contains('chat-btn')) {
        event.preventDefault();
        const contactId = target.closest('.contact-row').querySelector('.contact-checkbox').value;
        const contact = allContacts.find(c => c.id == contactId);
        
        if (contact) {
            startChatWithContact(contact);
        }
    }
}

function handleSelectAll(e) {
    const checkboxes = document.querySelectorAll('.contact-checkbox');
    checkboxes.forEach(checkbox => {
        checkbox.checked = e.target.checked;
    });
}

// ==================== OPCIONES ====================
function toggleCustomFields() {
    const customFields = document.getElementById('customFields');
    const icon = document.querySelector('#toggleCustomFields i');
    
    if (!customFields || !icon) return;
    
    if (customFields.classList.contains('hidden')) {
        customFields.classList.remove('hidden');
        icon.classList.add('rotate-180');
    } else {
        customFields.classList.add('hidden');
        icon.classList.remove('rotate-180');
    }
}

function toggleMoreOptions() {
    const menu = document.getElementById('moreOptionsMenu');
    if (menu) {
        menu.classList.toggle('hidden');
    }
}

// ==================== ESTADOS ====================
function showLoadingState() {
    const loadingElement = document.getElementById('loadingState');
    const emptyElement = document.getElementById('emptyState');
    const paginationElement = document.getElementById('pagination');
    
    if (loadingElement) loadingElement.classList.remove('hidden');
    if (emptyElement) emptyElement.classList.add('hidden');
    if (paginationElement) paginationElement.classList.add('hidden');
}

function hideLoadingState() {
    const loadingElement = document.getElementById('loadingState');
    if (loadingElement) loadingElement.classList.add('hidden');
}

function showEmptyState() {
    const emptyElement = document.getElementById('emptyState');
    const emptyMobile = document.getElementById('emptyStateMobile');
    const paginationElement = document.getElementById('pagination');
    const mobileList = document.getElementById('contactsMobileList');
    
    if (emptyElement) emptyElement.classList.remove('hidden');
    if (emptyMobile) emptyMobile.classList.remove('hidden');
    if (mobileList) mobileList.classList.remove('hidden');
    if (paginationElement) paginationElement.classList.add('hidden');
}

function showError(message) {
    const tbody = document.getElementById('contactsTableBody');
    if (!tbody) return;
    
    tbody.innerHTML = `
        <div class="p-8 text-center">
            <div class="text-red-500 text-6xl mb-4">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <h3 class="text-lg font-medium text-gray-900 mb-2">Error</h3>
            <p class="text-gray-500 mb-4">${escapeHtml(message)}</p>
            <button onclick="loadContacts()" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg">
                <i class="fas fa-redo mr-2"></i>Reintentar
            </button>
        </div>
    `;
}

// ==================== NOTIFICACIONES ====================
function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `fixed top-4 right-4 p-4 rounded-lg shadow-lg z-50 animate-fade-in max-w-md ${
        type === 'success' ? 'bg-green-100 text-green-800 border border-green-200' :
        type === 'error' ? 'bg-red-100 text-red-800 border border-red-200' :
        'bg-blue-100 text-blue-800 border border-blue-200'
    }`;
    notification.innerHTML = `
        <div class="flex items-center">
            <span class="flex-1">${escapeHtml(message)}</span>
            <button onclick="this.parentElement.parentElement.remove()" 
                    class="ml-3 text-gray-500 hover:text-gray-700 flex-shrink-0">
                <i class="fas fa-times"></i>
            </button>
        </div>
    `;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        if (notification.parentElement) {
            notification.classList.add('animate-fade-out');
            setTimeout(() => notification.remove(), 300);
        }
    }, 5000);
}

// ==================== FUNCIONES AUXILIARES ====================
function getInitials(name, lastName) {
    const first = name ? name.charAt(0).toUpperCase() : '';
    const last = lastName ? lastName.charAt(0).toUpperCase() : '';
    return first + last || '?';
}

function formatPhoneNumber(phone) {
    if (!phone) return 'Sin teléfono';
    return phone.startsWith('+') ? phone : `+${phone}`;
}

function formatDate(dateString) {
    if (!dateString) return 'N/A';
    try {
        const date = new Date(dateString);
        return date.toLocaleDateString('es-ES', {
            day: '2-digit',
            month: '2-digit',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });
    } catch (error) {
        return 'Fecha inválida';
    }
}

function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

// ==================== FUNCIONES GLOBALES ====================
window.editContact = editContact;
window.deleteContact = deleteContact;
window.loadContacts = loadContacts;
window.openCreateContactModal = openCreateContactModal;
window.startChatWithContact = startChatWithContact;
// ==================== EXPORTACIONES ====================
async function fetchAllFilteredContacts() {
    const all = [];
    let page = 1;
    while (true) {
        const response = await fetch(`${API_BASE}?path=contacts/list`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
            body: JSON.stringify({
                page: page,
                limit: 500,
                search: currentFilters.search,
                label: currentFilters.label,
                status: currentFilters.status
            })
        });
        const result = await response.json();
        if (result.status !== 'success') break;
        const contacts = result.data?.contacts || [];
        all.push(...contacts);
        const total = result.data?.total || 0;
        if (all.length >= total || contacts.length === 0) break;
        page++;
    }
    return all;
}

function contactRowToArr(c) {
    return [
        `${c.name || ''} ${c.last_name || ''}`.trim() || 'Sin nombre',
        c.email || '',
        c.phone || '',
        c.wa_id || c.phone || '',
        (c.labels || '').split(',').map(x => x.trim()).filter(Boolean).join(', '),
        c.status || '',
        formatDate(c.created_at)
    ];
}

function exportContactsCsv() {
    fetchAllFilteredContacts().then(contacts => {
        const headers = ['Nombre', 'Correo', 'Telefono', 'WhatsApp', 'Etiquetas', 'Estado', 'Creado'];
        const lines = [headers.join(';')];
        contacts.forEach(c => {
            lines.push(contactRowToArr(c).map(v => `"${String(v).replace(/"/g, '""')}"`).join(';'));
        });
        const blob = new Blob(['\uFEFF' + lines.join('\n')], { type: 'text/csv;charset=utf-8;' });
        downloadBlob(blob, `contactos_${dateStamp()}.csv`);
    }).catch(e => alert('Error exportando CSV: ' + e.message));
}

function exportContactsExcel() {
    fetchAllFilteredContacts().then(contacts => {
        const headers = ['Nombre', 'Correo', 'Teléfono', 'WhatsApp', 'Etiquetas', 'Estado', 'Creado'];
        let html = '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">';
        html += '<head><meta charset="UTF-8"></head><body><table border="1">';
        html += '<tr>' + headers.map(h => `<th style="background:#16a34a;color:#fff;font-weight:bold;padding:6px;">${h}</th>`).join('') + '</tr>';
        contacts.forEach(c => {
            html += '<tr>' + contactRowToArr(c).map(v => `<td style="padding:4px;">${escapeHtml(String(v))}</td>`).join('') + '</tr>';
        });
        html += '</table></body></html>';
        const blob = new Blob([html], { type: 'application/vnd.ms-excel' });
        downloadBlob(blob, `contactos_${dateStamp()}.xls`);
    }).catch(e => alert('Error exportando Excel: ' + e.message));
}

function exportContactsPdf() {
    fetchAllFilteredContacts().then(contacts => {
        const { jsPDF } = window.jspdf || {};
        if (!jsPDF) { alert('jsPDF no disponible'); return; }
        const doc = new jsPDF({ orientation: 'landscape', unit: 'mm', format: 'a4' });
        doc.setFontSize(14);
        doc.setTextColor(23, 32, 51);
        doc.text('Listado de Contactos - Plataforma WhatsApp', 14, 14);
        doc.setFontSize(9);
        doc.setTextColor(100, 116, 139);
        doc.text(`Generado: ${new Date().toLocaleString('es-CO')} · Total: ${contacts.length}`, 14, 20);
        const body = contacts.map(c => contactRowToArr(c));
        doc.autoTable({
            startY: 25,
            head: [['Nombre', 'Correo', 'Teléfono', 'WhatsApp', 'Etiquetas', 'Estado', 'Creado']],
            body: body,
            styles: { fontSize: 8, cellPadding: 2 },
            headStyles: { fillColor: [22, 163, 74], textColor: 255, fontStyle: 'bold' },
            alternateRowStyles: { fillColor: [248, 250, 252] },
            margin: { left: 14, right: 14 }
        });
        doc.save(`contactos_${dateStamp()}.pdf`);
    }).catch(e => alert('Error generando PDF: ' + e.message));
}

function dateStamp() {
    const d = new Date();
    return `${d.getFullYear()}-${String(d.getMonth()+1).padStart(2,'0')}-${String(d.getDate()).padStart(2,'0')}`;
}

function downloadBlob(blob, filename) {
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = filename;
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    setTimeout(() => URL.revokeObjectURL(url), 1000);
}