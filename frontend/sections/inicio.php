<?php
/**
 * Sección: Inicio rápido · Plataforma WhatsApp
 * Vista encapsulada por dashboard.php (sin iframes).
 */

require_once __DIR__ . '/../reposts/assets/php/dashboard-data.php';

$SECTION_TITLE = 'Inicio rápido';
$SECTION_SUBTITLE = 'Resumen operativo de conversaciones, plantillas y campañas.';

ob_start();
?>
<script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        html, body {
            font-family: 'Inter', sans-serif;
        }
        .dashboard-shell {
            width: 100%;
            margin: 0;
            padding: 0;
        }
        .card {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 1rem;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.05);
        }
        .table-search {
            outline: none;
        }
        .table-search:focus {
            border-color: #10b981;
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.12);
        }
    </style>
<?php
$SECTION_HEAD = ob_get_clean();
?>

<div class="section-root bg-slate-100 text-slate-800">
<div class="dashboard-shell min-h-screen">

<header class="bg-white border-b border-slate-200">
    <div class="w-full px-4 md:px-6 xl:px-8 py-5">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div>
                <p class="text-s font-semibold uppercase tracking-wider text-emerald-600">Panel ejecutivo</p>
                <!--
                <h1 class="text-2xl md:text-3xl font-bold text-slate-800">Dashboard General de WhatsApp</h1>
                -->
                <p class="text-sm text-slate-500 mt-1">
                    Resumen operativo, métricas de mensajería, distribución por tipo y actividad reciente.
                </p>
            </div>

            <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-600">
                <span class="block text-xs text-slate-400">Última actualización</span>
                <span class="block text-base font-semibold text-slate-800"><?php echo date('d/m/Y H:i'); ?></span>
            </div>
        </div>
    </div>
</header>


        <main class="w-full px-4 md:px-6 xl:px-8 py-6 space-y-6">
            <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
                <div class="card p-6">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <p class="text-sm text-slate-500 font-medium">Contactos</p>
                            <h2 class="text-4xl font-extrabold mt-2 text-slate-800"><?php echo fmt($contacts); ?></h2>
                            <p class="text-sm text-slate-400 mt-2">Base total registrada</p>
                        </div>
                        <div class="w-12 h-12 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 20h5V4H2v16h5m10 0v-2a4 4 0 00-4-4H9a4 4 0 00-4 4v2m12 0H7m10-10a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                        </div>
                    </div>
                </div>

                <div class="card p-6">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <p class="text-sm text-slate-500 font-medium">Mensajes</p>
                            <h2 class="text-4xl font-extrabold mt-2 text-slate-800"><?php echo fmt($messages); ?></h2>
                            <p class="text-sm text-slate-400 mt-2"><?php echo fmt($todayMessages); ?> hoy</p>
                        </div>
                        <div class="w-12 h-12 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 10h8m-8 4h5m-7 6l-4-4V5a2 2 0 012-2h14a2 2 0 012 2v11a2 2 0 01-2 2H8z"/></svg>
                        </div>
                    </div>
                </div>

                <div class="card p-6">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <p class="text-sm text-slate-500 font-medium">Plantillas</p>
                            <h2 class="text-4xl font-extrabold mt-2 text-slate-800"><?php echo fmt($templates); ?></h2>
                            <p class="text-sm text-slate-400 mt-2">Contenido reutilizable</p>
                        </div>
                        <div class="w-12 h-12 rounded-xl bg-violet-100 text-violet-700 flex items-center justify-center">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586A1 1 0 0113.293 3.293l4.414 4.414A1 1 0 0118 8.414V19a2 2 0 01-2 2z"/></svg>
                        </div>
                    </div>
                </div>

                <div class="card p-6">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <p class="text-sm text-slate-500 font-medium">Usuarios</p>
                            <h2 class="text-4xl font-extrabold mt-2 text-slate-800"><?php echo fmt($users); ?></h2>
                            <p class="text-sm text-slate-400 mt-2">Accesos al sistema</p>
                        </div>
                        <div class="w-12 h-12 rounded-xl bg-pink-100 text-pink-700 flex items-center justify-center">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 11c0 .552-.224 1.052-.586 1.414A1.994 1.994 0 0110 13c-.552 0-1.052-.224-1.414-.586A1.994 1.994 0 018 11c0-.552.224-1.052.586-1.414A1.994 1.994 0 0110 9c.552 0 1.052.224 1.414.586.362.362.586.862.586 1.414zm0 0V8m0 5v3m5-5h-3m-7 0H4"/></svg>
                        </div>
                    </div>
                </div>
            </section>

            <section class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4">
                <div class="card p-6">
                    <p class="text-sm text-slate-500">Entrantes</p>
                    <h3 class="text-3xl font-bold mt-2"><?php echo fmt($incomingMessages); ?></h3>
                    <div class="mt-4 h-2 bg-slate-100 rounded-full overflow-hidden">
                        <div class="h-full bg-emerald-500 rounded-full" style="width: <?php echo min(100, ($messages > 0 ? ($incomingMessages / $messages) * 100 : 0)); ?>%"></div>
                    </div>
                    <p class="text-sm text-slate-400 mt-3"><?php echo pct($incomingMessages, $messages); ?> del total</p>
                </div>

                <div class="card p-6">
                    <p class="text-sm text-slate-500">Salientes</p>
                    <h3 class="text-3xl font-bold mt-2"><?php echo fmt($outgoingMessages); ?></h3>
                    <div class="mt-4 h-2 bg-slate-100 rounded-full overflow-hidden">
                        <div class="h-full bg-blue-500 rounded-full" style="width: <?php echo min(100, ($messages > 0 ? ($outgoingMessages / $messages) * 100 : 0)); ?>%"></div>
                    </div>
                    <p class="text-sm text-slate-400 mt-3"><?php echo pct($outgoingMessages, $messages); ?> del total</p>
                </div>

                <div class="card p-6">
                    <p class="text-sm text-slate-500">Tasa de entrega</p>
                    <h3 class="text-3xl font-bold mt-2"><?php echo number_format($deliveryRate, 1, ',', '.'); ?>%</h3>
                    <div class="mt-4 h-2 bg-slate-100 rounded-full overflow-hidden">
                        <div class="h-full bg-indigo-500 rounded-full" style="width: <?php echo min(100, $deliveryRate); ?>%"></div>
                    </div>
                    <p class="text-sm text-slate-400 mt-3">Sobre mensajes salientes</p>
                </div>

                <div class="card p-6">
                    <p class="text-sm text-slate-500">Tasa de error</p>
                    <h3 class="text-3xl font-bold mt-2"><?php echo number_format($errorRate, 1, ',', '.'); ?>%</h3>
                    <div class="mt-4 h-2 bg-slate-100 rounded-full overflow-hidden">
                        <div class="h-full bg-rose-500 rounded-full" style="width: <?php echo min(100, $errorRate); ?>%"></div>
                    </div>
                    <p class="text-sm text-slate-400 mt-3">Fallidos sobre el total</p>
                </div>
            </section>

            <section class="grid grid-cols-1 xl:grid-cols-3 gap-4">
                <div class="card p-6 xl:col-span-2">
                    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3 mb-4">
                        <div>
                            <h3 class="text-lg font-bold text-slate-800">Volumen de mensajes</h3>
                            <p class="text-sm text-slate-500">Últimos 14 días</p>
                        </div>
                    </div>
                    <div class="relative h-80">
                        <canvas id="dailyMessagesChart"></canvas>
                    </div>
                </div>

                <div class="card p-6">
                    <div class="mb-4">
                        <h3 class="text-lg font-bold text-slate-800">Distribución por tipo</h3>
                        <p class="text-sm text-slate-500">Mensajes por categoría</p>
                    </div>
                    <div class="relative h-80">
                        <canvas id="typeChart"></canvas>
                    </div>
                </div>
            </section>

            <section class="grid grid-cols-1 xl:grid-cols-3 gap-4">
                <div class="card p-6">
                    <div class="mb-4">
                        <h3 class="text-lg font-bold text-slate-800">Estados de mensajes</h3>
                        <p class="text-sm text-slate-500">Resumen por estado</p>
                    </div>
                    <div class="relative h-80">
                        <canvas id="statusChart"></canvas>
                    </div>
                </div>

                <div class="card p-6 xl:col-span-2">
                    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-4">
                        <div>
                            <h3 class="text-lg font-bold text-slate-800">Top contactos por volumen</h3>
                            <p class="text-sm text-slate-500">Contactos con más interacción</p>
                        </div>
                        <div class="w-full lg:w-80">
                            <input
                                type="text"
                                id="searchTopContacts"
                                class="table-search w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm"
                                placeholder="Buscar en top contactos..."
                            >
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm" id="topContactsTable">
                            <thead>
                                <tr class="border-b border-slate-200 text-left text-slate-500">
<th class="py-3 pr-4 font-semibold">#</th>
<th class="py-3 pr-4 font-semibold">Nombre</th>
<th class="py-3 pr-4 font-semibold">Número</th>
<th class="py-3 pr-4 font-semibold">Ciudad</th>
<th class="py-3 pr-4 font-semibold">Mensajes</th>
<th class="py-3 pr-4 font-semibold">Participación</th>
<th class="py-3 font-semibold">Última actividad</th>

                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($topContacts)): ?>
                                    <?php foreach ($topContacts as $i => $row): ?>
<tr class="border-b border-slate-100 hover:bg-slate-50">
    <td class="py-3 pr-4 font-semibold"><?php echo $i + 1; ?></td>
    <td class="py-3 pr-4 whitespace-nowrap"><?php echo htmlspecialchars($row['contact_name'] ?? 'Sin nombre', ENT_QUOTES, 'UTF-8'); ?></td>
    <td class="py-3 pr-4 whitespace-nowrap"><?php echo htmlspecialchars($row['contact_number'] ?? ($row['wa_id'] ?? 'N/D'), ENT_QUOTES, 'UTF-8'); ?></td>
    <td class="py-3 pr-4 whitespace-nowrap"><?php echo htmlspecialchars($row['contact_city'] ?? 'N/D', ENT_QUOTES, 'UTF-8'); ?></td>
    <td class="py-3 pr-4 font-semibold"><?php echo fmt($row['total'] ?? 0); ?></td>
    <td class="py-3 pr-4"><?php echo pct($row['total'] ?? 0, $messages); ?></td>
    <td class="py-3 whitespace-nowrap"><?php echo !empty($row['ultima_fecha']) ? htmlspecialchars($row['ultima_fecha'], ENT_QUOTES, 'UTF-8') : 'N/D'; ?></td>
</tr>

                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7" class="py-6 text-center text-slate-400">No hay datos disponibles.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4 flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                        <p class="text-sm text-slate-500" id="topContactsInfo">Mostrando registros</p>
                        <div class="flex items-center gap-2" id="topContactsPagination"></div>
                    </div>
                </div>
            </section>

            <section class="card p-6">
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-4">
                    <div>
                        <h3 class="text-lg font-bold text-slate-800">Actividad reciente</h3>
                        <p class="text-sm text-slate-500">Histórico reciente de mensajes</p>
                    </div>
                    <div class="w-full lg:w-80">
                        <input
                            type="text"
                            id="searchRecentMessages"
                            class="table-search w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm"
                            placeholder="Buscar en actividad reciente..."
                        >
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm" id="recentMessagesTable">
                        <thead>
                            <tr class="border-b border-slate-200 text-left text-slate-500">
<th class="py-3 pr-4 font-semibold">Nombre</th>
<th class="py-3 pr-4 font-semibold">Número</th>
<th class="py-3 pr-4 font-semibold">Ciudad</th>
<th class="py-3 pr-4 font-semibold">Tipo</th>
<th class="py-3 pr-4 font-semibold">Contenido</th>
<th class="py-3 pr-4 font-semibold">Estado</th>
<th class="py-3 font-semibold">Fecha</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($recentMessages)): ?>
                                <?php foreach ($recentMessages as $row): ?>
                                    <?php
                                        $status = strtolower((string)($row['status'] ?? ''));
                                        $statusClass = 'bg-amber-100 text-amber-700';
                                        if (in_array($status, ['read', 'delivered'])) {
                                            $statusClass = 'bg-emerald-100 text-emerald-700';
                                        } elseif (in_array($status, ['failed', 'error'])) {
                                            $statusClass = 'bg-rose-100 text-rose-700';
                                        }
                                    ?>
<tr class="border-b border-slate-100 hover:bg-slate-50 align-top">
    <td class="py-3 pr-4 whitespace-nowrap"><?php echo htmlspecialchars($row['contact_name'] ?? 'Sin nombre', ENT_QUOTES, 'UTF-8'); ?></td>
    <td class="py-3 pr-4 whitespace-nowrap"><?php echo htmlspecialchars($row['contact_number'] ?? ($row['wa_id'] ?? 'N/D'), ENT_QUOTES, 'UTF-8'); ?></td>
    <td class="py-3 pr-4 whitespace-nowrap"><?php echo htmlspecialchars($row['contact_city'] ?? 'N/D', ENT_QUOTES, 'UTF-8'); ?></td>
    <td class="py-3 pr-4">
        <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700">
            <?php echo htmlspecialchars($row['type'] ?? 'N/D', ENT_QUOTES, 'UTF-8'); ?>
        </span>
    </td>
    <td class="py-3 pr-4 max-w-xl">
        <div class="max-w-xl whitespace-normal break-words text-slate-700">
            <?php echo htmlspecialchars((string)($row['body'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>
        </div>
    </td>
    <td class="py-3 pr-4">
        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold <?php echo $statusClass; ?>">
            <?php echo htmlspecialchars($row['status'] ?? 'N/D', ENT_QUOTES, 'UTF-8'); ?>
        </span>
    </td>
    <td class="py-3 whitespace-nowrap"><?php echo htmlspecialchars($row['fecha'] ?? 'N/D', ENT_QUOTES, 'UTF-8'); ?></td>
</tr>

                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="py-6 text-center text-slate-400">No hay actividad reciente para mostrar.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="mt-4 flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                    <p class="text-sm text-slate-500" id="recentMessagesInfo">Mostrando registros</p>
                    <div class="flex items-center gap-2" id="recentMessagesPagination"></div>
                </div>
            </section>
        </main>
    </div>

    <script>
        window.dashboardData = {
            dailyLabels: <?php echo json_encode($dailyLabels, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>,
            dailyValues: <?php echo json_encode($dailyValues, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>,
            typeLabels: <?php echo json_encode($typeLabels, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>,
            typeValues: <?php echo json_encode($typeValues, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>,
            statusLabels: <?php echo json_encode($statusLabels, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>,
            statusValues: <?php echo json_encode($statusValues, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>
        };
    </script>
    <script src="reposts/assets/js/dashboard.js"></script>
</div>
