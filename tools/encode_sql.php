<?php
require __DIR__ . '/../api/sec_sql.php';

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "Este script sólo debe ejecutarse en CLI.\n");
    exit(1);
}

if ($argc < 2) {
    fwrite(STDERR, "Uso: php tools/encode_sql.php 'CONSULTA SQL'\n");
    exit(1);
}

$sql = $argv[1];
$encoded = sql_encode_once($sql);
var_export($encoded);
echo PHP_EOL;
echo "⚠️ Elimina tools/encode_sql.php después de generar las consultas.\n";
