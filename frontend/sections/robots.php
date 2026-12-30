<?php
/**
 * Sección: Robots · Plataforma WhatsApp
 * Constructor visual de flujos, historial y entrenamiento.
 */

if (!defined('ROOT_PATH')) {
    define('ROOT_PATH', realpath(__DIR__ . '/../..'));
}

require_once ROOT_PATH . '/backend/config/db.php';
require_once ROOT_PATH . '/backend/src/Auth.php';

$SECTION_TITLE = 'Robots';
$SECTION_SUBTITLE = 'Diseña el árbol de conversación de tu asistente.';

ob_start();
?>
<script src="https://cdn.tailwindcss.com"></script>
<script>
    tailwind.config = {
        theme: {
            extend: {
                colors: {
                    brand: {
                        50: '#ecfdf3',
                        100: '#d1fae5',
                        500: '#22c55e',
                        600: '#16a34a',
                        700: '#15803d'
                    }
                }
            }
        }
    };
</script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer">
<style>
    /* ============================================================
       Robots · constructor visual
       ============================================================ */
    .rb-root { background: #f6f8fc; }

    .rb-wrap {
        padding: 0;
        display: grid;
        gap: 14px;
        max-width: none;
        margin: 0;
    }

    .rb-card {
        background: #fff;
        border: none;
        border-top: 1px solid #e6ebf2;
        border-radius: 0;
        box-shadow: none;
        overflow: hidden;
    }

    /* ---------- Barra superior ---------- */
    .rb-top {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 18px;
        padding: 18px 22px;
        background:
            radial-gradient(420px 160px at 0% 0%, rgba(34, 197, 94, .10), transparent 70%),
            #fff;
    }

    .rb-top-main {
        display: flex;
        align-items: center;
        gap: 14px;
        min-width: 0;
    }

    .rb-top-ic {
        width: 46px;
        height: 46px;
        flex: 0 0 46px;
        border-radius: 14px;
        display: grid;
        place-items: center;
        background: linear-gradient(135deg, #ecfdf3, #d1fae5);
        color: #15803d;
        border: 1px solid #bbf7d0;
        font-size: 1.1rem;
    }

    .rb-top-main h2 {
        margin: 0;
        font-size: 1rem;
        font-weight: 700;
        color: #172033;
    }

    .rb-top-main p {
        margin: 2px 0 0;
        font-size: .76rem;
        color: #64748b;
    }

    .rb-top-actions {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 14px;
    }

    .rb-stat {
        text-align: center;
        padding: 0 14px;
        border-right: 1px solid #eef2f7;
    }

    .rb-stat:last-of-type { border-right: 0; }

    .rb-stat b {
        display: block;
        font-size: 1.16rem;
        font-weight: 700;
        color: #15803d;
        line-height: 1.1;
    }

    .rb-stat span {
        font-size: .64rem;
        font-weight: 600;
        letter-spacing: .08em;
        text-transform: uppercase;
        color: #94a3b8;
    }

    .rb-switch {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        padding: 8px 14px;
        border-radius: 999px;
        border: 1px solid #e6ebf2;
        background: #f8fafc;
        font-size: .74rem;
        font-weight: 600;
        color: #475569;
    }

    /* ---------- Tabs ---------- */
    .rb-tabs {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        padding: 10px 14px;
    }

    .rb-tab {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 9px 15px;
        border-radius: 11px;
        border: 1px solid transparent;
        font-size: .78rem;
        font-weight: 600;
        cursor: pointer;
        transition: background .2s ease, color .2s ease, border-color .2s ease;
    }

    .rb-tab.tab-active {
        background: #ecfdf3;
        color: #15803d;
        border-color: #bbf7d0;
    }

    .rb-tab.tab-inactive {
        background: transparent;
        color: #64748b;
        border-color: transparent;
    }

    .rb-tab.tab-inactive:hover {
        background: #f1f5f9;
        color: #172033;
    }

    .rb-tab-badge {
        min-width: 18px;
        height: 18px;
        padding: 0 5px;
        border-radius: 999px;
        background: #dc2626;
        color: #fff;
        font-size: .62rem;
        font-weight: 700;
        line-height: 1;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    /* ---------- Modal de pendientes ---------- */
    .rb-modal {
        position: fixed;
        inset: 0;
        z-index: 9999;
        display: none;
        align-items: center;
        justify-content: center;
        padding: 20px;
        background: rgba(15, 23, 42, .55);
        backdrop-filter: blur(2px);
    }

    .rb-modal.is-open { display: flex; }

    .rb-modal-box {
        width: 100%;
        max-width: 560px;
        max-height: 90vh;
        overflow: auto;
        background: #fff;
        border-radius: 18px;
        box-shadow: 0 24px 60px rgba(15, 23, 42, .30);
    }

    .rb-modal-head {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
        padding: 18px 20px 10px;
        border-bottom: 1px solid #eef2f7;
    }

    .rb-modal-head h3 { margin: 0; font-size: .95rem; font-weight: 700; color: #172033; }
    .rb-modal-head p { margin: 4px 0 0; font-size: .74rem; color: #64748b; }
    .rb-modal-body { padding: 0; }
    .rb-modal-actions { display: flex; justify-content: flex-end; gap: 10px; margin-top: 16px; }

    /* ---------- Grid constructor ---------- */
    .rb-builder {
        display: grid;
        grid-template-columns: 330px minmax(0, 1fr);
        gap: 16px;
        align-items: start;
    }

    .rb-flows-panel {
        background: #fff;
        border: 1px solid #e6ebf2;
        border-radius: 18px;
        box-shadow: 0 2px 10px rgba(15, 23, 42, .05);
        overflow: hidden;
        position: sticky;
        top: 0;
    }

    .rb-panel-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 16px 16px 12px;
    }

    .rb-panel-head h3 {
        margin: 0;
        font-size: .9rem;
        font-weight: 700;
        color: #172033;
    }

    .rb-panel-head p {
        margin: 2px 0 0;
        font-size: .7rem;
        color: #94a3b8;
    }

    .rb-search {
        position: relative;
        padding: 0 16px 14px;
    }

    .rb-search i {
        position: absolute;
        left: 28px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        font-size: .74rem;
    }

    .rb-search input {
        width: 100%;
        height: 38px;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        background: #f8fafc;
        padding: 0 12px 0 34px;
        font-size: .76rem;
        outline: none;
        transition: border-color .2s ease, box-shadow .2s ease, background .2s ease;
    }

    .rb-search input:focus {
        background: #fff;
        border-color: #86efac;
        box-shadow: 0 0 0 3px rgba(34, 197, 94, .12);
    }

    .rb-flows-list {
        padding: 0 12px 14px;
        display: grid;
        gap: 8px;
        max-height: 560px;
        overflow-y: auto;
    }

    .rb-flow-card {
        border: 1px solid #e8eef6;
        border-radius: 13px;
        padding: 12px 13px;
        background: #fff;
        cursor: pointer;
        transition: border-color .2s ease, background .2s ease, box-shadow .2s ease;
    }

    .rb-flow-card:hover {
        border-color: #bbf7d0;
        background: #fbfefc;
    }

    .rb-flow-card.is-active {
        border-color: #22c55e;
        background: #f0fdf4;
        box-shadow: 0 8px 18px rgba(34, 197, 94, .10);
    }

    .rb-flow-card h4 {
        margin: 0;
        font-size: .8rem;
        font-weight: 700;
        color: #172033;
        display: flex;
        align-items: center;
        gap: 7px;
        min-width: 0;
    }

    .rb-flow-card h4 span {
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .rb-flow-desc {
        margin: 4px 0 8px;
        font-size: .7rem;
        color: #94a3b8;
        line-height: 1.5;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }

    .rb-flow-meta {
        display: flex;
        flex-wrap: wrap;
        gap: 5px;
        font-size: .63rem;
        color: #64748b;
    }

    .rb-flow-meta span {
        background: #f1f5f9;
        border-radius: 999px;
        padding: 2px 8px;
        white-space: nowrap;
    }

    .rb-flow-foot {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        margin-top: 9px;
        padding-top: 8px;
        border-top: 1px dashed #eef2f7;
    }

    .rb-mini-btn {
        width: 28px;
        height: 28px;
        border-radius: 8px;
        border: 1px solid #eef2f7;
        background: #fff;
        color: #64748b;
        font-size: .7rem;
        cursor: pointer;
        transition: background .2s ease, color .2s ease, border-color .2s ease;
    }

    .rb-mini-btn:hover { background: #f8fafc; color: #172033; }
    .rb-mini-btn.is-danger:hover { background: #fef2f2; color: #b91c1c; border-color: #fecaca; }

    /* ---------- Editor ---------- */
    .rb-editor {
        background: #fff;
        border: 1px solid #e6ebf2;
        border-radius: 18px;
        box-shadow: 0 2px 10px rgba(15, 23, 42, .05);
        overflow: hidden;
        min-height: 560px;
    }

    .rb-editor-head {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 16px 20px;
        border-bottom: 1px solid #eef2f7;
        background: linear-gradient(180deg, #ffffff 0%, #fbfdfc 100%);
    }

    .rb-editor-head h3 {
        margin: 0;
        font-size: .95rem;
        font-weight: 700;
        color: #172033;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .rb-editor-head p {
        margin: 3px 0 0;
        font-size: .72rem;
        color: #94a3b8;
    }

    .rb-chip {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 3px 9px;
        border-radius: 999px;
        font-size: .64rem;
        font-weight: 700;
        background: #ecfdf3;
        color: #15803d;
        border: 1px solid #bbf7d0;
    }

    .rb-chip--muted {
        background: #f1f5f9;
        color: #64748b;
        border-color: #e2e8f0;
    }

    .rb-editor-body {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 300px;
        min-height: 500px;
    }

    .rb-canvas {
        padding: 22px 20px 30px;
        background:
            radial-gradient(circle at 1px 1px, #e2e8f0 1px, transparent 0) 0 0 / 18px 18px,
            #fbfcfe;
        overflow-y: auto;
        max-height: 660px;
    }

    .rb-canvas-inner {
        max-width: 520px;
        margin: 0 auto;
        display: flex;
        flex-direction: column;
        align-items: stretch;
    }

    .rb-node {
        position: relative;
        background: #fff;
        border: 1px solid #e6ebf2;
        border-radius: 14px;
        box-shadow: 0 6px 16px rgba(15, 23, 42, .05);
        overflow: hidden;
    }

    .rb-node--start {
        border-color: #bbf7d0;
        background: linear-gradient(135deg, #f0fdf4, #ffffff);
    }

    .rb-node--end {
        border-style: dashed;
        background: #fff;
        text-align: center;
        padding: 12px;
        font-size: .72rem;
        color: #94a3b8;
    }

    .rb-node-head {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 12px 14px;
        border-bottom: 1px solid #f5f8fb;
    }

    .rb-node-ic {
        width: 34px;
        height: 34px;
        flex: 0 0 34px;
        border-radius: 10px;
        display: grid;
        place-items: center;
        font-size: .82rem;
    }

    .rb-node-type {
        font-size: .58rem;
        font-weight: 800;
        letter-spacing: .1em;
        text-transform: uppercase;
        color: #94a3b8;
    }

    .rb-node-title {
        font-size: .78rem;
        font-weight: 600;
        color: #172033;
    }

    .rb-node-body {
        padding: 12px 14px 14px;
        font-size: .78rem;
        color: #475569;
        line-height: 1.55;
        white-space: pre-wrap;
        word-break: break-word;
    }

    .rb-node-del {
        margin-left: auto;
        width: 28px;
        height: 28px;
        border-radius: 8px;
        border: 1px solid #f1f5f9;
        background: #fff;
        color: #cbd5e1;
        cursor: pointer;
        font-size: .68rem;
        transition: background .2s ease, color .2s ease, border-color .2s ease;
    }

    .rb-node-del:hover { background: #fef2f2; color: #dc2626; border-color: #fecaca; }

    .rb-connector {
        width: 2px;
        height: 22px;
        margin: 0 auto;
        background: linear-gradient(180deg, #cbd5e1, #e2e8f0);
        position: relative;
    }

    .rb-connector::after {
        content: "";
        position: absolute;
        bottom: -3px;
        left: 50%;
        transform: translateX(-50%);
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: #22c55e;
        box-shadow: 0 0 0 3px rgba(34, 197, 94, .15);
    }

    .rb-options {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        padding: 0 14px 14px;
    }

    .rb-option {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 4px 10px;
        border-radius: 8px;
        background: #eef2ff;
        border: 1px solid #e0e7ff;
        color: #4338ca;
        font-size: .68rem;
        font-weight: 600;
    }

    .rb-media {
        display: flex;
        align-items: center;
        gap: 10px;
        margin: 0 14px 14px;
        padding: 10px;
        border: 1px solid #eef2f7;
        border-radius: 10px;
        background: #f8fafc;
        font-size: .7rem;
        color: #64748b;
        min-width: 0;
    }

    .rb-media i { color: #94a3b8; }
    .rb-media span { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }

    /* Nodo "agregar" */
    .rb-node--add {
        border-style: dashed;
        border-color: #bbf7d0;
        background: #fbfefc;
        padding: 14px;
    }

    .rb-add-title {
        display: flex;
        align-items: center;
        gap: 7px;
        font-size: .7rem;
        font-weight: 700;
        letter-spacing: .06em;
        text-transform: uppercase;
        color: #15803d;
        margin-bottom: 10px;
    }

    .rb-add-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 8px;
    }

    .rb-add-btn {
        display: flex;
        align-items: center;
        gap: 9px;
        padding: 9px 10px;
        border-radius: 10px;
        border: 1px solid #e6ebf2;
        background: #fff;
        color: #334155;
        font-size: .72rem;
        font-weight: 600;
        cursor: pointer;
        text-align: left;
        transition: border-color .2s ease, transform .18s ease, box-shadow .2s ease;
    }

    .rb-add-btn:hover {
        border-color: #86efac;
        transform: translateY(-1px);
        box-shadow: 0 8px 18px rgba(22, 163, 74, .10);
    }

    .rb-add-btn i {
        width: 26px;
        height: 26px;
        flex: 0 0 26px;
        border-radius: 8px;
        display: grid;
        place-items: center;
        font-size: .7rem;
    }

    .rb-add-btn--text i { background: #f1f5f9; color: #475569; }
    .rb-add-btn--image i { background: #e0f2fe; color: #0284c7; }
    .rb-add-btn--video i { background: #ede9fe; color: #7c3aed; }
    .rb-add-btn--doc i { background: #fef3c7; color: #b45309; }
    .rb-add-btn--menu i { background: #eef2ff; color: #4338ca; }

    /* ---------- Vista previa tipo WhatsApp ---------- */
    .rb-preview {
        border-left: 1px solid #eef2f7;
        background: #f7f9fb;
        display: flex;
        flex-direction: column;
        min-height: 0;
    }

    .rb-preview-head {
        padding: 14px 16px;
        border-bottom: 1px solid #eef2f7;
        background: #fff;
        display: flex;
        align-items: center;
        gap: 9px;
        font-size: .76rem;
        font-weight: 700;
        color: #172033;
    }

    .rb-preview-head i { color: #22c55e; }

    .rb-preview-body {
        flex: 1 1 auto;
        padding: 16px 14px;
        overflow-y: auto;
        max-height: 560px;
        background:
            linear-gradient(180deg, rgba(236, 253, 243, .55), rgba(246, 248, 252, .8)),
            #f7f9fb;
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    .rb-bubble {
        background: #fff;
        border: 1px solid #e9edef;
        border-radius: 12px 12px 12px 4px;
        padding: 9px 11px;
        font-size: .74rem;
        color: #1f2937;
        line-height: 1.5;
        max-width: 92%;
        box-shadow: 0 1px 2px rgba(11, 20, 26, .06);
        white-space: pre-wrap;
        word-break: break-word;
    }

    .rb-bubble small {
        display: block;
        margin-top: 4px;
        font-size: .6rem;
        color: #94a3b8;
    }

    .rb-bubble-media {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-bottom: 6px;
        padding: 8px;
        border-radius: 8px;
        background: #f1f5f9;
        font-size: .68rem;
        color: #64748b;
    }

    .rb-reply-chip {
        align-self: flex-end;
        background: #ecfdf3;
        border: 1px solid #bbf7d0;
        color: #15803d;
        border-radius: 999px;
        padding: 4px 10px;
        font-size: .66rem;
        font-weight: 600;
    }

    .rb-preview-foot {
        padding: 10px 14px;
        border-top: 1px solid #eef2f7;
        background: #fff;
        font-size: .64rem;
        color: #94a3b8;
        text-align: center;
    }

    /* ---------- Tablas ---------- */
    .rb-table-scroll { width: 100%; overflow-x: auto; }

    .rb-table {
        width: 100%;
        border-collapse: collapse;
        font-size: .78rem;
        min-width: 720px;
    }

    .rb-table thead th {
        background: #f8fafc;
        text-align: left;
        padding: 11px 16px;
        font-size: .63rem;
        font-weight: 700;
        letter-spacing: .08em;
        text-transform: uppercase;
        color: #64748b;
        border-bottom: 1px solid #eef2f7;
        white-space: nowrap;
    }

    .rb-table tbody td {
        padding: 11px 16px;
        border-bottom: 1px solid #f5f8fb;
        color: #334155;
        vertical-align: top;
    }

    .rb-table tbody tr:hover td { background: #fbfdfc; }
    .rb-table tbody tr:last-child td { border-bottom: 0; }

    .rb-muted { color: #94a3b8; font-size: .72rem; }
    .rb-strong { font-weight: 600; color: #172033; }

    .rb-form {
        display: grid;
        gap: 12px;
        padding: 18px 20px 20px;
    }

    .rb-field { display: grid; gap: 6px; }

    .rb-field label {
        font-size: .7rem;
        font-weight: 600;
        color: #475569;
    }

    .rb-field input,
    .rb-field textarea,
    .rb-field select {
        width: 100%;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 9px 12px;
        font-size: .78rem;
        color: #1e293b;
        background: #fff;
        outline: none;
        transition: border-color .2s ease, box-shadow .2s ease;
    }

    .rb-field input:focus,
    .rb-field textarea:focus,
    .rb-field select:focus {
        border-color: #86efac;
        box-shadow: 0 0 0 3px rgba(34, 197, 94, .12);
    }

    .rb-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        height: 40px;
        padding: 0 16px;
        border-radius: 10px;
        border: 1px solid transparent;
        font-size: .78rem;
        font-weight: 600;
        cursor: pointer;
        transition: background .2s ease, color .2s ease, transform .18s ease, box-shadow .2s ease;
    }

    .rb-btn--primary {
        background: #198754;
        border-color: #198754;
        color: #fff;
        font-weight: 400;
        box-shadow: 0 8px 18px rgba(25, 135, 84, .22);
    }

    .rb-btn--primary:hover { background: #157347; border-color: #146c43; transform: translateY(-1px); box-shadow: 0 12px 24px rgba(25, 135, 84, .3); }

    .rb-btn--ghost {
        background: #fff;
        border-color: #e2e8f0;
        color: #475569;
    }

    .rb-btn--ghost:hover { background: #f8fafc; color: #172033; }

    .rb-btn--excel {
        background: #ecfdf3;
        border-color: #bbf7d0;
        color: #15803d;
    }

    .rb-btn--excel:hover { background: #dcfce7; border-color: #86efac; color: #166534; }
    .rb-btn--excel:disabled { opacity: .6; cursor: not-allowed; }

    .rb-btn--sm { height: 34px; padding: 0 12px; font-size: .72rem; }

    .rb-training-grid {
        display: grid;
        grid-template-columns: 380px minmax(0, 1fr);
        gap: 16px;
        align-items: start;
    }

    .rb-empty {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 8px;
        padding: 44px 22px;
        text-align: center;
        color: #94a3b8;
    }

    .rb-empty-ic {
        width: 54px;
        height: 54px;
        border-radius: 16px;
        display: grid;
        place-items: center;
        background: #ecfdf3;
        color: #16a34a;
        font-size: 1.15rem;
    }

    @media (max-width: 1200px) {
        .rb-builder { grid-template-columns: 1fr; }
        .rb-flows-panel { position: static; }
        .rb-editor-body { grid-template-columns: minmax(0, 1fr); }
        .rb-preview { border-left: 0; border-top: 1px solid #eef2f7; }
        .rb-training-grid { grid-template-columns: 1fr; }
    }

    @media (max-width: 767px) {
        .rb-wrap { padding: 14px; }
        .rb-top { padding: 14px; }
        .rb-top-actions { width: 100%; justify-content: space-between; }
        .rb-add-grid { grid-template-columns: 1fr; }
        .rb-canvas { padding: 16px 12px 24px; }
        .rb-tabs { padding: 10px; }
        .rb-tab { flex: 1 1 auto; justify-content: center; }
    }
</style>
<?php
$SECTION_HEAD = ob_get_clean();
?>

<div class="section-root rb-root">
    <div class="pw-section-head">
        <h2 class="pw-section-head__title"><svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path d="M17.5 14.4c-.3-.2-1.8-.9-2.1-1-.3-.1-.5-.2-.7.2-.2.3-.8 1-.9 1.2-.2.2-.3.2-.6.1-1.5-.7-2.5-1.3-3.5-2.9-.3-.5.3-.5.8-1.5.1-.2 0-.4 0-.5 0-.2-.7-1.7-.9-2.3-.2-.6-.5-.5-.7-.5h-.6c-.2 0-.5.1-.8.4-.3.3-1 1-1 2.5s1.1 2.9 1.2 3.1c.2.2 2.1 3.2 5.1 4.5.7.3 1.3.5 1.7.6.7.2 1.4.2 1.9.1.6-.1 1.8-.7 2-1.4.2-.7.2-1.3.2-1.4-.1-.1-.3-.2-.6-.3zM12 2C6.5 2 2 6.5 2 12c0 1.8.5 3.4 1.3 4.9L2 22l5.3-1.3c1.4.8 3 1.2 4.7 1.2 5.5 0 10-4.5 10-10S17.5 2 12 2zm0 18c-1.5 0-2.9-.4-4.1-1.2l-.3-.2-3.1.8.8-3-.2-.3C4.4 14.9 4 13.5 4 12c0-4.4 3.6-8 8-8s8 3.6 8 8-3.6 8-8 8z"/></svg><span>Gestor de Robots</span></h2>
        <div class="pw-section-head__actions">
            <div class="rb-stat" style="text-align:center;padding:0 12px;border-right:1px solid #eef2f7;">
                <b id="hero-total-flows" style="display:block;font-size:1.05rem;font-weight:700;color:#16a34a;line-height:1.1;">0</b>
                <span style="font-size:.62rem;font-weight:600;letter-spacing:.08em;text-transform:uppercase;color:#94a3b8;">Flujos</span>
            </div>
            <div class="rb-stat" style="text-align:center;padding:0 12px;border-right:1px solid #eef2f7;">
                <b id="hero-active-flows" style="display:block;font-size:1.05rem;font-weight:700;color:#16a34a;line-height:1.1;">0</b>
                <span style="font-size:.62rem;font-weight:600;letter-spacing:.08em;text-transform:uppercase;color:#94a3b8;">Activos</span>
            </div>
            <div class="rb-switch" style="display:flex;align-items:center;gap:8px;">
                <span style="font-size:.78rem;font-weight:600;color:#475569;">Robot</span>
                <button id="robot-toggle" type="button"
                    class="relative inline-flex h-6 w-11 items-center rounded-full bg-slate-300 transition"
                    onclick="toggleRobot()" aria-label="Activar o desactivar robot">
                    <span id="robot-toggle-button"
                        class="inline-block h-4 w-4 transform rounded-full bg-white shadow transition translate-x-1"></span>
                </button>
                <span id="robot-status" class="text-red-600" style="font-size:.78rem;font-weight:600;">Desactivado</span>
            </div>
            <button type="button" onclick="showSettings()" class="rb-btn rb-btn--ghost rb-btn--sm" title="Configuración">
                <i class="fas fa-gear"></i>
            </button>
        </div>
    </div>
    <div class="rb-wrap">

        <!-- Tabs -->
        <section class="rb-card">
            <nav class="rb-tabs" aria-label="Secciones del robot">
                <button id="tab-flows" onclick="switchTab('flows')" class="tab-button rb-tab tab-active">
                    <i class="fas fa-diagram-project"></i> Constructor
                </button>
                <button id="tab-history" onclick="switchTab('history')" class="tab-button rb-tab tab-inactive">
                    <i class="fas fa-clock-rotate-left"></i> Historial
                </button>
                <button id="tab-training" onclick="switchTab('training')" class="tab-button rb-tab tab-inactive">
                    <i class="fas fa-brain"></i> Entrenamiento
                </button>
                <button id="tab-pending" onclick="switchTab('pending')" class="tab-button rb-tab tab-inactive">
                    <i class="fas fa-circle-question"></i> Pendientes
                    <span id="pending-count" class="rb-tab-badge hidden">0</span>
                </button>
            </nav>
        </section>

        <!-- ================= CONSTRUCTOR ================= -->
        <div id="content-flows" class="tab-content">
            <div class="rb-builder">
                <aside class="rb-flows-panel">
                    <div class="rb-panel-head">
                        <div>
                            <h3>Flujos</h3>
                            <p>Selecciona uno para editarlo</p>
                        </div>
                        <button type="button" onclick="createNewFlow()" class="pw-btn-create">
                            <i class="fas fa-plus"></i> Nuevo
                        </button>
                    </div>

                    <div class="rb-search">
                        <i class="fas fa-search"></i>
                        <input type="text" id="flow-search" placeholder="Buscar flujo, trigger...">
                    </div>

                    <div id="flows-list" class="rb-flows-list"></div>
                </aside>

                <section id="flow-editor" class="rb-editor">
                    <div class="rb-empty" style="min-height:560px;">
                        <div class="rb-empty-ic"><i class="fas fa-diagram-project"></i></div>
                        <strong style="color:#172033;font-size:.9rem;">Selecciona un flujo</strong>
                        <span style="font-size:.78rem;max-width:320px;">Elige un flujo del panel izquierdo o crea uno nuevo para diseñar su conversación.</span>
                    </div>
                </section>
            </div>
        </div>

        <!-- ================= HISTORIAL ================= -->
        <div id="content-history" class="tab-content hidden">
            <section class="rb-card">
                <div class="rb-panel-head" style="padding:18px 20px 12px;">
                    <div>
                        <h3>Historial del robot</h3>
                        <p>Preguntas recibidas y respuestas enviadas automáticamente.</p>
                    </div>
                    <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                        <button type="button" id="history-export-btn" onclick="exportRobotHistory()" class="rb-btn rb-btn--excel rb-btn--sm">
                            <i class="fas fa-file-excel"></i> Exportar a Excel
                        </button>
                        <button type="button" onclick="loadRobotHistory()" class="rb-btn rb-btn--ghost rb-btn--sm">
                            <i class="fas fa-rotate"></i> Actualizar
                        </button>
                    </div>
                </div>

                <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;padding:0 20px 12px;">
                    <div class="rb-search" style="flex:1;min-width:220px;max-width:380px;">
                        <i class="fas fa-search"></i>
                        <input type="text" id="history-search" placeholder="Buscar teléfono, pregunta o respuesta...">
                    </div>
                    <span id="history-total" class="rb-muted" style="font-size:.75rem;font-weight:600;color:#64748b;">0 registros</span>
                </div>

                <div class="rb-table-scroll">
                    <table class="rb-table">
                        <thead>
                            <tr>
                                <th style="width:150px;">Fecha</th>
                                <th style="width:150px;">Teléfono</th>
                                <th>Pregunta</th>
                                <th>Respuesta</th>
                            </tr>
                        </thead>
                        <tbody id="robot-history-body">
                            <tr><td colspan="4"><div class="rb-empty"><i class="fas fa-inbox"></i><span>Sin datos aún.</span></div></td></tr>
                        </tbody>
                    </table>
                </div>

                <div id="history-pagination" style="display:none;align-items:center;justify-content:flex-end;gap:10px;padding:0 20px 16px;">
                    <button type="button" id="history-page-prev" class="rb-btn rb-btn--ghost rb-btn--sm" onclick="historyPagePrev()">
                        <i class="fas fa-chevron-left"></i> Anterior
                    </button>
                    <span id="history-page-info" class="rb-muted" style="font-size:.75rem;font-weight:600;color:#64748b;">Página 1</span>
                    <button type="button" id="history-page-next" class="rb-btn rb-btn--ghost rb-btn--sm" onclick="historyPageNext()">
                        Siguiente <i class="fas fa-chevron-right"></i>
                    </button>
                </div>
            </section>
        </div>

        <!-- ================= ENTRENAMIENTO ================= -->
        <div id="content-training" class="tab-content hidden">
            <div class="rb-training-grid">
                <section class="rb-card">
                    <div class="rb-panel-head" style="padding:18px 20px 10px;">
                        <div>
                            <h3>Entrenar respuesta</h3>
                            <p>Asocia preguntas y palabras clave a una respuesta.</p>
                        </div>
                    </div>

                    <form id="training-form" class="rb-form">
                        <input type="hidden" id="training-id">

                        <div class="rb-field">
                            <label for="training-question">Pregunta o intención</label>
                            <input id="training-question" type="text" placeholder="Ej: ¿Cuánto cuesta el envío?" required>
                        </div>

                        <div class="rb-field">
                            <label for="training-answer">Respuesta</label>
                            <textarea id="training-answer" rows="4" placeholder="Texto que enviará el robot" required></textarea>
                        </div>

                        <div class="rb-field">
                            <label for="training-keywords">Palabras clave (separadas por coma)</label>
                            <input id="training-keywords" type="text" placeholder="precio, costo, tarifa">
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div class="rb-field">
                                <label for="training-media-file">Archivo multimedia (opcional)</label>
                                <input id="training-media-file" type="file" accept="image/*,video/*,audio/*,.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt">
                            </div>
                            <div class="rb-field">
                                <label for="training-media-type">Tipo de media</label>
                                <select id="training-media-type">
                                    <option value="">Sin media / solo texto</option>
                                    <option value="image">Imagen</option>
                                    <option value="video">Video</option>
                                    <option value="audio">Audio</option>
                                    <option value="document">Documento</option>
                                </select>
                            </div>
                        </div>
                        <div class="rb-field">
                            <button type="button" id="training-download-template" class="rb-btn rb-btn--ghost rb-btn--sm" style="width:100%;">
                                <i class="fas fa-file-arrow-down"></i> Descargar plantilla CSV (ejemplo)
                            </button>
                        </div>
                        <div class="rb-field">
                            <label for="training-import-file">Importar respuestas desde CSV (opcional)</label>
                            <input id="training-import-file" type="file" accept=".csv,text/csv">
                            <small style="color:#64748b;font-size:.68rem;">Columnas: pregunta, respuesta, keywords (separadas por coma). El archivo multimedia debe subirse por fila en la UI; para import masivo, usa URLs en una columna "media_url" si lo necesitas.</small>
                        </div>

                        <button type="submit" class="rb-btn rb-btn--primary" style="width:100%;">
                            <i class="fas fa-floppy-disk"></i> Guardar entrenamiento
                        </button>
                    </form>
                </section>

                <section class="rb-card">
                    <div class="rb-panel-head" style="padding:18px 20px 12px;">
                        <div>
                            <h3>Respuestas entrenadas</h3>
                            <p>Revisa y depura el conocimiento del asistente.</p>
                        </div>
                        <button type="button" onclick="loadTraining({ reset: true })" class="rb-btn rb-btn--ghost rb-btn--sm">
                            <i class="fas fa-rotate"></i> Actualizar
                        </button>
                    </div>

                    <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;padding:0 20px 12px;">
                        <div class="rb-search" style="flex:1;min-width:220px;max-width:380px;">
                            <i class="fas fa-search"></i>
                            <input type="text" id="training-search" placeholder="Buscar pregunta, respuesta o keywords...">
                        </div>
                        <span id="training-total" class="rb-muted" style="font-size:.75rem;font-weight:600;color:#64748b;">0 respuestas</span>
                    </div>

                    <div class="rb-table-scroll">
                        <table class="rb-table">
                            <thead>
                                <tr>
                                    <th>Pregunta</th>
                                    <th>Respuesta</th>
                                    <th>Palabras clave</th>
                                    <th>Media</th>
                                    <th style="width:70px;">Acción</th>
                                </tr>
                            </thead>
                            <tbody id="training-body">
                                <tr><td colspan="5"><div class="rb-empty"><i class="fas fa-brain"></i><span>Sin entrenamientos aún.</span></div></td></tr>
                            </tbody>
                        </table>
                    </div>

                    <div id="training-pagination" style="display:none;align-items:center;justify-content:flex-end;gap:10px;padding:0 20px 16px;">
                        <button type="button" id="training-page-prev" class="rb-btn rb-btn--ghost rb-btn--sm" onclick="trainingPagePrev()">
                            <i class="fas fa-chevron-left"></i> Anterior
                        </button>
                        <span id="training-page-info" class="rb-muted" style="font-size:.75rem;font-weight:600;color:#64748b;">Página 1</span>
                        <button type="button" id="training-page-next" class="rb-btn rb-btn--ghost rb-btn--sm" onclick="trainingPageNext()">
                            Siguiente <i class="fas fa-chevron-right"></i>
                        </button>
                    </div>
                </section>
            </div>
        </div>

        <!-- ================= PENDIENTES ================= -->
        <div id="content-pending" class="tab-content hidden">
            <section class="rb-card">
                <div class="rb-panel-head" style="padding:18px 20px 12px;">
                    <div>
                        <h3>Preguntas por resolver</h3>
                        <p>El robot no encontró información, avisó al cliente y guardó la pregunta para entrenarla.</p>
                    </div>
                    <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                        <button type="button" id="pending-export-btn" onclick="exportRobotPending()" class="rb-btn rb-btn--excel rb-btn--sm">
                            <i class="fas fa-file-excel"></i> Exportar a Excel
                        </button>
                        <button type="button" onclick="loadPendingQuestions()" class="rb-btn rb-btn--ghost rb-btn--sm">
                            <i class="fas fa-rotate"></i> Actualizar
                        </button>
                    </div>
                </div>

                <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;padding:0 20px 12px;">
                    <div class="rb-search" style="flex:1;min-width:220px;max-width:380px;">
                        <i class="fas fa-search"></i>
                        <input type="text" id="pending-search" placeholder="Buscar contacto o pregunta...">
                    </div>
                    <span id="pending-total" class="rb-muted" style="font-size:.75rem;font-weight:600;color:#64748b;">0 preguntas</span>
                </div>

                <div class="rb-table-scroll">
                    <table class="rb-table">
                        <thead>
                            <tr>
                                <th style="width:150px;">Fecha</th>
                                <th style="width:190px;">Contacto</th>
                                <th>Pregunta</th>
                                <th style="width:80px;">Veces</th>
                                <th style="width:140px;">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="pending-body">
                            <tr><td colspan="5"><div class="rb-empty"><i class="fas fa-circle-question"></i><span>Sin preguntas pendientes.</span></div></td></tr>
                        </tbody>
                    </table>
                </div>

                <div id="pending-pagination" style="display:none;align-items:center;justify-content:flex-end;gap:10px;padding:0 20px 16px;">
                    <button type="button" id="pending-page-prev" class="rb-btn rb-btn--ghost rb-btn--sm" onclick="pendingPagePrev()">
                        <i class="fas fa-chevron-left"></i> Anterior
                    </button>
                    <span id="pending-page-info" class="rb-muted" style="font-size:.75rem;font-weight:600;color:#64748b;">Página 1</span>
                    <button type="button" id="pending-page-next" class="rb-btn rb-btn--ghost rb-btn--sm" onclick="pendingPageNext()">
                        Siguiente <i class="fas fa-chevron-right"></i>
                    </button>
                </div>
            </section>
        </div>

    </div>
</div>

<!-- Modal: pasar pregunta a entrenamiento -->
<div id="pending-modal" class="rb-modal" role="dialog" aria-modal="true" aria-labelledby="pending-modal-title">
    <div class="rb-modal-box" style="max-width:640px;">
        <div class="rb-modal-head">
            <div>
                <h3 id="pending-modal-title">Pasar pregunta a entrenamiento</h3>
                <p id="pending-modal-meta">El robot responderá esta pregunta la próxima vez.</p>
            </div>
            <button type="button" class="rb-mini-btn" onclick="closePendingModal()" title="Cerrar">
                <i class="fas fa-xmark"></i>
            </button>
        </div>
        <div class="rb-modal-body" style="padding:18px 20px;">
            <input type="hidden" id="pending-modal-id">
            <div class="rb-form">
                <div class="rb-field">
                    <label for="pending-modal-question">Pregunta recibida</label>
                    <textarea id="pending-modal-question" rows="2" style="resize:vertical;"></textarea>
                </div>
                <div class="rb-field">
                    <label for="pending-modal-answer">Respuesta que enviará el robot</label>
                    <textarea id="pending-modal-answer" rows="4" placeholder="Redacta la respuesta con la información real del negocio." style="resize:vertical;"></textarea>
                </div>
                <div class="rb-field">
                    <label for="pending-modal-keywords">Palabras clave (separadas por coma)</label>
                    <input id="pending-modal-keywords" type="text" placeholder="precio, costo, envío">
                </div>
                <div class="rb-modal-actions">
                    <button type="button" class="rb-btn rb-btn--ghost" onclick="closePendingModal()">Cancelar</button>
                    <button type="button" id="pending-modal-save" class="rb-btn rb-btn--primary" onclick="submitPendingResolve()">
                        <i class="fas fa-brain"></i> Guardar y entrenar
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="<?php echo htmlspecialchars(app_base_path()); ?>/frontend/robots/js/robot-core.js"></script>
<script src="<?php echo htmlspecialchars(app_base_path()); ?>/frontend/robots/js/robot-flows.js"></script>
<script src="<?php echo htmlspecialchars(app_base_path()); ?>/frontend/robots/js/robot-runtime.js"></script>
<script>
let historyPage = 0;
let historyTotal = 0;
const HISTORY_PAGE_SIZE = 10;

function currentHistorySearch() {
    const el = document.getElementById('history-search');
    return el ? (el.value || '').trim() : '';
}

async function loadRobotHistory(opts) {
    const reset = !!(opts && opts.reset);
    if (reset) historyPage = 0;
    const q = currentHistorySearch();
    const limit = HISTORY_PAGE_SIZE;
    const offset = (historyPage || 0) * limit;
    const params = new URLSearchParams();
    params.set('path', 'robot/history');
    params.set('limit', String(limit));
    params.set('offset', String(offset));
    if (q) params.set('search', q);
    try {
        const res = await fetch(`${API_BASE}?${params.toString()}`);
        const json = await res.json();
        const body = document.getElementById('robot-history-body');
        if (!body) return;

        const payload = json.data || {};
        const rows = Array.isArray(payload) ? payload : (payload.rows || []);
        const total = Array.isArray(payload) ? rows.length : (Number(payload.total) || 0);
        const pageCount = Math.max(1, Math.ceil(total / limit));
        if ((historyPage || 0) >= pageCount) {
            historyPage = pageCount - 1;
            if ((historyPage || 0) > 0 && !rows.length) return loadRobotHistory();
        }
        historyTotal = total;

        const totalEl = document.getElementById('history-total');
        if (totalEl) totalEl.textContent = `${total} registro${total === 1 ? '' : 's'}`;

        const pageInfo = document.getElementById('history-page-info');
        if (pageInfo) pageInfo.textContent = `Página ${(historyPage || 0) + 1} de ${pageCount}`;

        const pag = document.getElementById('history-pagination');
        if (pag) pag.style.display = (total > limit) ? 'flex' : 'none';
        const prevBtn = document.getElementById('history-page-prev');
        const nextBtn = document.getElementById('history-page-next');
        if (prevBtn) prevBtn.disabled = (historyPage || 0) <= 0;
        if (nextBtn) nextBtn.disabled = ((historyPage || 0) + 1) >= pageCount;

        if (!rows.length) {
            const emptyText = q ? 'Sin resultados para la búsqueda.' : 'Sin historial aún.';
            body.innerHTML = `<tr><td colspan="4"><div class="rb-empty"><i class="fas fa-inbox"></i><span>${emptyText}</span></div></td></tr>`;
            return;
        }

        body.innerHTML = rows.map(r => `<tr>
            <td class="rb-muted">${escapeHtml(r.created_at || '')}</td>
            <td class="rb-strong">${escapeHtml(r.phone || '')}</td>
            <td>${escapeHtml(r.incoming_message || '')}</td>
            <td class="rb-muted">${escapeHtml(r.bot_response || '')}</td>
        </tr>`).join('');
    } catch (e) {
        console.error(e);
    }
}

function historyPageNext() {
    const pageCount = Math.max(1, Math.ceil(historyTotal / HISTORY_PAGE_SIZE));
    if ((historyPage || 0) + 1 < pageCount) historyPage = historyPage + 1;
    loadRobotHistory();
}

function historyPagePrev() {
    if ((historyPage || 0) > 0) historyPage = historyPage - 1;
    loadRobotHistory();
}

function setupHistorySearch() {
    const input = document.getElementById('history-search');
    if (!input) return;
    let t;
    input.addEventListener('input', function () {
        clearTimeout(t);
        t = setTimeout(function () { loadRobotHistory({ reset: true }); }, 350);
    });
    input.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') { clearTimeout(t); loadRobotHistory({ reset: true }); }
    });
}

function rbDateStamp() {
    const d = new Date();
    const p = n => String(n).padStart(2, '0');
    return `${d.getFullYear()}${p(d.getMonth() + 1)}${p(d.getDate())}_${p(d.getHours())}${p(d.getMinutes())}${p(d.getSeconds())}`;
}

function rbDownloadExcel(filename, headers, rows) {
    let html = '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">';
    html += '<head><meta charset="UTF-8"></head><body><table border="1">';
    html += '<tr>' + headers.map(h => `<th style="background:#16a34a;color:#fff;font-weight:bold;padding:6px;">${escapeHtml(h)}</th>`).join('') + '</tr>';
    rows.forEach(cols => {
        html += '<tr>' + cols.map(v => `<td style="padding:4px;">${escapeHtml(String(v == null ? '' : v))}</td>`).join('') + '</tr>';
    });
    html += '</table></body></html>';
    const blob = new Blob([html], { type: 'application/vnd.ms-excel;charset=utf-8' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = filename;
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    setTimeout(() => URL.revokeObjectURL(url), 1000);
}

async function fetchAllRobotRows(path, baseParams, listKey) {
    const all = [];
    const limit = 500;
    let offset = 0;
    while (true) {
        const params = new URLSearchParams();
        params.set('path', path);
        Object.keys(baseParams || {}).forEach(k => {
            if (baseParams[k] !== '' && baseParams[k] != null) params.set(k, String(baseParams[k]));
        });
        params.set('limit', String(limit));
        params.set('offset', String(offset));
        const res = await fetch(`${API_BASE}?${params.toString()}`);
        const json = await res.json();
        const payload = json.data || {};
        const rows = Array.isArray(payload) ? payload : (payload[listKey] || payload.rows || []);
        all.push(...rows);
        const total = Number(payload.total);
        if (!rows.length || rows.length < limit || (!isNaN(total) && all.length >= total)) break;
        offset += limit;
    }
    return all;
}

async function exportRobotHistory() {
    const btn = document.getElementById('history-export-btn');
    if (btn) btn.disabled = true;
    try {
        const params = {};
        const q = currentHistorySearch();
        if (q) params.search = q;
        const rows = await fetchAllRobotRows('robot/history', params, 'rows');
        const data = rows.map(r => [r.created_at || '', r.phone || '', r.incoming_message || '', r.bot_response || '']);
        rbDownloadExcel(`historial_robot_${rbDateStamp()}.xls`, ['Fecha', 'Teléfono', 'Pregunta', 'Respuesta'], data);
    } catch (e) {
        console.error(e);
        alert('No se pudo exportar el historial.');
    } finally {
        if (btn) btn.disabled = false;
    }
}

let trainingPage = 0;
let trainingTotal = 0;
const TRAINING_PAGE_SIZE = 10;

function currentTrainingSearch() {
    const el = document.getElementById('training-search');
    return el ? (el.value || '').trim() : '';
}

async function loadTraining(opts) {
    const reset = !!(opts && opts.reset);
    if (reset) trainingPage = 0;
    const q = currentTrainingSearch();
    const limit = TRAINING_PAGE_SIZE;
    const offset = (trainingPage || 0) * limit;
    const params = new URLSearchParams();
    params.set('path', 'robot/training');
    params.set('limit', String(limit));
    params.set('offset', String(offset));
    if (q) params.set('search', q);
    try {
        const res = await fetch(`${API_BASE}?${params.toString()}`);
        const json = await res.json();
        const body = document.getElementById('training-body');
        if (!body) return;

        const payload = json.data || {};
        const rows = payload.rows || [];
        const total = Number(payload.total) || 0;
        trainingTotal = total;

        const totalEl = document.getElementById('training-total');
        if (totalEl) totalEl.textContent = `${total} respuesta${total === 1 ? '' : 's'}`;

        const pageInfo = document.getElementById('training-page-info');
        const pageCount = Math.max(1, Math.ceil(total / limit));
        if (pageInfo) pageInfo.textContent = `Página ${(trainingPage || 0) + 1} de ${pageCount}`;

        const pag = document.getElementById('training-pagination');
        if (pag) pag.style.display = (total > limit) ? 'flex' : 'none';

        if (!rows.length) {
            body.innerHTML = '<tr><td colspan="5"><div class="rb-empty"><i class="fas fa-brain"></i><span>Sin entrenamientos.</span></div></td></tr>';
            return;
        }

        body.innerHTML = rows.map(r => `<tr>
            <td class="rb-strong">${escapeHtml(r.question || '')}</td>
            <td class="rb-muted">${escapeHtml(r.answer || '')}</td>
            <td class="rb-muted">${escapeHtml(r.keywords || '—')}</td>
            <td class="rb-muted">${r.media_type ? escapeHtml(r.media_type + (r.media_url ? ' · ' + r.media_url : '')) : '—'}</td>
            <td>
                <button onclick="deleteTraining(${r.id})" class="rb-mini-btn is-danger" title="Eliminar">
                    <i class="fas fa-trash"></i>
                </button>
            </td>
        </tr>`).join('');
    } catch (e) {
        console.error(e);
    }
}

function trainingPageNext() {
    const pageCount = Math.max(1, Math.ceil(trainingTotal / TRAINING_PAGE_SIZE));
    if ((trainingPage || 0) + 1 < pageCount) trainingPage = trainingPage + 1;
    loadTraining();
}

function trainingPagePrev() {
    if ((trainingPage || 0) > 0) trainingPage = trainingPage - 1;
    loadTraining();
}

function setupTrainingSearch() {
    const input = document.getElementById('training-search');
    if (!input) return;
    let t;
    input.addEventListener('input', function () {
        clearTimeout(t);
        t = setTimeout(function () { loadTraining({ reset: true }); }, 350);
    });
    input.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') { clearTimeout(t); loadTraining({ reset: true }); }
    });
}

async function deleteTraining(id) {
    if (!confirm('¿Eliminar este entrenamiento?')) return;
    await fetch(`${API_BASE}?path=robot/training/delete`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id })
    });
    loadTraining({ reset: true });
}

let pendingCache = [];
let pendingPage = 0;
let pendingTotal = 0;
const PENDING_PAGE_SIZE = 10;

function currentPendingSearch() {
    const el = document.getElementById('pending-search');
    return el ? (el.value || '').trim() : '';
}

function updatePendingBadge(count) {
    const badge = document.getElementById('pending-count');
    if (!badge) return;
    if (count > 0) {
        badge.textContent = count > 99 ? '99+' : String(count);
        badge.classList.remove('hidden');
    } else {
        badge.classList.add('hidden');
    }
}

async function loadPendingQuestions(opts) {
    const reset = !!(opts && opts.reset);
    if (reset) pendingPage = 0;
    const q = currentPendingSearch();
    const limit = PENDING_PAGE_SIZE;
    const offset = (pendingPage || 0) * limit;
    const params = new URLSearchParams();
    params.set('path', 'robot/pending_questions');
    params.set('status', 'pending');
    params.set('limit', String(limit));
    params.set('offset', String(offset));
    if (q) params.set('search', q);
    try {
        const res = await fetch(`${API_BASE}?${params.toString()}`);
        const json = await res.json();
        const payload = json.data || {};
        const rows = Array.isArray(payload) ? payload : (payload.questions || payload.rows || []);
        const total = Array.isArray(payload) ? rows.length : (Number(payload.total) || 0);
        const pageCount = Math.max(1, Math.ceil(total / limit));
        if ((pendingPage || 0) >= pageCount) {
            pendingPage = pageCount - 1;
            if ((pendingPage || 0) > 0 && !rows.length) return loadPendingQuestions();
        }
        pendingCache = rows;
        pendingTotal = total;
        if (!Array.isArray(payload) && payload.pending_count !== undefined) {
            updatePendingBadge(Number(payload.pending_count) || 0);
        } else if (!q && !(pendingPage || 0)) {
            updatePendingBadge(total);
        }

        const body = document.getElementById('pending-body');
        if (!body) return;

        const totalEl = document.getElementById('pending-total');
        if (totalEl) totalEl.textContent = `${total} pregunta${total === 1 ? '' : 's'}`;

        const pageInfo = document.getElementById('pending-page-info');
        if (pageInfo) pageInfo.textContent = `Página ${(pendingPage || 0) + 1} de ${pageCount}`;

        const pag = document.getElementById('pending-pagination');
        if (pag) pag.style.display = (total > limit) ? 'flex' : 'none';
        const prevBtn = document.getElementById('pending-page-prev');
        const nextBtn = document.getElementById('pending-page-next');
        if (prevBtn) prevBtn.disabled = (pendingPage || 0) <= 0;
        if (nextBtn) nextBtn.disabled = ((pendingPage || 0) + 1) >= pageCount;

        if (!rows.length) {
            const emptyText = q ? 'Sin resultados para la búsqueda.' : 'Sin preguntas pendientes.';
            body.innerHTML = `<tr><td colspan="5"><div class="rb-empty"><i class="fas fa-circle-question"></i><span>${emptyText}</span></div></td></tr>`;
            return;
        }

        body.innerHTML = rows.map(r => {
            const contact = [r.contact_name || '', r.phone || ''].filter(Boolean).join(' · ');
            return `<tr>
                <td class="rb-muted">${escapeHtml(r.created_at || '')}</td>
                <td class="rb-strong">${escapeHtml(contact || r.phone || '')}</td>
                <td>${escapeHtml(r.question || '')}</td>
                <td class="rb-muted">${Number(r.attempts) || 1}</td>
                <td>
                    <button onclick="openPendingModal(${Number(r.id)})" class="rb-mini-btn" title="Pasar a entrenamiento">
                        <i class="fas fa-brain"></i>
                    </button>
                    <button onclick="discardPending(${Number(r.id)})" class="rb-mini-btn is-danger" title="Descartar">
                        <i class="fas fa-xmark"></i>
                    </button>
                </td>
            </tr>`;
        }).join('');
    } catch (e) {
        console.error(e);
    }
}

function pendingPageNext() {
    const pageCount = Math.max(1, Math.ceil(pendingTotal / PENDING_PAGE_SIZE));
    if ((pendingPage || 0) + 1 < pageCount) pendingPage = pendingPage + 1;
    loadPendingQuestions();
}

function pendingPagePrev() {
    if ((pendingPage || 0) > 0) pendingPage = pendingPage - 1;
    loadPendingQuestions();
}

function setupPendingSearch() {
    const input = document.getElementById('pending-search');
    if (!input) return;
    let t;
    input.addEventListener('input', function () {
        clearTimeout(t);
        t = setTimeout(function () { loadPendingQuestions({ reset: true }); }, 350);
    });
    input.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') { clearTimeout(t); loadPendingQuestions({ reset: true }); }
    });
}

async function exportRobotPending() {
    const btn = document.getElementById('pending-export-btn');
    if (btn) btn.disabled = true;
    try {
        const params = { status: 'pending' };
        const q = currentPendingSearch();
        if (q) params.search = q;
        const rows = await fetchAllRobotRows('robot/pending_questions', params, 'questions');
        const data = rows.map(r => {
            const contact = [r.contact_name || '', r.phone || ''].filter(Boolean).join(' · ');
            return [r.created_at || '', contact, r.phone || '', r.question || '', Number(r.attempts) || 1];
        });
        rbDownloadExcel(`preguntas_pendientes_${rbDateStamp()}.xls`, ['Fecha', 'Contacto', 'Teléfono', 'Pregunta', 'Veces'], data);
    } catch (e) {
        console.error(e);
        alert('No se pudieron exportar las preguntas pendientes.');
    } finally {
        if (btn) btn.disabled = false;
    }
}

function openPendingModal(id) {
    const row = pendingCache.find(r => Number(r.id) === Number(id));
    if (!row) return;
    document.getElementById('pending-modal-id').value = row.id;
    document.getElementById('pending-modal-question').value = row.question || '';
    document.getElementById('pending-modal-answer').value = '';
    document.getElementById('pending-modal-keywords').value = '';
    document.getElementById('pending-modal-meta').textContent = [row.contact_name || '', row.phone || ''].filter(Boolean).join(' · ') || 'Pregunta sin responder';
    document.getElementById('pending-modal').classList.add('is-open');
    setTimeout(function () {
        document.getElementById('pending-modal-answer').focus();
    }, 50);
}

function closePendingModal() {
    const modal = document.getElementById('pending-modal');
    if (modal) modal.classList.remove('is-open');
}

async function submitPendingResolve() {
    const id = Number(document.getElementById('pending-modal-id').value || 0);
    const answer = document.getElementById('pending-modal-answer').value.trim();
    const keywords = document.getElementById('pending-modal-keywords').value.trim();
    const question = document.getElementById('pending-modal-question').value.trim();

    if (!id) return;
    if (!answer) {
        alert('Escribe la respuesta que enviará el robot.');
        return;
    }

    const btn = document.getElementById('pending-modal-save');
    if (btn) btn.disabled = true;
    try {
        const res = await fetch(`${API_BASE}?path=robot/pending_questions/resolve`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id, question, answer, keywords })
        });
        const json = await res.json();
        if (json.status !== 'success') {
            alert(json.message || 'No se pudo guardar la respuesta.');
            return;
        }
        closePendingModal();
        await loadPendingQuestions();
        if (typeof loadTraining === 'function') loadTraining({ reset: true });
    } catch (e) {
        console.error(e);
        alert('Error de conexión al guardar la respuesta.');
    } finally {
        if (btn) btn.disabled = false;
    }
}

async function discardPending(id) {
    if (!confirm('¿Descartar esta pregunta? No se pasará al entrenamiento.')) return;
    try {
        await fetch(`${API_BASE}?path=robot/pending_questions/discard`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id })
        });
        loadPendingQuestions();
    } catch (e) {
        console.error(e);
    }
}

document.addEventListener('DOMContentLoaded', function () {
    loadPendingQuestions();
    setupTrainingSearch();
    setupHistorySearch();
    setupPendingSearch();

    const pendingModal = document.getElementById('pending-modal');
    if (pendingModal) {
        pendingModal.addEventListener('click', function (e) {
            if (e.target === pendingModal) closePendingModal();
        });
    }
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closePendingModal();
    });

    const form = document.getElementById('training-form');
    const downloadBtn = document.getElementById('training-download-template');
    if (downloadBtn) {
        downloadBtn.addEventListener('click', function () {
            const csv = 'pregunta,respuesta,keywords,media_url,media_type\n"¿Cuánto cuesta?","El precio depende del servicio","precio,costo,tarifa","",""\n';
            const blob = new Blob(['\ufeff' + csv], { type: 'text/csv;charset=utf-8;' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = 'plantilla_entrenamiento_robot.csv';
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            URL.revokeObjectURL(url);
        });
    }
    if (form) {
        form.addEventListener('submit', async function (e) {
            e.preventDefault();
            const fileInput = document.getElementById('training-media-file');
            const file = fileInput && fileInput.files ? fileInput.files[0] : null;
            let mediaUrl = '';
            let mediaType = document.getElementById('training-media-type').value || '';
            if (file) {
                const fd = new FormData();
                fd.append('file', file);
                try {
                    const up = await fetch((window.API_BASE || API_BASE) + '?path=files/upload', { method: 'POST', body: fd });
                    const upj = await up.json().catch(() => ({}));
                    if (up.ok && upj.status === 'success' && upj.data && upj.data.url) {
                        mediaUrl = upj.data.url;
                        if (!mediaType) {
                            const cat = (upj.data.category || '').toLowerCase();
                            if (cat === 'images') mediaType = 'image';
                            else if (cat === 'videos') mediaType = 'video';
                            else if (cat === 'audio') mediaType = 'audio';
                            else mediaType = 'document';
                        }
                    } else {
                        alert((upj && upj.message) || 'No se pudo subir el archivo multimedia.');
                        return;
                    }
                } catch (err) {
                    console.error(err);
                    alert('Error subiendo archivo multimedia.');
                    return;
                }
            }
            const payload = {
                question: document.getElementById('training-question').value,
                answer: document.getElementById('training-answer').value,
                keywords: document.getElementById('training-keywords').value,
                media_url: mediaUrl,
                media_type: mediaType
            };
            await fetch(`${API_BASE}?path=robot/training`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            form.reset();
            const mi = document.getElementById('training-media-file');
            if (mi) mi.value = '';
            loadTraining();
        });
    }

    const importInput = document.getElementById('training-import-file');
    if (importInput) {
        importInput.addEventListener('change', async function () {
            const file = importInput.files && importInput.files[0];
            if (!file) return;
            const text = await file.text();
            const lines = text.split(/\r?\n/).filter(l => l.trim());
            if (lines.length < 2) { alert('CSV vacío o sin datos.'); importInput.value=''; return; }
            const start = (lines[0].toLowerCase().includes('pregunta') ? 1 : 0);
            let imported = 0;
            for (let i = start; i < lines.length; i++) {
                const cols = lines[i].match(/("([^"]*)"|[^,]*)/g) || [];
                const clean = cols.map(c => c.replace(/^"|"$/g, '').replace(/""/g, '"').trim());
                const q = clean[0] || '';
                const a = clean[1] || '';
                const kw = clean[2] || '';
                const mu = clean[3] || '';
                const mt = clean[4] || '';
                if (!q || !a) continue;
                await fetch(`${API_BASE}?path=robot/training`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ question: q, answer: a, keywords: kw, media_url: mu, media_type: mt })
                });
                imported++;
            }
            alert('Importadas ' + imported + ' respuestas.');
            importInput.value = '';
            loadTraining();
        });
    }
});
</script>
