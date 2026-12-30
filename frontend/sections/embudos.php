<?php
/**
 * Sección: Embudos · Plataforma WhatsApp
 * Del primer mensaje al asesor: robot, preguntas sin respuesta y entregas.
 */

$SECTION_TITLE = 'Embudos';
$SECTION_SUBTITLE = 'Del primer mensaje al asesor: qué responde el robot y qué se entrega.';

ob_start();
?>
<script src="https://cdn.tailwindcss.com"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer">
<style>
    .emb-wrap { display: grid; gap: 16px; padding: 18px 0 8px; }
    .emb-kpis { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 12px; }
    .emb-kpi {
        background: #fff;
        border: 1px solid #e6ebf2;
        border-radius: 16px;
        padding: 15px 16px;
        box-shadow: 0 4px 14px rgba(23, 32, 51, .04);
    }
    .emb-kpi span { display: block; font-size: .64rem; font-weight: 700; letter-spacing: .07em; text-transform: uppercase; color: #94a3b8; }
    .emb-kpi b { display: block; margin-top: 4px; font-size: 1.5rem; line-height: 1.1; color: #172033; }
    .emb-kpi small { display: block; margin-top: 3px; font-size: .68rem; color: #64748b; }
    .emb-grid { display: grid; grid-template-columns: minmax(0, 1.25fr) minmax(0, 1fr); gap: 16px; }
    .emb-card {
        background: #fff;
        border: 1px solid #e6ebf2;
        border-radius: 18px;
        box-shadow: 0 6px 18px rgba(23, 32, 51, .04);
        overflow: hidden;
    }
    .emb-card-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 16px 18px 12px;
        border-bottom: 1px solid #eef2f7;
    }
    .emb-card-head h3 { margin: 0; font-size: .92rem; font-weight: 700; color: #172033; }
    .emb-card-head p { margin: 3px 0 0; font-size: .72rem; color: #64748b; }
    .emb-card-body { padding: 16px 18px 18px; }
    .emb-funnel { display: grid; gap: 13px; }
    .emb-funnel-row { display: grid; grid-template-columns: 168px minmax(0, 1fr) 62px; align-items: center; gap: 12px; }
    .emb-funnel-row span { font-size: .76rem; font-weight: 600; color: #475569; }
    .emb-funnel-row b { font-size: .8rem; color: #172033; text-align: right; }
    .emb-bar { height: 10px; background: #eef2f7; border-radius: 999px; overflow: hidden; }
    .emb-bar i { display: block; height: 100%; border-radius: 999px; background: linear-gradient(90deg, #16a34a, #22c55e); }
    .emb-areas { display: grid; gap: 10px; }
    .emb-area {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        border: 1px solid #eef2f7;
        border-radius: 12px;
        padding: 10px 12px;
    }
    .emb-area strong { display: block; font-size: .8rem; color: #172033; }
    .emb-area small { display: block; margin-top: 2px; font-size: .68rem; color: #64748b; }
    .emb-area-counts { display: flex; gap: 6px; flex-wrap: wrap; justify-content: flex-end; }
    .emb-chip {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 2px 8px;
        border-radius: 999px;
        font-size: .64rem;
        font-weight: 700;
        border: 1px solid transparent;
        white-space: nowrap;
    }
    .emb-chip.is-assigned { background: #ecfdf3; color: #15803d; border-color: #bbf7d0; }
    .emb-chip.is-pending { background: #fffbeb; color: #b45309; border-color: #fde68a; }
    .emb-chip.is-closed { background: #f1f5f9; color: #64748b; border-color: #e2e8f0; }
    .emb-table-wrap { overflow-x: auto; }
    .emb-table { width: 100%; border-collapse: collapse; }
    .emb-table th {
        text-align: left;
        padding: 10px 16px;
        font-size: .64rem;
        letter-spacing: .07em;
        text-transform: uppercase;
        color: #94a3b8;
        background: #f8fafc;
        border-bottom: 1px solid #eef2f7;
        white-space: nowrap;
    }
    .emb-table td {
        padding: 11px 16px;
        font-size: .76rem;
        color: #475569;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: top;
    }
    .emb-table tr:hover td { background: #fbfdfc; }
    .emb-table td strong { color: #172033; }
    .emb-muted { color: #94a3b8; }
    .emb-actions { display: flex; gap: 6px; justify-content: flex-end; }
    .emb-btn {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 5px 9px;
        border-radius: 8px;
        border: 1px solid #e2e8f0;
        background: #fff;
        color: #475569;
        font-size: .68rem;
        font-weight: 600;
        cursor: pointer;
    }
    .emb-btn:hover { background: #f8fafc; color: #172033; }
    .emb-btn.is-primary { background: #ecfdf3; border-color: #bbf7d0; color: #15803d; }
    .emb-head-actions { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
    .emb-select {
        padding: 8px 10px;
        border: 1px solid #dbe3ec;
        border-radius: 10px;
        font-size: .76rem;
        color: #334155;
        background: #fff;
    }
    .emb-skeleton { height: 150px; border-radius: 16px; background: linear-gradient(90deg, #f1f5f9, #f8fafc, #f1f5f9); background-size: 200% 100%; animation: embShine 1.2s infinite; }
    @keyframes embShine { to { background-position: -200% 0; } }
    @media (max-width: 980px) {
        .emb-grid { grid-template-columns: 1fr; }
        .emb-funnel-row { grid-template-columns: 130px minmax(0, 1fr) 54px; }
    }
</style>
<?php
$SECTION_HEAD = ob_get_clean();
?>

<div class="section-root bg-slate-50">
    <div class="pw-section-head">
        <div>
            <h2 class="pw-section-head__title">
                <i class="fas fa-filter" style="margin-right:8px;color:#16a34a;"></i>
                <span>Embudos de atención</span>
            </h2>
            <p class="pw-section-head__subtitle">Mide cuántos contactos entran, cuántos atiende el robot y cuántos se entregan a un asesor.</p>
        </div>
        <div class="emb-head-actions">
            <select id="emb-status" class="emb-select" onchange="loadEmbudos()" aria-label="Filtrar entregas por estado">
                <option value="all">Todas las entregas</option>
                <option value="assigned">Entregadas</option>
                <option value="pending">Sin asesor</option>
                <option value="closed">Atendidas</option>
            </select>
            <button type="button" class="emb-btn" onclick="loadEmbudos()">
                <i class="fas fa-rotate"></i> Actualizar
            </button>
            <a class="emb-btn is-primary" href="?section=equipo">
                <i class="fas fa-users-gear"></i> Configurar áreas
            </a>
        </div>
    </div>

    <div class="emb-wrap">
        <section class="emb-kpis" id="emb-kpis">
            <div class="emb-skeleton"></div>
            <div class="emb-skeleton"></div>
            <div class="emb-skeleton"></div>
            <div class="emb-skeleton"></div>
            <div class="emb-skeleton"></div>
        </section>

        <section class="emb-grid">
            <div class="emb-card">
                <div class="emb-card-head">
                    <div>
                        <h3>Embudo de atención</h3>
                        <p>Del contacto inicial a la entrega al asesor.</p>
                    </div>
                    <span class="emb-muted" id="emb-updated" style="font-size:.68rem;"></span>
                </div>
                <div class="emb-card-body">
                    <div class="emb-funnel" id="emb-funnel">
                        <div class="emb-skeleton" style="height:90px;border-radius:12px;"></div>
                    </div>
                </div>
            </div>

            <div class="emb-card">
                <div class="emb-card-head">
                    <div>
                        <h3>Áreas y asesores</h3>
                        <p>Detección por palabras clave y carga de trabajo.</p>
                    </div>
                </div>
                <div class="emb-card-body">
                    <div class="emb-areas" id="emb-areas">
                        <div class="emb-skeleton" style="height:80px;border-radius:12px;"></div>
                    </div>
                </div>
            </div>
        </section>

        <section class="emb-card">
            <div class="emb-card-head">
                <div>
                    <h3>Entregas a asesores</h3>
                    <p>Cada entrega guarda un resumen privado de la conversación.</p>
                </div>
            </div>
            <div class="emb-table-wrap">
                <table class="emb-table">
                    <thead>
                        <tr>
                            <th style="width:130px;">Fecha</th>
                            <th style="width:170px;">Contacto</th>
                            <th style="width:140px;">Área</th>
                            <th style="width:150px;">Asesor</th>
                            <th style="width:110px;">Estado</th>
                            <th>Pregunta</th>
                            <th style="width:120px;text-align:right;">Acciones</th>
                        </tr>
                    </thead>
                    <tbody id="emb-handoffs">
                        <tr><td colspan="7"><div class="emb-muted" style="text-align:center;padding:24px;">Cargando entregas...</div></td></tr>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</div>

<script>
    const EMB_API = <?php echo json_encode(app_base_path() . '/backend/routes/api.php'); ?>;
    let embHandoffs = [];

    function embEscape(value) {
        const div = document.createElement('div');
        div.textContent = value == null ? '' : String(value);
        return div.innerHTML;
    }

    function embStatusChip(status) {
        const s = String(status || '').toLowerCase();
        const map = {
            assigned: ['is-assigned', 'Entregada'],
            pending: ['is-pending', 'Sin asesor'],
            closed: ['is-closed', 'Atendida']
        };
        const [cls, label] = map[s] || map.closed;
        return `<span class="emb-chip ${cls}">${label}</span>`;
    }

    async function loadEmbudos() {
        const status = document.getElementById('emb-status')?.value || 'all';
        try {
            const [funnelRes, handoffsRes] = await Promise.all([
                fetch(`${EMB_API}?path=robot/funnel`, { headers: { 'Accept': 'application/json' } }),
                fetch(`${EMB_API}?path=robot/handoffs&status=${encodeURIComponent(status)}&limit=200`, { headers: { 'Accept': 'application/json' } })
            ]);
            const funnelJson = await funnelRes.json();
            const handoffsJson = await handoffsRes.json();

            if (funnelJson.status === 'success') {
                renderEmbFunnel(funnelJson.data || {});
            }
            if (handoffsJson.status === 'success') {
                embHandoffs = handoffsJson.data || [];
                renderEmbHandoffs(embHandoffs);
            }
        } catch (error) {
            console.error(error);
        }
    }

    function renderEmbFunnel(data) {
        const totals = data.totals || {};
        const kpis = [
            ['Contactos', totals.contacts || 0, 'Base total'],
            ['Conversaciones', totals.conversations || 0, 'Con mensajes'],
            ['Respuestas robot', totals.training_answers || 0, 'Desde entrenamiento'],
            ['Sin respuesta', totals.pending_questions || 0, 'Preguntas por resolver'],
            ['Entregas', totals.handoffs || 0, 'Al asesor'],
            ['Atendidas', totals.handoffs_closed || 0, 'Cerradas']
        ];
        document.getElementById('emb-kpis').innerHTML = kpis.map(([label, value, hint]) => `
            <div class="emb-kpi">
                <span>${embEscape(label)}</span>
                <b>${Number(value).toLocaleString('es-CO')}</b>
                <small>${embEscape(hint)}</small>
            </div>
        `).join('');

        const funnel = data.funnel || [];
        const max = Math.max(1, ...funnel.map(item => Number(item.value) || 0));
        document.getElementById('emb-funnel').innerHTML = funnel.map(item => {
            const value = Number(item.value) || 0;
            const width = Math.max(4, Math.round((value / max) * 100));
            return `
                <div class="emb-funnel-row">
                    <span>${embEscape(item.label)}</span>
                    <div class="emb-bar"><i style="width:${width}%"></i></div>
                    <b>${value.toLocaleString('es-CO')}</b>
                </div>
            `;
        }).join('');

        const areas = data.areas || [];
        const areasEl = document.getElementById('emb-areas');
        if (!areas.length) {
            areasEl.innerHTML = '<div class="emb-muted" style="text-align:center;padding:18px;">Aún no hay áreas configuradas. <a href="?section=equipo" style="color:#16a34a;font-weight:600;">Crear área</a></div>';
        } else {
            areasEl.innerHTML = areas.map(area => `
                <div class="emb-area">
                    <div style="min-width:0;">
                        <strong>${embEscape(area.name)}${Number(area.active) === 1 ? '' : ' <span class="emb-muted">(inactiva)</span>'}</strong>
                        <small>${embEscape(area.advisors || 'Sin asesor asignado')}</small>
                    </div>
                    <div class="emb-area-counts">
                        <span class="emb-chip is-assigned">${Number(area.handoffs_assigned) || 0} entregadas</span>
                        <span class="emb-chip is-pending">${Number(area.handoffs_pending) || 0} pendientes</span>
                    </div>
                </div>
            `).join('');
        }

        const updated = document.getElementById('emb-updated');
        if (updated) {
            updated.textContent = 'Actualizado ' + new Date().toLocaleTimeString('es-CO', { hour: '2-digit', minute: '2-digit' });
        }
    }

    function renderEmbHandoffs(rows) {
        const body = document.getElementById('emb-handoffs');
        if (!body) return;
        if (!rows.length) {
            body.innerHTML = '<tr><td colspan="7"><div class="emb-muted" style="text-align:center;padding:24px;">Sin entregas para este filtro.</div></td></tr>';
            return;
        }

        body.innerHTML = rows.map(row => `
            <tr>
                <td class="emb-muted">${embEscape(row.created_at || '')}</td>
                <td><strong>${embEscape(row.contact_name || row.phone || '')}</strong><br><span class="emb-muted">+${embEscape(String(row.phone || '').replace(/^\+/, ''))}</span></td>
                <td>${embEscape(row.area_name || 'General')}</td>
                <td>${embEscape(row.advisor_name || 'Sin asignar')}</td>
                <td>${embStatusChip(row.status)}</td>
                <td>${embEscape(row.last_question || '')}</td>
                <td>
                    <div class="emb-actions">
                        <button type="button" class="emb-btn" onclick="verResumenEntrega(${Number(row.id)})" title="Ver resumen">
                            <i class="fas fa-eye"></i>
                        </button>
                        ${String(row.status) !== 'closed' ? `<button type="button" class="emb-btn is-primary" onclick="cerrarEntrega(${Number(row.id)})" title="Marcar atendida">
                            <i class="fas fa-check"></i>
                        </button>` : ''}
                    </div>
                </td>
            </tr>
        `).join('');
    }

    function verResumenEntrega(id) {
        const row = embHandoffs.find(item => Number(item.id) === Number(id));
        if (!row) return;
        Swal.fire({
            title: 'Resumen privado',
            html: `<div style="text-align:left;font-size:13px;line-height:1.6;">
                <p><b>Contacto:</b> ${embEscape(row.contact_name || row.phone || '')}</p>
                <p><b>Área:</b> ${embEscape(row.area_name || 'General')}</p>
                <p><b>Asesor:</b> ${embEscape(row.advisor_name || 'Sin asignar')}</p>
                <pre style="white-space:pre-wrap;font-family:inherit;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:10px;max-height:320px;overflow:auto;">${embEscape(row.summary || 'Sin resumen')}</pre>
            </div>`,
            width: 640,
            showCloseButton: true,
            confirmButtonColor: '#16a34a'
        });
    }

    async function cerrarEntrega(id) {
        const confirm = await Swal.fire({
            title: '¿Marcar como atendida?',
            text: 'La entrega se cerrará y quedará en la trazabilidad.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#16a34a',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Marcar atendida'
        });
        if (!confirm.isConfirmed) return;
        try {
            const res = await fetch(`${EMB_API}?path=chat/handoff/status`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify({ id, status: 'closed' })
            });
            const json = await res.json();
            if (json.status !== 'success') {
                Swal.fire('Error', json.message || 'No se pudo actualizar', 'error');
                return;
            }
            loadEmbudos();
        } catch (error) {
            console.error(error);
            Swal.fire('Error', 'Error de conexión', 'error');
        }
    }

    document.addEventListener('DOMContentLoaded', loadEmbudos);
</script>
