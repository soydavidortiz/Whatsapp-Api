<?php
/**
 * Sección: Reportes de campañas · Plataforma WhatsApp
 * Vista encapsulada por dashboard.php (sin iframes).
 */

if (!defined('ROOT_PATH')) {
    define('ROOT_PATH', realpath(__DIR__ . '/../..'));
}

require_once ROOT_PATH . '/backend/config/db.php';
require_once ROOT_PATH . '/backend/src/Auth.php';

$TEMPLATE_CONTROLLER_URL = app_base_path() . '/backend/controllers/TemplateController.php';

$SECTION_TITLE = 'Reportes de campañas';
$SECTION_SUBTITLE = 'Métricas de campañas sincronizadas desde eventos de Meta (webhooks).';

ob_start();
?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.8.2/jspdf.plugin.autotable.min.js"></script>
<style>
    /* ---------- Reportes · estilo landing ---------- */
    .rp-wrap {
        padding: 0;
        display: grid;
        grid-template-columns: minmax(0, 1fr);
        gap: 16px;
        max-width: none;
        margin: 0;
        min-width: 0;
    }

    .rp-card {
        background: #fff;
        border: none;
        border-top: 1px solid #e6ebf2;
        border-radius: 0;
        box-shadow: none;
        overflow: hidden;
        min-width: 0;
    }

    .rp-toolbar {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-end;
        gap: 14px;
        padding: 18px 20px;
    }

    .rp-field {
        display: flex;
        flex-direction: column;
        gap: 6px;
        min-width: 0;
    }

    .rp-field label {
        font-size: .68rem;
        font-weight: 700;
        letter-spacing: .08em;
        text-transform: uppercase;
        color: #64748b;
    }

    .rp-field--search { flex: 1 1 240px; }
    .rp-field--select { flex: 1 1 340px; }
    .rp-field--grow { flex: 1 1 auto; }

    .rp-input,
    .rp-select {
        height: 42px;
        width: 100%;
        border: 1px solid #dfe6ef;
        border-radius: 11px;
        background: #fff;
        padding: 0 13px;
        font-size: .8rem;
        color: #1e293b;
        outline: none;
        transition: border-color .2s ease, box-shadow .2s ease;
    }

    .rp-input::placeholder { color: #9aa8ba; }

    .rp-input:focus,
    .rp-select:focus {
        border-color: #86efac;
        box-shadow: 0 0 0 3px rgba(34, 197, 94, .12);
    }

    .rp-select {
        appearance: none;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%2364748b' stroke-width='2.4' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'/%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: right 13px center;
        padding-right: 36px;
    }

    .rp-btn {
        height: 42px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        padding: 0 16px;
        border-radius: 11px;
        border: 1px solid transparent;
        font-size: .79rem;
        font-weight: 600;
        cursor: pointer;
        white-space: nowrap;
        transition: transform .18s ease, box-shadow .18s ease, background .18s ease, color .18s ease, border-color .18s ease;
    }

    .rp-btn:disabled { opacity: .55; cursor: not-allowed; }

    .rp-btn--primary {
        background: #198754;
        border-color: #198754;
        color: #fff;
        box-shadow: 0 8px 18px rgba(25, 135, 84, .22);
    }

    .rp-btn--primary:hover:not(:disabled) {
        background: #157347;
        border-color: #146c43;
        transform: translateY(-1px);
        box-shadow: 0 12px 24px rgba(25, 135, 84, .3);
    }

    .rp-btn--ghost {
        background: #fff;
        border-color: #dfe6ef;
        color: #475569;
    }

    .rp-btn--ghost:hover:not(:disabled) {
        background: #f8fafc;
        border-color: #cbd5e1;
        color: #0f172a;
    }

    .rp-btn--icon { width: 42px; padding: 0; }

    .rp-btn--excel { background: #ecfdf3; border-color: #bbf7d0; color: #15803d; }
    .rp-btn--excel:hover { background: #dcfce7; }
    .rp-btn--pdf { background: #fef2f2; border-color: #fecaca; color: #b91c1c; }
    .rp-btn--pdf:hover { background: #fee2e2; }

    .rp-hint {
        width: 100%;
        font-size: .72rem;
        color: #94a3b8;
    }

    /* ---------- Cabecera de campaña ---------- */
    .rp-summary {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 16px;
        padding: 18px 20px;
        border-bottom: 1px solid #eef2f7;
        background: linear-gradient(180deg, #ffffff 0%, #fbfdfc 100%);
    }

    .rp-thumb {
        width: 58px;
        height: 58px;
        flex: 0 0 58px;
        border-radius: 15px;
        overflow: hidden;
        background: #f1f5f9;
        border: 1px solid #e7edf5;
        display: grid;
        place-items: center;
        color: #94a3b8;
        font-size: 1.2rem;
    }

    .rp-thumb img { width: 100%; height: 100%; object-fit: cover; }

    .rp-summary-meta { flex: 1 1 260px; min-width: 0; }

    .rp-summary-meta h2 {
        margin: 0;
        font-size: 1.02rem;
        font-weight: 700;
        color: #172033;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .rp-summary-meta p {
        margin: 3px 0 0;
        font-size: .76rem;
        color: #64748b;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .rp-summary-meta .rp-sync {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        margin-top: 7px;
        font-size: .68rem;
        font-weight: 600;
        color: #15803d;
        background: #ecfdf3;
        border: 1px solid #bbf7d0;
        border-radius: 999px;
        padding: 3px 10px;
    }

    .rp-summary-actions {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
    }

    /* ---------- KPIs ---------- */
    .rp-kpis {
        display: grid;
        grid-template-columns: repeat(7, minmax(0, 1fr));
        gap: 0;
        border-bottom: 1px solid #eef2f7;
    }

    .rp-kpi {
        padding: 17px 18px;
        border-right: 1px solid #f1f5f9;
        min-width: 0;
    }

    .rp-kpi:last-child { border-right: 0; }

    .rp-kpi-top {
        display: flex;
        align-items: center;
        gap: 7px;
        font-size: .66rem;
        font-weight: 700;
        letter-spacing: .07em;
        text-transform: uppercase;
        color: #7b8a9e;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .rp-kpi-top i { font-size: .72rem; color: #94a3b8; }

    .rp-kpi b {
        display: block;
        margin-top: 8px;
        font-size: 1.5rem;
        line-height: 1.1;
        font-weight: 700;
        color: #172033;
        letter-spacing: -.02em;
    }

    .rp-kpi small {
        display: block;
        margin-top: 3px;
        font-size: .68rem;
        color: #94a3b8;
    }

    .rp-kpi--sent .rp-kpi-top i { color: #6366f1; }
    .rp-kpi--delivered .rp-kpi-top i { color: #0ea5e9; }
    .rp-kpi--read .rp-kpi-top i { color: #22c55e; }
    .rp-kpi--replied .rp-kpi-top i { color: #8b5cf6; }
    .rp-kpi--clicked .rp-kpi-top i { color: #f59e0b; }
    .rp-kpi--failed .rp-kpi-top i { color: #ef4444; }

    /* ---------- Gráficas ---------- */
    .rp-charts {
        display: grid;
        grid-template-columns: minmax(0, 1fr) minmax(0, 1.35fr);
        gap: 18px;
        padding: 18px;
    }

    .rp-chart-card {
        border: 1px solid #eef2f7;
        border-radius: 16px;
        padding: 16px 18px 12px;
        background: #fff;
        min-width: 0;
    }

    .rp-chart-head {
        display: flex;
        align-items: baseline;
        justify-content: space-between;
        gap: 10px;
        margin-bottom: 10px;
    }

    .rp-chart-head h3 {
        margin: 0;
        font-size: .84rem;
        font-weight: 700;
        color: #172033;
    }

    .rp-chart-head span {
        font-size: .68rem;
        color: #94a3b8;
    }

    .rp-chart-box {
        position: relative;
        height: 236px;
        width: 100%;
    }

    .rp-chart-box--doughnut { height: 236px; }

    /* ---------- Tasas ---------- */
    .rp-rates {
        display: grid;
        gap: 10px;
        margin-top: 4px;
    }

    .rp-rate {
        display: grid;
        grid-template-columns: 92px minmax(0, 1fr) 48px;
        align-items: center;
        gap: 10px;
        font-size: .72rem;
        color: #475569;
    }

    .rp-rate-bar {
        height: 7px;
        border-radius: 999px;
        background: #f1f5f9;
        overflow: hidden;
    }

    .rp-rate-bar span {
        display: block;
        height: 100%;
        border-radius: 999px;
        width: 0;
        transition: width .6s cubic-bezier(.2, .7, .2, 1);
    }

    .rp-rate b { font-size: .72rem; color: #172033; text-align: right; }

    /* ---------- Tabla de destinatarios ---------- */
    .rp-table-toolbar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 10px;
        padding: 14px 18px;
        border-bottom: 1px solid #f1f5f9;
        background: #fbfdfc;
    }

    .rp-table-toolbar .rp-input { width: 260px; flex: 0 1 260px; }
    .rp-table-toolbar .rp-select { width: 170px; flex: 0 0 170px; }

    .rp-count {
        margin-left: auto;
        font-size: .72rem;
        font-weight: 600;
        color: #94a3b8;
        white-space: nowrap;
    }

    .rp-table-scroll {
        width: 100%;
        overflow-x: auto;
    }

    .rp-table {
        width: 100%;
        border-collapse: collapse;
        font-size: .78rem;
        min-width: 820px;
    }

    .rp-table thead th {
        position: sticky;
        top: 0;
        z-index: 1;
        background: #f8fafc;
        text-align: left;
        padding: 11px 16px;
        font-size: .64rem;
        font-weight: 700;
        letter-spacing: .08em;
        text-transform: uppercase;
        color: #64748b;
        border-bottom: 1px solid #eef2f7;
        white-space: nowrap;
    }

    .rp-table tbody td {
        padding: 11px 16px;
        border-bottom: 1px solid #f5f8fb;
        color: #334155;
        vertical-align: middle;
    }

    .rp-table tbody tr:hover td { background: #fbfdfc; }

    .rp-table tbody tr:last-child td { border-bottom: 0; }

    .rp-cell-main { font-weight: 600; color: #172033; }
    .rp-cell-mono { font-variant-numeric: tabular-nums; color: #475569; }
    .rp-cell-date { color: #64748b; font-size: .72rem; white-space: nowrap; }
    .rp-cell-empty { color: #cbd5e1; }

    .rp-pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 3px 9px;
        border-radius: 999px;
        font-size: .66rem;
        font-weight: 700;
        letter-spacing: .02em;
        white-space: nowrap;
    }

    .rp-pill--sent { background: #eef2ff; color: #4338ca; }
    .rp-pill--delivered { background: #e0f2fe; color: #0369a1; }
    .rp-pill--read { background: #dcfce7; color: #15803d; }
    .rp-pill--clicked { background: #fef3c7; color: #b45309; }
    .rp-pill--failed { background: #fee2e2; color: #b91c1c; }
    .rp-pill--pending { background: #f1f5f9; color: #475569; }

    .rp-error {
        display: block;
        margin-top: 3px;
        font-size: .66rem;
        color: #b91c1c;
    }

    .rp-empty {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 8px;
        padding: 56px 24px;
        text-align: center;
        color: #64748b;
    }

    .rp-empty-ic {
        width: 62px;
        height: 62px;
        border-radius: 20px;
        display: grid;
        place-items: center;
        background: #ecfdf3;
        color: #16a34a;
        font-size: 1.35rem;
        margin-bottom: 4px;
    }

    .rp-empty strong { color: #172033; font-size: .95rem; }
    .rp-empty span { max-width: 400px; font-size: .8rem; }

    .rp-loading {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 12px;
        padding: 46px 20px;
        color: #64748b;
        font-size: .82rem;
    }

    .rp-spinner {
        width: 22px;
        height: 22px;
        border-radius: 50%;
        border: 2px solid #d1fae5;
        border-top-color: #22c55e;
        animation: rp-spin .8s linear infinite;
    }

    @keyframes rp-spin { to { transform: rotate(360deg); } }

    /* ---------- Responsive ---------- */
    @media (max-width: 1280px) {
        .rp-kpis { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        .rp-kpi:nth-child(3n) { border-right: 0; }
        .rp-kpi:nth-child(n+4) { border-top: 1px solid #f1f5f9; }
        .rp-charts { grid-template-columns: minmax(0, 1fr); }
    }

    @media (max-width: 767px) {
        .rp-wrap { padding: 14px; gap: 14px; }
        .rp-toolbar { padding: 14px; }
        .rp-field--select { flex: 1 1 100%; }
        .rp-summary { padding: 14px; }
        .rp-summary-actions { width: 100%; }
        .rp-summary-actions .rp-btn { flex: 1 1 auto; }
        .rp-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .rp-kpi:nth-child(3n) { border-right: 1px solid #f1f5f9; }
        .rp-kpi:nth-child(2n) { border-right: 0; }
        .rp-kpi:nth-child(n+3) { border-top: 1px solid #f1f5f9; }
        .rp-charts { padding: 14px; }
        .rp-chart-box { height: 220px; }
        .rp-table-toolbar { padding: 12px 14px; }
        .rp-table-toolbar .rp-input,
        .rp-table-toolbar .rp-select { width: 100%; flex: 1 1 100%; }
        .rp-count { margin-left: 0; }
    }
</style>
<?php
$SECTION_HEAD = ob_get_clean();
?>
<div class="section-root bg-slate-50">
    <div class="pw-section-head">
        <h2 class="pw-section-head__title"><svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path d="M17.5 14.4c-.3-.2-1.8-.9-2.1-1-.3-.1-.5-.2-.7.2-.2.3-.8 1-.9 1.2-.2.2-.3.2-.6.1-1.5-.7-2.5-1.3-3.5-2.9-.3-.5.3-.5.8-1.5.1-.2 0-.4 0-.5 0-.2-.7-1.7-.9-2.3-.2-.6-.5-.5-.7-.5h-.6c-.2 0-.5.1-.8.4-.3.3-1 1-1 2.5s1.1 2.9 1.2 3.1c.2.2 2.1 3.2 5.1 4.5.7.3 1.3.5 1.7.6.7.2 1.4.2 1.9.1.6-.1 1.8-.7 2-1.4.2-.7.2-1.3.2-1.4-.1-.1-.3-.2-.6-.3zM12 2C6.5 2 2 6.5 2 12c0 1.8.5 3.4 1.3 4.9L2 22l5.3-1.3c1.4.8 3 1.2 4.7 1.2 5.5 0 10-4.5 10-10S17.5 2 12 2zm0 18c-1.5 0-2.9-.4-4.1-1.2l-.3-.2-3.1.8.8-3-.2-.3C4.4 14.9 4 13.5 4 12c0-4.4 3.6-8 8-8s8 3.6 8 8-3.6 8-8 8z"/></svg><span>Gestor de Reportes</span></h2>
        <div class="pw-section-head__actions"></div>
    </div>
    <div class="rp-wrap">

        <!-- Selector de campaña -->
        <section class="rp-card">
            <div class="rp-toolbar">
                <div class="rp-field rp-field--search">
                    <label for="rpCampaignSearch">Buscar campaña</label>
                    <input type="text" id="rpCampaignSearch" class="rp-input" placeholder="Nombre de campaña o plantilla...">
                </div>

                <div class="rp-field rp-field--select">
                    <label for="rpCampaignSelect">Campaña</label>
                    <select id="rpCampaignSelect" class="rp-select">
                        <option value="">Cargando campañas...</option>
                    </select>
                </div>

                <div class="rp-field">
                    <label>&nbsp;</label>
                    <button type="button" id="rpLoadBtn" class="pw-btn-create">
                        <i class="fas fa-chart-simple"></i> Generar reporte
                    </button>
                </div>

                <div class="rp-field">
                    <label>&nbsp;</label>
                    <button type="button" id="rpRefreshBtn" class="rp-btn rp-btn--ghost rp-btn--icon" title="Recargar campañas">
                        <i class="fas fa-rotate"></i>
                    </button>
                </div>

                <p class="rp-hint" id="rpCampaignCount">Cargando campañas...</p>
            </div>
        </section>

        <!-- Resultado -->
        <section id="rpResult">
            <div class="rp-card">
                <div class="rp-empty">
                    <div class="rp-empty-ic"><i class="fas fa-chart-pie"></i></div>
                    <strong>Selecciona una campaña</strong>
                    <span>Elige una campaña del listado y presiona <b>Generar reporte</b> para ver entregas, lecturas y clics sincronizados con Meta.</span>
                </div>
            </div>
        </section>

    </div>
</div>

<script>
(function () {
    'use strict';

    var TEMPLATE_CONTROLLER_URL = <?php echo json_encode($TEMPLATE_CONTROLLER_URL); ?>;

    var BRAND_LOGO = null;
    var BRAND_LOGO_URL = <?php echo json_encode(app_base_path() . '/frontend/assets/img/logo_circulo.png'); ?>;
    (function preloadBrandLogo() {
        try {
            fetch(BRAND_LOGO_URL, { cache: 'force-cache' })
                .then(function (r) { return r.blob(); })
                .then(function (blob) {
                    var reader = new FileReader();
                    reader.onload = function () { BRAND_LOGO = reader.result; };
                    reader.readAsDataURL(blob);
                })
                .catch(function () {});
        } catch (e) {}
    })();

    var allCampaigns = [];
    var currentCampaign = null;
    var currentRecipients = [];
    var statusChart = null;
    var timelineChart = null;

    function destroyCharts() {
        if (statusChart) { try { statusChart.destroy(); } catch (e) {} statusChart = null; }
        if (timelineChart) { try { timelineChart.destroy(); } catch (e) {} timelineChart = null; }
    }


    var elSearch = document.getElementById('rpCampaignSearch');
    var elSelect = document.getElementById('rpCampaignSelect');
    var elCount = document.getElementById('rpCampaignCount');
    var elResult = document.getElementById('rpResult');
    var btnLoad = document.getElementById('rpLoadBtn');
    var btnRefresh = document.getElementById('rpRefreshBtn');

    var STATUS_LABELS = {
        sent: 'Enviado',
        delivered: 'Entregado',
        read: 'Leído',
        clicked: 'Clic',
        failed: 'Fallido',
        pending: 'Pendiente'
    };

    var STATUS_ICONS = {
        sent: 'fa-paper-plane',
        delivered: 'fa-circle-check',
        read: 'fa-check-double',
        clicked: 'fa-hand-pointer',
        failed: 'fa-circle-exclamation',
        pending: 'fa-clock'
    };

    function escapeHtml(value) {
        return String(value == null ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function fmtNumber(value) {
        var n = Number(value);
        if (!isFinite(n)) return '0';
        return n.toLocaleString('es-CO');
    }

    function fmtDate(value) {
        if (!value) return null;
        var raw = String(value).replace(' ', 'T');
        var date = new Date(raw);
        if (isNaN(date.getTime())) return value;
        return date.toLocaleString('es-CO', {
            day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit'
        });
    }

    function fmtDay(value) {
        if (!value) return '';
        var date = new Date(String(value).slice(0, 10) + 'T00:00:00');
        if (isNaN(date.getTime())) return value;
        return date.toLocaleDateString('es-CO', { day: '2-digit', month: 'short' });
    }

    function statusKey(status) {
        var key = String(status || 'sent').toLowerCase();
        return STATUS_LABELS[key] ? key : 'pending';
    }

    function pct(part, total) {
        var p = Number(part) || 0;
        var t = Number(total) || 0;
        if (t <= 0) return 0;
        return Math.min(100, Math.round((p / t) * 100));
    }

    function campaignLabel(c) {
        var tpl = c.template_name || 'Sin plantilla';
        var name = c.name || ('Campaña #' + c.id);
        return tpl + ' · ' + name;
    }

    function renderSelect() {
        var q = (elSearch.value || '').toLowerCase().trim();
        var current = elSelect.value;

        var filtered = allCampaigns.filter(function (c) {
            if (!q) return true;
            var hay = [c.name, c.template_name, c.created_at].join(' ').toLowerCase();
            return hay.indexOf(q) !== -1;
        });

        elSelect.innerHTML = '';

        if (!filtered.length) {
            var empty = document.createElement('option');
            empty.value = '';
            empty.textContent = allCampaigns.length ? 'Sin resultados para tu búsqueda' : 'No hay campañas aún';
            elSelect.appendChild(empty);
            elCount.textContent = allCampaigns.length
                ? '0 de ' + allCampaigns.length + ' campañas'
                : 'Aún no hay campañas registradas.';
            return;
        }

        var placeholder = document.createElement('option');
        placeholder.value = '';
        placeholder.textContent = 'Selecciona una campaña...';
        elSelect.appendChild(placeholder);

        filtered.forEach(function (c) {
            var opt = document.createElement('option');
            opt.value = c.id;
            var date = c.created_at ? ' · ' + String(c.created_at).slice(0, 16) : '';
            opt.textContent = campaignLabel(c) + date;
            elSelect.appendChild(opt);
        });

        if (current && filtered.some(function (c) { return String(c.id) === String(current); })) {
            elSelect.value = current;
        }

        elCount.textContent = filtered.length + ' de ' + allCampaigns.length + ' campañas';
    }

    function loadCampaigns() {
        elCount.textContent = 'Cargando campañas...';

        fetch(TEMPLATE_CONTROLLER_URL + '?action=campaigns', { headers: { 'Accept': 'application/json' } })
            .then(function (res) { return res.json(); })
            .then(function (res) {
                allCampaigns = (res && res.success && Array.isArray(res.data)) ? res.data : [];
                renderSelect();
            })
            .catch(function () {
                allCampaigns = [];
                elSelect.innerHTML = '<option value="">Error cargando campañas</option>';
                elCount.textContent = 'No fue posible cargar las campañas.';
            });
    }

    function renderThumb(c) {
        var type = String(c.tpl_header_type || '').toUpperCase();
        var icon = '<i class="fas fa-image"></i>';

        if (type === 'VIDEO') icon = '<i class="fas fa-video"></i>';
        if (type === 'DOCUMENT') icon = '<i class="fas fa-file-lines"></i>';
        if (type === 'LOCATION') icon = '<i class="fas fa-location-dot"></i>';

        if (type === 'IMAGE' && c.tpl_header_image_url) {
            return '<div class="rp-thumb"><img src="' + escapeHtml(c.tpl_header_image_url) + '" alt=""></div>';
        }

        return '<div class="rp-thumb">' + icon + '</div>';
    }

    function kpi(label, icon, value, sub, modifier) {
        return '' +
            '<div class="rp-kpi ' + (modifier || '') + '">' +
                '<div class="rp-kpi-top"><i class="fas ' + icon + '"></i>' + label + '</div>' +
                '<b>' + fmtNumber(value) + '</b>' +
                '<small>' + sub + '</small>' +
            '</div>';
    }

    function loadCampaignDetail(campaignId, isRefresh) {
        if (!campaignId) {
            currentCampaign = null;
            currentRecipients = [];
            destroyCharts();
            elResult.innerHTML = '<div class="rp-card rp-empty">' +
                '<div class="rp-empty-ic"><i class="fas fa-hand-pointer"></i></div>' +
                '<strong>Elige una campaña</strong>' +
                '<span>Selecciona una campaña para ver el informe detallado con gráficas y estadísticas.</span>' +
            '</div>';
            return;
        }

        if (!isRefresh) {
            elResult.innerHTML = '<div class="rp-card rp-loading"><span class="rp-spinner" aria-hidden="true"></span> Cargando informe de la campaña...</div>';
        }

        var url = TEMPLATE_CONTROLLER_URL + '?action=' + (isRefresh ? 'campaign_sync' : 'campaign_get') + '&id=' + encodeURIComponent(campaignId);
        fetch(url, { credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (!res.success) {
                    throw new Error(res.error || 'No se pudo cargar la campaña');
                }
                currentCampaign = res.data.campaign || {};
                currentRecipients = res.data.recipients || [];
                if (res.data.synced_at) currentCampaign.last_synced_at = res.data.synced_at;
                renderDetail();
            })
            .catch(function (err) {
                destroyCharts();
                elResult.innerHTML = '<div class="rp-card rp-empty rp-empty--error">' +
                    '<div class="rp-empty-ic"><i class="fas fa-triangle-exclamation"></i></div>' +
                    '<strong>No se pudo cargar el informe</strong>' +
                    '<span>' + (err.message || 'Error desconocido') + '</span>' +
                '</div>';
            });
    }

    function renderDetail() {
        var c = currentCampaign;
        var recs = currentRecipients;
        var total = Number(c.total_recipients) || recs.length;
        var sent = Number(c.total_sent) || 0;
        var delivered = Number(c.total_delivered) || 0;
        var read = Number(c.total_read) || 0;
        var replied = Number(c.total_replied) || 0;
        var clicked = Number(c.total_clicked) || 0;
        var failed = Number(c.total_failed) || 0;
        var synced = c.last_synced_at ? fmtDate(c.last_synced_at) : null;

        var html = '' +
        '<div class="rp-card">' +
            '<div class="rp-summary">' +
                renderThumb(c) +
                '<div class="rp-summary-meta">' +
                    '<h2>' + escapeHtml(c.name || ('Campaña #' + c.id)) + '</h2>' +
                    '<p><i class="fas fa-copy"></i> ' + escapeHtml(c.template_name || 'Sin plantilla') + ' · ' + escapeHtml(String(c.created_at || '').slice(0, 16)) + '</p>' +
                    (synced
                        ? '<span class="rp-sync"><i class="fas fa-cloud-arrow-down"></i> Sincronizado con Meta · ' + escapeHtml(synced) + '</span>'
                        : '<span class="rp-sync"><i class="fas fa-cloud"></i> Pendiente de sincronizar con Meta</span>') +
                '</div>' +
                '<div class="rp-summary-actions">' +
                    '<button type="button" class="rp-btn" id="rpRefreshSync" title="Recalcula totales desde eventos de Meta ya recibidos (webhooks)"><i class="fas fa-arrows-rotate"></i> Recalcular desde Meta</button>' +
                    '<button type="button" class="rp-btn rp-btn--excel" id="rpExportExcel"><i class="fas fa-file-excel"></i> Excel</button>' +
                    '<button type="button" class="rp-btn rp-btn--pdf" id="rpExportPdf"><i class="fas fa-file-pdf"></i> PDF</button>' +
                '</div>' +
            '</div>' +

            '<div class="rp-kpis">' +
                kpi('Destinatarios', 'fa-users', total, 'Total de la campaña', '') +
                kpi('Enviados', 'fa-paper-plane', sent, 'Mensajes despachados', 'rp-kpi--sent') +
                kpi('Entregados', 'fa-circle-check', delivered, pct(delivered, sent) + '% de los enviados', 'rp-kpi--delivered') +
                kpi('Leídos', 'fa-check-double', read, pct(read, sent) + '% de los enviados', 'rp-kpi--read') +
                kpi('Respuestas', 'fa-comment-dots', replied, pct(replied, sent) + '% de los enviados', 'rp-kpi--replied') +
                kpi('Clics', 'fa-hand-pointer', clicked, pct(clicked, sent) + '% de los enviados', 'rp-kpi--clicked') +
                kpi('Fallidos', 'fa-circle-exclamation', failed, pct(failed, sent) + '% de los enviados', 'rp-kpi--failed') +
            '</div>' +

            '<div class="rp-charts">' +
                '<div class="rp-chart-card">' +
                    '<div class="rp-chart-head"><h3>Estados de entrega</h3><span>' + fmtNumber(recs.length) + ' destinatarios</span></div>' +
                    '<div class="rp-chart-box rp-chart-box--doughnut"><canvas id="rpStatusChart"></canvas></div>' +
                '</div>' +
                '<div class="rp-chart-card">' +
                    '<div class="rp-chart-head"><h3>Mensajes por día</h3><span>Actividad de envío</span></div>' +
                    '<div class="rp-chart-box"><canvas id="rpTimelineChart"></canvas></div>' +
                '</div>' +
            '</div>' +

            '<div class="rp-table-toolbar">' +
                '<input type="text" id="rpRecipientSearch" class="rp-input" placeholder="Buscar contacto o WhatsApp...">' +
                '<select id="rpStatusFilter" class="rp-select">' +
                    '<option value="">Todos los estados</option>' +
                    '<option value="sent">Enviados</option>' +
                    '<option value="delivered">Entregados</option>' +
                    '<option value="read">Leídos</option>' +
                    '<option value="clicked">Clics</option>' +
                    '<option value="failed">Fallidos</option>' +
                '</select>' +
                '<span class="rp-count" id="rpRecipientCount"></span>' +
            '</div>' +
            '<div class="rp-table-scroll">' +
                '<table class="rp-table">' +
                    '<thead><tr>' +
                        '<th>Contacto</th><th>WhatsApp</th><th>Estado</th><th>Enviado</th><th>Entregado</th><th>Leído</th><th>Respuesta</th><th>Clic</th>' +
                    '</tr></thead>' +
                    '<tbody id="rpRecipientsBody"></tbody>' +
                '</table>' +
            '</div>' +
        '</div>';

        elResult.innerHTML = html;

        document.getElementById('rpRecipientSearch').addEventListener('input', function () { renderRecipients(); });
        document.getElementById('rpStatusFilter').addEventListener('change', function () { renderRecipients(); });
        document.getElementById('rpExportExcel').addEventListener('click', exportExcel);
        document.getElementById('rpExportPdf').addEventListener('click', exportPdf);
        var btnRefresh = document.getElementById('rpRefreshSync');
        if (btnRefresh) {
            btnRefresh.addEventListener('click', function () {
                btnRefresh.disabled = true;
                var old = btnRefresh.innerHTML;
                btnRefresh.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Actualizando...';
                loadCampaignDetail(c.id, true);
                setTimeout(function () {
                    btnRefresh.disabled = false;
                    btnRefresh.innerHTML = old;
                }, 1500);
            });
        }

        renderRecipients();
        renderCharts();
    }

    function renderRecipients() {
        var body = document.getElementById('rpRecipientsBody');
        if (!body) return;

        var q = (document.getElementById('rpRecipientSearch').value || '').toLowerCase().trim();
        var filter = document.getElementById('rpStatusFilter').value || '';

        var rows = currentRecipients.filter(function (r) {
            if (filter && String(r.status || '').toLowerCase() !== filter) return false;
            if (!q) return true;
            var hay = [r.contact_name, r.wa_id, r.status].join(' ').toLowerCase();
            return hay.indexOf(q) !== -1;
        });

        if (!rows.length) {
            body.innerHTML = '<tr><td colspan="8"><div class="rp-empty" style="padding:34px 16px;">' +
                '<div class="rp-empty-ic"><i class="fas fa-user-slash"></i></div>' +
                '<strong>Sin destinatarios</strong>' +
                '<span>Esta campaña no tiene destinatarios que coincidan con el filtro.</span>' +
            '</div></td></tr>';
        } else {
            body.innerHTML = rows.map(function (r) {
                var key = statusKey(r.status);
                var label = STATUS_LABELS[key];
                var icon = STATUS_ICONS[key];

                function cell(value) {
                    var formatted = fmtDate(value);
                    return formatted
                        ? '<td class="rp-cell-date">' + escapeHtml(formatted) + '</td>'
                        : '<td class="rp-cell-date rp-cell-empty">—</td>';
                }

                return '<tr>' +
                    '<td class="rp-cell-main">' + escapeHtml(r.contact_name || 'Sin nombre') + '</td>' +
                    '<td class="rp-cell-mono">' + escapeHtml(r.wa_id || '—') + '</td>' +
                    '<td>' +
                        '<span class="rp-pill rp-pill--' + key + '"><i class="fas ' + icon + '"></i> ' + label + '</span>' +
                        (r.error_message ? '<span class="rp-error">' + escapeHtml(r.error_message) + '</span>' : '') +
                    '</td>' +
                    cell(r.sent_at) +
                    cell(r.delivered_at) +
                    cell(r.read_at) +
                    cell(r.replied_at) +
                    cell(r.clicked_at) +
                '</tr>';
            }).join('');
        }

        var count = document.getElementById('rpRecipientCount');
        if (count) {
            count.textContent = 'Mostrando ' + rows.length + ' de ' + currentRecipients.length + ' destinatarios';
        }
    }

    function renderCharts() {
        if (typeof Chart === 'undefined') return;

        if (statusChart) { statusChart.destroy(); statusChart = null; }
        if (timelineChart) { timelineChart.destroy(); timelineChart = null; }

        Chart.defaults.font.family = "'Poppins', system-ui, sans-serif";
        Chart.defaults.color = '#64748b';

        var counts = { sent: 0, delivered: 0, read: 0, clicked: 0, failed: 0 };
        currentRecipients.forEach(function (r) {
            var key = String(r.status || 'sent').toLowerCase();
            if (!(key in counts)) key = 'sent';
            counts[key] += 1;
        });

        var statusCanvas = document.getElementById('rpStatusChart');
        if (statusCanvas) {
            var total = Object.keys(counts).reduce(function (sum, key) { return sum + counts[key]; }, 0);

            statusChart = new Chart(statusCanvas, {
                type: 'doughnut',
                data: {
                    labels: ['Enviados', 'Entregados', 'Leídos', 'Clics', 'Fallidos'],
                    datasets: [{
                        data: [counts.sent, counts.delivered, counts.read, counts.clicked, counts.failed],
                        backgroundColor: ['#a5b4fc', '#7dd3fc', '#4ade80', '#fbbf24', '#f87171'],
                        borderColor: '#ffffff',
                        borderWidth: 3,
                        hoverOffset: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '62%',
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: { boxWidth: 9, boxHeight: 9, usePointStyle: true, pointStyle: 'circle', padding: 12, font: { size: 10.5 } }
                        },
                        tooltip: {
                            backgroundColor: '#0f172a',
                            padding: 10,
                            cornerRadius: 10,
                            callbacks: {
                                label: function (ctx) {
                                    var value = ctx.parsed || 0;
                                    var share = total ? Math.round((value / total) * 100) : 0;
                                    return ' ' + ctx.label + ': ' + fmtNumber(value) + ' (' + share + '%)';
                                }
                            }
                        }
                    }
                },
                plugins: [{
                    id: 'rpCenterText',
                    afterDraw: function (chart) {
                        if (chart.config.type !== 'doughnut' || total <= 0) return;
                        var meta = chart.getDatasetMeta(0);
                        if (!meta.data.length) return;
                        var x = meta.data[0].x;
                        var y = meta.data[0].y;
                        var ctx = chart.ctx;
                        ctx.save();
                        ctx.textAlign = 'center';
                        ctx.textBaseline = 'middle';
                        ctx.fillStyle = '#172033';
                        ctx.font = '700 20px Poppins, sans-serif';
                        ctx.fillText(fmtNumber(total), x, y - 6);
                        ctx.fillStyle = '#94a3b8';
                        ctx.font = '500 10px Poppins, sans-serif';
                        ctx.fillText('DESTINATARIOS', x, y + 14);
                        ctx.restore();
                    }
                }]
            });
        }

        var byDay = {};
        currentRecipients.forEach(function (r) {
            var day = String(r.sent_at || '').slice(0, 10);
            if (!day) return;
            if (!byDay[day]) byDay[day] = { sent: 0, delivered: 0, read: 0 };
            byDay[day].sent += 1;
            var key = String(r.status || '').toLowerCase();
            if (key === 'delivered' || key === 'read' || key === 'clicked') byDay[day].delivered += 1;
            if (key === 'read' || key === 'clicked') byDay[day].read += 1;
        });

        var days = Object.keys(byDay).sort();
        var timelineCanvas = document.getElementById('rpTimelineChart');

        if (timelineCanvas) {
            timelineChart = new Chart(timelineCanvas, {
                type: 'bar',
                data: {
                    labels: days.map(fmtDay),
                    datasets: [
                        { label: 'Enviados', data: days.map(function (d) { return byDay[d].sent; }), backgroundColor: '#a5b4fc', borderRadius: 6, maxBarThickness: 26 },
                        { label: 'Entregados', data: days.map(function (d) { return byDay[d].delivered; }), backgroundColor: '#5eead4', borderRadius: 6, maxBarThickness: 26 },
                        { label: 'Leídos', data: days.map(function (d) { return byDay[d].read; }), backgroundColor: '#4ade80', borderRadius: 6, maxBarThickness: 26 }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: { boxWidth: 9, boxHeight: 9, usePointStyle: true, pointStyle: 'circle', padding: 12, font: { size: 10.5 } }
                        },
                        tooltip: { backgroundColor: '#0f172a', padding: 10, cornerRadius: 10 }
                    },
                    scales: {
                        x: { grid: { display: false }, ticks: { font: { size: 10 }, maxRotation: 0, autoSkipPadding: 12 } },
                        y: {
                            beginAtZero: true,
                            ticks: { precision: 0, font: { size: 10 } },
                            grid: { color: 'rgba(148, 163, 184, .16)' },
                            border: { display: false }
                        }
                    }
                }
            });
        }
    }

    function loadDetail(id) {
        elResult.innerHTML = '<div class="rp-card"><div class="rp-loading"><span class="rp-spinner"></span> Cargando reporte y sincronizando con Meta...</div></div>';

        fetch(TEMPLATE_CONTROLLER_URL + '?action=campaign&id=' + encodeURIComponent(id), { headers: { 'Accept': 'application/json' } })
            .then(function (res) { return res.json(); })
            .then(function (res) {
                if (!res || !res.success) {
                    throw new Error((res && res.error) || 'No fue posible cargar la campaña.');
                }

                currentCampaign = res.data.campaign || {};
                currentRecipients = Array.isArray(res.data.recipients) ? res.data.recipients : [];
                if (res.data.synced_at) currentCampaign.last_synced_at = res.data.synced_at;

                renderDetail();
            })
            .catch(function (error) {
                elResult.innerHTML = '<div class="rp-card"><div class="rp-empty">' +
                    '<div class="rp-empty-ic"><i class="fas fa-triangle-exclamation"></i></div>' +
                    '<strong>No fue posible generar el reporte</strong>' +
                    '<span>' + escapeHtml(error.message || 'Intenta nuevamente.') + '</span>' +
                '</div></div>';
            });
    }

    function exportExcel() {
        if (!currentCampaign) return;
        var c = currentCampaign;
        var headers = ['Contacto', 'WhatsApp', 'Estado', 'Enviado', 'Entregado', 'Leído', 'Respuesta', 'Clic'];

        var html = '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">' +
            '<head><meta charset="UTF-8"></head><body>' +
            '<h3>' + escapeHtml(c.name || ('Campaña #' + c.id)) + '</h3>' +
            '<p>Plantilla: ' + escapeHtml(c.template_name || '') + ' · ' + escapeHtml(String(c.created_at || '')) + '</p>' +
            '<p>Destinatarios: ' + (c.total_recipients || 0) + ' · Enviados: ' + (c.total_sent || 0) +
            ' · Entregados: ' + (c.total_delivered || 0) + ' · Leídos: ' + (c.total_read || 0) +
            ' · Respuestas: ' + (c.total_replied || 0) +
            ' · Clics: ' + (c.total_clicked || 0) + ' · Fallidos: ' + (c.total_failed || 0) + '</p>' +
            '<table border="1"><tr>' + headers.map(function (h) {
                return '<th style="background:#16a34a;color:#fff;padding:6px;">' + h + '</th>';
            }).join('') + '</tr>';

        currentRecipients.forEach(function (r) {
            var cells = [r.contact_name || '-', r.wa_id || '-', STATUS_LABELS[statusKey(r.status)], r.sent_at || '-', r.delivered_at || '-', r.read_at || '-', r.replied_at || '-', r.clicked_at || '-'];
            html += '<tr>' + cells.map(function (v) {
                return '<td style="padding:4px;">' + escapeHtml(v) + '</td>';
            }).join('') + '</tr>';
        });

        html += '</table></body></html>';

        var blob = new Blob([html], { type: 'application/vnd.ms-excel' });
        var url = URL.createObjectURL(blob);
        var link = document.createElement('a');
        link.href = url;
        link.download = 'reporte_campana_' + c.id + '_' + new Date().toISOString().slice(0, 10) + '.xls';
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        setTimeout(function () { URL.revokeObjectURL(url); }, 1000);
    }

    function pdfDrawChart(doc, chart, x, y, maxW, maxH) {
        if (!chart || typeof chart.toBase64Image !== 'function') return false;
        try {
            var img = chart.toBase64Image();
            var ratio = (chart.width && chart.height) ? (chart.width / chart.height) : (maxW / maxH);
            var w = maxW;
            var h = w / ratio;
            if (h > maxH) { h = maxH; w = h * ratio; }
            doc.addImage(img, 'PNG', x + (maxW - w) / 2, y + (maxH - h) / 2, w, h);
            return true;
        } catch (e) {
            return false;
        }
    }

    function exportPdf() {
        if (!currentCampaign) return;

        var jsPDF = (window.jspdf || {}).jsPDF;
        if (!jsPDF) {
            alert('La librería de PDF todavía no está disponible. Intenta nuevamente.');
            return;
        }

        var c = currentCampaign;
        var total = Number(c.total_recipients) || currentRecipients.length;
        var sent = Number(c.total_sent) || 0;
        var delivered = Number(c.total_delivered) || 0;
        var read = Number(c.total_read) || 0;
        var replied = Number(c.total_replied) || 0;
        var clicked = Number(c.total_clicked) || 0;
        var failed = Number(c.total_failed) || 0;

        var NAVY = [23, 32, 51];
        var INK = [15, 23, 42];
        var MUTED = [100, 116, 139];
        var SOFT = [148, 163, 184];
        var LINE = [230, 235, 242];
        var GREEN = [34, 197, 94];
        var GREEN_DARK = [22, 163, 74];

        var doc = new jsPDF({ orientation: 'landscape', unit: 'mm', format: 'a4' });

        function sectionTitle(text, x, y) {
            doc.setFillColor(GREEN[0], GREEN[1], GREEN[2]);
            doc.rect(x, y - 2.6, 2.6, 1.2, 'F');
            doc.setFont('helvetica', 'bold');
            doc.setFontSize(9.4);
            doc.setTextColor(NAVY[0], NAVY[1], NAVY[2]);
            doc.text(text, x + 4.6, y);
        }

        function hairline(x1, y1, x2, y2) {
            doc.setDrawColor(LINE[0], LINE[1], LINE[2]);
            doc.setLineWidth(0.25);
            doc.line(x1, y1, x2, y2);
        }

        /* ---------- Cabecera (banda navy estilo landing) ---------- */
        doc.setFillColor(NAVY[0], NAVY[1], NAVY[2]);
        doc.rect(0, 0, 297, 30, 'F');
        doc.setFillColor(GREEN[0], GREEN[1], GREEN[2]);
        doc.rect(0, 30, 297, 1.4, 'F');

        var headX = 14;
        if (BRAND_LOGO) {
            try {
                doc.addImage(BRAND_LOGO, 'PNG', 14, 7, 15, 15);
                headX = 33;
            } catch (e) {}
        }

        doc.setFont('helvetica', 'bold');
        doc.setFontSize(13.5);
        doc.setTextColor(255, 255, 255);
        doc.text('INFORME DE CAMPAÑA', headX, 15, { charSpace: 0.7 });

        doc.setFont('helvetica', 'normal');
        doc.setFontSize(8.2);
        doc.setTextColor(203, 213, 225);
        doc.text('Plataforma WhatsApp · David Ortiz Agencia', headX, 22.2);

        doc.setFontSize(7.4);
        doc.setTextColor(203, 213, 225);
        doc.text('Generado: ' + fmtDate(new Date().toISOString()), 283, 13, { align: 'right' });
        doc.setTextColor(134, 239, 172);
        doc.text('Datos sincronizados desde eventos de Meta', 283, 19.6, { align: 'right' });

        /* ---------- Datos de la campaña ---------- */
        doc.setFont('helvetica', 'bold');
        doc.setFontSize(15);
        doc.setTextColor(NAVY[0], NAVY[1], NAVY[2]);
        doc.text(String(c.name || ('Campaña #' + c.id)).substring(0, 85), 14, 43.5);

        doc.setFont('helvetica', 'normal');
        doc.setFontSize(8.4);
        doc.setTextColor(MUTED[0], MUTED[1], MUTED[2]);
        doc.text('Plantilla: ' + (c.template_name || 'Sin plantilla') + '   ·   Creada: ' + String(c.created_at || '').slice(0, 16), 14, 50);

        if (c.last_synced_at) {
            doc.setFontSize(7.6);
            doc.setTextColor(GREEN_DARK[0], GREEN_DARK[1], GREEN_DARK[2]);
            doc.text('Sincronizado con Meta: ' + fmtDate(c.last_synced_at), 283, 50, { align: 'right' });
        }

        /* ---------- Indicadores ---------- */
        var kpis = [
            { label: 'DESTINATARIOS', value: total, sub: 'Total de la campaña' },
            { label: 'ENVIADOS', value: sent, sub: 'Mensajes despachados' },
            { label: 'ENTREGADOS', value: delivered, sub: pct(delivered, sent) + '% de los enviados' },
            { label: 'LEÍDOS', value: read, sub: pct(read, sent) + '% de los enviados' },
            { label: 'RESPUESTAS', value: replied, sub: pct(replied, sent) + '% de los enviados' },
            { label: 'CLICS', value: clicked, sub: pct(clicked, sent) + '% de los enviados' },
            { label: 'FALLIDOS', value: failed, sub: pct(failed, sent) + '% de los enviados' }
        ];

        var kTop = 58.5, kBottom = 82;
        hairline(14, kTop, 283, kTop);
        hairline(14, kBottom, 283, kBottom);

        var kStep = 269 / 7;
        kpis.forEach(function (item, i) {
            var x = 14 + i * kStep;
            if (i > 0) {
                doc.setDrawColor(238, 242, 247);
                doc.setLineWidth(0.2);
                doc.line(x, kTop + 4, x, kBottom - 4);
            }
            doc.setFont('helvetica', 'normal');
            doc.setFontSize(5.8);
            doc.setTextColor(SOFT[0], SOFT[1], SOFT[2]);
            doc.text(item.label, x + 4, kTop + 8.4, { charSpace: 0.4 });

            doc.setFont('helvetica', 'bold');
            doc.setFontSize(16);
            doc.setTextColor(INK[0], INK[1], INK[2]);
            doc.text(fmtNumber(item.value), x + 4, kTop + 15.4);

            doc.setFont('helvetica', 'normal');
            doc.setFontSize(5.8);
            doc.setTextColor(SOFT[0], SOFT[1], SOFT[2]);
            doc.text(item.sub, x + 4, kTop + 20);
        });

        /* ---------- Gráficas ---------- */
        sectionTitle('Estados de entrega', 14, 94);
        sectionTitle('Mensajes por día', 112, 94);

        doc.setDrawColor(LINE[0], LINE[1], LINE[2]);
        doc.setLineWidth(0.25);
        doc.rect(14, 97.5, 92, 50);
        doc.rect(112, 97.5, 171, 50);

        pdfDrawChart(doc, statusChart, 17, 100, 86, 45);

        var timelineOk = pdfDrawChart(doc, timelineChart, 115, 100, 165, 45);
        if (!timelineOk) {
            doc.setFont('helvetica', 'normal');
            doc.setFontSize(8);
            doc.setTextColor(SOFT[0], SOFT[1], SOFT[2]);
            doc.text('Sin actividad de envío registrada.', 197.5, 124, { align: 'center' });
        }

        /* ---------- Resumen ejecutivo ---------- */
        sectionTitle('Resumen ejecutivo', 14, 160.5);

        var rates = [
            { label: 'TASA DE ENTREGA', value: pct(delivered, sent) },
            { label: 'TASA DE LECTURA', value: pct(read, sent) },
            { label: 'TASA DE RESPUESTA', value: pct(replied, sent) },
            { label: 'TASA DE CLICS', value: pct(clicked, sent) }
        ];
        var rStep = 269 / 4;
        rates.forEach(function (item, i) {
            var x = 14 + i * rStep;
            if (i > 0) {
                doc.setDrawColor(238, 242, 247);
                doc.setLineWidth(0.2);
                doc.line(x, 165, x, 176);
            }
            doc.setFont('helvetica', 'bold');
            doc.setFontSize(13.5);
            doc.setTextColor(GREEN_DARK[0], GREEN_DARK[1], GREEN_DARK[2]);
            doc.text(item.value + '%', x + 4, 171);
            doc.setFont('helvetica', 'normal');
            doc.setFontSize(5.8);
            doc.setTextColor(SOFT[0], SOFT[1], SOFT[2]);
            doc.text(item.label, x + 4, 175.6, { charSpace: 0.4 });
        });

        /* ---------- Tabla de destinatarios ---------- */
        sectionTitle('Detalle de destinatarios', 14, 186);

        if (typeof doc.autoTable !== 'function') {
            alert('El complemento de tablas del PDF no está disponible. Intenta nuevamente.');
            return;
        }

        doc.autoTable({
            startY: 189.5,
            head: [['Contacto', 'WhatsApp', 'Estado', 'Enviado', 'Entregado', 'Leído', 'Respuesta', 'Clic']],
            body: currentRecipients.map(function (r) {
                return [r.contact_name || '-', r.wa_id || '-', STATUS_LABELS[statusKey(r.status)], r.sent_at || '-', r.delivered_at || '-', r.read_at || '-', r.replied_at || '-', r.clicked_at || '-'];
            }),
            styles: { font: 'helvetica', fontSize: 7, cellPadding: 2.2, textColor: [51, 65, 85], lineColor: [238, 242, 247], lineWidth: 0.1 },
            headStyles: { fillColor: [23, 32, 51], textColor: 255, fontStyle: 'bold', fontSize: 7.2 },
            alternateRowStyles: { fillColor: [250, 251, 253] },
            margin: { left: 14, right: 14, top: 20, bottom: 16 }
        });

        /* ---------- Cabecera en páginas siguientes + pie ---------- */
        var pageCount = doc.getNumberOfPages();

        for (var p = 2; p <= pageCount; p++) {
            doc.setPage(p);
            doc.setFillColor(NAVY[0], NAVY[1], NAVY[2]);
            doc.rect(0, 0, 297, 11, 'F');
            doc.setFillColor(GREEN[0], GREEN[1], GREEN[2]);
            doc.rect(0, 11, 297, 0.8, 'F');
            doc.setFont('helvetica', 'bold');
            doc.setFontSize(8.4);
            doc.setTextColor(255, 255, 255);
            doc.text('INFORME DE CAMPAÑA · ' + String(c.name || ('Campaña #' + c.id)).substring(0, 70), 14, 7.4);
            doc.setFont('helvetica', 'normal');
            doc.setFontSize(7);
            doc.setTextColor(203, 213, 225);
            doc.text('Plataforma WhatsApp', 283, 7.4, { align: 'right' });
        }

        for (var page = 1; page <= pageCount; page++) {
            doc.setPage(page);
            hairline(14, 199, 283, 199);
            doc.setFont('helvetica', 'normal');
            doc.setFontSize(7);
            doc.setTextColor(SOFT[0], SOFT[1], SOFT[2]);
            doc.text('Plataforma WhatsApp · David Ortiz Agencia', 14, 204);
            doc.text('Página ' + page + ' de ' + pageCount, 283, 204, { align: 'right' });
        }

        doc.save('reporte_campana_' + c.id + '_' + new Date().toISOString().slice(0, 10) + '.pdf');
    }

    elSearch.addEventListener('input', renderSelect);
    btnRefresh.addEventListener('click', loadCampaigns);
    btnLoad.addEventListener('click', function () {
        var id = elSelect.value;
        if (!id) {
            elResult.innerHTML = '<div class="rp-card"><div class="rp-empty">' +
                '<div class="rp-empty-ic"><i class="fas fa-hand-pointer"></i></div>' +
                '<strong>Elige una campaña</strong>' +
                '<span>Selecciona una campaña del listado para generar su reporte.</span>' +
            '</div></div>';
            return;
        }
        loadDetail(id);
    });

    elSelect.addEventListener('change', function () {
        if (elSelect.value) loadDetail(elSelect.value);
    });

    loadCampaigns();
})();
</script>
