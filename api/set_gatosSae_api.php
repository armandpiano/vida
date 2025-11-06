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

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);

if (!$data && !empty($_POST)) {
    $data = $_POST;
}

$empresa = trim($data['empresa'] ?? ($_POST['empresa'] ?? ''));
if ($empresa === '') {
    echo json_encode(['status' => 'error', 'message' => 'Empresa vacía']);
    exit;
}

if (!preg_match('/^[0-9A-Za-z_]+$/', $empresa)) {
    echo json_encode(['status' => 'error', 'message' => 'Formato de empresa inválido']);
    exit;
}

$payloads = require __DIR__ . '/sql_payloads.php';
$nonce = $GLOBALS['_NONCE_'] ?? '';

require_once __DIR__ . '/conexionSae.php';

global $gestor_db;

if (!$gestor_db) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Error de conexión: ' . ibase_errmsg(),
    ]);
    exit;
}

function sql_template(array $payloads, string $key, string $nonce, array $vars = []): string
{
    if (!isset($payloads[$key])) {
        throw new RuntimeException('Plantilla SQL no encontrada: ' . $key);
    }
    $template = sql_reveal($payloads[$key], $nonce);
    return strtr($template, $vars);
}

function num_str(float $value): string
{
    return rtrim(rtrim(sprintf('%.6F', $value), '0'), '.');
}

try {
    $datos = $data['datos'] ?? [];
    if (is_string($datos)) {
        $datos = json_decode($datos, true) ?: [];
    }

    $moduloCapex = $data['moduloCapex'] ?? '';
    $nombreCapex = $data['nombreCapex'] ?? '';
    $generales = $datos['generales'] ?? [];
    $partidas  = $datos['partidas']  ?? [];

    $suRefer       = $generales['suRefer'] ?? '';
    $tipoCapex     = $generales['tipoCapex'] ?? '';
    $tipoGasto     = $generales['tipoGasto'] ?? '';
    $tipoZona      = $generales['tipoZona'] ?? '';
    $tipoSuper1    = trim(($generales['tipoSuper1'] ?? '') . ' ' . ($generales['tipoSuper1_Nombre'] ?? ''));
    $tipoTec       = $generales['tipoTec'] ?? '';
    $fechaAplicacion = $generales['fechaAplicacion'] ?? date('Y-m-d H:i:s');

    $fechaObj       = new DateTime($fechaAplicacion);
    $fechaHoraBD    = $fechaObj->format('Y-m-d 00:00:00');
    $fechaHoraBDMy  = $fechaObj->format('Y-m-d H:i:s');
    $tipoProve      = rtrim($generales['tipoProve'] ?? '');
    $tipoSuper      = $generales['tipoSuper'] ?? '';
    $nombreProvedor = $generales['nombreProvedor'] ?? '';
    $folioSae       = $generales['folioSae'] ?? '';
    $folioSae2      = (int)preg_replace('/[^0-9]/', '', $folioSae);
    $folioSaeS      = $generales['folioSaeP'] ?? '';

    $tipoMoneda   = isset($generales['tipoMoneda']) && is_numeric($generales['tipoMoneda']) ? (int)$generales['tipoMoneda'] : 1;
    $cambioMoneda = isset($generales['cambioMoneda']) && is_numeric(trim((string)$generales['cambioMoneda']))
        ? (float)$generales['cambioMoneda']
        : 1.0;

    $toneladas       = $generales['toneladas'] ?? '';
    $tipoProyec      = $generales['tipoProyec'] ?? '';
    $presupuesto     = $generales['tipoPresu'] ?? '';
    $garantia        = $generales['garantia'] ?? '';
    $economico       = $generales['tipoEconomi'] ?? '';
    $incidencia      = $generales['tipoInciden'] ?? '';
    $aremanto        = $generales['tipoArea'] ?? '';
    $tipodepartamento = $generales['tipoDepartamento'] ?? '';
    $vehiculo        = $generales['tipoVehi'] ?? '';
    $semana          = $generales['semana'] ?? '';
    $tipoGerente     = $generales['tipoGerente'] ?? '';
    $tipoVuelta      = $generales['tipoVuelta'] ?? '';
    $enviarAProveNombre = $generales['enviarAProveNombre'] ?? ($generales['enviarAProve'] ?? '');
    $comentario_doc_libre = $generales['comentario_doc_libre'] ?? '';
    $cuadrilla = $generales['cuadrilla'] ?? '';

    $subtotal  = (float)($generales['subtotal'] ?? 0);
    $impuestos = (float)($generales['impuestos'] ?? 0);
    $retISR    = (float)($generales['retISR'] ?? 0);
    $retIVA    = (float)($generales['retIVA'] ?? 0);
    $total     = (float)($generales['total'] ?? 0);

    $camentarioDoc = ($generales['camentarioDoc'] ?? '') . ' ' . $semana . '-' . $suRefer . '-' . $toneladas;
    $camentarioDoc = mb_substr($camentarioDoc, 0, 250, 'UTF-8');

    $comentario_doc_libre = iconv('UTF-8', 'ISO-8859-1//TRANSLIT//IGNORE', $comentario_doc_libre);
    $comentario_doc_libre = str_replace("'", "''", $comentario_doc_libre);
    $comentario_doc_libre = str_replace(["\r\n", "\n", "\r"], ' ', $comentario_doc_libre);
    $comentario_doc_libre = substr($comentario_doc_libre, 0, 250);

    $comentario_doc = str_replace("'", "''", $camentarioDoc);

    $folioUpdate = sql_template($payloads, 'set.folios.update', $nonce, [
        '{{EMPRESA}}' => $empresa,
        '{{ULT_DOC}}' => (string)$folioSae2,
        '{{FECHA}}' => date('Y-m-d H:i:s'),
        '{{SERIE}}' => str_replace("'", "''", $folioSaeS),
    ]);
    $r2 = @ibase_query($gestor_db, $folioUpdate);
    if ($r2 === false) {
        throw new RuntimeException('Error en FOLIOSC: ' . ibase_errmsg());
    }

    $sqlidC = sql_template($payloads, 'set.obs.last', $nonce, ['{{EMPRESA}}' => $empresa]);
    $gestor_sent = @ibase_query($gestor_db, $sqlidC);
    if ($gestor_sent === false) {
        throw new RuntimeException('Error leyendo OBS_DOCC: ' . ibase_errmsg());
    }
    $row = ibase_fetch_assoc($gestor_sent);
    $ultimoIdComentario = $row ? (int)$row['CVE_OBS'] : 0;
    $nuevoIdComentario  = $ultimoIdComentario + 1;

    $comentarioDocId = 'NULL';
    if (trim($camentarioDoc) !== '') {
        $comentarioDocId = (string)$nuevoIdComentario;
        $sqlComentarioDoc = sql_template($payloads, 'set.obs.insert', $nonce, [
            '{{EMPRESA}}' => $empresa,
            '{{CVE_OBS}}' => $comentarioDocId,
            '{{STR_OBS}}' => $comentario_doc,
        ]);
        $rObs = @ibase_query($gestor_db, $sqlComentarioDoc);
        if ($rObs === false) {
            throw new RuntimeException('Error insertando OBS_DOCC documento: ' . ibase_errmsg());
        }
        $nuevoIdComentario++;
    }

    $importeConvertido = $total * $cambioMoneda;

    $sqlComp = sql_template($payloads, 'set.compq.insert', $nonce, [
        '{{EMPRESA}}' => $empresa,
        '{{CVE_DOC}}' => str_replace("'", "''", $folioSae),
        '{{CVE_CLPV}}' => str_replace("'", "''", $tipoProve),
        '{{SU_REFER}}' => str_replace("'", "''", $suRefer),
        '{{FECHA_DOC}}' => $fechaHoraBD,
        '{{FECHA_REC}}' => $fechaHoraBD,
        '{{FECHA_PAG}}' => $fechaHoraBD,
        '{{FECHA_CANCELA}}' => 'NULL',
        '{{CAN_TOT}}' => num_str($subtotal),
        '{{IMP_TOT1}}' => '0',
        '{{IMP_TOT2}}' => num_str($retISR),
        '{{IMP_TOT3}}' => num_str($retIVA),
        '{{IMP_TOT4}}' => num_str($impuestos),
        '{{IMP_TOT5}}' => 'NULL',
        '{{IMP_TOT6}}' => 'NULL',
        '{{IMP_TOT7}}' => 'NULL',
        '{{IMP_TOT8}}' => 'NULL',
        '{{DES_TOT}}' => '0',
        '{{DES_FIN}}' => '0',
        '{{TOT_IND}}' => '0',
        '{{OBS_COND}}' => 'NULL',
        '{{CVE_OBS}}' => $comentarioDocId,
        '{{NUM_ALMA}}' => '1',
        '{{ACT_CXP}}' => 'S',
        '{{ACT_COI}}' => 'N',
        '{{ENLAZADO}}' => 'O',
        '{{TIP_DOC_E}}' => 'O',
        '{{NUM_MONED}}' => (string)$tipoMoneda,
        '{{TIPCAMB}}' => num_str($cambioMoneda),
        '{{NUM_PAGOS}}' => 'NULL',
        '{{FECHAELAB}}' => $fechaHoraBDMy,
        '{{SERIE}}' => str_replace("'", "''", $folioSaeS),
        '{{FOLIO}}' => (string)$folioSae2,
        '{{CTLPOL}}' => '0',
        '{{ESCFD}}' => 'S',
        '{{CONTADO}}' => 'N',
        '{{BLOQ}}' => 'N',
        '{{DES_FIN_PORC}}' => '0',
        '{{DES_TOT_PORC}}' => '0',
        '{{IMPORTE}}' => num_str($importeConvertido),
        '{{TIP_DOC_ANT}}' => '',
        '{{DOC_ANT}}' => '',
        '{{TIP_DOC_SIG}}' => 'NULL',
        '{{DOC_SIG}}' => 'NULL',
        '{{FORMAENVIO}}' => 'NULL',
        '{{METODODEPAGO}}' => 'PUE',
    ]);

    $rComp = @ibase_query($gestor_db, $sqlComp);
    if ($rComp === false) {
        throw new RuntimeException('Error insertando COMPQ: ' . ibase_errmsg());
    }

    foreach ($partidas as $i => $p) {
        $numero   = $i + 1;
        $producto = $p['producto'] ?? '';
        $cantidad = (float)($p['cantidad'] ?? 0);
        $unidad   = $p['unidad'] ?? '';
        $comentarioPar = $p['comentario'] ?? '';
        $comentarioPar = mb_substr((string)$comentarioPar, 0, 250, 'UTF-8');

        $comentario_libre = $p['comentario_libre'] ?? '';
        $comentario_libre = iconv('UTF-8', 'ISO-8859-1//TRANSLIT//IGNORE', $comentario_libre);
        $comentario_libre = str_replace("'", "''", $comentario_libre);
        $comentario_libre = str_replace(["\r\n", "\n", "\r"], ' ', $comentario_libre);
        $comentario_libre = mb_substr($comentario_libre, 0, 250, 'UTF-8');

        $retisr   = (float)($p['retisr'] ?? 0);
        $retiva   = (float)($p['retiva'] ?? 0);
        $ivaiva   = (float)($p['ivaiva'] ?? 0);
        $subtotal2 = (float)($p['subtotal'] ?? 0);
        $costoUnitBase        = (float)($p['costo'] ?? 0);
        $cambioMonedaPartida  = (float)($p['cambioMoneda'] ?? $cambioMoneda);
        $costo = $costoUnitBase * $cambioMonedaPartida;

        $idComentPARCOM = 'NULL';
        if (!empty($comentarioPar)) {
            $comentarioPartida = str_replace("'", "''", $comentarioPar);
            $idComentPARCOM = (string)$nuevoIdComentario;
            $sqlInsertObs = sql_template($payloads, 'set.obs.insert', $nonce, [
                '{{EMPRESA}}' => $empresa,
                '{{CVE_OBS}}' => $idComentPARCOM,
                '{{STR_OBS}}' => $comentarioPartida,
            ]);
            $rObsPar = @ibase_query($gestor_db, $sqlInsertObs);
            if ($rObsPar === false) {
                throw new RuntimeException('Error insertando OBS_DOCC partida: ' . ibase_errmsg());
            }
            $nuevoIdComentario++;
        }

        $sqlPartida = sql_template($payloads, 'set.par_compq.insert', $nonce, [
            '{{EMPRESA}}' => $empresa,
            '{{CVE_DOC}}' => str_replace("'", "''", $folioSae),
            '{{NUM_PAR}}' => (string)$numero,
            '{{CVE_ART}}' => str_replace("'", "''", $producto),
            '{{CANT}}' => num_str($cantidad),
            '{{PREC}}' => num_str($costo),
            '{{COST}}' => num_str($costo),
            '{{IMPU1}}' => '0',
            '{{IMPU2}}' => num_str($retisr),
            '{{IMPU3}}' => num_str($retiva),
            '{{IMPU4}}' => num_str($ivaiva),
            '{{IMP1APLA}}' => '6',
            '{{IMP2APLA}}' => '6',
            '{{IMP3APLA}}' => '6',
            '{{IMP4APLA}}' => '0',
            '{{TOTIMP1}}' => '0',
            '{{TOTIMP2}}' => '0',
            '{{TOTIMP3}}' => '0',
            '{{TOTIMP4}}' => '0',
            '{{DESCU}}' => '0',
            '{{ACT_INV}}' => '0',
            '{{TIP_CAM}}' => num_str($cambioMonedaPartida),
            '{{UNI_VENTA}}' => str_replace("'", "''", $unidad),
            '{{TIPO_ELEM}}' => 'N',
            '{{TIPO_PROD}}' => 'P',
            '{{CVE_OBS}}' => $idComentPARCOM,
            '{{TOT_PARTIDA}}' => num_str($subtotal2),
        ]);

        $rPar = @ibase_query($gestor_db, $sqlPartida);
        if ($rPar === false) {
            throw new RuntimeException('Error insertando PAR_COMPQ: ' . ibase_errmsg());
        }

        $sqlPartidaLibre = sql_template($payloads, 'set.par_compq_clib.insert', $nonce, [
            '{{EMPRESA}}' => $empresa,
            '{{CLAVE_DOC}}' => str_replace("'", "''", $folioSae),
            '{{NUM_PART}}' => (string)$numero,
            '{{CAMPLIB1}}' => $comentario_libre,
        ]);

        $rParLib = @ibase_query($gestor_db, $sqlPartidaLibre);
        if ($rParLib === false) {
            throw new RuntimeException('Error insertando PAR_COMPQ_CLIB: ' . ibase_errmsg());
        }
    }

    $sql22 = sql_template($payloads, 'set.compq_clib.insert', $nonce, [
        '{{EMPRESA}}' => $empresa,
        '{{CLAVE_DOC}}' => str_replace("'", "''", $folioSae),
    ]);
    $r22 = @ibase_query($gestor_db, $sql22);
    if ($r22 === false) {
        throw new RuntimeException('Error insertando COMPQ_CLIB: ' . ibase_errmsg());
    }

    $sqlUpdateClib = sql_template($payloads, 'set.compq_clib.update', $nonce, [
        '{{EMPRESA}}' => $empresa,
        '{{CLAVE_DOC}}' => str_replace("'", "''", $folioSae),
        '{{CAMPLIB1}}' => str_replace("'", "''", $tipoCapex),
        '{{CAMPLIB2}}' => str_replace("'", "''", $tipoGasto),
        '{{CAMPLIB3}}' => $fechaHoraBD,
        '{{CAMPLIB4}}' => str_replace("'", "''", $tipoZona),
        '{{CAMPLIB5}}' => str_replace("'", "''", $tipoSuper1),
        '{{CAMPLIB6}}' => str_replace("'", "''", $tipoTec),
        '{{CAMPLIB7}}' => str_replace("'", "''", (string)$toneladas),
        '{{CAMPLIB8}}' => str_replace("'", "''", $tipoProyec),
        '{{CAMPLIB9}}' => str_replace("'", "''", $presupuesto),
        '{{CAMPLIB10}}' => str_replace("'", "''", $garantia),
        '{{CAMPLIB11}}' => str_replace("'", "''", $economico),
        '{{CAMPLIB12}}' => str_replace("'", "''", $incidencia),
        '{{CAMPLIB13}}' => str_replace("'", "''", $aremanto),
        '{{CAMPLIB14}}' => str_replace("'", "''", $tipodepartamento),
        '{{CAMPLIB15}}' => str_replace("'", "''", $vehiculo),
        '{{CAMPLIB16}}' => str_replace("'", "''", $nombreCapex),
        '{{CAMPLIB17}}' => str_replace("'", "''", $semana),
        '{{CAMPLIB18}}' => str_replace("'", "''", $tipoGerente),
        '{{CAMPLIB19}}' => str_replace("'", "''", $tipoVuelta),
        '{{CAMPLIB20}}' => str_replace("'", "''", $enviarAProveNombre),
        '{{CAMPLIB22}}' => str_replace("'", "''", $cuadrilla),
        '{{CAMPLIB23}}' => $comentario_doc_libre,
    ]);

    $rCampos = @ibase_query($gestor_db, $sqlUpdateClib);
    if ($rCampos === false) {
        throw new RuntimeException('Error actualizando COMPQ_CLIB: ' . ibase_errmsg());
    }

    $sqlUpd = sql_template($payloads, 'set.tblcontrol.update', $nonce, ['{{EMPRESA}}' => $empresa]);
    $rUpd = @ibase_query($gestor_db, $sqlUpd);
    if ($rUpd === false) {
        throw new RuntimeException('Error actualizando TBLCONTROL: ' . ibase_errmsg());
    }

    echo json_encode([
        'status' => 'ok',
        'message' => 'Datos guardados correctamente',
    ], JSON_UNESCAPED_UNICODE);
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
