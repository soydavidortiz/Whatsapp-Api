<?php
/**
 * Configuración de WhatsApp Cloud API.
 * Todos los valores provienen de backend/.env (única fuente de verdad).
 */
require_once __DIR__ . '/env.php';

$graphVersion = trim((string) env('WHATSAPP_GRAPH_VERSION', 'v25.0'));
$graphVersion = ltrim($graphVersion, '/');

return [
    'api_url' => 'https://graph.facebook.com/' . $graphVersion . '/',

    // IDs
    'business_id' => (string) env('BUSINESS_ACCOUNT_ID', ''),
    'phone_number_id' => (string) env('PHONE_NUMBER_ID', ''),
    'app_id' => (string) env('APP_ID', ''),

    // Token
    'token' => (string) env('WHATSAPP_ACCESS_TOKEN', ''),

    // Secretos / configuración
    'app_secret' => (string) env('APP_SECRET', ''),
    'webhook_verify_token' => (string) env('WHATSAPP_VERIFY_TOKEN', ''),

    // Opcionales
    'timeout' => (int) env('WHATSAPP_TIMEOUT', 30),
    'verify_ssl' => (bool) env('WHATSAPP_VERIFY_SSL', true),
    'environment' => (string) env('APP_ENV', 'production'),
];
