<?php
require_once __DIR__.'/../models/TemplateMessage.php';
require_once __DIR__.'/../models/Contact.php';
require_once __DIR__.'/../services/WhatsAppService.php';
require_once __DIR__.'/../config/db.php';
require_once __DIR__.'/../config/env.php';

class TemplateController {
    private $whatsappService;

    public function __construct() {
        $this->whatsappService = new WhatsAppService();
    }

    public function handleRequest() {
        try {
            if (!isset($_GET['action'])) {
                throw new Exception('Acción no especificada');
            }

            $action = $_GET['action'];

            if ($action === 'preview') {
                header('Content-Type: text/html; charset=UTF-8');
            } else {
                header('Content-Type: application/json; charset=UTF-8');
            }

            switch ($action) {
                case 'list':
                    $this->handleList();
                    break;
                case 'get':
                    $this->handleGet();
                    break;
                case 'update':
                    $this->handleUpdate();
                    break;
                case 'preview':
                    $this->handlePreview();
                    break;
                case 'sync':
                    $this->handleSync();
                    break;
                case 'submit':
                    $this->handleSubmit();
                    break;
                case 'delete':
                    $this->handleDelete();
                    break;
                case 'duplicate':
                    $this->handleDuplicate();
                    break;
                case 'get_labels':
                    $this->handleGetLabels();
                    break;
                case 'get_contacts_by_labels':
                    $this->handleGetContactsByLabels();
                    break;
                case 'campaigns':
                    $this->handleCampaignsList();
                    break;
                case 'campaign':
                case 'campaign_get':
                    $this->handleCampaignGet();
                    break;
                case 'campaign_sync':
                    $this->handleCampaignSync();
                    break;
                case 'send-to-contact':
                    $this->handleSendTemplateToContact();
                    break;
                default:
                    http_response_code(400);
                    echo json_encode([
                        'success' => false,
                        'error' => 'Acción no válida: ' . $action
                    ]);
            }
        } catch (Exception $e) {
            if (!headers_sent()) {
                header('Content-Type: application/json; charset=UTF-8');
            }

            http_response_code(500);
            echo json_encode([
                'success' => false,
                'error' => $e->getMessage()
            ]);
        }
    }

    private function handleSync() {
        try {
            $metaTemplates = $this->whatsappService->getAllTemplatesFromMeta();

            if (isset($metaTemplates['error'])) {
                http_response_code(502);
                echo json_encode([
                    'success' => false,
                    'error' => 'No se pudo consultar Meta: ' . $metaTemplates['error'],
                ]);
                exit;
            }

            if (!is_array($metaTemplates)) {
                throw new Exception('Respuesta inesperada de Meta.');
            }

            $stats = TemplateMessage::syncFromMeta($metaTemplates);

            http_response_code(200);
            echo json_encode([
                'success' => true,
                'message' => 'Plantillas sincronizadas con Meta.',
                'data' => $stats,
            ]);
            exit;
        } catch (Throwable $e) {
            error_log('❌ [TEMPLATE SYNC] ' . $e->getMessage());
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'error' => $e->getMessage(),
            ]);
            exit;
        }
    }

    private function handleList() {
        $local = TemplateMessage::getAllTemplates();
        $remote = $this->whatsappService->getAllTemplatesFromMeta();

        echo json_encode([
            'success' => true,
            'data' => [
                'local' => $local,
                'remote' => $remote
            ]
        ]);
    }

private function uploadHeaderFile(string $inputName, array $allowedExtensions, string $targetFolder, string $prefix): string {
    if (
        !isset($_FILES[$inputName]) ||
        empty($_FILES[$inputName]) ||
        !isset($_FILES[$inputName]['tmp_name']) ||
        $_FILES[$inputName]['error'] !== UPLOAD_ERR_OK
    ) {
        $uploadError = $_FILES[$inputName]['error'] ?? 'No file uploaded';
        $errorMessages = [
            UPLOAD_ERR_INI_SIZE => 'El archivo excede el tamaño máximo permitido por PHP',
            UPLOAD_ERR_FORM_SIZE => 'El archivo excede el tamaño máximo del formulario',
            UPLOAD_ERR_PARTIAL => 'El archivo se subió parcialmente',
            UPLOAD_ERR_NO_FILE => 'No se subió ningún archivo',
            UPLOAD_ERR_NO_TMP_DIR => 'Falta el directorio temporal',
            UPLOAD_ERR_CANT_WRITE => 'Error al escribir el archivo en disco',
            UPLOAD_ERR_EXTENSION => 'Una extensión de PHP detuvo la subida'
        ];
        $friendlyError = $errorMessages[$uploadError] ?? 'Error desconocido en la subida';
        throw new Exception("Error al subir archivo del encabezado: $friendlyError");
    }

    $uploadDir = rtrim($_SERVER['DOCUMENT_ROOT'], '/') . '/whatsapp' . $targetFolder;
    if (!is_dir($uploadDir)) {
        if (!mkdir($uploadDir, 0775, true)) {
            throw new Exception("No se pudo crear el directorio de destino: $uploadDir");
        }
    }

    $fileTmpPath = $_FILES[$inputName]['tmp_name'];
    $fileName = basename($_FILES[$inputName]['name']);
    $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

    if (!in_array($fileExtension, $allowedExtensions, true)) {
        throw new Exception("Tipo de archivo no permitido para $inputName. Permitidos: " . implode(', ', $allowedExtensions));
    }

    $newFileName = uniqid($prefix, true) . '.' . $fileExtension;
    $destPath = $uploadDir . '/' . $newFileName;

    if (!move_uploaded_file($fileTmpPath, $destPath)) {
        throw new Exception("Error al mover el archivo subido de $inputName.");
    }

    $baseUrl = app_base_url();

    return $baseUrl . $targetFolder . '/' . $newFileName;
}


    private function handleCreate() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode([
                'success' => false,
                'message' => 'Método no permitido. Se requiere POST.'
            ]);
            exit;
        }

        $templateData = $_POST;
        $templateData['header_image_url'] = null;
        $templateData['header_video_url'] = null;
        $templateData['header_document_url'] = null;

        try {
            $headerType = strtoupper(trim($templateData['header_type'] ?? ''));

            if ($headerType === 'IMAGE' && isset($_FILES['header_image_file']) && $_FILES['header_image_file']['error'] === UPLOAD_ERR_OK) {
                $templateData['header_image_url'] = $this->uploadHeaderFile(
                    'header_image_file',
                    ['jpg', 'jpeg', 'png', 'gif', 'webp'],
                    '/frontend/templates/media/templates_images',
                    'header_img_'
                );
                $templateData['header_content'] = null;
            } elseif ($headerType === 'VIDEO' && isset($_FILES['header_video_file']) && $_FILES['header_video_file']['error'] === UPLOAD_ERR_OK) {
                $templateData['header_video_url'] = $this->uploadHeaderFile(
                    'header_video_file',
                    ['mp4', '3gp'],
                    '/frontend/templates/media/templates_videos',
                    'header_video_'
                );
                $templateData['header_content'] = null;
            } elseif ($headerType === 'DOCUMENT' && isset($_FILES['header_document_file']) && $_FILES['header_document_file']['error'] === UPLOAD_ERR_OK) {
                $templateData['header_document_url'] = $this->uploadHeaderFile(
                    'header_document_file',
                    ['pdf', 'doc', 'docx', 'txt', 'xls', 'xlsx', 'ppt', 'pptx'],
                    '/frontend/templates/media/templates_documents',
                    'header_doc_'
                );
                $templateData['header_content'] = null;
            } elseif ($headerType === 'TEXT') {
                $templateData['header_image_url'] = null;
                $templateData['header_video_url'] = null;
                $templateData['header_document_url'] = null;
            } else {
                $templateData['header_type'] = null;
                $templateData['header_content'] = null;
                $templateData['header_image_url'] = null;
                $templateData['header_video_url'] = null;
                $templateData['header_document_url'] = null;
            }

            $data = $this->parseTemplateData($templateData);
            $newTemplate = TemplateMessage::create($data);

            http_response_code(201);
            echo json_encode([
                'success' => true,
                'message' => 'Plantilla creada exitosamente.',
                'template' => $newTemplate
            ]);
        } catch (Exception $e) {
            error_log("Error en handleCreate: " . $e->getMessage());
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Error al crear la plantilla: ' . $e->getMessage()
            ]);
        }

        exit;
    }

    private function handleGet() {
        $id = $_GET['id'] ?? $_POST['id'] ?? null;
        if (!$id) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'ID requerido']);
            exit;
        }

        $template = TemplateMessage::getWithComponents($id);
        if (!$template) {
            http_response_code(404);
            echo json_encode(['success' => false, 'error' => 'Plantilla no encontrada']);
            exit;
        }

        http_response_code(200);
        echo json_encode(['success' => true, 'data' => $template]);
        exit;
    }

    private function handleUpdate() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['success' => false, 'error' => 'Método no permitido']);
            exit;
        }

        $templateId = $_POST['template_id'] ?? $_POST['id'] ?? null;
        if (!$templateId) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'ID de plantilla requerido']);
            exit;
        }

        $existing = TemplateMessage::getWithComponents($templateId);
        if (!$existing) {
            http_response_code(404);
            echo json_encode(['success' => false, 'error' => 'Plantilla no encontrada']);
            exit;
        }

        $templateData = $_POST;
        $templateData['header_image_url'] = $existing['header_image_url'];
        $templateData['header_video_url'] = $existing['header_video_url'];
        $templateData['header_document_url'] = $existing['header_document_url'];

        $headerType = strtoupper(trim($templateData['header_type'] ?? ''));

        // Si cambió el tipo de header, limpiar las URLs de media anteriores
        if ($headerType !== strtoupper(trim($existing['header_type'] ?? ''))) {
            $templateData['header_image_url'] = null;
            $templateData['header_video_url'] = null;
            $templateData['header_document_url'] = null;
            $templateData['header_content'] = null;
        }

        if ($headerType === 'IMAGE' && isset($_FILES['header_image_file']) && $_FILES['header_image_file']['error'] === UPLOAD_ERR_OK) {
            $templateData['header_image_url'] = $this->uploadHeaderFile(
                'header_image_file',
                ['jpg', 'jpeg', 'png', 'gif', 'webp'],
                '/frontend/templates/media/templates_images',
                'header_img_'
            );
            $templateData['header_content'] = null;
        } elseif ($headerType === 'VIDEO' && isset($_FILES['header_video_file']) && $_FILES['header_video_file']['error'] === UPLOAD_ERR_OK) {
            $templateData['header_video_url'] = $this->uploadHeaderFile(
                'header_video_file',
                ['mp4', '3gp'],
                '/frontend/templates/media/templates_videos',
                'header_video_'
            );
            $templateData['header_content'] = null;
        } elseif ($headerType === 'DOCUMENT' && isset($_FILES['header_document_file']) && $_FILES['header_document_file']['error'] === UPLOAD_ERR_OK) {
            $templateData['header_document_url'] = $this->uploadHeaderFile(
                'header_document_file',
                ['pdf', 'doc', 'docx', 'txt', 'ppt', 'pptx', 'xls', 'xlsx'],
                '/frontend/templates/media/templates_documents',
                'header_doc_'
            );
            $templateData['header_content'] = null;
        } elseif ($headerType === 'TEXT') {
            $templateData['header_image_url'] = null;
            $templateData['header_video_url'] = null;
            $templateData['header_document_url'] = null;
        } else {
            $templateData['header_type'] = $existing['header_type'];
        }

        $data = $this->parseTemplateData($templateData);

        // Update in DB
        $db = getDBConnection();
        $stmt = $db->prepare("
            UPDATE templates SET
                name = ?, category = ?, type = ?, language = ?,
                header_type = ?, header_content = ?, header_image_url = ?,
                header_video_url = ?, header_document_url = ?,
                body = ?, footer = ?, variables = ?, buttons = ?,
                updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([
            $data['name'],
            $data['category'],
            $data['type'],
            $data['language'],
            $data['header_type'],
            $data['header_content'],
            $data['header_image_url'],
            $data['header_video_url'],
            $data['header_document_url'],
            $data['body'],
            $data['footer'],
            is_array($data['variables']) ? json_encode($data['variables']) : ($data['variables'] ?? '[]'),
            is_array($data['buttons']) ? json_encode($data['buttons']) : ($data['buttons'] ?? '[]'),
            $templateId
        ]);

        http_response_code(200);
        echo json_encode([
            'success' => true,
            'message' => 'Plantilla actualizada exitosamente.',
            'template' => TemplateMessage::getWithComponents($templateId)
        ]);
        exit;
    }

    private function parseTemplateData($postData): array {
        if (empty($postData['body'])) {
            throw new Exception("El campo 'body' (cuerpo) es obligatorio y no puede estar vacío.");
        }
        if (empty($postData['name'])) {
            throw new Exception("El campo 'name' (nombre) es obligatorio.");
        }
        if (empty($postData['category'])) {
            throw new Exception("El campo 'category' (categoría) es obligatorio.");
        }

        $headerType = strtoupper(trim($postData['header_type'] ?? ''));

        if (!empty($headerType) && !in_array($headerType, ['TEXT', 'IMAGE', 'VIDEO', 'DOCUMENT', 'LOCATION'], true)) {
            throw new Exception("Tipo de encabezado inválido: $headerType");
        }

        if ($headerType === 'TEXT' && empty(trim($postData['header_content'] ?? ''))) {
            throw new Exception("El encabezado TEXT requiere contenido.");
        }

        $variables = json_decode($postData['variables'] ?? '[]', true);
        if (!is_array($variables)) {
            $variables = [];
        }

        $buttons = $this->parseButtons($postData['components']['BUTTONS'] ?? '[]');

        return [
            'name' => $postData['name'],
            'category' => strtoupper($postData['category']),
            'type' => $postData['type'] ?? 'PERSONAL',
            'language' => $postData['language'] ?? 'es_MX',
            'whatsapp_id' => $postData['whatsapp_id'] ?? null,
            'status' => (($postData['action'] ?? 'draft') === 'submit') ? 'PENDING' : 'DRAFT',
            'rejection_reason' => $postData['rejection_reason'] ?? null,

            'header_type' => $headerType ?: null,
            'header_content' => $postData['header_content'] ?? null,
            'header_image_url' => $postData['header_image_url'] ?? null,
            'header_video_url' => $postData['header_video_url'] ?? null,
            'header_document_url' => $postData['header_document_url'] ?? null,

            'body' => $postData['body'],
            'footer' => $postData['footer'] ?? null,
            'variables' => $variables,
            'buttons' => $buttons
        ];
    }

    private function parseButtons($buttonsData): array {
        $parsedButtons = [];

        if (is_string($buttonsData)) {
            $buttonsData = json_decode($buttonsData, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new InvalidArgumentException("Invalid buttons JSON format");
            }
        }

        if (!empty($buttonsData) && is_array($buttonsData)) {
            foreach ($buttonsData as $btn) {
                if (!empty($btn['type']) && !empty($btn['text'])) {
                    $type = strtoupper(trim($btn['type']));
                    $button = [
                        'type' => $type,
                        'text' => trim($btn['text'])
                    ];

                    if ($type === 'URL') {
                        $button['url_example'] = $btn['url_example'] ?? null;
                    } elseif ($type === 'PHONE_NUMBER') {
                        $button['phone_number'] = $btn['phone_number'] ?? null;
                    } elseif ($type === 'COPY_CODE') {
                        $button['example'] = $btn['example'] ?? '';
                    } elseif ($type === 'OTP') {
                        $button['otp_type'] = $btn['otp_type'] ?? 'COPY_CODE';
                        if (!empty($btn['supported_apps'])) {
                            $button['supported_apps'] = $btn['supported_apps'];
                        }
                    } elseif ($type === 'CATALOG') {
                        // text already set
                    }

                    $parsedButtons[] = $button;
                }
            }
        }

        return $parsedButtons;
    }

    private function extractPlaceholders(string $text): array {
        preg_match_all('/\{\{\s*(\d+)\s*\}\}/', $text, $matches);
        $placeholders = $matches[1] ?? [];
        $placeholders = array_map('intval', $placeholders);
        $placeholders = array_values(array_unique($placeholders));
        sort($placeholders);
        return $placeholders;
    }

    private function normalizeTemplateVariables($variables): array {
        if (is_string($variables)) {
            $decoded = json_decode($variables, true);
            if (is_array($decoded)) {
                $variables = $decoded;
            } else {
                $variables = [];
            }
        }

        if (!is_array($variables)) {
            return [];
        }

        $normalized = [];
        foreach ($variables as $item) {
            if (is_array($item)) {
                $value = trim((string)($item['text'] ?? $item['value'] ?? ''));
            } else {
                $value = trim((string)$item);
            }

            if ($value !== '') {
                $normalized[] = $value;
            }
        }

        return array_values($normalized);
    }

    private function buildSendComponentsFromTemplate(array $template): array {
        $components = [];

        $headerType = strtoupper(trim((string)($template['header_type'] ?? '')));
        $body = (string)($template['body'] ?? '');
        $headerContent = (string)($template['header_content'] ?? '');
        $variables = $this->normalizeTemplateVariables($template['variables'] ?? []);

        $bodyPlaceholders = $this->extractPlaceholders($body);
        $headerPlaceholders = $this->extractPlaceholders($headerContent);

        if ($headerType === 'IMAGE' && !empty($template['header_image_url'])) {
            $components[] = [
                'type' => 'header',
                'parameters' => [
                    [
                        'type' => 'image',
                        'image' => [
                            'link' => $template['header_image_url']
                        ]
                    ]
                ]
            ];
        }

        if ($headerType === 'VIDEO' && !empty($template['header_video_url'])) {
            $components[] = [
                'type' => 'header',
                'parameters' => [
                    [
                        'type' => 'video',
                        'video' => [
                            'link' => $template['header_video_url']
                        ]
                    ]
                ]
            ];
        }

        if ($headerType === 'DOCUMENT' && !empty($template['header_document_url'])) {
            $components[] = [
                'type' => 'header',
                'parameters' => [
                    [
                        'type' => 'document',
                        'document' => [
                            'link' => $template['header_document_url'],
                            'filename' => basename(parse_url($template['header_document_url'], PHP_URL_PATH) ?? 'documento.pdf')
                        ]
                    ]
                ]
            ];
        }

        if ($headerType === 'TEXT' && !empty($headerPlaceholders)) {
            $headerParams = [];
            foreach ($headerPlaceholders as $index) {
                $value = $variables[$index - 1] ?? ('valor_' . $index);
                $headerParams[] = [
                    'type' => 'text',
                    'text' => $value
                ];
            }

            if (!empty($headerParams)) {
                $components[] = [
                    'type' => 'header',
                    'parameters' => $headerParams
                ];
            }
        }

        if (!empty($bodyPlaceholders)) {
            $bodyParams = [];
            foreach ($bodyPlaceholders as $index) {
                $value = $variables[$index - 1] ?? ('valor_' . $index);
                $bodyParams[] = [
                    'type' => 'text',
                    'text' => $value
                ];
            }

            if (!empty($bodyParams)) {
                $components[] = [
                    'type' => 'body',
                    'parameters' => $bodyParams
                ];
            }
        }

        return $components;
    }

    private function handlePreview() {
        if (!isset($_GET['id'])) {
            throw new Exception('ID de plantilla no especificado');
        }

        $template = TemplateMessage::getWithComponents($_GET['id']);

        if (!$template) {
            throw new Exception('Plantilla no encontrada');
        }

        $headerType = strtoupper($template['header_type'] ?? '');
        $buttons = $template['buttons'] ?? [];

        if (is_string($buttons)) {
            $decodedButtons = json_decode($buttons, true);
            if (is_array($decodedButtons)) {
                $buttons = $decodedButtons;
            } else {
                $buttons = [];
            }
        }

        echo '<div class="preview-phone" style="max-width: 380px; margin: 0 auto; background: #e5ddd5; border-radius: 22px; padding: 16px;">';
        echo '<div class="preview-bubble" style="background:#fff;border-radius:10px 10px 10px 2px;padding:12px;box-shadow:0 1px 2px rgba(0,0,0,.08);">';

        if ($headerType === 'TEXT' && !empty($template['header_content'])) {
            echo '<div style="font-size:11px;font-weight:700;color:#64748b;text-transform:uppercase;margin-bottom:6px;">Encabezado</div>';
            echo '<div style="font-weight:700;margin-bottom:10px;">' . nl2br(htmlspecialchars($template['header_content'])) . '</div>';
        } elseif ($headerType === 'IMAGE') {
            echo '<div style="background:#f1f5f9;border:1px dashed #94a3b8;border-radius:10px;padding:18px;text-align:center;color:#475569;margin-bottom:10px;">';
            echo '<div style="font-weight:700;">Imagen</div>';
            if (!empty($template['header_image_url'])) {
                echo '<div style="margin-top:10px;"><img src="' . htmlspecialchars($template['header_image_url']) . '" alt="Imagen de encabezado" style="max-width:100%;border-radius:10px;"></div>';
            }
            echo '</div>';
        } elseif ($headerType === 'VIDEO') {
            echo '<div style="background:#f1f5f9;border:1px dashed #94a3b8;border-radius:10px;padding:18px;text-align:center;color:#475569;margin-bottom:10px;">';
            echo '<div style="font-weight:700;">Video</div>';
            if (!empty($template['header_video_url'])) {
                echo '<div style="margin-top:10px;"><video controls style="max-width:100%;border-radius:10px;"><source src="' . htmlspecialchars($template['header_video_url']) . '"></video></div>';
            }
            echo '</div>';
        } elseif ($headerType === 'DOCUMENT') {
            echo '<div style="background:#f1f5f9;border:1px dashed #94a3b8;border-radius:10px;padding:18px;text-align:center;color:#475569;margin-bottom:10px;">';
            echo '<div style="font-weight:700;">Documento</div>';
            if (!empty($template['header_document_url'])) {
                echo '<div style="margin-top:10px;"><a href="' . htmlspecialchars($template['header_document_url']) . '" target="_blank" class="btn btn-sm btn-outline-primary">Ver documento</a></div>';
            }
            echo '</div>';
        }

        echo '<div style="white-space:pre-line;">' . htmlspecialchars($template['body'] ?? '') . '</div>';

        if (!empty($template['footer'])) {
            echo '<div style="font-size:12px;color:#64748b;margin-top:8px;">' . htmlspecialchars($template['footer']) . '</div>';
        }

        if (!empty($buttons) && is_array($buttons)) {
            echo '<div style="display:flex;flex-direction:column;gap:8px;margin-top:12px;">';
            foreach ($buttons as $button) {
                echo '<button type="button" class="btn btn-sm btn-outline-primary" disabled>' . htmlspecialchars($button['text'] ?? 'Botón') . '</button>';
            }
            echo '</div>';
        }

        echo '</div>';
        echo '</div>';
    }

    private function handleSubmit() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            throw new Exception('Método no permitido');
        }

        $input = json_decode(file_get_contents('php://input'), true);
        $templateId = $_POST['id'] ?? $_POST['template_id'] ?? $input['id'] ?? null;

        if (!$templateId) {
            throw new Exception('ID de plantilla requerido');
        }

        $template = TemplateMessage::getWithComponents($templateId);
        if (!$template) {
            throw new Exception('Plantilla no encontrada');
        }

        $components = [];
        $headerType = strtoupper(trim($template['header_type'] ?? ''));
        $templateName = trim($template['name'] ?? '');
        $templateLanguage = trim($template['language'] ?? '');
        $templateCategory = trim($template['category'] ?? '');

        if ($templateName === '') {
            throw new Exception('La plantilla no tiene nombre');
        }

        if ($templateLanguage === '') {
            throw new Exception('La plantilla no tiene idioma');
        }

        if ($templateCategory === '') {
            throw new Exception('La plantilla no tiene categoría');
        }

        if ($headerType === 'TEXT' && !empty($template['header_content'])) {
            $headerComponent = [
                'type' => 'HEADER',
                'format' => 'TEXT',
                'text' => $template['header_content']
            ];

            preg_match_all('/\{\{(.*?)\}\}/', $template['header_content'], $headerVars);
            if (!empty($headerVars[1])) {
                $headerExamples = array_values(array_filter(array_map('trim', $headerVars[1]), function($value) {
                    return $value !== '';
                }));

                if (!empty($headerExamples)) {
                    $headerComponent['example'] = [
                        'header_text' => $headerExamples
                    ];
                }
            }

            $components[] = $headerComponent;
        }

        if ($headerType === 'IMAGE') {
            if (empty($template['header_image_url'])) {
                throw new Exception('La plantilla tiene HEADER IMAGE pero no tiene header_image_url.');
            }

            error_log("🖼️ Procesando HEADER IMAGE con URL: " . $template['header_image_url']);

            $mediaResult = $this->whatsappService->uploadMediaForTemplate($template['header_image_url'], 'IMAGE');
            error_log("📎 Resultado IMAGE template media: " . json_encode($mediaResult, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

            $mediaHandle = $mediaResult['handle'] ?? $mediaResult['header_handle'] ?? null;

            if (empty($mediaHandle)) {
                throw new Exception("No se recibió header_handle válido para IMAGE. Meta requiere example.header_handle para plantillas multimedia.");
            }

            $components[] = [
                'type' => 'HEADER',
                'format' => 'IMAGE',
                'example' => [
                    'header_handle' => [$mediaHandle]
                ]
            ];
        }

        if ($headerType === 'VIDEO') {
            if (empty($template['header_video_url'])) {
                throw new Exception('La plantilla tiene HEADER VIDEO pero no tiene header_video_url.');
            }

            error_log("🎬 Procesando HEADER VIDEO con URL: " . $template['header_video_url']);

            $mediaResult = $this->whatsappService->uploadMediaForTemplate($template['header_video_url'], 'VIDEO');
            error_log("📎 Resultado VIDEO template media: " . json_encode($mediaResult, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

            $mediaHandle = $mediaResult['handle'] ?? $mediaResult['header_handle'] ?? null;

            if (empty($mediaHandle)) {
                throw new Exception("No se recibió header_handle válido para VIDEO. Meta requiere example.header_handle para plantillas multimedia.");
            }

            $components[] = [
                'type' => 'HEADER',
                'format' => 'VIDEO',
                'example' => [
                    'header_handle' => [$mediaHandle]
                ]
            ];
        }

        if ($headerType === 'LOCATION') {
            $components[] = [
                'type' => 'HEADER',
                'format' => 'LOCATION'
            ];
        }

        if ($headerType === 'DOCUMENT') {
            if (empty($template['header_document_url'])) {
                throw new Exception('La plantilla tiene HEADER DOCUMENT pero no tiene header_document_url.');
            }

            error_log("📄 Procesando HEADER DOCUMENT con URL: " . $template['header_document_url']);

            $mediaResult = $this->whatsappService->uploadMediaForTemplate($template['header_document_url'], 'DOCUMENT');
            error_log("📎 Resultado DOCUMENT template media: " . json_encode($mediaResult, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

            $mediaHandle = $mediaResult['handle'] ?? $mediaResult['header_handle'] ?? null;

            if (empty($mediaHandle)) {
                throw new Exception("No se recibió header_handle válido para DOCUMENT. Meta requiere example.header_handle para plantillas multimedia.");
            }

            $components[] = [
                'type' => 'HEADER',
                'format' => 'DOCUMENT',
                'example' => [
                    'header_handle' => [$mediaHandle]
                ]
            ];
        }

        if (empty($template['body'])) {
            throw new Exception('La plantilla debe tener BODY para enviarse a revisión.');
        }

        $bodyComponent = [
            'type' => 'BODY',
            'text' => $template['body']
        ];

        if (!empty($template['variables'])) {
            $variables = $template['variables'];

            if (is_string($variables)) {
                $decoded = json_decode($variables, true);
                if (is_array($decoded)) {
                    $variables = $decoded;
                }
            }

            if (is_array($variables)) {
                $bodyExamples = array_map(function ($var) {
                    return is_array($var) ? ($var['text'] ?? '') : (string)$var;
                }, $variables);

                $bodyExamples = array_values(array_filter($bodyExamples, function($value) {
                    return trim((string)$value) !== '';
                }));

                if (!empty($bodyExamples)) {
                    $bodyComponent['example'] = [
                        'body_text' => [
                            $bodyExamples
                        ]
                    ];
                }
            }
        }

        $components[] = $bodyComponent;

        if (!empty($template['footer'])) {
            $components[] = [
                'type' => 'FOOTER',
                'text' => $template['footer']
            ];
        }

        if (!empty($template['buttons'])) {
            $buttons = $template['buttons'];

            if (is_string($buttons)) {
                $decodedButtons = json_decode($buttons, true);
                if (is_array($decodedButtons)) {
                    $buttons = $decodedButtons;
                }
            }

            if (is_array($buttons) && !empty($buttons)) {
                $components[] = [
                    'type' => 'BUTTONS',
                    'buttons' => $buttons
                ];
            }
        }

        $payload = [
            'name' => $templateName,
            'language' => $templateLanguage,
            'category' => $templateCategory,
            'components' => $components,
            'allow_category_change' => true
        ];

        error_log("📤 Payload previo a submitTemplateToFacebook: " . json_encode(
            $payload,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        ));

        $result = $this->whatsappService->submitTemplateToFacebook($payload);

        if (empty($result['id'])) {
            error_log("❌ Respuesta inválida de Meta: " . json_encode($result));
            throw new Exception("Respuesta inválida de Meta: " . ($result['error']['message'] ?? 'No se recibió ID de plantilla'));
        }

        TemplateMessage::updateStatus($template['id'], 'PENDING');
        TemplateMessage::updateWhatsappId($template['id'], $result['id']);

        echo json_encode([
            'success' => true,
            'message' => 'Plantilla enviada para revisión de Facebook',
            'template_meta_id' => $result['id'],
            'template_name' => $template['name'],
            'meta_response' => $result
        ]);
    }

    private function handleDuplicate() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['success' => false, 'error' => 'Método no permitido']);
            exit;
        }

        $id = $_POST['id'] ?? $_GET['id'] ?? null;
        if (!$id) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'ID de plantilla requerido']);
            exit;
        }

        $template = TemplateMessage::getWithComponents($id);
        if (!$template) {
            http_response_code(404);
            echo json_encode(['success' => false, 'error' => 'Plantilla no encontrada']);
            exit;
        }

        $db = getDBConnection();
        $baseName = trim((string)($template['name'] ?? 'plantilla')) . ' copia';
        $candidate = $baseName;
        $suffix = 2;

        $stmt = $db->prepare("SELECT COUNT(*) FROM templates WHERE name = ?");
        while (true) {
            $stmt->execute([$candidate]);
            if ((int)$stmt->fetchColumn() === 0) {
                break;
            }
            $candidate = $baseName . ' ' . $suffix;
            $suffix++;
        }

        $payload = [
            'name' => $candidate,
            'category' => $template['category'],
            'language' => $template['language'],
            'status' => 'DRAFT',
            'type' => $template['type'] ?? 'PERSONAL',
            'whatsapp_id' => null,
            'rejection_reason' => null,
            'header_type' => $template['header_type'] ?? null,
            'header_content' => $template['header_content'] ?? null,
            'header_image_url' => $template['header_image_url'] ?? null,
            'header_video_url' => $template['header_video_url'] ?? null,
            'header_document_url' => $template['header_document_url'] ?? null,
            'body' => $template['body'] ?? null,
            'footer' => $template['footer'] ?? null,
            'variables' => $template['variables'] ?? [],
            'buttons' => $template['buttons'] ?? [],
        ];

        $created = TemplateMessage::create($payload);

        http_response_code(200);
        echo json_encode(['success' => true, 'data' => $created]);
        exit;
    }

    private function handleDelete() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['id'])) {
            throw new Exception('Solicitud inválida');
        }

        $db = getDBConnection();
        $db->beginTransaction();

        try {
            $template = TemplateMessage::getWithComponents($_POST['id']);

            // Eliminar también de Meta si tiene whatsapp_id
            if ($template && !empty($template['whatsapp_id'])) {
                try {
                    $wabaId = env('BUSINESS_ACCOUNT_ID', defined('BUSINESS_ACCOUNT_ID') ? BUSINESS_ACCOUNT_ID : '');
                    $metaUrl = "https://graph.facebook.com/" . WHATSAPP_GRAPH_VERSION . "/" . $wabaId . "/message_templates?name=" . urlencode($template['name']);
                    $ch = curl_init();
                    curl_apply_ssl($ch);
                    curl_setopt_array($ch, [
                        CURLOPT_URL => $metaUrl,
                        CURLOPT_RETURNTRANSFER => true,
                        CURLOPT_CUSTOMREQUEST => 'DELETE',
                        CURLOPT_HTTPHEADER => [
                            'Authorization: Bearer ' . (defined('WHATSAPP_ACCESS_TOKEN') ? WHATSAPP_ACCESS_TOKEN : '')
                        ],
                        CURLOPT_TIMEOUT => 30
                    ]);
                    $resp = curl_exec($ch);
                    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                    curl_close($ch);
                    error_log("Meta delete template HTTP $code: $resp");
                } catch (Exception $e) {
                    error_log("Error eliminando plantilla en Meta: " . $e->getMessage());
                }
            }

            $stmt = $db->prepare("DELETE FROM templates WHERE id = ?");
            $stmt->execute([$_POST['id']]);

            if ($template) {
                if (!empty($template['header_image_url'])) {
                    $this->deleteImageFile($template['header_image_url']);
                }
                if (!empty($template['header_video_url'])) {
                    $this->deleteImageFile($template['header_video_url']);
                }
                if (!empty($template['header_document_url'])) {
                    $this->deleteImageFile($template['header_document_url']);
                }
            }

            $db->commit();

            echo json_encode([
                'success' => true,
                'message' => 'Plantilla eliminada correctamente'
            ]);
        } catch (Exception $e) {
            $db->rollBack();
            error_log("Error al eliminar plantilla: " . $e->getMessage());
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'error' => $e->getMessage()
            ]);
        }
    }

    private function deleteImageFile(string $fileUrl): void {
        try {
            $urlParts = parse_url($fileUrl);
            $filePath = $_SERVER['DOCUMENT_ROOT'] . ($urlParts['path'] ?? '');

            if ($filePath && file_exists($filePath)) {
                unlink($filePath);
                error_log("Archivo eliminado: " . $filePath);
            }
        } catch (Exception $e) {
            error_log("Error al eliminar archivo: " . $e->getMessage());
        }
    }

    private function handleGetLabels() {
        $labels = Contact::getAllLabels();
        echo json_encode([
            'success' => true,
            'data' => $labels
        ]);
    }

    private function handleGetContactsByLabels() {
        $labelsParam = $_GET['labels'] ?? '';
        if (empty($labelsParam)) {
            echo json_encode([
                'success' => true,
                'data' => []
            ]);
            return;
        }

        $selectedLabels = explode(',', $labelsParam);
        $selectedLabels = array_map('trim', $selectedLabels);
        $selectedLabels = array_filter($selectedLabels);

        if (empty($selectedLabels)) {
            echo json_encode([
                'success' => true,
                'data' => []
            ]);
            return;
        }

        $contacts = Contact::getByLabels($selectedLabels);
        echo json_encode([
            'success' => true,
            'data' => $contacts
        ]);
    }

    private function handleCampaignsList() {
        $db = getDBConnection();
        $hasTable = $db->query("SHOW TABLES LIKE 'campaigns'")->rowCount() > 0;
        if (!$hasTable) {
            echo json_encode(['success' => false, 'error' => 'Tabla campaigns no existe. Ejecuta campaigns.sql']);
            exit;
        }
        $stmt = $db->query("
            SELECT c.*, t.header_type AS tpl_header_type, t.header_content AS tpl_header_content,
                   t.header_image_url AS tpl_header_image_url, t.header_video_url AS tpl_header_video_url,
                   t.header_document_url AS tpl_header_document_url, t.body AS tpl_body
            FROM campaigns c
            LEFT JOIN templates t ON t.id = c.template_id
            ORDER BY c.created_at DESC LIMIT 200
        ");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (function_exists('media_url_if_exists')) {
            foreach ($rows as &$row) {
                $row['tpl_header_image_url'] = media_url_if_exists($row['tpl_header_image_url'] ?? '');
            }
            unset($row);
        }
        echo json_encode(['success' => true, 'data' => $rows]);
        exit;
    }

    private function handleCampaignGet() {
        $id = $_GET['id'] ?? $_POST['id'] ?? null;
        if (!$id) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'ID requerido']);
            exit;
        }
        $db = getDBConnection();
        $this->syncCampaignRecipients($db, $id);

        $stmt = $db->prepare("
            SELECT c.*, t.header_type AS tpl_header_type, t.header_content AS tpl_header_content,
                   t.header_image_url AS tpl_header_image_url, t.header_video_url AS tpl_header_video_url,
                   t.header_document_url AS tpl_header_document_url, t.body AS tpl_body
            FROM campaigns c
            LEFT JOIN templates t ON t.id = c.template_id
            WHERE c.id = ?
        ");
        $stmt->execute([$id]);
        $campaign = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$campaign) {
            http_response_code(404);
            echo json_encode(['success' => false, 'error' => 'Campaña no encontrada']);
            exit;
        }
        if (function_exists('media_url_if_exists')) {
            $campaign['tpl_header_image_url'] = media_url_if_exists($campaign['tpl_header_image_url'] ?? '');
        }
        $stmt = $db->prepare("SELECT * FROM campaign_recipients WHERE campaign_id = ? ORDER BY sent_at ASC");
        $stmt->execute([$id]);
        $recipients = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'data' => ['campaign' => $campaign, 'recipients' => $recipients, 'synced_at' => $campaign['last_synced_at'] ?? null]]);
        exit;
    }


    /**
     * Columnas reales de una tabla (evita depender de helpers globales).
     */
    private function handleCampaignSync() {
        $id = $_GET['id'] ?? $_POST['id'] ?? null;
        if (!$id) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'ID requerido']);
            exit;
        }
        $db = getDBConnection();
        $this->syncCampaignRecipients($db, $id);

        $stmt = $db->prepare("
            SELECT c.*, t.header_type AS tpl_header_type, t.header_content AS tpl_header_content,
                   t.header_image_url AS tpl_header_image_url, t.header_video_url AS tpl_header_video_url,
                   t.header_document_url AS tpl_header_document_url, t.body AS tpl_body
            FROM campaigns c
            LEFT JOIN templates t ON t.id = c.template_id
            WHERE c.id = ?
        ");
        $stmt->execute([$id]);
        $campaign = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$campaign) {
            http_response_code(404);
            echo json_encode(['success' => false, 'error' => 'Campaña no encontrada']);
            exit;
        }
        if (function_exists('media_url_if_exists')) {
            $campaign['tpl_header_image_url'] = media_url_if_exists($campaign['tpl_header_image_url'] ?? '');
        }
        $stmt = $db->prepare("SELECT * FROM campaign_recipients WHERE campaign_id = ? ORDER BY sent_at ASC");
        $stmt->execute([$id]);
        $recipients = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'data' => ['campaign' => $campaign, 'recipients' => $recipients, 'synced_at' => $campaign['last_synced_at'] ?? null]]);
        exit;
    }

    private function tableColumns($db, $table) {
        try {
            $table = preg_replace('/[^A-Za-z0-9_]/', '', (string)$table);
            $stmt = $db->query("SHOW COLUMNS FROM `{$table}`");
            $cols = [];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $c) {
                $cols[] = $c['Field'];
            }
            return $cols;
        } catch (Exception $e) {
            return [];
        }
    }

    /**
     * Crea campaign_recipients.replied_at y campaigns.total_replied si faltan.
     */
    private function ensureCampaignTrackingColumns($db) {
        try {
            $colsRec = $this->tableColumns($db, 'campaign_recipients');
            if (!empty($colsRec) && !in_array('replied_at', $colsRec, true)) {
                $db->exec("ALTER TABLE campaign_recipients ADD COLUMN replied_at DATETIME NULL DEFAULT NULL");
            }

            $colsCamp = $this->tableColumns($db, 'campaigns');
            if (!empty($colsCamp) && !in_array('total_replied', $colsCamp, true)) {
                $db->exec("ALTER TABLE campaigns ADD COLUMN total_replied INT UNSIGNED NOT NULL DEFAULT 0");
            }
        } catch (Exception $e) {
            error_log("ensureCampaignTrackingColumns: " . $e->getMessage());
        }
    }

    /**
     * Reconcilia los estados de los recipients con los mensajes guardados (webhooks de Meta)
     * y recalcula los totales de la campaña. Guarda last_synced_at.
     */
    private function syncCampaignRecipients($db, $campaignId) {
        try {
            if (!$db) return;
            $hasCR = $db->query("SHOW TABLES LIKE 'campaign_recipients'")->rowCount() > 0;
            if (!$hasCR) return;

            $this->ensureCampaignTrackingColumns($db);

            // Reconciliar por wam_id contra la tabla messages (estados de Meta guardados por webhook)
            $colsMsg = [];
            foreach ($db->query("SHOW COLUMNS FROM messages")->fetchAll(PDO::FETCH_ASSOC) as $cc) {
                $colsMsg[] = $cc['Field'];
            }
            if (in_array('wam_id', $colsMsg, true) && in_array('status', $colsMsg, true)) {
                $recs = $db->prepare("SELECT id, wam_id, status FROM campaign_recipients WHERE campaign_id = ?");
                $recs->execute([$campaignId]);
                foreach ($recs->fetchAll(PDO::FETCH_ASSOC) as $r) {
                    if (empty($r['wam_id'])) continue;
                    $mStmt = $db->prepare("SELECT status FROM messages WHERE wam_id = ? ORDER BY updated_at DESC LIMIT 1");
                    $mStmt->execute([$r['wam_id']]);
                    $mStatus = strtolower((string)$mStmt->fetchColumn());
                    if ($mStatus === '' || $mStatus === (string)$r['status']) continue;
                    // mapear estados de messages a los de campaign_recipients
                    $mapped = $r['status'];
                    if (in_array($mStatus, ['delivered','read','clicked','failed'], true)) {
                        $mapped = $mStatus;
                    } elseif ($mStatus === 'sent') {
                        $mapped = 'sent';
                    }
                    if ($mapped !== $r['status']) {
                        $upd = "UPDATE campaign_recipients SET status = ?";
                        $params = [$mapped];
                        if ($mapped === 'delivered') { $upd .= ", delivered_at = COALESCE(delivered_at, NOW())"; }
                        if ($mapped === 'read') { $upd .= ", read_at = COALESCE(read_at, NOW())"; }
                        if ($mapped === 'clicked') { $upd .= ", clicked_at = COALESCE(clicked_at, NOW())"; }
                        if ($mapped === 'failed') { $upd .= ", error_message = COALESCE(error_message, 'Meta')" ; }
                        $upd .= " WHERE id = ?";
                        $params[] = $r['id'];
                        $db->prepare($upd)->execute($params);
                    }
                }
            }

            // Recalcular totales exactos
            $agg = $db->prepare("
                SELECT
                    COUNT(*) AS recipients,
                    SUM(CASE WHEN status IN ('sent','delivered','read','clicked') THEN 1 ELSE 0 END) AS sent,
                    SUM(CASE WHEN status IN ('delivered','read','clicked') THEN 1 ELSE 0 END) AS delivered,
                    SUM(CASE WHEN status IN ('read','clicked') THEN 1 ELSE 0 END) AS readc,
                    SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) AS failed,
                    SUM(CASE WHEN status = 'clicked' THEN 1 ELSE 0 END) AS clicked,
                    SUM(CASE WHEN replied_at IS NOT NULL THEN 1 ELSE 0 END) AS replied
                FROM campaign_recipients WHERE campaign_id = ?
            ");
            $agg->execute([$campaignId]);
            $a = $agg->fetch(PDO::FETCH_ASSOC) ?: [];
            $db->prepare("
                UPDATE campaigns SET
                    total_recipients = ?, total_sent = ?, total_delivered = ?, total_read = ?, total_failed = ?, total_clicked = ?,
                    total_replied = ?,
                    last_synced_at = NOW(), updated_at = NOW()
                WHERE id = ?
            ")->execute([
                (int)($a['recipients'] ?? 0),
                (int)($a['sent'] ?? 0),
                (int)($a['delivered'] ?? 0),
                (int)($a['readc'] ?? 0),
                (int)($a['failed'] ?? 0),
                (int)($a['clicked'] ?? 0),
                (int)($a['replied'] ?? 0),
                $campaignId
            ]);
        } catch (Exception $e) {
            error_log("syncCampaignRecipients error: " . $e->getMessage());
        }
    }

    public function handleSendTemplateToContact() {
        error_log("[handleSendTemplateToContact] >>> ¡¡¡LA FUNCIÓN SE ESTÁ EJECUTANDO!!! <<<");

        $templateId = $_POST['template_id'] ?? null;
        $contactId = $_POST['contact_id'] ?? null;

        if (!$templateId || !$contactId) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'error' => 'Faltan parámetros: template_id o contact_id.'
            ]);
            return;
        }

        $template = TemplateMessage::getWithComponents($templateId);
        if (!$template) {
            throw new Exception("Plantilla no encontrada (ID: $templateId).");
        }

        if (($template['status'] ?? '') !== 'PENDING' && ($template['status'] ?? '') !== 'APPROVED') {
            throw new Exception("La plantilla debe estar PENDIENTE o APROBADA para enviarse.");
        }

        $contactIdInt = (int)$contactId;
        $contact = Contact::getById($contactIdInt);

        if (!$contact || empty($contact['phone'])) {
            $errorMsg = !$contact ? "Contacto NO encontrado en BD" : "Contacto encontrado PERO sin número de teléfono";
            http_response_code(404);
            echo json_encode([
                'success' => false,
                'error' => "$errorMsg (ID: $contactId)."
            ]);
            return;
        }

        $toNumber = $contact['phone'];
        $components = $this->buildSendComponentsFromTemplate($template);

        // Crear/obtener campana para seguimiento
        $campaignId = null;
        try {
            $db = getDBConnection();
            $hasTable = $db->query("SHOW TABLES LIKE 'campaigns'")->rowCount() > 0;
            if ($hasTable) {
                $stmt = $db->prepare("INSERT INTO campaigns (template_id, template_name, name, created_by, total_recipients, created_at) VALUES (?, ?, ?, ?, 1, NOW())");
                $stmt->execute([$templateId, $template['name'], 'Envio a ' . ($contact['name'] ?? $toNumber), $_SESSION['user_id'] ?? null]);
                $campaignId = $db->lastInsertId();
            }
        } catch (Exception $e) {
            error_log("Error creando campana: " . $e->getMessage());
        }

        error_log("📨 Enviando plantilla a contacto:");
        error_log(" - template_id: " . $templateId);
        error_log(" - contact_id: " . $contactId);
        error_log(" - toNumber: " . $toNumber);
        error_log(" - template_name: " . ($template['name'] ?? ''));
        error_log(" - language: " . ($template['language'] ?? ''));
        error_log(" - status: " . ($template['status'] ?? ''));
        error_log(" - header_type: " . ($template['header_type'] ?? ''));
        error_log(" - header_image_url: " . ($template['header_image_url'] ?? ''));
        error_log(" - header_video_url: " . ($template['header_video_url'] ?? ''));
        error_log(" - header_document_url: " . ($template['header_document_url'] ?? ''));
        error_log(" - components: " . json_encode($components, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        try {
            $result = $this->whatsappService->sendTemplateMessage(
                $toNumber,
                $template['name'],
                $template['language'],
                $components
            );

            if (isset($result['messages'][0]['id'])) {
                $wamId = $result['messages'][0]['id'];

                // Registrar en campaign_recipients
                if ($campaignId) {
                    try {
                        $db = getDBConnection();
                        $stmt = $db->prepare("INSERT INTO campaign_recipients (campaign_id, template_id, wa_id, contact_name, wam_id, status, sent_at) VALUES (?, ?, ?, ?, ?, 'sent', NOW())");
                        $stmt->execute([$campaignId, $templateId, $toNumber, $contact['name'] ?? null, $wamId]);
                        $db->prepare("UPDATE campaigns SET total_sent = total_sent + 1, updated_at = NOW() WHERE id = ?")->execute([$campaignId]);
                    } catch (Exception $e) {
                        error_log("Error registrando recipient: " . $e->getMessage());
                    }
                }

                // Registrar el mensaje saliente para que los webhooks de Meta actualicen su estado
                try {
                    $db = getDBConnection();
                    $msgCols = $this->tableColumns($db, 'messages');
                    $fields = [];
                    $vals = [];
                    $params = [];
                    $map = [
                        'wa_id' => $toNumber,
                        'from_number' => null,
                        'body' => $template['body'] ?? ($template['name'] ?? 'Plantilla'),
                        'type' => 'template',
                        'outgoing' => 1,
                        'status' => 'sent',
                        'timestamp' => date('Y-m-d H:i:s'),
                        'created_at' => date('Y-m-d H:i:s'),
                        'updated_at' => date('Y-m-d H:i:s'),
                        'wam_id' => $wamId,
                    ];
                    foreach ($map as $f => $v) {
                        if (in_array($f, $msgCols, true)) {
                            $fields[] = $f;
                            $vals[] = '?';
                            $params[] = $v;
                        }
                    }
                    if (!empty($fields)) {
                        $sql = "INSERT INTO messages (" . implode(',', $fields) . ") VALUES (" . implode(',', $vals) . ")";
                        $db->prepare($sql)->execute($params);
                    }
                } catch (Exception $e) {
                    error_log("Error registrando mensaje saliente de campaña: " . $e->getMessage());
                }

                echo json_encode([
                    'success' => true,
                    'message' => 'Enviado OK',
                    'campaign_id' => $campaignId,
                    'meta_response' => $result
                ]);
            } else {
                $errorMessage = $result['error']['message'] ?? json_encode($result);
                error_log("Error Meta al enviar plantilla a $toNumber: $errorMessage");

                if ($campaignId) {
                    try {
                        $db = getDBConnection();
                        $stmt = $db->prepare("INSERT INTO campaign_recipients (campaign_id, template_id, wa_id, contact_name, wam_id, status, error_message, sent_at) VALUES (?, ?, ?, ?, NULL, 'failed', ?, NOW())");
                        $stmt->execute([$campaignId, $templateId, $toNumber, $contact['name'] ?? null, $errorMessage]);
                        $db->prepare("UPDATE campaigns SET total_failed = total_failed + 1, updated_at = NOW() WHERE id = ?")->execute([$campaignId]);
                    } catch (Exception $e) {
                        error_log("Error registrando recipient fallido: " . $e->getMessage());
                    }
                }

                echo json_encode([
                    'success' => false,
                    'error' => 'Error Meta: ' . $errorMessage,
                    'meta_response' => $result
                ]);
            }
        } catch (Exception $e) {
            error_log("Excepción al enviar plantilla a $toNumber: " . $e->getMessage());
            echo json_encode([
                'success' => false,
                'error' => 'Excepción: ' . $e->getMessage()
            ]);
        }
    }
}

if (isset($_GET['action'])) {
    $controller = new TemplateController();
    $controller->handleRequest();
    exit;
}
?>
