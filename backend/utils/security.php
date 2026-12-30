<?php
// backend/utils/security.php
require_once __DIR__ . '/../config/whatsapp_config.php';

function verifyWebhook(string $requestToken): bool {
    $config = include(__DIR__ . '/../config/whatsapp_config.php');
    return hash_equals($config['webhook']['verify_token'], $requestToken);
}
