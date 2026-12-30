<?php
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);

require_once __DIR__ . '/config/env.php';

date_default_timezone_set('America/Bogota');

if (!defined('WHATSAPP_ACCESS_TOKEN')) {
    define('WHATSAPP_ACCESS_TOKEN', (string) env('WHATSAPP_ACCESS_TOKEN', ''));
}
if (!defined('PHONE_NUMBER_ID')) {
    define('PHONE_NUMBER_ID', (string) env('PHONE_NUMBER_ID', ''));
}
if (!defined('WHATSAPP_GRAPH_VERSION')) {
    define('WHATSAPP_GRAPH_VERSION', (string) env('WHATSAPP_GRAPH_VERSION', 'v25.0'));
}

function proxyLog($message) {
    $logFile = __DIR__ . '/media-proxy-debug.log';
    $timestamp = date('Y-m-d H:i:s');
    @file_put_contents($logFile, "[$timestamp] $message" . PHP_EOL, FILE_APPEND);
}

function proxyFail($message, int $status = 500) {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success' => false,
        'error' => $message
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$mediaId = trim((string)($_GET['media_id'] ?? ''));
$directUrl = trim((string)($_GET['url'] ?? ''));

if ($mediaId === '' && $directUrl === '') {
    proxyLog("❌ Request inválido sin media_id ni url");
    proxyFail('media_id o url es requerido', 400);
}

$token = WHATSAPP_ACCESS_TOKEN;
if ($token === '') {
    proxyLog("❌ Falta WHATSAPP_ACCESS_TOKEN en la configuración");
    proxyFail('El proxy de media no tiene token configurado', 500);
}
$downloadUrl = '';

if ($directUrl !== '') {
    $downloadUrl = $directUrl;
    proxyLog("🔗 Usando URL directa recibida por query");
} else {
    $metaUrl = 'https://graph.facebook.com/' . rawurlencode(WHATSAPP_GRAPH_VERSION) . '/' . rawurlencode($mediaId) . '?phone_number_id=' . rawurlencode(PHONE_NUMBER_ID);

    $ch = curl_init();
    curl_apply_ssl($ch);
    curl_setopt_array($ch, [
        CURLOPT_URL => $metaUrl,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . $token
        ],
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_CONNECTTIMEOUT => 20,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_FOLLOWLOCATION => true
    ]);

    $metaResponse = curl_exec($ch);
    $metaHttp = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $metaError = curl_error($ch);
    curl_close($ch);

    if ($metaError) {
        proxyLog("❌ cURL metadata error media_id={$mediaId}: {$metaError}");
        proxyFail('Error consultando metadata de media', 502);
    }

    if ($metaHttp !== 200) {
        proxyLog("❌ Metadata HTTP={$metaHttp} media_id={$mediaId} response={$metaResponse}");
        proxyFail('Meta no devolvió metadata válida', 502);
    }

    $meta = json_decode($metaResponse, true);

    if (!is_array($meta) || empty($meta['url'])) {
        proxyLog("❌ Metadata inválida media_id={$mediaId} response={$metaResponse}");
        proxyFail('No se obtuvo URL de descarga', 502);
    }

    $downloadUrl = $meta['url'];
    proxyLog("✅ URL de descarga obtenida media_id={$mediaId}");
}

$headers = [
    'Authorization: Bearer ' . $token,
    'Accept: */*',
    'User-Agent: Mozilla/5.0'
];

$responseHeaders = [];
$contentType = 'application/octet-stream';
$contentLength = null;
$httpCode = 0;

$ch = curl_init();
curl_apply_ssl($ch);
curl_setopt_array($ch, [
    CURLOPT_URL => $downloadUrl,
    CURLOPT_HTTPHEADER => $headers,
    CURLOPT_SSL_VERIFYPEER => true,
    CURLOPT_CONNECTTIMEOUT => 20,
    CURLOPT_TIMEOUT => 180,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_MAXREDIRS => 10,
    CURLOPT_HEADERFUNCTION => function ($curl, $headerLine) use (&$responseHeaders, &$contentType, &$contentLength) {
        $len = strlen($headerLine);
        $header = trim($headerLine);

        if ($header === '' || strpos($header, ':') === false) {
            return $len;
        }

        [$name, $value] = explode(':', $header, 2);
        $name = strtolower(trim($name));
        $value = trim($value);

        $responseHeaders[$name] = $value;

        if ($name === 'content-type' && $value !== '') {
            $contentType = $value;
        }

        if ($name === 'content-length' && is_numeric($value)) {
            $contentLength = (int)$value;
        }

        return $len;
    },
    CURLOPT_WRITEFUNCTION => function ($curl, $chunk) {
        echo $chunk;
        flush();
        return strlen($chunk);
    }
]);

ob_start();
curl_exec($ch);
$bodyPreview = ob_get_clean();

if ($bodyPreview !== '') {
    echo $bodyPreview;
    flush();
}

$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);
curl_close($ch);

if ($curlError) {
    proxyLog("❌ cURL download error media_id={$mediaId} url={$downloadUrl} error={$curlError}");
    if (!headers_sent()) {
        proxyFail('Error descargando media desde Meta', 502);
    }
    exit;
}

if ($httpCode !== 200) {
    proxyLog("❌ Download HTTP={$httpCode} media_id={$mediaId} url={$downloadUrl}");
    if (!headers_sent()) {
        proxyFail("Meta devolvió HTTP {$httpCode}", 502);
    }
    exit;
}

if (!headers_sent()) {
    header_remove('Content-Type');
    header('Content-Type: ' . $contentType);
    header('Cache-Control: private, max-age=120');
    header('X-Proxy-Media: WhatsApp');
    if ($contentLength !== null) {
        header('Content-Length: ' . $contentLength);
    }
}

proxyLog("✅ Media servido OK media_id={$mediaId} content_type={$contentType} http={$httpCode}");
exit;
