<?php
/**
 * Configuración legacy de WhatsApp Cloud API.
 * Todos los valores se leen de variables de entorno (backend/.env).
 */
require_once __DIR__ . '/env.php';

if (!defined('WHATSAPP_TOKEN')) define('WHATSAPP_TOKEN', (string) env('WHATSAPP_ACCESS_TOKEN', ''));
if (!defined('WHATSAPP_VERIFY_TOKEN')) define('WHATSAPP_VERIFY_TOKEN', (string) env('WHATSAPP_VERIFY_TOKEN', ''));
if (!defined('WHATSAPP_APP_ID')) define('WHATSAPP_APP_ID', (string) env('APP_ID', ''));
if (!defined('WHATSAPP_PHONE_NUMBER_ID')) define('WHATSAPP_PHONE_NUMBER_ID', (string) env('PHONE_NUMBER_ID', ''));
if (!defined('WHATSAPP_API_VERSION')) define('WHATSAPP_API_VERSION', (string) env('WHATSAPP_GRAPH_VERSION', 'v25.0'));
