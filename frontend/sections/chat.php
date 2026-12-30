<?php
/**
 * Sección: Chat · Plataforma WhatsApp
 * Vista encapsulada por dashboard.php (sin iframes).
 */

require_once ROOT_PATH . '/backend/src/Auth.php';
require_once ROOT_PATH . '/backend/config/db.php';

$auth = new Auth();


$robotEnabled = false;

try {
    $pdo = getDBConnection();

    $robotStmt = $pdo->prepare("
        SELECT config_value
        FROM robot_config
        WHERE config_key = 'enabled'
        ORDER BY updated_at DESC
        LIMIT 1
    ");
    $robotStmt->execute();
    $robotConfig = $robotStmt->fetch(PDO::FETCH_ASSOC);

    if ($robotConfig) {
        $value = strtolower(trim($robotConfig['config_value']));
        $robotEnabled = ($value === '1' || $value === 'true' || $value === 'on');
    }
} catch (Exception $e) {
    $robotEnabled = false;
}

$SECTION_TITLE = 'Chat';
$SECTION_SUBTITLE = 'Conversaciones de WhatsApp en tiempo real.';

ob_start();
?>
<link rel="stylesheet" href="<?php echo htmlspecialchars(app_base_path()); ?>/frontend/chat/assets/css/styles.css?v=2">
    <link rel="stylesheet" href="<?php echo htmlspecialchars(app_base_path()); ?>/frontend/chat/assets/css/animations.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        'wa-green': '#00a884',
                        'wa-green-dark': '#008069',
                        'wa-bg': '#f0f2f5',
                        'wa-panel': '#ffffff',
                        'wa-chat-bg': '#efeae2',
                        'wa-chat-pattern': '#e5ddd5',
                        'wa-sent': '#d9fdd3',
                        'wa-received': '#ffffff',
                        'wa-border': '#e9edef',
                        'wa-muted': '#667781',
                        'wa-title': '#111b21',
                        'wa-tab': '#54656f',
                        'wa-hover': '#f5f6f6'
                    },
                    boxShadow: {
                        'wa': '0 1px 3px rgba(11, 20, 26, 0.08)',
                        'wa-soft': '0 2px 8px rgba(11, 20, 26, 0.08)'
                    }
                }
            }
        }
    </script>

    <style>
/*    
        .chat-media-image,
        .chat-media-sticker,
        .chat-media-video {
            display: block;
            max-width: 100%;
            border-radius: 14px;
        }

        .chat-media-image {
            max-width: 300px;
            cursor: zoom-in;
            border-radius: 10px;
            box-shadow: 0 1px 2px rgba(11,20,26,.12);
        }

        .chat-media-sticker {
            max-width: 96px;
            background: transparent;
            filter: drop-shadow(0 1px 2px rgba(0,0,0,.12));
        }

        .chat-media-video {
            max-width: 300px;
            background: #000;
            border-radius: 10px;
        }

        .chat-media-audio {
            width: 100%;
            min-width: 230px;
            height: 40px;
            border-radius: 20px;
        }

        /* Burbuja de audio estilo WhatsApp Web */
        .audio-bubble {
            display: flex;
            align-items: center;
            gap: 10px;
            min-width: 230px;
        }

        .audio-bubble .audio-play {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: rgba(255,255,255,.25);
            flex-shrink: 0;
        }

        .audio-bubble .audio-wave {
            flex: 1;
            height: 28px;
            display: flex;
            align-items: center;
            gap: 2px;
        }

        .audio-bubble .audio-wave span {
            width: 3px;
            border-radius: 2px;
            background: currentColor;
            opacity: .55;
            animation: none;
        }

        .audio-bubble .audio-time {
            font-size: 11px;
            opacity: .75;
            min-width: 34px;
            text-align: right;
        }

        .chat-document-card {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            background: rgba(255,255,255,0.72);
            border: 1px solid #e5e7eb;
            border-radius: 14px;
            padding: 12px 14px;
            min-width: 240px;
        }

        .chat-document-card__left {
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 0;
            flex: 1;
        }

        .chat-document-card__icon {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            background: #fee2e2;
            color: #dc2626;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            font-size: 18px;
        }

        .chat-document-card__meta {
            min-width: 0;
        }

        .chat-document-card__title {
            font-size: 15px;
            line-height: 1.1;
            font-weight: 600;
            color: #111827;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .chat-document-card__subtitle {
            font-size: 13px;
            color: #6b7280;
            margin-top: 2px;
        }

        .chat-document-card__actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-shrink: 0;
        }

        .chat-document-btn {
            border: none;
            background: transparent;
            color: #0f172a;
            font-size: 14px;
            font-weight: 600;
            text-decoration: underline;
            cursor: pointer;
        }

        .chat-caption {
            margin-top: 8px;
            font-size: 14px;
            line-height: 1.4;
            color: #111827;
            word-break: break-word;
        }

        /* Documento adjunto en móvil: se apila para no solaparse */
        @media (max-width: 767.98px) {
            .chat-document-card {
                flex-direction: column;
                align-items: stretch;
                min-width: 0;
                gap: 8px;
                padding: 10px 12px;
            }

            .chat-document-card__title {
                white-space: normal;
                overflow-wrap: anywhere;
            }

            .chat-document-card__actions {
                justify-content: flex-end;
                padding-top: 8px;
                border-top: 1px dashed #e5e7eb;
            }
        }

        .chat-media-modal.hidden {
            display: none;
        }

        .chat-media-modal {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.78);
            z-index: 9999;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .chat-media-modal__dialog {
            position: relative;
            max-width: 92vw;
            max-height: 90vh;
            width: auto;
            background: #111827;
            border-radius: 18px;
            overflow: hidden;
            box-shadow: 0 20px 50px rgba(0,0,0,0.35);
        }

        .chat-media-modal__close {
            position: absolute;
            top: 10px;
            right: 10px;
            width: 38px;
            height: 38px;
            border-radius: 999px;
            border: none;
            background: rgba(255,255,255,0.18);
            color: #fff;
            cursor: pointer;
            z-index: 2;
        }

        .chat-media-modal__content {
            max-width: 92vw;
            max-height: 90vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #111827;
        }

        .chat-media-modal__content img,
        .chat-media-modal__content video,
        .chat-media-modal__content iframe {
            max-width: 92vw;
            max-height: 90vh;
            display: block;
        }
*/        
    </style>
<?php
$SECTION_HEAD = ob_get_clean();
?>

<div class="section-root chat-root">
<div class="h-full w-full overflow-hidden bg-wa-bg">
        <div class="flex h-full min-h-0">
            <!-- Panel izquierdo -->
            <aside id="chat-list-panel" class="w-full md:w-[360px] lg:w-[390px] xl:w-[410px] bg-wa-panel border-r border-wa-border flex flex-col min-h-0">
                <!-- Search -->
                <div class="px-3 pt-3 pb-2 bg-wa-panel flex-shrink-0 border-b border-wa-border">
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-4 flex items-center text-gray-400">
                            <i class="fas fa-search text-sm"></i>
                        </span>
                        <input
                            type="text"
                            id="search-input"
                            class="w-full pl-11 pr-4 py-2.5 bg-[#f0f2f5] border border-transparent rounded-lg text-sm placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-wa-green/20 focus:border-wa-green transition"
                            placeholder="Buscar contacto o chat"
                            autocomplete="on"
                        >
                    </div>
                </div>

                <!-- Robot -->
                <div class="px-3 py-2 bg-wa-panel flex-shrink-0">
                    <div class="flex items-center justify-center robot-status-container">
                        <button
                            class="robot-status inline-flex items-center justify-center gap-2 rounded-full px-3 py-1.5 text-xs font-medium transition hover:bg-[#f5f6f6]"
                            onclick="toggleRobot()"
                            title="Click para consultar el estado del robot"
                        >
                            <span id="robot-status-badge" class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium <?php echo $robotEnabled ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-700'; ?>">
                                <span class="w-2 h-2 mr-1.5 rounded-full <?php echo $robotEnabled ? 'bg-green-500 animate-pulse' : 'bg-gray-400'; ?>"></span>
                                <?php echo $robotEnabled ? 'Robot Activo' : 'Robot Inactivo'; ?>
                            </span>
                        </button>
                    </div>
                </div>

                <!-- Tabs -->
                <div class="bg-white border-b border-wa-border px-3 pt-1 pb-0 flex-shrink-0">
                    <div class="flex items-center gap-5 overflow-x-auto whitespace-nowrap">
                        <button data-tab="todos" class="tab-button py-3 text-[15px] font-medium text-wa-green border-b-2 border-wa-green">
                            Todos
                        </button>
                        <button data-tab="no-leidos" class="tab-button py-3 text-[15px] font-medium text-wa-tab hover:text-wa-title transition relative">
                            No leídos
                        </button>
                        <button data-tab="favoritos" class="tab-button py-3 text-[15px] font-medium text-wa-tab hover:text-wa-title transition">
                            Favoritos
                        </button>
                        <button data-tab="grupos" class="tab-button py-3 text-[15px] font-medium text-wa-tab hover:text-wa-title transition">
                            Grupos
                        </button>
                    </div>
                </div>


<!-- Acciones de conversaciones -->
<div class="px-3 py-2 bg-white border-b border-wa-border flex items-center justify-between gap-2 relative">
    <div class="text-sm text-wa-muted font-medium">Conversaciones</div>
    <div class="flex items-center gap-2">
        <button
            id="open-new-chat-modal"
            class="inline-flex items-center gap-1.5 px-3 py-2 bg-emerald-600 text-white text-sm font-medium rounded-lg hover:bg-emerald-700 transition shadow-sm"
            type="button"
            title="Crear un chat con un contacto nuevo"
        >
            <i class="fas fa-plus text-xs"></i>
            Nuevo chat
        </button>
        <button
            id="open-create-group-modal"
            class="inline-flex items-center gap-1.5 px-3 py-2 bg-white border border-slate-300 text-slate-700 text-sm font-medium rounded-lg hover:bg-slate-50 hover:border-slate-400 transition"
            type="button"
            title="Crear un grupo"
        >
            <i class="fas fa-users text-xs"></i>
            Grupo
        </button>
        <button
            id="chat-notifications-button"
            type="button"
            class="relative w-9 h-9 rounded-full border border-wa-border text-wa-muted hover:text-wa-green hover:bg-green-50 transition"
            title="Notificaciones"
            aria-label="Ver notificaciones"
        >
            <i class="fas fa-bell"></i>
            <span id="chat-notifications-count" class="hidden absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 rounded-full bg-red-500 text-white text-[10px] font-semibold inline-flex items-center justify-center">0</span>
        </button>
    </div>

    <!-- Panel de notificaciones -->
    <div
        id="chat-notifications-panel"
        class="hidden absolute right-3 top-[52px] z-[60] w-[360px] max-w-[calc(100vw-24px)] bg-white rounded-xl shadow-2xl border border-slate-200 overflow-hidden"
    >
        <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between gap-2">
            <p class="text-sm font-semibold text-slate-900">Notificaciones</p>
            <button type="button" onclick="markAllNotificationsRead()" class="text-xs font-medium text-emerald-700 hover:underline">
                Marcar todas
            </button>
        </div>
        <div id="chat-notifications-list" class="max-h-[420px] overflow-y-auto">
            <div class="px-4 py-8 text-center text-sm text-slate-500">Cargando notificaciones...</div>
        </div>
    </div>
</div>



                <!-- Lista chats -->
                <div id="chat-list" class="flex-1 overflow-y-auto bg-wa-panel min-h-0">
                    <div class="flex items-center justify-center h-full text-gray-500">
                        <div class="text-center">
                            <i class="fas fa-spinner fa-spin text-3xl text-gray-400"></i>
                            <p class="text-sm mt-2">Cargando contactos...</p>
                        </div>
                    </div>
                </div>

                <!-- Footer nav -->
                <div class="bg-wa-panel border-t border-wa-border px-3 py-2 flex-shrink-0">
                    <div class="grid grid-cols-3 gap-2">
                        <button id="menu-mensajes" class="flex flex-col items-center justify-center py-2 text-wa-green rounded-xl bg-green-50">
                            <i class="fas fa-comment text-lg mb-1"></i>
                            <span class="text-xs font-medium">Mensajes</span>
                        </button>
                        <button id="menu-campanas" class="flex flex-col items-center justify-center py-2 text-wa-muted hover:text-wa-green hover:bg-[#f5f6f6] rounded-xl transition">
                            <i class="fas fa-bullhorn text-lg mb-1"></i>
                            <span class="text-xs font-medium">Campañas</span>
                        </button>
                        <button id="menu-ajustes" class="flex flex-col items-center justify-center py-2 text-wa-muted hover:text-wa-green hover:bg-[#f5f6f6] rounded-xl transition">
                            <i class="fas fa-cog text-lg mb-1"></i>
                            <span class="text-xs font-medium">Ajustes</span>
                        </button>
                    </div>
                </div>
            </aside>

            <!-- Panel conversación -->
            <section id="chat-conversation-panel" class="hidden md:flex flex-col min-h-0 flex-1 bg-[#efeae2]">
                <!-- Header -->
                <div id="chat-header" class="h-16 px-4 border-b border-wa-border bg-[#f0f2f5] flex items-center justify-between flex-shrink-0">
                    <div class="flex items-center min-w-0 flex-1">
                        <button id="back-to-list-button" class="p-2 text-gray-600 hover:bg-gray-200 rounded-full mr-2 md:hidden" onclick="goBackToList()">
                            <i class="fas fa-arrow-left"></i>
                        </button>

                        <div id="chat-header-avatar" class="w-10 h-10 bg-green-100 rounded-full flex items-center justify-center mr-3 flex-shrink-0">
                            <i class="fas fa-user text-green-600"></i>
                        </div>

                        <div class="min-w-0">
                            <h2 id="chat-header-name" class="font-medium text-[16px] text-wa-title truncate">Selecciona un contacto</h2>
                            <p id="chat-header-status" class="text-xs text-wa-muted truncate">Para empezar a conversar</p>
                        </div>
                    </div>
<!--
                    <div class="hidden md:flex items-center gap-2 ml-3">
                        <button class="w-10 h-10 rounded-full text-wa-muted hover:bg-gray-200 transition" title="Buscar">
                            <i class="fas fa-search"></i>
                        </button>
                        <button class="w-10 h-10 rounded-full text-wa-muted hover:bg-gray-200 transition" title="Más opciones">
                            <i class="fas fa-ellipsis-v"></i>
                        </button>
                    </div>
-->                    
                    <div class="hidden md:flex items-center gap-2 ml-3">
                        <button
                            id="group-add-members-btn"
                            class="hidden px-3 h-10 rounded-lg bg-wa-green text-white text-sm font-medium hover:bg-wa-green-dark transition"
                            type="button"
                        >
                            <i class="fas fa-user-plus mr-1"></i>
                            Agregar miembros
                        </button>
                    
                        <button class="w-10 h-10 rounded-full text-wa-muted hover:bg-gray-200 transition" title="Buscar">
                            <i class="fas fa-search"></i>
                        </button>
                        <button class="w-10 h-10 rounded-full text-wa-muted hover:bg-gray-200 transition" title="Más opciones">
                            <i class="fas fa-ellipsis-v"></i>
                        </button>
                    </div>
                </div>

                <!-- Resumen privado de la entrega del robot -->
                <div id="chat-handoff-banner" class="hidden flex-shrink-0 px-4 py-3 bg-[#ecfdf3] border-b border-[#bbf7d0] text-sm"></div>

                <!-- Mensajes -->
                <div id="chat-messages" class="flex-1 overflow-y-auto p-4 md:p-5 bg-[#efeae2] min-h-0">
                    <div id="chat-welcome" class="flex flex-col items-center justify-center h-full text-center p-4">
                        <div class="max-w-sm bg-white/90 backdrop-blur rounded-2xl shadow-wa-soft p-8">
                            <i class="fab fa-whatsapp text-6xl text-wa-green mb-4"></i>
                            <h3 class="text-2xl font-semibold mb-3">Mantén conectado con tus clientes</h3>
                            <p class="text-[15px] text-wa-muted">Selecciona un contacto para ver la conversación.</p>
                        </div>
                    </div>
                </div>

                <!-- Input -->
                <div id="message-input-area" class="hidden p-3 bg-[#f0f2f5] border-t border-wa-border flex-shrink-0">
                    <div class="flex items-center gap-2 w-full">
                        <label for="file-input" class="w-11 h-11 rounded-full flex items-center justify-center text-wa-muted hover:bg-gray-200 cursor-pointer transition" title="Adjuntar archivo">
                            <i class="fas fa-paperclip text-lg"></i>
                        </label>
                        <input type="file" id="file-input" class="hidden" accept="image/*,audio/*,video/*,.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.csv,.webp">

                        <div class="flex-1 bg-white rounded-full px-4 py-2 flex items-center gap-3 border border-gray-200">
                            <input
                                type="text"
                                id="message-input"
                                placeholder="Escribe un mensaje aquí..."
                                class="flex-1 bg-transparent outline-none text-[15px] text-wa-title placeholder-gray-400"
                            >
                        </div>

                        <button id="send-button" class="w-12 h-12 bg-wa-green text-white rounded-full hover:bg-wa-green-dark transition flex items-center justify-center shadow-wa">
                            <i class="fas fa-paper-plane"></i>
                        </button>
                    </div>

                    <div id="file-preview" class="hidden mt-2"></div>
                </div>
            </section>
        </div>
    </div>

    <!-- Modal visor de medios -->
    <div id="chat-media-modal" class="chat-media-modal hidden" aria-hidden="true">
        <div class="chat-media-modal__dialog">
            <button id="chat-media-modal-close" class="chat-media-modal__close" type="button" aria-label="Cerrar visor">
                <i class="fas fa-times"></i>
            </button>
            <div id="chat-media-modal-content" class="chat-media-modal__content"></div>
        </div>
    </div>
    
    
    
    <script>
        window.API_BASE = <?php echo json_encode(app_base_path() . '/backend/routes/api.php'); ?>;
        window.GROUPS_API_BASE = <?php echo json_encode(app_base_path() . '/backend/routes/groups.php'); ?>;
        window.CHAT_PUBLIC_BASE = <?php echo json_encode(app_base_path() . '/frontend/chat/'); ?>;
    </script>

    <script src="<?php echo htmlspecialchars(app_base_path()); ?>/frontend/chat/js/main.js?v=2"></script>
 

    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', async () => {
                try {
                    const swUrl = <?php echo json_encode(app_base_path() . '/frontend/chat/sw.js'); ?>;
                    const registration = await navigator.serviceWorker.register(swUrl);
                    console.log('✅ Service Worker registrado:', registration.scope);
                } catch (error) {
                    console.error('❌ Error registrando Service Worker:', error);
                }
            });
        }
    </script>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            if (window.innerWidth >= 768) {
                const panelDerecho = document.getElementById('chat-conversation-panel');
                if (panelDerecho) {
                    panelDerecho.classList.remove('hidden');
                    panelDerecho.classList.add('flex');
                }
            }

            const mediaModal = document.getElementById('chat-media-modal');
            const mediaModalContent = document.getElementById('chat-media-modal-content');
            const mediaModalClose = document.getElementById('chat-media-modal-close');

            window.openChatMediaModal = function(htmlContent) {
                if (!mediaModal || !mediaModalContent) return;
                mediaModalContent.innerHTML = htmlContent;
                mediaModal.classList.remove('hidden');
                mediaModal.setAttribute('aria-hidden', 'false');
                document.body.classList.add('overflow-hidden');
            };

            window.closeChatMediaModal = function() {
                if (!mediaModal || !mediaModalContent) return;
                mediaModal.classList.add('hidden');
                mediaModal.setAttribute('aria-hidden', 'true');
                mediaModalContent.innerHTML = '';
                document.body.classList.remove('overflow-hidden');
            };

            if (mediaModalClose) {
                mediaModalClose.addEventListener('click', window.closeChatMediaModal);
            }

            if (mediaModal) {
                mediaModal.addEventListener('click', function(e) {
                    if (e.target === mediaModal) {
                        window.closeChatMediaModal();
                    }
                });
            }

            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    window.closeChatMediaModal();
                }
            });
        });

        window.addEventListener('resize', () => {
            const chatListPanel = document.getElementById('chat-list-panel');
            const chatConversationPanel = document.getElementById('chat-conversation-panel');
            if (!chatListPanel || !chatConversationPanel) return;

            if (window.innerWidth >= 768) {
                chatListPanel.classList.remove('hidden');
                chatConversationPanel.classList.remove('hidden');
                chatConversationPanel.classList.add('flex');
            }
        });
    </script>
    
    
    
    
    <!-- Modal crear grupo -->
<div id="create-group-modal" class="fixed inset-0 bg-black/40 hidden items-center justify-center z-[1000] px-4">
    <div class="bg-white w-full max-w-md rounded-2xl shadow-xl overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-200 flex items-center justify-between">
            <h3 class="text-lg font-semibold text-gray-800">Crear grupo</h3>
            <button
                type="button"
                id="close-create-group-modal"
                class="w-9 h-9 rounded-full hover:bg-gray-100 text-gray-500"
            >
                <i class="fas fa-times"></i>
            </button>
        </div>

        <form id="create-group-form" class="p-5 space-y-4">
            <div>
                <label for="group-name" class="block text-sm font-medium text-gray-700 mb-1">
                    Nombre del grupo
                </label>
                <input
                    type="text"
                    id="group-name"
                    name="name"
                    maxlength="150"
                    required
                    class="w-full rounded-lg border border-gray-300 px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-wa-green/20 focus:border-wa-green"
                    placeholder="Ej: Clientes VIP"
                >
            </div>

            <div>
                <label for="group-description" class="block text-sm font-medium text-gray-700 mb-1">
                    Descripción
                </label>
                <textarea
                    id="group-description"
                    name="description"
                    rows="3"
                    maxlength="255"
                    class="w-full rounded-lg border border-gray-300 px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-wa-green/20 focus:border-wa-green resize-none"
                    placeholder="Descripción breve del grupo"
                ></textarea>
            </div>

            <div>
                <label for="group-color" class="block text-sm font-medium text-gray-700 mb-1">
                    Color
                </label>
                <input
                    type="color"
                    id="group-color"
                    name="color"
                    value="#10b981"
                    class="w-16 h-10 p-1 rounded border border-gray-300 cursor-pointer"
                >
            </div>

            <div class="flex items-center justify-end gap-2 pt-2">
                <button
                    type="button"
                    id="cancel-create-group"
                    class="px-4 py-2 rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-50 transition"
                >
                    Cancelar
                </button>
                <button
                    type="submit"
                    class="px-4 py-2 rounded-lg bg-wa-green text-white hover:bg-wa-green-dark transition"
                >
                    Guardar grupo
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal agregar miembros al grupo -->
<div id="group-members-modal" class="fixed inset-0 bg-black/40 hidden items-center justify-center z-[1001] px-4">
    <div class="bg-white w-full max-w-2xl rounded-2xl shadow-xl overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-200 flex items-center justify-between">
            <div>
                <h3 class="text-lg font-semibold text-gray-800">Agregar miembros</h3>
                <p id="group-members-modal-subtitle" class="text-sm text-gray-500">Selecciona contactos para el grupo</p>
            </div>
            <button
                type="button"
                id="close-group-members-modal"
                class="w-9 h-9 rounded-full hover:bg-gray-100 text-gray-500"
            >
                <i class="fas fa-times"></i>
            </button>
        </div>

        <div class="p-5 border-b border-gray-100">
            <input
                type="text"
                id="group-members-search"
                class="w-full rounded-lg border border-gray-300 px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-wa-green/20 focus:border-wa-green"
                placeholder="Buscar contacto por nombre, teléfono o empresa"
            >
        </div>

        <div id="group-members-list" class="max-h-[420px] overflow-y-auto">
            <div class="p-6 text-center text-gray-500">Cargando contactos...</div>
        </div>

        <div class="px-5 py-4 border-t border-gray-200 flex items-center justify-between">
            <div id="group-members-selected-count" class="text-sm text-gray-500">
                0 seleccionados
            </div>
            <div class="flex items-center gap-2">
                <button
                    type="button"
                    id="cancel-group-members-modal"
                    class="px-4 py-2 rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-50 transition"
                >
                    Cancelar
                </button>
                <button
                    type="button"
                    id="save-group-members-btn"
                    class="px-4 py-2 rounded-lg bg-wa-green text-white hover:bg-wa-green-dark transition"
                >
                    Guardar miembros
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal nuevo chat / contacto -->
<div id="new-chat-modal" class="fixed inset-0 bg-black/40 hidden items-center justify-center z-[1002] px-4">
    <div class="bg-white w-full max-w-md rounded-2xl shadow-xl overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-200 flex items-center justify-between">
            <div>
                <h3 class="text-lg font-semibold text-gray-800">Nuevo chat</h3>
                <p class="text-xs text-gray-500">Crea el contacto y asígnalo a un asesor.</p>
            </div>
            <button
                type="button"
                id="close-new-chat-modal"
                class="w-9 h-9 rounded-full hover:bg-gray-100 text-gray-500"
                aria-label="Cerrar"
            >
                <i class="fas fa-times"></i>
            </button>
        </div>

        <form id="new-chat-form" class="p-5 space-y-4">
            <div>
                <label for="new-chat-name" class="block text-sm font-medium text-gray-700 mb-1">
                    Nombre del contacto
                </label>
                <input
                    type="text"
                    id="new-chat-name"
                    name="name"
                    maxlength="150"
                    required
                    class="w-full rounded-lg border border-gray-300 px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-wa-green/20 focus:border-wa-green"
                    placeholder="Ej: María Pérez"
                >
            </div>

            <div>
                <label for="new-chat-phone" class="block text-sm font-medium text-gray-700 mb-1">
                    Teléfono
                </label>
                <input
                    type="tel"
                    id="new-chat-phone"
                    name="phone"
                    maxlength="30"
                    required
                    class="w-full rounded-lg border border-gray-300 px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-wa-green/20 focus:border-wa-green"
                    placeholder="573001234567"
                >
                <p class="text-[11px] text-gray-500 mt-1">Incluye el indicativo del país, sin signos ni espacios.</p>
            </div>

            <div id="new-chat-admin-fields" class="hidden space-y-4">
                <div>
                    <label for="new-chat-area" class="block text-sm font-medium text-gray-700 mb-1">
                        Área
                    </label>
                    <select
                        id="new-chat-area"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-wa-green/20 focus:border-wa-green"
                    >
                        <option value="0">Sin área específica</option>
                    </select>
                </div>

                <div>
                    <label for="new-chat-advisor" class="block text-sm font-medium text-gray-700 mb-1">
                        Asignar a
                    </label>
                    <select
                        id="new-chat-advisor"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-wa-green/20 focus:border-wa-green"
                    >
                        <option value="0">Automático (round-robin)</option>
                    </select>
                </div>
            </div>

            <div>
                <label for="new-chat-message" class="block text-sm font-medium text-gray-700 mb-1">
                    Mensaje inicial <span class="text-gray-400 font-normal">(opcional)</span>
                </label>
                <textarea
                    id="new-chat-message"
                    name="message"
                    rows="3"
                    maxlength="1000"
                    class="w-full rounded-lg border border-gray-300 px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-wa-green/20 focus:border-wa-green resize-none"
                    placeholder="Escribe el primer mensaje para el cliente"
                ></textarea>
            </div>

            <label class="flex items-center gap-2 text-sm text-gray-700">
                <input type="checkbox" id="new-chat-send" class="rounded border-gray-300 text-wa-green focus:ring-wa-green" checked>
                Enviar el mensaje inicial por WhatsApp
            </label>

            <div class="flex items-center justify-end gap-2 pt-2">
                <button
                    type="button"
                    id="cancel-new-chat"
                    class="px-4 py-2 rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-50 transition"
                >
                    Cancelar
                </button>
                <button
                    type="submit"
                    class="px-4 py-2 rounded-lg bg-wa-green text-white hover:bg-wa-green-dark transition"
                >
                    Crear chat
                </button>
            </div>
        </form>
    </div>
</div>
</div>
