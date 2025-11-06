<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
date_default_timezone_set('America/Mexico_City');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// ======== LECTURA UNIVERSAL DE ENTRADA ========

// 1) Leer el body crudo si viene como JSON
$raw = file_get_contents('php://input');
$data = json_decode($raw, true);

// 2) Fallback: si viene como form-data, usar $_POST
if (!$data && !empty($_POST)) {
    $data = $_POST;
}

// 3) Intentar obtener empresa desde ambos posibles niveles
$empresa = trim($data['empresa'] ?? ($_POST['empresa'] ?? ''));

if ($empresa === '') {
    echo json_encode(['status' => 'error', 'message' => 'Empresa vacía']);
    exit;
}

if (!preg_match('/^[0-9A-Za-z_]+$/', $empresa)) {
    echo json_encode(['status' => 'error', 'message' => 'Formato de empresa inválido']);
    exit;
}

include("conexionSae.php");

global $gestor_db; // Firebird

/* =========================
   TRAZA / DEBUG
   ========================= */
$TRACE = [];
$traceFile = __DIR__ . "/debug_sql.txt";

function t($msg)
{
    global $TRACE;
    $TRACE[] = "[" . date("Y-m-d H:i:s") . "] " . $msg;
}

function t_write()
{
    global $TRACE, $traceFile;
    // Append con salto de línea y separación visible
    @file_put_contents($traceFile, implode(PHP_EOL, $TRACE) . PHP_EOL . str_repeat("-", 120) . PHP_EOL, FILE_APPEND | LOCK_EX);
}

/* Wrappers para registrar y ejecutar consultas */
function fb_q($sql, $conn, $label = "FB")
{
    t("$label SQL => $sql");
    $res = @ibase_query($conn, $sql);
    if ($res === false) {
        t("$label ERROR => " . ibase_errmsg());
        // Propaga el error para que el try/catch de más arriba lo capture si quieres
        // o bien puedes lanzar die; aquí preferimos devolver false y que arriba decidan
    } else {
        t("$label OK");
    }
    return $res;
}

/* =========================
   ENTRADAS
   ========================= */
t("=== INICIO PROCESO CAPEX ===");
t("IP: " . ($_SERVER['REMOTE_ADDR'] ?? ''));
t("URL: " . ($_SERVER['REQUEST_URI'] ?? ''));
t("SESSION modulo: " . ($_POST['moduloCapex'] ?? ''));
t("SESSION nombre: " . ($_POST['nombreCapex'] ?? ''));

// Desde conexionSae.php deberían existir $empresa y $host
t("SAE empresa: " . (isset($empresa) ? $empresa : '(no definida)'));
t("SAE host: " . (isset($host) ? $host : '(no definido)'));

// POST recibido
t("POST raw (empresa): " . (isset($_POST['empresa']) ? $_POST['empresa'] : '(no enviada)'));
t("POST keys: " . implode(',', array_keys($_POST)));

$datosJson = $_POST['datos'] ?? '';
t("POST datos (len=" . strlen($datosJson) . ") => " . substr($datosJson, 0, 300) . (strlen($datosJson) > 300 ? '...' : ''));

// Validar conexión Firebird
if (!$gestor_db) {
    t("❌ Error de conexión Firebird => " . ibase_errmsg());
    t_write();
    echo json_encode([
        'status' => 'error',
        'message' => 'Error de conexión: ' . ibase_errmsg()
    ]);
    exit;
}

try {
    
    $trans = @ibase_trans($gestor_db);
    t("=== Transacción iniciada ===");
    $datos = $data['datos'] ?? [];
    if (is_string($datos)) {
        // Si viene como string JSON
        $datos = json_decode($datos, true);
    }
    $moduloCapex = $data['moduloCapex'] ?? '';
    $nombreCapex = $data['nombreCapex'] ?? '';
    $generales = $datos['generales'] ?? [];
    $partidas  = $datos['partidas']  ?? [];

        // Log de cabecera
        t("Generales: " . json_encode($generales, JSON_UNESCAPED_UNICODE));
        t("Partidas count: " . count($partidas));

        $suRefer       = $generales['suRefer'] ?? '';
        $tipoCapex     = $generales['tipoCapex'] ?? '';
        $tipoGasto     = $generales['tipoGasto'] ?? '';
        $tipoZona      = $generales['tipoZona'] ?? '';
        // $tipoSuper1    = $generales['tipoSuper1'] . " " . $generales['tipoSuper1_Nombre'] ?? '';
        $tipoSuper1    = trim(($generales['tipoSuper1'] ?? '') . ' ' . ($generales['tipoSuper1_Nombre'] ?? ''));

        $tipoTec       = $generales['tipoTec'] ?? '';
        $fechaAplicacion = $generales['fechaAplicacion'] ?? date('Y-m-d H:i:s');

        $fechaObj    = new DateTime($fechaAplicacion);
        $fechaHoraBD   = $fechaObj->format('Y-m-d 00:00:00');
        $fechaHoraBDMy = $fechaObj->format('Y-m-d H:i:s');
        $tipoProve     = $generales['tipoProve'] ?? '';

        $tipoSuper     = $generales['tipoSuper'] ?? '';
        $nombreProvedor = $generales['nombreProvedor'] ?? '';
        $folioSae      = $generales['folioSae'] ?? '';
        $folioSae2     = (int)preg_replace('/[^0-9]/', '', $folioSae);
        $folioSaeS     = $generales['folioSaeP'] ?? '';
        // Moneda y TC: si vienen vacíos, aplica defaults numéricos
        $tipoMoneda   = isset($generales['tipoMoneda']) && is_numeric($generales['tipoMoneda'])
            ? (int)$generales['tipoMoneda']
            : 1;

        $cambioMoneda = isset($generales['cambioMoneda']) && is_numeric(trim((string)$generales['cambioMoneda']))
            ? (float)$generales['cambioMoneda']
            : 1.0;

        $toneladas     = !empty($generales['toneladas'])   ? $generales['toneladas']   : '';
        $tipoProyec    = !empty($generales['tipoProyec'])  ? $generales['tipoProyec']  : '';
        $presupuesto   = !empty($generales['tipoPresu'])   ? $generales['tipoPresu']   : '';
        $garantia      = !empty($generales['garantia'])    ? $generales['garantia']    : '';
        $economico     = !empty($generales['tipoEconomi']) ? $generales['tipoEconomi'] : '';
        $incidencia    = !empty($generales['tipoInciden']) ? $generales['tipoInciden'] : '';
        $aremanto      = !empty($generales['tipoArea'])    ? $generales['tipoArea']    : '';
        $tipodepartamento  = !empty($generales['tipoDepartamento'])  ? $generales['tipoDepartamento']  : '';
        $vehiculo      = !empty($generales['tipoVehi'])    ? $generales['tipoVehi']    : '';
        $semana        = $generales['semana'] ?? '';
        $tipoGerente  = $generales['tipoGerente'] ?? '';
        $tipoVuelta   = $generales['tipoVuelta'] ?? '';
        $enviarAProveNombre = $generales['enviarAProveNombre'] ?? ($generales['enviarAProve'] ?? '');


        $subtotal      = $generales['subtotal'] ?? 0;
        $impuestos     = $generales['impuestos'] ?? 0;
        $retISR        = $generales['retISR'] ?? 0;
        $retIVA        = $generales['retIVA'] ?? 0;
        $total         = $generales['total'] ?? 0;
        $camentarioDoc = ($generales['camentarioDoc'] ?? '') . " " . $semana . "-" . $suRefer . "-" . $toneladas;
        $camentarioDoc = mb_substr($camentarioDoc, 0, 250, 'UTF-8');
        $comentario_doc_libre = $generales['comentario_doc_libre'];
        $cuadrilla = $generales['cuadrilla'];

        $tiempoinicial = $generales['tiempoinicial'] ?? date('Y-m-d H:i:s');

        // Log de algunos campos clave
        t("folioSae=$folioSae | folioSae2=$folioSae2 | folioSaeS=$folioSaeS | tipoMoneda=$tipoMoneda | cambioMoneda=$cambioMoneda");
        t("subtotal=$subtotal | impuestos=$impuestos | retISR=$retISR | retIVA=$retIVA | total=$total");
        t("comentarioDoc='$camentarioDoc' | fechaBD='$fechaHoraBD' | fechaBDMy='$fechaHoraBDMy'");


        /* =========================
           4) FIREBIRD: FOLIOSC
           ========================= */
        $sql2 = "UPDATE FOLIOSC$empresa 
                 SET ULT_DOC = '$folioSae2', FECH_ULT_DOC = '" . date('Y-m-d H:i:s') . "'
                 WHERE TIP_DOC = 'q' AND SERIE = '$folioSaeS'";
        $r2 = fb_q($sql2, $gestor_db, "FB FOLIOSC");
        if ($r2 === false) {
            throw new Exception("Error en FOLIOSC$empresa (ver traza).");
        }

        /* =========================
           5) FIREBIRD: OBS_DOCC leer último CVE_OBS
           ========================= */
        $sqlidC = "SELECT FIRST 1 CVE_OBS FROM OBS_DOCC$empresa ORDER BY CVE_OBS DESC";
        t("FB OBS_DOCC SQL => $sqlidC");
        $gestor_sent = @ibase_query($gestor_db, $sqlidC);
        if ($gestor_sent === false) {
            t("FB OBS_DOCC ERROR => " . ibase_errmsg());
            throw new Exception("Error leyendo OBS_DOCC$empresa (ver traza).");
        }
        $row = ibase_fetch_assoc($gestor_sent);
        $ultimoIdComentario = $row ? (int)$row['CVE_OBS'] : 0;
        $nuevoIdComentario  = $ultimoIdComentario + 1;
        t("OBS_DOCC ultimo=$ultimoIdComentario, nuevo=$nuevoIdComentario");

        /* =========================
           6) FIREBIRD: OBS_DOCC insertar comentario DOC (opcional)
           ========================= */
        $comentarioDocId = 'NULL';
        if (!empty($camentarioDoc)) {
            $comentarioDocId = $nuevoIdComentario;
            $sqlComentarioDoc = "INSERT INTO OBS_DOCC$empresa (CVE_OBS, STR_OBS) VALUES ($comentarioDocId, '$camentarioDoc')";
            $rObs = fb_q($sqlComentarioDoc, $gestor_db, "FB OBS_DOCC INSERT DOC");
            if ($rObs === false) {
                throw new Exception("Error OBS_DOCC$empresa insert doc (ver traza).");
            }
            $nuevoIdComentario++;
        }

        /* =========================
           7) FIREBIRD: COMPQ (ENCABEZADO)
           ========================= */
        // (pequeño ajuste: si tipoSuper viene con relleno, mejor rtrim)
        $tipoProve = rtrim($tipoProve);
        $sqlComp = "INSERT INTO COMPQ$empresa (
            TIP_DOC, CVE_DOC, CVE_CLPV, STATUS, SU_REFER,
            FECHA_DOC, FECHA_REC, FECHA_PAG, FECHA_CANCELA,
            CAN_TOT, IMP_TOT1, IMP_TOT2, IMP_TOT3, IMP_TOT4,
            IMP_TOT5, IMP_TOT6, IMP_TOT7, IMP_TOT8,
            DES_TOT, DES_FIN, TOT_IND, OBS_COND, CVE_OBS,
            NUM_ALMA, ACT_CXP, ACT_COI, ENLAZADO,
            TIP_DOC_E, NUM_MONED, TIPCAMB, NUM_PAGOS,
            FECHAELAB, SERIE, FOLIO, CTLPOL, ESCFD,
            CONTADO, BLOQ, DES_FIN_PORC, DES_TOT_PORC,
            IMPORTE, TIP_DOC_ANT, DOC_ANT, TIP_DOC_SIG,
            DOC_SIG, FORMAENVIO, METODODEPAGO
        ) VALUES (
            'q', '$folioSae', '$tipoProve', 'E', '$suRefer',
            '$fechaHoraBD', '$fechaHoraBD', '$fechaHoraBD', NULL,
            $subtotal, 0, $retISR, $retIVA, $impuestos,
            NULL, NULL, NULL, NULL,
            0, 0, 0, NULL, $comentarioDocId,
            1, 'S', 'N', 'O',
            'O', $tipoMoneda, $cambioMoneda, NULL,
            '$fechaHoraBDMy', '$folioSaeS', $folioSae2, 0, 'S',
            'N', 'N', 0, 0,
            " . ($total * $cambioMoneda) . ", '', '', NULL,
            NULL, NULL, 'PUE'
        )";


        $rComp = fb_q($sqlComp, $gestor_db, "FB COMPQ");
        if ($rComp === false) {
            throw new Exception("Error en COMPQ$empresa (ver traza).");
        }

        /* =========================
           8) FIREBIRD: PAR_COMPQ (PARTIDAS)
           ========================= */
        foreach ($partidas as $i => $p) {
            $numero   = $i + 1;
            $producto = $p['producto'] ?? '';
            $cantidad = (float)($p['cantidad'] ?? 0);
            $unidad   = $p['unidad'] ?? '';
            $comentarioPar = $p['comentario'] ?? '';
            $comentarioPar = mb_substr((string)$comentarioPar, 0, 250, 'UTF-8');

            $comentario_libre = $p['comentario_libre'] ?? '';
            // 🔹 Convierte el texto de UTF-8 (navegador) a ISO-8859-1 (ANSI de Firebird)
            $comentario_libre = iconv('UTF-8', 'ISO-8859-1//TRANSLIT//IGNORE', $comentario_libre);
            // 🔹 Escapa comillas simples para SQL
            $comentario_libre = str_replace("'", "''", $comentario_libre);
            // 🔹 Elimina saltos de línea reales para evitar ruptura en SQL
            $comentario_libre = str_replace(["\r\n", "\n", "\r"], ' ', $comentario_libre);

            $retisr   = (float)($p['retisr'] ?? 0);
            $retiva   = (float)($p['retiva'] ?? 0);
            $ivaiva   = (float)($p['ivaiva'] ?? 0);
            $subtotal2 = (float)($p['subtotal'] ?? 0);

            // FIX: nada de "$costo = $p['costo'] * $cambioMoneda = $p['cambioMoneda'];"
            $costoUnitBase        = (float)($p['costo'] ?? 0);
            $cambioMonedaPartida  = (float)($p['cambioMoneda'] ?? $cambioMoneda);
            $costo = $costoUnitBase * $cambioMonedaPartida;

            // Comentario por partida (opcional)
            $idComentPARCOM = 'NULL';
            if (!empty($comentarioPar)) {
                $idComentPARCOM = $nuevoIdComentario;
                $sqlInsertObs = "INSERT INTO OBS_DOCC$empresa (CVE_OBS, STR_OBS) VALUES ($idComentPARCOM, '$comentarioPar')";
                $rObsPar = fb_q($sqlInsertObs, $gestor_db, "FB OBS_DOCC INSERT PAR");
                if ($rObsPar === false) {
                    throw new Exception("Error OBS_DOCC$empresa partida (ver traza).");
                }
                $nuevoIdComentario++;
            }

            $sqlPartida = "INSERT INTO PAR_COMPQ$empresa (
                CVE_DOC, NUM_PAR, CVE_ART, CANT, PXR, PREC, COST, 
                IMPU1, IMPU2, IMPU3, IMPU4, IMP1APLA, IMP2APLA, IMP3APLA, IMP4APLA, 
                TOTIMP1, TOTIMP2, TOTIMP3, TOTIMP4, DESCU, ACT_INV, TIP_CAM, 
                UNI_VENTA, TIPO_ELEM, TIPO_PROD, CVE_OBS, TOT_PARTIDA
            ) VALUES (
                '$folioSae', $numero, '$producto', $cantidad, 0, $costo, $costo,
                0, $retisr, $retiva, $ivaiva, 6, 6, 6, 0,
                0, 0, 0, 0, 0, 0, $cambioMonedaPartida,
                '$unidad', 'N', 'P', $idComentPARCOM, $subtotal2
            )";

            $rPar = fb_q($sqlPartida, $gestor_db, "FB PAR_COMPQ");
            if ($rPar === false) {
                throw new Exception("Error en PAR_COMPQ$empresa (ver traza).");
            }

            $sqlPartidaLibre = "INSERT INTO PAR_COMPQ_CLIB$empresa (CLAVE_DOC, NUM_PART, CAMPLIB1) 
                                VALUES ('$folioSae', $numero, '$comentario_libre')";

            $rParLib = fb_q($sqlPartidaLibre, $gestor_db, "FB PAR_COMPQ_CLIB");

            if ($rParLib === false) {
                throw new Exception("Error en PAR_COMPQ_CLIB$empresa (ver traza).");
            }
            // if ($rParLib === false) {
            //     echo die("Error FB: " . ibase_errmsg() . "\nSQL: " . $sqlPartidaLibre);
            // }
        }

        /* =========================
           9) FIREBIRD: COMPQ_CLIB insert + update
           ========================= */
        $sql22 = "INSERT INTO COMPQ_CLIB$empresa (CLAVE_DOC) VALUES ('$folioSae')";
        $r22 = fb_q($sql22, $gestor_db, "FB COMPQ_CLIB INSERT");
        if ($r22 === false) {
            throw new Exception("Error en COMPQ_CLIB$empresa insert (ver traza).");
        }

        $queryCampos = "UPDATE COMPQ_CLIB$empresa 
                SET CAMPLIB1  = '$tipoCapex',           -- 1  Tipo de Capex
                    CAMPLIB2  = '$tipoGasto',           -- 2  Tipo de Gasto
                    CAMPLIB3  = '$fechaHoraBD',         -- 3  Fecha de Aplicación
                    CAMPLIB4  = '$tipoZona',            -- 4  Zona   (ABREV + NOMBRE)
                    CAMPLIB5  = '$tipoSuper1',          -- 5  Supervisor
                    CAMPLIB6  = '$tipoTec',             -- 6  Técnico
                    CAMPLIB7  = '$toneladas',           -- 7  Peso TN
                    CAMPLIB8  = '$tipoProyec',          -- 8  Proyecto
                    CAMPLIB9  = '$presupuesto',         -- 9  Presupuesto
                    CAMPLIB10 = '$garantia',            -- 10 Garantía
                    CAMPLIB11 = '$economico',           -- 11 No Económico
                    CAMPLIB12 = '$incidencia',          -- 12 Folio Incidencia
                    CAMPLIB13 = '$aremanto',            -- 13 Área de Manto  (⚠️ antes tenías departamento)
                    CAMPLIB14 = '$tipodepartamento',        -- 14 Departamento   (⚠️ antes tenías área)
                    CAMPLIB15 = '$vehiculo',            -- 15 Vehículo
                    CAMPLIB16 = '$nombreCapex',  -- 16 Elaboró
                    CAMPLIB17 = '$semana',              -- 17 Semana
                    CAMPLIB18 = '$tipoGerente',         -- 18 Gerente
                    CAMPLIB19 = '$tipoVuelta',          -- 19 Vuelta
                    CAMPLIB20 = '$enviarAProveNombre',  -- 20 Enviar a (nombre del proveedor)
                    CAMPLIB22 = '$cuadrilla', -- 22 Cuadrilla
                    CAMPLIB23 = '$comentario_doc_libre' -- 23 Comentario libre de mi documento
                WHERE CLAVE_DOC = '$folioSae'";

        $rCampos = fb_q($queryCampos, $gestor_db, "FB COMPQ_CLIB UPDATE");
        if ($rCampos === false) {
            throw new Exception("Error en COMPQ_CLIB$empresa update (ver traza).");
        }

        /* =========================
           10) FIREBIRD: TBLCONTROL actualizar ULT_CVE
           ========================= */
        $sqlUpd = "UPDATE TBLCONTROL$empresa
                   SET ULT_CVE = (SELECT COALESCE(MAX(CVE_OBS), 0) FROM OBS_DOCC$empresa)
                   WHERE ID_TABLA = 57";
        $rUpd = fb_q($sqlUpd, $gestor_db, "FB TBLCONTROL");
        if ($rUpd === false) {
            throw new Exception("Error al actualizar ULT_CVE (ver traza).");
        }
    
    // Todo bien
    t("=== FIN OK ===");
    t_write();

    echo json_encode([
        'status' => 'ok',
        'message' => 'Datos guardados correctamente',
    ], JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    t("EXCEPCION => " . $e->getMessage());
    t_write();
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
} finally {
    if ($gestor_db) {
        @ibase_close($gestor_db);
    }
}
