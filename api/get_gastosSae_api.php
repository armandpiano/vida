<?php
require_once __DIR__ . '/auth_gate.php';
require_once __DIR__ . '/sec_sql.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-API-Timestamp, X-API-Nonce, X-API-Signature');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$empresa = $_POST['empresa'] ?? '';
if (!preg_match('/^[0-9A-Za-z_]+$/', $empresa)) {
    echo json_encode(['status' => 'error', 'message' => 'Empresa inválida']);
    exit;
}

$payloads = require __DIR__ . '/sql_payloads.php';
$nonce = $GLOBALS['_NONCE_'] ?? '';

require_once __DIR__ . '/conexionSae.php';

$accion  = $_POST['accion']  ?? '';
$tipo    = $_POST['tipo']    ?? '';
$esimpu  = $_POST['esimpu']  ?? '';

if ($gestor_db) {
    if ($accion === 'folioSae') {
        $filtro = "WHERE TIP_DOC = 'q'";
        if (isset($tipo) && $tipo !== '') {
            $filtro = "WHERE TIP_DOC = 'q' AND SERIE = '" . str_replace("'", "''", $tipo) . "'";
        }

        $template = sql_reveal($payloads['get.folioSae'], $nonce);
        $sql = strtr($template, [
            '{{EMPRESA}}' => $empresa,
            '{{FILTRO}}' => $filtro,
        ]);
        $gestor_sent = @ibase_query($gestor_db, $sql);
        if ($gestor_sent === false) {
            echo json_encode(['status' => 'error', 'message' => ibase_errmsg()]);
            exit;
        }
        $rows = [];
        while ($row = ibase_fetch_assoc($gestor_sent)) {
            $rows[] = $row;
        }
        $num_rows = count($rows);

        if ($num_rows > 0) {
            echo json_encode(utf8ize($rows));
        } else {
            echo json_encode([]);
        }
    } elseif ($accion === 'tipoMone') {
        $template = sql_reveal($payloads['get.tipoMone'], $nonce);
        $sql = strtr($template, ['{{EMPRESA}}' => $empresa]);
        $gestor_sent = @ibase_query($gestor_db, $sql);
        if ($gestor_sent === false) {
            echo json_encode(['status' => 'error', 'message' => ibase_errmsg()]);
            exit;
        }
        $rows = [];
        while ($row = ibase_fetch_assoc($gestor_sent)) {
            $rows[] = $row;
        }
        echo json_encode(utf8ize($rows));
    } elseif ($accion === 'tipoProdAl') {
        $template = sql_reveal($payloads['get.tipoProdAl'], $nonce);
        $sql = strtr($template, ['{{EMPRESA}}' => $empresa]);
        $gestor_sent = @ibase_query($gestor_db, $sql);
        if ($gestor_sent === false) {
            echo json_encode(['status' => 'error', 'message' => ibase_errmsg()]);
            exit;
        }
        $rows = [];
        while ($row = ibase_fetch_assoc($gestor_sent)) {
            $rows[] = $row;
        }
        echo json_encode(utf8ize($rows));
    } elseif ($accion === 'tipoProve') {
        $template = sql_reveal($payloads['get.tipoProve'], $nonce);
        $sql = strtr($template, ['{{EMPRESA}}' => $empresa]);
        $gestor_sent = @ibase_query($gestor_db, $sql);
        if ($gestor_sent === false) {
            echo json_encode(['status' => 'error', 'message' => ibase_errmsg()]);
            exit;
        }
        $rows = [];
        while ($row = ibase_fetch_assoc($gestor_sent)) {
            $rows[] = $row;
        }
        echo json_encode(utf8ize($rows));
    } elseif ($accion === 'impuestosSa') {
        $idEsqu = str_replace("'", "''", $esimpu);
        $template = sql_reveal($payloads['get.impuestosSa'], $nonce);
        $sql = strtr($template, [
            '{{EMPRESA}}' => $empresa,
            '{{ESQ}}' => $idEsqu,
        ]);
        $gestor_sent = @ibase_query($gestor_db, $sql);
        if ($gestor_sent === false) {
            echo json_encode(['status' => 'error', 'message' => ibase_errmsg()]);
            exit;
        }
        $rows = [];
        while ($row = ibase_fetch_assoc($gestor_sent)) {
            $rows[] = $row;
        }
        echo json_encode(utf8ize($rows));
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Acción no soportada']);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Connection failed']);
    exit;
}

function utf8ize($d)
{
    if (is_array($d)) {
        foreach ($d as $k => $v) {
            $d[$k] = utf8ize($v);
        }
    } elseif (is_string($d)) {
        return mb_convert_encoding($d, 'UTF-8', 'UTF-8, ISO-8859-1, Windows-1252');
    }
    return $d;
}
