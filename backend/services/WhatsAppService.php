<?php

require_once __DIR__ . '/../config/env.php';

class WhatsAppService {
    private $config;
    private $apiBaseUrl;
    private $accessToken;
    private $businessId;
    private $phoneNumberId;

    public function __construct() {
        $this->config = include(__DIR__.'/../config/whatsapp.php');
        if (!$this->config) {
            error_log("Error Crítico: No se pudo cargar el archivo de configuración de WhatsApp.");
            throw new Exception("No se pudo cargar el archivo de configuración de WhatsApp.");
        }

        $this->apiBaseUrl = rtrim($this->config['api_url'] ?? 'https://graph.facebook.com/v25.0/', '/') . '/';
        $this->accessToken = $this->config['token'] ?? '';
        $this->businessId = $this->config['business_id'] ?? '';
        $this->phoneNumberId = $this->config['phone_number_id'] ?? '';

        if (empty($this->accessToken) || empty($this->businessId) || empty($this->phoneNumberId)) {
            error_log("Error Crítico: Configuración de WhatsApp incompleta.");
            throw new Exception("Configuración de WhatsApp incompleta.");
        }
    }

    private function normalizePhone(string $phone): string {
        return preg_replace('/[^\d]/', '', $phone);
    }

    private function isValidPublicUrl(string $url): bool {
        if (empty($url)) {
            return false;
        }

        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }

        $parts = parse_url($url);
        $scheme = strtolower($parts['scheme'] ?? '');
        $host = strtolower($parts['host'] ?? '');

        if (!in_array($scheme, ['http', 'https'], true)) {
            return false;
        }

        if ($host === '' || $host === 'localhost' || $host === '127.0.0.1') {
            return false;
        }

        return true;
    }

    public function getAllTemplatesFromMeta(): array {
        try {
            $url = $this->apiBaseUrl . $this->businessId . '/message_templates?fields=id,name,status,category,language,quality_score,rejected_reason,last_updated_time,components&limit=200';
            $response = $this->makeApiCall($url, 'GET');
            return $response['data'] ?? [];
        } catch (Exception $e) {
            error_log("Error getting templates from Meta: " . $e->getMessage());
            return ['error' => $e->getMessage()];
        }
    }

    /**
     * Descarga un archivo remoto a un temporal local y devuelve metadatos útiles.
     */
    private function downloadRemoteFileToTemp(string $fileUrl, string $mediaType = 'IMAGE'): array {
        error_log("📥 Descargando archivo remoto para plantilla: $fileUrl | Tipo: $mediaType");

        $context = stream_context_create([
            'http' => [
                'timeout' => 60,
                'follow_location' => 1,
                'user_agent' => 'Mozilla/5.0 WhatsAppService/1.0'
            ],
            'https' => [
                'timeout' => 60,
                'follow_location' => 1,
                'user_agent' => 'Mozilla/5.0 WhatsAppService/1.0'
            ]
        ]);

        $fileData = @file_get_contents($fileUrl, false, $context);
        if ($fileData === false) {
            throw new Exception("No se pudo descargar el archivo desde: $fileUrl");
        }

        $path = parse_url($fileUrl, PHP_URL_PATH);
        $originalName = basename($path ?: 'archivo');
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

        $mimeType = $this->detectMimeTypeByExtension($extension, strtoupper($mediaType));
        if (!$mimeType) {
            throw new Exception("No se pudo determinar MIME para archivo: $originalName");
        }

        $tempFile = tempnam(sys_get_temp_dir(), 'wa_tpl_');
        if (!$tempFile) {
            throw new Exception("No se pudo crear archivo temporal");
        }

        if (file_put_contents($tempFile, $fileData) === false) {
            @unlink($tempFile);
            throw new Exception("No se pudo escribir el archivo temporal");
        }

        $fileSize = filesize($tempFile);
        if ($fileSize === false || $fileSize <= 0) {
            @unlink($tempFile);
            throw new Exception("El archivo temporal está vacío o no se pudo calcular su tamaño");
        }

        return [
            'temp_file' => $tempFile,
            'original_name' => $originalName,
            'extension' => $extension,
            'mime_type' => $mimeType,
            'size' => $fileSize,
            'source_url' => $fileUrl,
        ];
    }

    /**
     * Upload tradicional de media de WhatsApp.
     * Devuelve MEDIA ID para mensajes.
     */
    public function uploadMediaForMessage(string $fileUrl, string $mediaType = 'IMAGE'): array {
        error_log("📤 Subiendo media para mensaje: $fileUrl | Tipo: $mediaType");

        $fileInfo = null;

        try {
            $fileInfo = $this->downloadRemoteFileToTemp($fileUrl, $mediaType);

            $url = $this->apiBaseUrl . $this->phoneNumberId . '/media';

            $postFields = [
                'file' => new CURLFile(
                    $fileInfo['temp_file'],
                    $fileInfo['mime_type'],
                    $fileInfo['original_name']
                ),
                'messaging_product' => 'whatsapp'
            ];

            $headers = [
                'Authorization: Bearer ' . $this->accessToken
            ];

            $ch = curl_init();
            curl_apply_ssl($ch);
            curl_setopt_array($ch, [
                CURLOPT_URL => $url,
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $postFields,
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_TIMEOUT => 60,
                CURLOPT_SAFE_UPLOAD => true,
            ]);

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

            if (curl_errno($ch)) {
                $error = curl_error($ch);
                curl_close($ch);
                throw new Exception("cURL Error al subir media para mensaje: $error");
            }

            curl_close($ch);

            error_log("📡 Respuesta upload media mensaje (HTTP $httpCode): $response");

            if ($httpCode !== 200) {
                $decodedResponse = json_decode($response, true);
                $errorMessage = $decodedResponse['error']['message'] ?? "Error desconocido al subir media.";
                throw new Exception("Error HTTP $httpCode al subir media para mensaje: $errorMessage");
            }

            $result = json_decode($response, true);
            if (!$result || !isset($result['id'])) {
                throw new Exception("Respuesta inválida del upload de media para mensaje: " . json_encode($result));
            }

            return [
                'id' => $result['id'],
                'mime_type' => $fileInfo['mime_type'],
                'original_name' => $fileInfo['original_name'],
                'source_url' => $fileUrl
            ];
        } catch (Exception $e) {
            error_log("❌ Error en uploadMediaForMessage: " . $e->getMessage());
            throw $e;
        } finally {
            if ($fileInfo && !empty($fileInfo['temp_file']) && file_exists($fileInfo['temp_file'])) {
                @unlink($fileInfo['temp_file']);
            }
        }
    }

    /**
     * Llamada raw a Graph API para endpoints especiales como upload sessions.
     */
    private function makeRawApiCall(
        string $url,
        string $method = 'GET',
        array $headers = [],
        $body = null,
        bool $jsonEncodeBody = false,
        bool $returnHeaders = false
    ): array {
        $ch = curl_init();
        curl_apply_ssl($ch);

        $finalHeaders = array_merge([
            'Authorization: Bearer ' . $this->accessToken
        ], $headers);

        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 120);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $finalHeaders);
        curl_setopt($ch, CURLOPT_HEADER, $returnHeaders);

        $method = strtoupper($method);

        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, 1);
        } elseif ($method !== 'GET') {
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        }

        if ($body !== null) {
            if ($jsonEncodeBody && is_array($body)) {
                $body = json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        }

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);

        if ($curlError) {
            curl_close($ch);
            throw new Exception("cURL Error: " . $curlError);
        }

        curl_close($ch);

        $responseHeaders = '';
        $responseBody = $response;

        if ($returnHeaders) {
            $responseHeaders = substr($response, 0, $headerSize);
            $responseBody = substr($response, $headerSize);
        }

        error_log("🌐 RAW API CALL [$method] $url");
        error_log("📡 RAW API RESPONSE HTTP $httpCode: $responseBody");

        $decodedResponse = json_decode($responseBody, true);

        if ($httpCode >= 400) {
            $errorMessage = $decodedResponse['error']['message'] ?? 'Unknown API Error';
            $errorDetails = isset($decodedResponse['error']) ? print_r($decodedResponse['error'], true) : $responseBody;
            error_log("API Error Details ($httpCode): $errorDetails");
            throw new Exception("API Error ($httpCode): " . $errorMessage);
        }

        return [
            'http_code' => $httpCode,
            'headers' => $responseHeaders,
            'body_raw' => $responseBody,
            'body' => $decodedResponse ?: []
        ];
    }

    /**
     * Crea una sesión resumable upload para obtener handle multimedia para templates.
     */
    private function createTemplateMediaUploadSession(array $fileInfo): string {
        $fileName = $fileInfo['original_name'];
        $fileLength = (int)$fileInfo['size'];
        $fileType = $fileInfo['mime_type'];

        if ($fileLength <= 0) {
            throw new Exception("El tamaño del archivo para upload session no es válido");
        }

        $url = $this->apiBaseUrl . 'app/uploads';

        $payload = [
            'file_name' => $fileName,
            'file_length' => $fileLength,
            'file_type' => $fileType
        ];

        error_log("📤 Creando upload session para template media: " . json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        $response = $this->makeRawApiCall(
            $url,
            'POST',
            ['Content-Type: application/json'],
            $payload,
            true
        );

        $sessionId = $response['body']['id'] ?? null;

        if (empty($sessionId)) {
            throw new Exception("No se recibió ID de upload session desde Graph");
        }

        error_log("✅ Upload session creada: $sessionId");

        return $sessionId;
    }

    /**
     * Sube el binario a la upload session y devuelve el handle.
     * Meta normalmente devuelve el handle en el campo 'h'.
     */
    private function uploadBinaryToTemplateSession(string $uploadSessionId, array $fileInfo): string {
        $binary = @file_get_contents($fileInfo['temp_file']);
        if ($binary === false) {
            throw new Exception("No se pudo leer el archivo temporal para upload resumable");
        }

        $url = $this->apiBaseUrl . ltrim($uploadSessionId, '/');

        $headers = [
            'Content-Type: application/octet-stream',
            'file_offset: 0'
        ];

        error_log("📤 Subiendo binario a upload session: $uploadSessionId");

        $response = $this->makeRawApiCall(
            $url,
            'POST',
            $headers,
            $binary,
            false
        );

        $body = $response['body'];

        $handle = $body['h'] ?? $body['handle'] ?? null;

        if (empty($handle)) {
            throw new Exception("No se recibió header handle válido desde upload session. Respuesta: " . json_encode($body));
        }

        error_log("✅ Handle multimedia obtenido: $handle");

        return $handle;
    }

    /**
     * Flujo completo para obtener header_handle válido para templates multimedia.
     */
    public function uploadMediaForTemplate(string $fileUrl, string $mediaType = 'IMAGE'): array {
        error_log("📤 Iniciando flujo de media para plantilla: $fileUrl | Tipo: $mediaType");

        $fileInfo = null;

        try {
            $fileInfo = $this->downloadRemoteFileToTemp($fileUrl, $mediaType);

            error_log("📎 Archivo preparado para template media: " . json_encode([
                'original_name' => $fileInfo['original_name'],
                'mime_type' => $fileInfo['mime_type'],
                'size' => $fileInfo['size'],
                'source_url' => $fileInfo['source_url']
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

            $uploadSessionId = $this->createTemplateMediaUploadSession($fileInfo);
            $handle = $this->uploadBinaryToTemplateSession($uploadSessionId, $fileInfo);

            return [
                'handle' => $handle,
                'header_handle' => $handle,
                'mime_type' => $fileInfo['mime_type'],
                'original_name' => $fileInfo['original_name'],
                'source_url' => $fileUrl
            ];
        } catch (Exception $e) {
            error_log("❌ Error en uploadMediaForTemplate: " . $e->getMessage());
            throw $e;
        } finally {
            if ($fileInfo && !empty($fileInfo['temp_file']) && file_exists($fileInfo['temp_file'])) {
                @unlink($fileInfo['temp_file']);
            }
        }
    }

    private function detectMimeTypeByExtension(string $extension, string $mediaType): ?string {
        $map = [
            'IMAGE' => [
                'jpg' => 'image/jpeg',
                'jpeg' => 'image/jpeg',
                'png' => 'image/png',
                'gif' => 'image/gif',
                'webp' => 'image/webp'
            ],
            'VIDEO' => [
                'mp4' => 'video/mp4',
                '3gp' => 'video/3gpp'
            ],
            'DOCUMENT' => [
                'pdf' => 'application/pdf',
                'doc' => 'application/msword',
                'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'txt' => 'text/plain',
                'xls' => 'application/vnd.ms-excel',
                'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'ppt' => 'application/vnd.ms-powerpoint',
                'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation'
            ]
        ];

        return $map[$mediaType][$extension] ?? null;
    }

    public function submitTemplateToFacebook(array $template): array {
        $url = $this->apiBaseUrl . $this->businessId . '/message_templates';
        error_log("📤 Iniciando envío de plantilla con datos: " . json_encode($template, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        try {
            $payload = $this->buildTemplatePayload($template);
            error_log("✅ Payload construido correctamente: " . json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            return $this->makeApiCall($url, 'POST', $payload);
        } catch (InvalidArgumentException $e) {
            error_log("❌ Error construyendo payload en submitTemplateToFacebook: " . $e->getMessage());
            throw new Exception('Payload build failed: ' . $e->getMessage());
        } catch (Exception $e) {
            error_log("❌ Error en submitTemplateToFacebook: " . $e->getMessage());
            throw new Exception('API submission failed: ' . $e->getMessage());
        }
    }

    private function mapLanguageCode(string $input): string {
        $map = [
            'es' => 'es',
            'es_mx' => 'es_MX',
            'es_es' => 'es_ES',
            'en' => 'en_US',
            'en_us' => 'en_US',
            'pt' => 'pt_BR',
            'pt_br' => 'pt_BR',
            'fr' => 'fr',
            'de' => 'de'
        ];

        $clean = strtolower(trim($input));
        return $map[$clean] ?? $input;
    }

    private function buildTemplatePayload(array $template): array {
        if (empty($template['name'])) {
            throw new InvalidArgumentException("El nombre es obligatorio");
        }
        if (empty($template['language'])) {
            throw new InvalidArgumentException("El idioma es obligatorio");
        }
        if (empty($template['category'])) {
            throw new InvalidArgumentException("La categoría es obligatoria");
        }
        if (empty($template['components']) || !is_array($template['components'])) {
            throw new InvalidArgumentException("La plantilla debe tener componentes");
        }

        $payload = [
            'name' => $this->sanitizeTemplateName($template['name']),
            'language' => $this->mapLanguageCode($template['language']),
            'category' => strtoupper($template['category']),
            'allow_category_change' => true,
            'components' => []
        ];

        $hasBody = false;

        foreach ($template['components'] as $component) {
            $type = strtoupper($component['type'] ?? '');

            switch ($type) {
                case 'HEADER':
                    $format = strtoupper($component['format'] ?? 'TEXT');
                    $headerPayload = [
                        'type' => 'HEADER',
                        'format' => $format
                    ];

                    if ($format === 'TEXT') {
                        if (empty($component['text'])) {
                            throw new InvalidArgumentException("HEADER TEXT requiere text");
                        }
                        $headerPayload['text'] = $component['text'];

                        if (!empty($component['example']['header_text']) && is_array($component['example']['header_text'])) {
                            $headerPayload['example'] = [
                                'header_text' => array_values($component['example']['header_text'])
                            ];
                        }
                    } elseif (in_array($format, ['IMAGE', 'VIDEO', 'DOCUMENT'], true)) {
                        $mediaHandle = $component['example']['header_handle'][0] ?? null;
                        if (empty($mediaHandle)) {
                            throw new InvalidArgumentException("HEADER $format requiere example.header_handle");
                        }
                        $headerPayload['example'] = [
                            'header_handle' => [$mediaHandle]
                        ];
                    } elseif ($format === 'LOCATION') {
                        // LOCATION header: no example needed
                        // opcional: example con location
                        if (!empty($component['example']['location'])) {
                            $headerPayload['example'] = [
                                'location' => $component['example']['location']
                            ];
                        }
                    } else {
                        throw new InvalidArgumentException("Formato HEADER no permitido: $format");
                    }

                    $payload['components'][] = $headerPayload;
                    break;

                case 'BODY':
                    if (empty($component['text'])) {
                        throw new InvalidArgumentException("BODY requiere text");
                    }

                    $bodyPayload = [
                        'type' => 'BODY',
                        'text' => $component['text']
                    ];

                    if (!empty($component['example']['body_text'])) {
                        $bodyPayload['example'] = [
                            'body_text' => $component['example']['body_text']
                        ];
                    }

                    $payload['components'][] = $bodyPayload;
                    $hasBody = true;
                    break;

                case 'FOOTER':
                    if (!empty($component['text'])) {
                        $payload['components'][] = [
                            'type' => 'FOOTER',
                            'text' => $component['text']
                        ];
                    }
                    break;

                case 'BUTTONS':
                    $buttonsPayload = [];

                    foreach (($component['buttons'] ?? []) as $button) {
                        $buttonType = strtoupper($button['type'] ?? '');
                        $buttonText = trim($button['text'] ?? '');

                        if (!$buttonType || !$buttonText) {
                            continue;
                        }

                        $buttonPayload = [
                            'type' => $buttonType,
                            'text' => $buttonText
                        ];

                        if ($buttonType === 'URL') {
                            if (empty($button['url_example'])) {
                                throw new InvalidArgumentException("Botón URL requiere url_example");
                            }
                            $buttonPayload['url'] = $button['url_example'];
                        } elseif ($buttonType === 'PHONE_NUMBER') {
                            if (empty($button['phone_number'])) {
                                throw new InvalidArgumentException("Botón PHONE_NUMBER requiere phone_number");
                            }
                            $buttonPayload['phone_number'] = $button['phone_number'];
                        } elseif ($buttonType === 'COPY_CODE') {
                            if (empty($button['example'])) {
                                throw new InvalidArgumentException("Botón COPY_CODE requiere example");
                            }
                            $buttonPayload['example'] = $button['example'];
                        } elseif ($buttonType === 'OTP') {
                            $buttonPayload['otp_type'] = $button['otp_type'] ?? 'COPY_CODE';
                            if (!empty($button['supported_apps']) && is_array($button['supported_apps'])) {
                                $buttonPayload['supported_apps'] = $button['supported_apps'];
                            }
                        } elseif ($buttonType === 'CATALOG') {
                            // text ya está seteado
                        } elseif ($buttonType !== 'QUICK_REPLY') {
                            throw new InvalidArgumentException("Tipo de botón no permitido: $buttonType");
                        }

                        $buttonsPayload[] = $buttonPayload;
                    }

                    if (!empty($buttonsPayload)) {
                        $payload['components'][] = [
                            'type' => 'BUTTONS',
                            'buttons' => $buttonsPayload
                        ];
                    }
                    break;
            }
        }

        if (!$hasBody) {
            throw new InvalidArgumentException("Se requiere al menos un componente BODY");
        }

        return $payload;
    }

    private function makeApiCall(string $url, string $method = 'GET', ?array $payload = null): array {
        $ch = curl_init();
        curl_apply_ssl($ch);

        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $this->accessToken,
            'Content-Type: application/json'
        ]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 60);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, 1);
            if ($payload !== null) {
                $jsonPayload = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                error_log("DEBUG makeApiCall: JSON Payload enviado: " . $jsonPayload);
                curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonPayload);
            }
        } elseif ($method !== 'GET') {
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
            if ($payload !== null) {
                $jsonPayload = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                error_log("DEBUG makeApiCall [$method]: JSON Payload enviado: " . $jsonPayload);
                curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonPayload);
            }
        }

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);

        error_log("🌐 API CALL [$method] $url");
        if ($payload !== null) {
            error_log("📤 API PAYLOAD: " . json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        }
        error_log("📥 API RESPONSE HTTP $httpCode: " . $response);

        if ($curlError) {
            curl_close($ch);
            throw new Exception("cURL Error: " . $curlError);
        }

        $decodedResponse = json_decode($response, true);

        if ($httpCode >= 400) {
            $errorMessage = $decodedResponse['error']['message'] ?? 'Unknown API Error';
            $errorDetails = isset($decodedResponse['error']) ? print_r($decodedResponse['error'], true) : $response;
            curl_close($ch);
            error_log("API Error Details ($httpCode): $errorDetails");
            throw new Exception("API Error ($httpCode): " . $errorMessage);
        }

        curl_close($ch);
        return $decodedResponse ?: [];
    }

    private function sanitizeTemplateName(string $name): string {
        $sanitized = strtolower(trim($name));
        $sanitized = preg_replace('/\s+/', '_', $sanitized);
        $sanitized = preg_replace('/[^a-z0-9_]/', '', $sanitized);
        $sanitized = preg_replace('/_+/', '_', $sanitized);
        $sanitized = trim($sanitized, '_');
        return $sanitized ?: 'plantilla_sin_nombre';
    }

/*
    public function sendTemplateMessage(string $recipientPhone, string $templateName, string $languageCode, array $componentsData = []): array {
        if (empty($this->phoneNumberId)) {
            return ['error' => ['message' => 'phone_number_id no configurado.']];
        }

        $recipientPhone = $this->normalizePhone($recipientPhone);
        if ($recipientPhone === '') {
            return ['error' => ['message' => 'Número de destino inválido.']];
        }

        if (empty($templateName)) {
            return ['error' => ['message' => 'Nombre de plantilla vacío.']];
        }

        $mappedLanguageCode = $this->mapLanguageCode($languageCode);
        $url = $this->apiBaseUrl . $this->phoneNumberId . '/messages';

        $payload = [
            'messaging_product' => 'whatsapp',
            'to' => $recipientPhone,
            'type' => 'template',
            'template' => [
                'name' => $this->sanitizeTemplateName($templateName),
                'language' => [
                    'code' => $mappedLanguageCode
                ]
            ]
        ];

        if (!empty($componentsData)) {
            foreach ($componentsData as $index => $component) {
                $componentType = strtolower((string)($component['type'] ?? ''));
                if ($componentType === 'header' && !empty($component['parameters'][0]['type'])) {
                    $paramType = strtolower((string)$component['parameters'][0]['type']);

                    if (in_array($paramType, ['image', 'video', 'document'], true)) {
                        $link = $component['parameters'][0][$paramType]['link'] ?? '';
                        if (!$this->isValidPublicUrl($link)) {
                            return [
                                'error' => [
                                    'message' => "La URL pública del header $paramType no es válida: $link"
                                ]
                            ];
                        }
                    }
                }

                if ($componentType === 'body' && isset($component['parameters']) && empty($component['parameters'])) {
                    unset($componentsData[$index]);
                }
            }

            $componentsData = array_values($componentsData);

            if (!empty($componentsData)) {
                $payload['template']['components'] = $componentsData;
            }
        }

        error_log("📨 sendTemplateMessage()");
        error_log(" - recipientPhone: " . $recipientPhone);
        error_log(" - templateName: " . $templateName);
        error_log(" - sanitizedTemplateName: " . $this->sanitizeTemplateName($templateName));
        error_log(" - languageCode: " . $languageCode);
        error_log(" - mappedLanguageCode: " . $mappedLanguageCode);
        error_log(" - componentsData: " . json_encode($componentsData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        error_log(" - finalPayload: " . json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        try {
            return $this->makeApiCall($url, 'POST', $payload);
        } catch (Exception $e) {
            error_log("Error al enviar mensaje de plantilla a $recipientPhone (Template: $templateName): " . $e->getMessage());
            return [
                'error' => [
                    'message' => $e->getMessage()
                ]
            ];
        }
    }
    
  */  
  
  public function sendTemplateMessage(string $recipientPhone, string $templateName, string $languageCode, array $componentsData = []): array {
    if (empty($this->phoneNumberId)) {
        return ['error' => ['message' => 'phone_number_id no configurado.']];
    }

    $recipientPhone = preg_replace('/[^\d]/', '', $recipientPhone);
    if ($recipientPhone === '') {
        return ['error' => ['message' => 'Número de destino inválido.']];
    }

    if (empty($templateName)) {
        return ['error' => ['message' => 'Nombre de plantilla vacío.']];
    }

    $mappedLanguageCode = $this->mapLanguageCode($languageCode);
    $sanitizedTemplateName = $this->sanitizeTemplateName($templateName);
    $url = rtrim($this->apiBaseUrl, '/') . '/' . $this->phoneNumberId . '/messages';

    $cleanComponents = [];

    if (!empty($componentsData) && is_array($componentsData)) {
        foreach ($componentsData as $component) {
            if (!is_array($component)) {
                continue;
            }

            $componentType = strtolower(trim((string)($component['type'] ?? '')));
            $parameters = $component['parameters'] ?? null;

            if ($componentType === '') {
                continue;
            }

            if (in_array($componentType, ['header', 'body', 'button'], true)) {
                if (!is_array($parameters) || empty($parameters)) {
                    if ($componentType === 'body') {
                        continue;
                    }
                }
            }

            if ($componentType === 'header' && is_array($parameters) && !empty($parameters[0]['type'])) {
                $paramType = strtolower(trim((string)$parameters[0]['type']));

                if ($paramType === 'image') {
                    $link = $parameters[0]['image']['link'] ?? '';
                    if (empty($link) || !filter_var($link, FILTER_VALIDATE_URL)) {
                        return ['error' => ['message' => "Header IMAGE con URL inválida: $link"]];
                    }
                }

                if ($paramType === 'video') {
                    $link = $parameters[0]['video']['link'] ?? '';
                    if (empty($link) || !filter_var($link, FILTER_VALIDATE_URL)) {
                        return ['error' => ['message' => "Header VIDEO con URL inválida: $link"]];
                    }
                }

                if ($paramType === 'document') {
                    $link = $parameters[0]['document']['link'] ?? '';
                    if (empty($link) || !filter_var($link, FILTER_VALIDATE_URL)) {
                        return ['error' => ['message' => "Header DOCUMENT con URL inválida: $link"]];
                    }
                }
            }

            $cleanComponents[] = $component;
        }
    }

    $payload = [
        'messaging_product' => 'whatsapp',
        'to' => $recipientPhone,
        'type' => 'template',
        'template' => [
            'name' => $sanitizedTemplateName,
            'language' => [
                'code' => $mappedLanguageCode
            ]
        ]
    ];

    if (!empty($cleanComponents)) {
        $payload['template']['components'] = array_values($cleanComponents);
    }

    error_log("📨 sendTemplateMessage()");
    error_log(" - recipientPhone: " . $recipientPhone);
    error_log(" - templateName original: " . $templateName);
    error_log(" - templateName sanitized: " . $sanitizedTemplateName);
    error_log(" - languageCode original: " . $languageCode);
    error_log(" - languageCode mapped: " . $mappedLanguageCode);
    error_log(" - componentsData raw: " . json_encode($componentsData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    error_log(" - componentsData clean: " . json_encode($cleanComponents, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    error_log(" - payload final: " . json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

    try {
        $response = $this->makeApiCall($url, 'POST', $payload);

        error_log("✅ sendTemplateMessage response: " . json_encode($response, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        return $response;
    } catch (Exception $e) {
        error_log("❌ Error al enviar mensaje de plantilla a $recipientPhone (Template: $sanitizedTemplateName): " . $e->getMessage());

        return [
            'error' => [
                'message' => $e->getMessage()
            ]
        ];
    }
}

  
  
    
}

?>
