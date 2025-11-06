<?php
declare(strict_types=1);

const API_GATE_SECRET = 'Z3nR!k9w#vP2sXq7';
const API_ALLOWED_IPS = ['162.240.157.70'];
const API_ALLOWED_DRIFT = 300; // 5 minutos

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$remoteIp = $_SERVER['REMOTE_ADDR'] ?? '';
if (!in_array($remoteIp, API_ALLOWED_IPS, true)) {
    http_response_code(403);
    exit('Forbidden');
}

$headers = [];
if (function_exists('getallheaders')) {
    foreach (getallheaders() as $k => $v) {
        $headers[strtolower($k)] = $v;
    }
} else {
    foreach ($_SERVER as $k => $v) {
        if (strpos($k, 'HTTP_') === 0) {
            $name = strtolower(str_replace('_', '-', substr($k, 5)));
            $headers[$name] = $v;
        }
    }
}

$timestamp = $headers['x-api-timestamp'] ?? '';
$nonce = $headers['x-api-nonce'] ?? '';
$signature = $headers['x-api-signature'] ?? '';

$GLOBALS['_RAW_BODY_'] = file_get_contents('php://input');
$GLOBALS['_NONCE_'] = $nonce;

if ($timestamp === '' || $nonce === '' || $signature === '') {
    http_response_code(401);
    exit('Missing auth headers');
}

if (!ctype_digit($timestamp)) {
    http_response_code(401);
    exit('Invalid timestamp');
}

$timestamp = (int)$timestamp;
$now = time();
if (abs($now - $timestamp) > API_ALLOWED_DRIFT) {
    http_response_code(409);
    exit('Stale timestamp');
}

if (!preg_match('/^[A-Za-z0-9\-_=]{16,128}$/', $nonce)) {
    http_response_code(401);
    exit('Invalid nonce');
}

$cacheFile = sys_get_temp_dir() . '/api_gastos_nonce_cache.json';
$cache = [];
if (is_file($cacheFile)) {
    $raw = file_get_contents($cacheFile);
    if ($raw !== false) {
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            $cache = $decoded;
        }
    }
}

// limpiar entradas viejas
foreach ($cache as $cachedNonce => $ts) {
    if (!is_int($ts) || ($now - $ts) > API_ALLOWED_DRIFT) {
        unset($cache[$cachedNonce]);
    }
}

if (isset($cache[$nonce])) {
    http_response_code(409);
    exit('Replay detected');
}

$rawBody = $GLOBALS['_RAW_BODY_'];
if ($rawBody === '' && !empty($_POST)) {
    $rawBody = http_build_query($_POST);
}

$baseString = $timestamp . "\n" . $nonce . "\n" . $rawBody;
$expectedSignature = base64_encode(hash_hmac('sha256', $baseString, API_GATE_SECRET, true));

if (!hash_equals($expectedSignature, $signature)) {
    http_response_code(401);
    exit('Invalid signature');
}

$cache[$nonce] = $timestamp;
$encodedCache = json_encode($cache);
if ($encodedCache !== false) {
    file_put_contents($cacheFile, $encodedCache, LOCK_EX);
}
