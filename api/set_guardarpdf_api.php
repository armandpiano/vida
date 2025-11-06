<?php
require_once __DIR__ . '/auth_gate.php';
require_once __DIR__ . '/sec_sql.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-API-Timestamp, X-API-Nonce, X-API-Signature');
date_default_timezone_set('America/Mexico_City');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$deposito = 'Deposito29/';
$rutaBase = "C:/Program Files (x86)/Common Files/Aspel/Documentos digitales/" . $deposito . "Documentos/";

$gestor_db = ibase_connect(
    "localhost:C:/Program Files (x86)/Common Files/Aspel/Documentos digitales/" . $deposito . "BaseDatos/ADA_FB.fdb",
    'sysdba',
    'masterkey',
    'UTF8'
);

$payloads = require __DIR__ . '/sql_payloads.php';
$nonce = $GLOBALS['_NONCE_'] ?? '';

function sql_template(array $payloads, string $key, string $nonce, array $vars = []): string
{
    if (!isset($payloads[$key])) {
        throw new RuntimeException('Plantilla SQL no encontrada: ' . $key);
    }
    $template = sql_reveal($payloads[$key], $nonce);
    return strtr($template, $vars);
}

if (!$gestor_db) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Error de conexión: ' . ibase_errmsg(),
    ]);
    exit;
}

$CVEDoc  = $_POST['folioAda']  ?? '';
$empresa = $_POST['NMEM']      ?? '';
$accion  = strtolower(trim($_POST['accion'] ?? ''));

if ($accion === '') {
    echo json_encode(['status' => 'error', 'message' => 'Acción vacía o no enviada']);
    exit;
}

$fecha = date('Y-m-d');
$rutaCompras = $rutaBase . 'Compras/';

if ($accion === 'guardar') {
    if (!file_exists($rutaCompras) && !mkdir($rutaCompras, 0777, true)) {
        echo json_encode([
            'status' => 'error',
            'message' => 'No se pudo crear la carpeta Compras',
        ]);
        exit;
    }
}

try {
    if ($accion === 'guardar') {
        if (!isset($_FILES['pdf']) || $_FILES['pdf']['error'] !== UPLOAD_ERR_OK) {
            echo json_encode([
                'status' => 'error',
                'message' => 'No se recibió el archivo PDF o ocurrió un error en la carga',
                'error_code' => $_FILES['pdf']['error'] ?? 'no_file',
            ]);
            exit;
        }

        $nombreArchivo      = $_FILES['pdf']['name'] ?? ('Resumen_' . date('Ymd_His') . '.pdf');
        $nombreBaseArchivo  = pathinfo($nombreArchivo, PATHINFO_FILENAME);
        $nombreArchivo      = preg_replace('/[^a-zA-Z0-9_\-.]/', '_', $nombreArchivo);
        $rutaArchivo = $rutaCompras . $nombreArchivo;

        if (!move_uploaded_file($_FILES['pdf']['tmp_name'], $rutaArchivo)) {
            throw new RuntimeException('No se pudo mover el archivo al destino final');
        }

        procesarGuardadoCompleto($gestor_db, $payloads, $nonce, $empresa, $CVEDoc, $nombreArchivo, $nombreBaseArchivo, $fecha);
    } elseif ($accion === 'adjuntar') {
        $nombreArchivo = $_FILES['pdf']['name'] ?? ('Resumen_' . date('Ymd_His') . '.pdf');
        $nombreBaseArchivo = pathinfo($nombreArchivo, PATHINFO_FILENAME);
        procesarSoloConsultas($gestor_db, $payloads, $nonce, $empresa, $CVEDoc, $nombreArchivo, $nombreBaseArchivo, $fecha);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Acción no válida']);
        exit;
    }
} catch (Throwable $e) {
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage(),
    ]);
} finally {
    if ($gestor_db) {
        @ibase_close($gestor_db);
    }
}

function procesarGuardadoCompleto($gestor_db, array $payloads, string $nonce, string $empresa, string $CVEDoc, string $nombreArchivo, string $nombreBaseArchivo, string $fecha): void
{
    $empresa = (int)$empresa;

    try {
        $idEmpresaFinal = obtenerIdEmpresa($gestor_db, $payloads, $nonce, $empresa, true);

        $nuevoDocdig = obtenerSiguiente($gestor_db, $payloads, $nonce, 'pdf.doctosdig.last', 'ID_DOCTODIG');
        $sqlArchivo = sql_template($payloads, 'pdf.doctosdig.insert', $nonce, [
            '{{ID_DOCTODIG}}' => (string)$nuevoDocdig,
            '{{COMENTARIO}}' => str_replace("'", "''", $nombreBaseArchivo),
            '{{ARCHIVO}}' => str_replace("'", "''", $nombreArchivo),
            '{{FECHA}}' => $fecha,
        ]);
        ejecutar($gestor_db, $sqlArchivo, 'Error al insertar en DOCTOSDIG');

        $nuevoIdReg = obtenerSiguiente($gestor_db, $payloads, $nonce, 'pdf.registros.last', 'ID_REGISTRO');
        $variableAda = "<R arch=\"19\" cvedoc=\"" . str_replace('"', '', $CVEDoc) . "\"/>";
        $sqlRegistro = sql_template($payloads, 'pdf.registros.insert', $nonce, [
            '{{EMPRESA}}' => (string)$empresa,
            '{{ID_REGISTRO}}' => (string)$nuevoIdReg,
            '{{VARIABLE_ADA}}' => str_replace("'", "''", $variableAda),
            '{{CVEENTIDAD1}}' => str_replace("'", "''", $CVEDoc),
            '{{TIPOENTIDAD}}' => '19',
            '{{ID_EMPRESA}}' => (string)$idEmpresaFinal,
        ]);
        ejecutar($gestor_db, $sqlRegistro, 'Error al insertar en REGISTROS');

        $sqlRelacion = sql_template($payloads, 'pdf.relacion.insert', $nonce, [
            '{{ID_REGISTRO}}' => (string)$nuevoIdReg,
            '{{ID_DOCTODIG}}' => (string)$nuevoDocdig,
            '{{FECHA}}' => $fecha,
        ]);
        ejecutar($gestor_db, $sqlRelacion, 'Error al insertar en RELACION');

        $sqlRelacionDoc = sql_template($payloads, 'pdf.relacion_doc.insert', $nonce, [
            '{{ID_DOCTODIG}}' => (string)$nuevoDocdig,
            '{{ID_EMPRESA}}' => (string)$idEmpresaFinal,
        ]);
        ejecutar($gestor_db, $sqlRelacionDoc, 'Error al insertar en RELACION_DOC_EMPRESA');

        procesarTblControl($gestor_db, $payloads, $nonce);

        echo json_encode([
            'status' => 'ok',
            'message' => 'PDF guardado e inserciones completadas correctamente',
        ]);
    } catch (Throwable $e) {
        throw $e;
    }
}

function procesarSoloConsultas($gestor_db, array $payloads, string $nonce, string $empresa, string $CVEDoc, string $nombreArchivo, string $nombreBaseArchivo, string $fecha): void
{
    $empresa = (int)$empresa;

    $nuevoDocdig = obtenerSiguiente($gestor_db, $payloads, $nonce, 'pdf.doctosdig.last', 'ID_DOCTODIG');
    $sqlArchivo = sql_template($payloads, 'pdf.doctosdig.insert', $nonce, [
        '{{ID_DOCTODIG}}' => (string)$nuevoDocdig,
        '{{COMENTARIO}}' => str_replace("'", "''", $nombreBaseArchivo),
        '{{ARCHIVO}}' => str_replace("'", "''", $nombreArchivo),
        '{{FECHA}}' => $fecha,
    ]);
    ejecutar($gestor_db, $sqlArchivo, 'Error al insertar en DOCTOSDIG');

    $sqlIdRegistro = sql_template($payloads, 'pdf.registros.by_doc', $nonce, [
        '{{CVEENTIDAD1}}' => str_replace("'", "''", $CVEDoc),
    ]);
    $gestorIdRegistro = @ibase_query($gestor_db, $sqlIdRegistro);
    if ($gestorIdRegistro === false) {
        throw new RuntimeException('Error leyendo REGISTROS: ' . ibase_errmsg());
    }
    $rowidRegis = ibase_fetch_assoc($gestorIdRegistro);
    if (!$rowidRegis) {
        throw new RuntimeException('No se encontró registro con CVEENTIDAD1 = ' . $CVEDoc);
    }
    $ultimoIdReg = (int)$rowidRegis['ID_REGISTRO'];

    $sqlRelacion = sql_template($payloads, 'pdf.relacion.insert', $nonce, [
        '{{ID_REGISTRO}}' => (string)$ultimoIdReg,
        '{{ID_DOCTODIG}}' => (string)$nuevoDocdig,
        '{{FECHA}}' => $fecha,
    ]);
    ejecutar($gestor_db, $sqlRelacion, 'Error al insertar en RELACION');

    $idEmpresaFinal = obtenerIdEmpresa($gestor_db, $payloads, $nonce, $empresa, false);

    $sqlRelacionDoc = sql_template($payloads, 'pdf.relacion_doc.insert', $nonce, [
        '{{ID_DOCTODIG}}' => (string)$nuevoDocdig,
        '{{ID_EMPRESA}}' => (string)$idEmpresaFinal,
    ]);
    ejecutar($gestor_db, $sqlRelacionDoc, 'Error al insertar en RELACION_DOC_EMPRESA');

    procesarTblControl($gestor_db, $payloads, $nonce);

    echo json_encode([
        'status' => 'ok',
        'message' => 'Consultas ejecutadas correctamente (adjuntar)',
    ]);
}

function obtenerIdEmpresa($gestor_db, array $payloads, string $nonce, int $empresa, bool $crearSiNoExiste): int
{
    $sqlValidarEmpresa = sql_template($payloads, 'pdf.empresas.find', $nonce, [
        '{{NUM_EMPRESA}}' => (string)$empresa,
    ]);
    $reslValidar = @ibase_query($gestor_db, $sqlValidarEmpresa);
    if ($reslValidar === false) {
        throw new RuntimeException('Error NUM_EMPRESA EMPRESAS: ' . ibase_errmsg());
    }
    $rowVal = ibase_fetch_assoc($reslValidar);
    if ($rowVal) {
        return (int)$rowVal['ID_EMPRESA'];
    }

    if (!$crearSiNoExiste) {
        throw new RuntimeException('No se encontró empresa con NUM_EMPRESA = ' . $empresa);
    }

    $nuevoIdEmpresa = obtenerSiguiente($gestor_db, $payloads, $nonce, 'pdf.empresas.last', 'ID_EMPRESA');
    $sqlEmpresa = sql_template($payloads, 'pdf.empresas.insert', $nonce, [
        '{{ID_EMPRESA}}' => (string)$nuevoIdEmpresa,
        '{{NUM_EMPRESA}}' => (string)$empresa,
    ]);
    ejecutar($gestor_db, $sqlEmpresa, 'Error al insertar en EMPRESAS');

    return $nuevoIdEmpresa;
}

function obtenerSiguiente($gestor_db, array $payloads, string $nonce, string $key, string $campo): int
{
    $sql = sql_template($payloads, $key, $nonce);
    $result = @ibase_query($gestor_db, $sql);
    if ($result === false) {
        throw new RuntimeException('Error ejecutando ' . $key . ': ' . ibase_errmsg());
    }
    $row = ibase_fetch_assoc($result);
    $ultimo = $row ? (int)$row[$campo] : 0;
    return $ultimo + 1;
}

function procesarTblControl($gestor_db, array $payloads, string $nonce): void
{
    $sqlCheck = sql_template($payloads, 'pdf.tblcontrol.count', $nonce);
    $check = @ibase_query($gestor_db, $sqlCheck);
    if ($check === false) {
        throw new RuntimeException('Error al consultar TBLCONTROL: ' . ibase_errmsg());
    }
    $row = ibase_fetch_assoc($check);
    $total = (int)$row['TOTAL'];

    if ($total === 0) {
        ejecutar($gestor_db, sql_template($payloads, 'pdf.tblcontrol.insert1', $nonce), 'Error al insertar primer registro en TBLCONTROL');
        ejecutar($gestor_db, sql_template($payloads, 'pdf.tblcontrol.insert2', $nonce), 'Error al insertar segundo registro en TBLCONTROL');
        ibase_commit($gestor_db);
    } else {
        ejecutar($gestor_db, sql_template($payloads, 'pdf.tblcontrol.update1', $nonce), 'Error al actualizar TBLCONTROL (1)');
        ejecutar($gestor_db, sql_template($payloads, 'pdf.tblcontrol.update2', $nonce), 'Error al actualizar TBLCONTROL (2)');
        ibase_commit($gestor_db);
    }
}

function ejecutar($gestor_db, string $sql, string $mensaje): void
{
    $res = @ibase_query($gestor_db, $sql);
    if ($res === false) {
        throw new RuntimeException($mensaje . ': ' . ibase_errmsg());
    }
}
