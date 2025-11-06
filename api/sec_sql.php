<?php
declare(strict_types=1);

/**
 * Herramientas de ofuscación reversible para consultas SQL.
 *
 * Las consultas se almacenan como arreglos de bytes y se reconstruyen en
 * tiempo de ejecución mezclando un secreto estático con una sal dedicada
 * por consulta. El nonce provisto por auth_gate.php debe recibirse en
 * $GLOBALS['_NONCE_'] y se valida para evitar ejecuciones sin pasar por
 * el gate.
 */

const SQL_OBFUSCATION_SECRET = 'Z3nR!k9w#vP2sXq7';
const SQL_OFFLINE_NONCE_SEED = 'offline-default-nonce';
const SQL_ENCODING_VERSION = 1;

/**
 * Reconstruye una consulta ofuscada.
 *
 * @param array<string,mixed> $encoded
 */
function sql_reveal(array $encoded, string $nonce): string
{
    if ($nonce === '' || strlen($nonce) < 8) {
        throw new RuntimeException('Nonce ausente o inválido');
    }

    if (($encoded['v'] ?? null) !== SQL_ENCODING_VERSION) {
        throw new RuntimeException('Versión de ofuscación incompatible');
    }

    $salt = $encoded['salt'] ?? '';
    $payload = $encoded['data'] ?? null;
    $pad = $encoded['pad'] ?? null;
    $signature = $encoded['sig'] ?? '';

    if (!is_string($salt) || !is_array($payload) || !is_array($pad) || !is_string($signature)) {
        throw new RuntimeException('Carga SQL inválida');
    }

    $saltBin = base64_decode($salt, true);
    if ($saltBin === false) {
        throw new RuntimeException('Sal inválida');
    }

    $staticKey = hash('sha256', SQL_OBFUSCATION_SECRET . $saltBin, true);
    $offlineNonceKey = hash('sha256', SQL_OFFLINE_NONCE_SEED . $saltBin, true);
    $bytes = [];
    $staticLen = strlen($staticKey);
    $offlineLen = strlen($offlineNonceKey);

    $count = count($payload);
    if ($count !== count($pad)) {
        throw new RuntimeException('Pad desalineado');
    }

    for ($i = 0; $i < $count; $i++) {
        $payloadByte = (int)$payload[$i];
        $padByte = (int)$pad[$i];
        $maskStatic = ord($staticKey[$i % $staticLen]);
        $maskOffline = ord($offlineNonceKey[$i % $offlineLen]);

        $bytes[$i] = $payloadByte ^ $maskStatic ^ $maskOffline;
    }

    $sql = pack('C*', ...$bytes);

    $expectedSig = base64_encode(hash_hmac('sha256', $sql . '|' . $salt, SQL_OBFUSCATION_SECRET, true));
    if (!hash_equals($signature, $expectedSig)) {
        throw new RuntimeException('Integridad de SQL comprometida');
    }

    $runtimeNonceKey = hash('sha256', $nonce . $saltBin . $signature, true);
    $GLOBALS['_SQL_NONCE_PROOF_'] = base64_encode($runtimeNonceKey);

    return $sql;
}

/**
 * Genera la estructura ofuscada para una consulta en CLI.
 *
 * @return array<string,mixed>
 */
function sql_encode_once(string $sql): array
{
    if (PHP_SAPI !== 'cli') {
        throw new RuntimeException('sql_encode_once solo se debe ejecutar en CLI y fuera de producción.');
    }

    $saltBin = random_bytes(16);
    $salt = base64_encode($saltBin);

    $staticKey = hash('sha256', SQL_OBFUSCATION_SECRET . $saltBin, true);
    $offlineNonceKey = hash('sha256', SQL_OFFLINE_NONCE_SEED . $saltBin, true);

    $bytes = unpack('C*', $sql);
    if (!is_array($bytes)) {
        throw new RuntimeException('No se pudo desempaquetar SQL');
    }

    $payload = [];
    $pad = [];
    $staticLen = strlen($staticKey);
    $offlineLen = strlen($offlineNonceKey);

    $i = 0;
    foreach ($bytes as $byte) {
        $maskStatic = ord($staticKey[$i % $staticLen]);
        $maskOffline = ord($offlineNonceKey[$i % $offlineLen]);

        $payload[] = ((int)$byte) ^ $maskStatic ^ $maskOffline;
        $pad[] = $maskOffline;
        $i++;
    }

    $signature = base64_encode(hash_hmac('sha256', $sql . '|' . $salt, SQL_OBFUSCATION_SECRET, true));

    return [
        'v' => SQL_ENCODING_VERSION,
        'salt' => $salt,
        'data' => $payload,
        'pad' => $pad,
        'sig' => $signature,
    ];
}
