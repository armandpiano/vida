<?php
// /capex/js/api_gastos_proxy.php  (o donde lo tengas)

// === Config ===
$clientUrl = 'http://remoto.pass.com.mx:8082/api_gastos/api/'; // Opción 1: endpoint real del cliente
// $clientUrl = 'https://162.240.157.70/vps/hex_adapter/';     // Opción 2: demo hexagonal del VPS

const API_PROXY_SECRET = 'Z3nR!k9w#vP2sXq7';

$BASE = rtrim($clientUrl, '/') . '/';

// Whitelist de scripts permitidos (evita SSRF)
$ALLOW = [
  'get_gastosSae_api.php',
  'set_gatosSae_api.php',      // tal como lo llamas en tu JS
  'set_guardarpdf_api.php',
];

$path = isset($_GET['path']) ? basename($_GET['path']) : '';
if (!$path || !in_array($path, $ALLOW, true)) {
  http_response_code(400);
  echo 'Bad request';
  exit;
}

$target = $BASE . $path;

// Quitar `path` de la query para no reenviarlo al remoto
$qs = $_GET;
unset($qs['path']);
if ($_SERVER['REQUEST_METHOD'] === 'GET' && !empty($qs)) {
  $target .= (strpos($target, '?') === false ? '?' : '&') . http_build_query($qs);
}

// === cURL base ===
$ch = curl_init($target);
curl_setopt_array($ch, [
  CURLOPT_RETURNTRANSFER => true,
  CURLOPT_FOLLOWLOCATION => true,
  CURLOPT_CONNECTTIMEOUT => 10,
  CURLOPT_TIMEOUT        => 60,
  CURLOPT_HEADER         => true,  // para separar headers/status
]);

$method = $_SERVER['REQUEST_METHOD'];
$headers = ['Expect:']; // evita 100-continue
$bodyForSignature = '';

if ($method === 'POST') {
  curl_setopt($ch, CURLOPT_POST, true);

  $ct = isset($_SERVER['CONTENT_TYPE']) ? strtolower($_SERVER['CONTENT_TYPE']) : '';

  // 1) Si hay archivos, usar CURLFile (multipart/form-data)
  if (!empty($_FILES)) {
    $fields = $_POST;
    $signFields = $_POST;
    foreach ($_FILES as $k => $f) {
      if (is_array($f['name'])) {
        // múltiples archivos con el mismo nombre
        $count = count($f['name']);
        for ($i=0; $i<$count; $i++) {
          if ($f['error'][$i] === UPLOAD_ERR_OK) {
            $fields[$k."[$i]"] = new CURLFile($f['tmp_name'][$i], $f['type'][$i], $f['name'][$i]);
          }
        }
      } else {
        if ($f['error'] === UPLOAD_ERR_OK) {
          $fields[$k] = new CURLFile($f['tmp_name'], $f['type'], $f['name']);
        }
      }
    }
    curl_setopt($ch, CURLOPT_POSTFIELDS, $fields);
    $bodyForSignature = http_build_query($signFields);

  // 2) Si el cliente envía JSON, reenviar JSON crudo
  } elseif (strpos($ct, 'application/json') !== false) {
    $raw = file_get_contents('php://input');
    curl_setopt($ch, CURLOPT_POSTFIELDS, $raw);
    $headers[] = 'Content-Type: application/json';
    $bodyForSignature = $raw;

  // 3) Caso típico jQuery (x-www-form-urlencoded)
  } else {
    curl_setopt($ch, CURLOPT_POSTFIELDS, $_POST);
    // No fuerces Content-Type: cURL lo arma correcto para form-urlencode/multipart
    $bodyForSignature = http_build_query($_POST);
  }
}

$timestamp = (string)time();
$nonce = bin2hex(random_bytes(16));
$baseString = $timestamp . "\n" . $nonce . "\n" . $bodyForSignature;
$signature = base64_encode(hash_hmac('sha256', $baseString, API_PROXY_SECRET, true));

$headers[] = 'X-API-Timestamp: ' . $timestamp;
$headers[] = 'X-API-Nonce: ' . $nonce;
$headers[] = 'X-API-Signature: ' . $signature;

curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

// === Ejecutar ===
$resp = curl_exec($ch);
if ($resp === false) {
  http_response_code(502);
  echo 'Proxy error: ' . curl_error($ch);
  curl_close($ch);
  exit;
}

// Separar headers y body para replicar el status
$header_size = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
$raw_headers = substr($resp, 0, $header_size);
$body        = substr($resp, $header_size);
$status      = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

// Propagar código HTTP del remoto
http_response_code($status);

// Opcional: propaga tipo de contenido si vino del remoto
if (preg_match('/^Content-Type:\s*([^\r\n]+)/im', $raw_headers, $m)) {
  header('Content-Type: ' . trim($m[1]));
}

echo $body;
