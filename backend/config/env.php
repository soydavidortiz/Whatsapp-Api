<?php
/**
 * Cargador simple de .env
 * Prioriza variables ya definidas en entorno
 */
function loadEnv($path = null) {
    if ($path === null) {
        $path = dirname(__DIR__) . '/.env';
    }
    if (!file_exists($path) || !is_readable($path)) {
        return false;
    }
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || strpos($line, '#') === 0) {
            continue;
        }
        if (strpos($line, '=') === false) {
            continue;
        }
        list($name, $value) = explode('=', $line, 2);
        $name = trim($name);
        $value = trim($value);
        // Quitar comillas si las tiene
        if ((substr($value, 0, 1) === '"' && substr($value, -1) === '"') || 
            (substr($value, 0, 1) === "'" && substr($value, -1) === "'")) {
            $value = substr($value, 1, -1);
        }
        if (getenv($name) === false && !array_key_exists($name, $_ENV)) {
            putenv("$name=$value");
            $_ENV[$name] = $value;
            $_SERVER[$name] = $value;
        }
    }
    return true;
}

function env($key, $default = null) {
    $val = getenv($key);
    if ($val === false && isset($_ENV[$key])) {
        $val = $_ENV[$key];
    }
    if ($val === false && isset($_SERVER[$key])) {
        $val = $_SERVER[$key];
    }
    if ($val === false) {
        return $default;
    }
    $lower = strtolower($val);
    if ($lower === 'true') return true;
    if ($lower === 'false') return false;
    if ($lower === 'null') return null;
    return $val;
}

/**
 * Ruta base de la aplicación (sin dominio), calculada a partir del script actual.
 * Ej: "/whatsapp" tanto en http://localhost/whatsapp como en
 * https://yaguaricajasan.com/whatsapp. Devuelve "" si se sirve en la raíz.
 */
function app_base_path() {
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }
    if (PHP_SAPI === 'cli') {
        $cached = '';
        return $cached;
    }
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    foreach (['/frontend/', '/backend/'] as $needle) {
        $pos = strpos($script, $needle);
        if ($pos !== false) {
            $cached = rtrim(substr($script, 0, $pos), '/');
            return $cached;
        }
    }
    $cached = rtrim(str_replace('/index.php', '', $script), '/');
    return $cached;
}

/**
 * Devuelve una URL de media utilizable o cadena vacía si el archivo no existe.
 * - Reescribe rutas del propio proyecto (absolutas o relativas) a la base actual.
 * - Si el archivo local no existe, devuelve '' para evitar peticiones 404.
 * - Las URLs de otros dominios se conservan tal cual.
 */
function media_url_if_exists($url) {
    $url = trim((string) $url);
    if ($url === '') {
        return '';
    }

    $path = parse_url($url, PHP_URL_PATH);
    if (!is_string($path) || $path === '') {
        return '';
    }

    $base = rtrim(app_base_path(), '/');
    if ($base === '' || strpos($path, $base . '/') !== 0) {
        return $url;
    }

    $relative = substr($path, strlen($base));
    $projectRoot = defined('ROOT_PATH') ? ROOT_PATH : dirname(__DIR__, 2);
    $absolute = realpath($projectRoot . $relative);
    if (!$absolute || !is_file($absolute)) {
        return '';
    }

    return $base . $relative;
}

/**
 * URL base absoluta de la aplicación, respetando el host actual.
 * Permite que el mismo código funcione en localhost y en producción sin
 * cambiar el .env. APP_BASE_URL lo fuerza si está definido.
 */
function app_base_url() {
    $forced = trim((string) env('APP_BASE_URL', ''));
    if ($forced !== '') {
        // Evitar que un .env local con localhost rompa el servidor remoto.
        $forcedIsLocal = stripos($forced, '//localhost') !== false || stripos($forced, '//127.0.0.1') !== false;
        $currentHost = $_SERVER['HTTP_HOST'] ?? '';
        $currentIsLocal = stripos($currentHost, 'localhost') !== false || strpos($currentHost, '127.0.0.1') === 0;
        if (!($forcedIsLocal && !$currentIsLocal)) {
            return rtrim($forced, '/');
        }
    }
    if (PHP_SAPI === 'cli') {
        return 'http://localhost/whatsapp';
    }
    $https = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return ($https ? 'https' : 'http') . '://' . $host . app_base_path();
}

/**
 * Ruta del bundle de certificados CA usado por cURL.
 * Necesario en Windows/WAMP porque php.ini suele no traer curl.cainfo.
 * Prioriza el bundle incluido en el proyecto; si no existe, usa el de php.ini.
 */
function curl_ca_bundle_path() {
    static $path = null;
    if ($path !== null) {
        return $path;
    }
    $candidates = [
        __DIR__ . '/certs/cacert.pem',
        (string) ini_get('curl.cainfo'),
        (string) ini_get('openssl.cafile'),
    ];
    foreach ($candidates as $candidate) {
        if ($candidate !== '' && is_file($candidate)) {
            $path = $candidate;
            return $path;
        }
    }
    $path = '';
    return $path;
}

/**
 * Aplica configuración SSL segura a un handle cURL (verificación de par
 * y bundle de CAs). Debe llamarse después de curl_init().
 */
function curl_apply_ssl($ch) {
    $ca = curl_ca_bundle_path();
    if ($ca !== '') {
        curl_setopt($ch, CURLOPT_CAINFO, $ca);
    }
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
    return $ch;
}

loadEnv();
