<?php
// modelos_sae/guardar_pdf.php 
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
date_default_timezone_set('America/Mexico_City');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$deposito = 'Deposito29/';
// === Ruta base principal ===
$rutaBase = "C:/Program Files (x86)/Common Files/Aspel/Documentos digitales/" . $deposito . "Documentos/";
// $rutaBase = "C:/Program Files (x86)/Common Files/Aspel/Documentos digitales/" . $deposito . "Documentos/";

$gestor_db = ibase_connect(
    // "localhost:C:/Program Files (x86)/Common Files/Aspel/Documentos digitales/" . $deposito . "BaseDatos/ADA_FB.fdb",
    "localhost:C:/Program Files (x86)/Common Files/Aspel/Documentos digitales/" . $deposito . "BaseDatos/ADA_FB.fdb",
    "sysdba",
    "masterkey",
    "UTF8"
);

/* =========================
   TRAZA / DEBUG
   ========================= */
$TRACE = [];
$traceFile = __DIR__ . "/debug_sql_pdf.txt";

function t($msg)
{
    global $TRACE;
    $TRACE[] = "[" . date("Y-m-d H:i:s") . "] " . $msg;
}

function t_write()
{
    global $TRACE, $traceFile;
    @file_put_contents($traceFile, implode(PHP_EOL, $TRACE) . PHP_EOL . str_repeat("-", 120) . PHP_EOL, FILE_APPEND | LOCK_EX);
}

/* Wrappers para registrar y ejecutar consultas */
function fb_q($sql, $conn, $label = "FB")
{
    t("$label SQL => $sql");
    $res = @ibase_query($conn, $sql);
    if ($res === false) {
        t("$label ERROR => " . ibase_errmsg());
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

// === Variables principales ===
// === LECTURA SEGURA DE CAMPOS POST ===
$CVEDoc  = $_POST['folioAda']  ?? '';
$empresa = $_POST['NMEM']      ?? '';
$accion  = strtolower(trim($_POST['accion'] ?? ''));

// Validación básica
if ($accion === '') {
    echo json_encode(['status' => 'error', 'message' => 'Acción vacía o no enviada']);
    exit;
}
$fecha = date('Y-m-d');

// === RUTA DE LA CARPETA COMPRAS ===
$rutaCompras = $rutaBase . "Compras/";

// === Crear la carpeta COMPRAS si no existe (solo para acción guardar) ===
if ($accion == 'guardar') {
    if (!file_exists($rutaCompras)) {
        if (!mkdir($rutaCompras, 0777, true)) {
            echo json_encode([
                'status' => 'error',
                'message' => 'No se pudo crear la carpeta Compras'
            ]);
            exit;
        }
    }
}

// === Procesar según la acción ===
if ($accion == 'guardar') {
    // =========================
    // ACCIÓN: GUARDAR
    // =========================

    // === Recibir PDF desde $_FILES === 
    if (!isset($_FILES['pdf']) || $_FILES['pdf']['error'] !== UPLOAD_ERR_OK) {
        echo json_encode([
            'status' => 'error',
            'message' => 'No se recibió el archivo PDF o ocurrió un error en la carga',
            'error_code' => $_FILES['pdf']['error'] ?? 'no_file'
        ]);
        exit;
    }

    // === Nombre del archivo ===
    $nombreArchivo      = $_FILES['pdf']['name'] ?? ('Resumen_' . date('Ymd_His') . '.pdf');
    $nombreBaseArchivo  = pathinfo($nombreArchivo, PATHINFO_FILENAME);
    $nombreArchivo      = preg_replace('/[^a-zA-Z0-9_\-.]/', '_', $nombreArchivo);

    // === Ruta final ===
    $rutaArchivo = $rutaCompras . $nombreArchivo;

    // === Mover archivo temporal a la ruta final ===
    if (!move_uploaded_file($_FILES['pdf']['tmp_name'], $rutaArchivo)) {
        t("ERROR => No se pudo mover el archivo al destino final");
        t_write();
        echo json_encode([
            'status' => 'error',
            'message' => 'No se pudo mover el archivo al destino final'
        ]);
        exit;
    }

    // Continuar con todo el proceso de guardado...
    procesarGuardadoCompleto($gestor_db, $empresa, $CVEDoc, $nombreArchivo, $nombreBaseArchivo, $fecha);
} elseif ($accion == 'adjuntar') {
    // =========================
    // ACCIÓN: ADJUNTAR
    // =========================

    // Solo ejecutar consultas sin mover archivo
    $nombreArchivo = $_FILES['pdf']['name'] ?? ('Resumen_' . date('Ymd_His') . '.pdf');
    $nombreBaseArchivo = pathinfo($nombreArchivo, PATHINFO_FILENAME);

    procesarSoloConsultas($gestor_db, $empresa, $CVEDoc, $nombreArchivo, $nombreBaseArchivo, $fecha);
} else {
    echo json_encode([
        'status' => 'error',
        'message' => 'Acción no válida'
    ]);
    exit;
}

// =========================
// FUNCIONES
// =========================

function procesarGuardadoCompleto($gestor_db, $empresa, $CVEDoc, $nombreArchivo, $nombreBaseArchivo, $fecha)
{
    global $TRACE;

    $nuevoIdEmpresa = '';
    $nuevoDocdig = '';
    $nuevoIdReg = '';

    try {
        // =========================
        // FIREBIRD: Insertar y validar empresa
        // =========================
        $sqlValidarEmpresa = "SELECT ID_EMPRESA, NUM_EMPRESA 
                      FROM EMPRESAS 
                      WHERE NUM_EMPRESA = $empresa;";
        t("FB EMPRESAS SQL => $sqlValidarEmpresa");
        $reslValidar = ibase_query($gestor_db, $sqlValidarEmpresa);

        if ($reslValidar === false) {
            t("FB EMPRESAS ERROR => " . ibase_errmsg());
            throw new Exception("Error NUM_EMPRESA EMPRESAS (ver traza).");
        }

        $rowVal = ibase_fetch_assoc($reslValidar);

        // Si ya existe, guarda el ID existente
        if ($rowVal) {
            $idEmpresaFinal = (int)$rowVal['ID_EMPRESA'];
            t("EMPRESA ya existente => ID_EMPRESA=$idEmpresaFinal");
        } else {
            // Si no existe, crea una nueva
            $sqlidC = "SELECT FIRST 1 ID_EMPRESA FROM EMPRESAS ORDER BY ID_EMPRESA DESC;";
            t("FB EMPRESAS SQL => $sqlidC");
            $gestorSentEmpresa = ibase_query($gestor_db, $sqlidC);

            if ($gestorSentEmpresa === false) {
                t("FB EMPRESAS ERROR => " . ibase_errmsg());
                throw new Exception("Error ID_EMPRESA EMPRESAS (ver traza).");
            }

            $rowUlEmpresa = ibase_fetch_assoc($gestorSentEmpresa);
            $ultimoIdEmpresa = $rowUlEmpresa ? (int)$rowUlEmpresa['ID_EMPRESA'] : 0;
            $nuevoIdEmpresa  = $ultimoIdEmpresa + 1;
            t("EMPRESAS ultimo=$ultimoIdEmpresa, nuevo=$nuevoIdEmpresa");

            $sqlEmpresa = "INSERT INTO EMPRESAS (ID_EMPRESA, NUM_EMPRESA, SISTEMA, VERSION_ADA) 
                   VALUES ($nuevoIdEmpresa, $empresa, 2, 9)";
            $resultEmpre = fb_q($sqlEmpresa, $gestor_db, "FB EMPRESAS INSERT DOC");

            if ($resultEmpre === false) {
                t("FB EMPRESAS ERROR => " . ibase_errmsg());
                throw new Exception("Error al insertar en EMPRESAS (ver traza).");
            }

            $idEmpresaFinal = $nuevoIdEmpresa;
            t("EMPRESA creada => ID_EMPRESA=$idEmpresaFinal");
        }

        // =========================
        // FIREBIRD: Insertar DOCTOSDIG
        // =========================
        $sqlIdDoc = "SELECT FIRST 1 ID_DOCTODIG FROM DOCTOSDIG ORDER BY ID_DOCTODIG DESC;";
        t("FB DOCTOSDIG SQL => $sqlIdDoc");
        $gestorSentIdDoc = ibase_query($gestor_db, $sqlIdDoc);

        if ($gestorSentIdDoc === false) {
            t("FB DOCTOSDIG ERROR => " . ibase_errmsg());
            throw new Exception("Error leyendo DOCTOSDIG (ver traza).");
        }

        $rowIdDoc = ibase_fetch_assoc($gestorSentIdDoc);
        $ultimoDocdig = $rowIdDoc ? (int)$rowIdDoc['ID_DOCTODIG'] : 0;
        $nuevoDocdig  = $ultimoDocdig + 1;
        t("DOCTOSDIG ultimo=$ultimoDocdig, nuevo=$nuevoDocdig");

        $sqlArchivo = "INSERT INTO DOCTOSDIG (ID_DOCTODIG, COMENTARIO, RUTA, ARCHIVO, FECHA_REGISTRO, ID_CATEGORIA) 
                    VALUES ($nuevoDocdig, '$nombreBaseArchivo', 'Documentos\Compras\', '$nombreArchivo', '$fecha', 3);";
        $rowArchi = fb_q($sqlArchivo, $gestor_db, "FB DOCTOSDIG INSERT DOC");

        if ($rowArchi === false) {
            t("FB DOCTOSDIG ERROR => " . ibase_errmsg());
            throw new Exception("Error al insertar en DOCTOSDIG (ver traza).");
        }

        // =========================
        // FIREBIRD: Insertar REGISTROS
        // =========================
        $sqlIdRegistro = "SELECT FIRST 1 ID_REGISTRO FROM REGISTROS r  ORDER BY ID_REGISTRO DESC;";
        t("FB REGISTROS SQL => $sqlIdRegistro");
        $gestorIdRegistro = ibase_query($gestor_db, $sqlIdRegistro);

        if ($gestorIdRegistro === false) {
            t("FB REGISTROS ERROR => " . ibase_errmsg());
            throw new Exception("Error leyendo REGISTROS (ver traza).");
        }

        $rowidRegis = ibase_fetch_assoc($gestorIdRegistro);
        $ultimoIdReg = $rowidRegis ? (int)$rowidRegis['ID_REGISTRO'] : 0;
        $nuevoIdReg  = $ultimoIdReg + 1;
        t("REGISTROS ultimo=$ultimoIdReg, nuevo=$nuevoIdReg");

        $sqlRegistro = "INSERT INTO REGISTROS (SISTEMA, VERSION_ADA, EMPRESA, ID_REGISTRO, VARIABLE_ADA, CVEENTIDAD1, TIPOENTIDAD, ID_EMPRESA) 
                   VALUES (2, 9, $empresa, $nuevoIdReg, '<R arch=\"19\" cvedoc=\"$CVEDoc\"/>', '$CVEDoc', 19, $idEmpresaFinal);";

        $rowRegis = fb_q($sqlRegistro, $gestor_db, "FB REGISTROS INSERT DOC");

        if ($rowRegis === false) {
            t("FB REGISTROS ERROR => " . ibase_errmsg());
            throw new Exception("Error al insertar en REGISTROS (ver traza).");
        }

        // =========================
        // FIREBIRD: Insertar RELACION
        // =========================
        $sqlArchivo = "INSERT INTO RELACION (ID_REGISTRO, ID_DOCTODIG, FECHA_ASOCIACION) 
                   VALUES ($nuevoIdReg, $nuevoDocdig, '$fecha');";
        $rObs = fb_q($sqlArchivo, $gestor_db, "FB RELACION INSERT DOC");

        if ($rObs === false) {
            t("FB RELACION ERROR => " . ibase_errmsg());
            throw new Exception("Error al insertar en RELACION (ver traza).");
        }

        // =========================
        // FIREBIRD: Insertar RELACION_DOC_EMPRESA
        // =========================
        $sqlArchivo = "INSERT INTO RELACION_DOC_EMPRESA (ID_DOCTODIG, ID_EMPRESA) 
                   VALUES ($nuevoDocdig, $idEmpresaFinal);";
        $rObs = fb_q($sqlArchivo, $gestor_db, "FB RELACION_DOC_EMPRESA INSERT DOC");

        if ($rObs === false) {
            t("FB RELACION_DOC_EMPRESA ERROR => " . ibase_errmsg());
            throw new Exception("Error al insertar en RELACION_DOC_EMPRESA (ver traza).");
        }

        // =========================
        // FIREBIRD: Validación y Creación de TBLCONTROL
        // =========================
        sleep(2);
        procesarTblControl($gestor_db);

        // Todo bien
        t("=== FIN OK GUARDAR ===");
        t_write();

        echo json_encode([
            'status' => 'ok',
            'message' => 'PDF guardado e inserciones completadas correctamente'
        ]);
    } catch (Exception $e) {
        t("EXCEPCION GUARDAR => " . $e->getMessage());
        t_write();
        echo json_encode([
            'status' => 'error',
            'message' => 'Error en proceso de guardado: ' . $e->getMessage()
        ]);
    }
}

function procesarSoloConsultas($gestor_db, $empresa, $CVEDoc, $nombreArchivo, $nombreBaseArchivo, $fecha)
{
    global $TRACE;

    try {
        // =========================
        // FIREBIRD: Insertar DOCTOSDIG
        // =========================
        $sqlIdDoc = "SELECT FIRST 1 ID_DOCTODIG FROM DOCTOSDIG ORDER BY ID_DOCTODIG DESC;";
        t("FB DOCTOSDIG SQL => $sqlIdDoc");
        $gestorSentIdDoc = ibase_query($gestor_db, $sqlIdDoc);

        if ($gestorSentIdDoc === false) {
            t("FB DOCTOSDIG ERROR => " . ibase_errmsg());
            throw new Exception("Error leyendo DOCTOSDIG (ver traza).");
        }

        $rowIdDoc = ibase_fetch_assoc($gestorSentIdDoc);
        $ultimoDocdig = $rowIdDoc ? (int)$rowIdDoc['ID_DOCTODIG'] : 0;
        $nuevoDocdig  = $ultimoDocdig + 1;
        t("DOCTOSDIG ultimo=$ultimoDocdig, nuevo=$nuevoDocdig");

        $sqlArchivo = "INSERT INTO DOCTOSDIG (ID_DOCTODIG, COMENTARIO, RUTA, ARCHIVO, FECHA_REGISTRO, ID_CATEGORIA) 
                    VALUES ($nuevoDocdig, '$nombreBaseArchivo', 'Documentos\Compras\', '$nombreArchivo', '$fecha', 3);";
        $rowArchi = fb_q($sqlArchivo, $gestor_db, "FB DOCTOSDIG INSERT DOC");

        if ($rowArchi === false) {
            t("FB DOCTOSDIG ERROR => " . ibase_errmsg());
            throw new Exception("Error al insertar en DOCTOSDIG (ver traza).");
        }

        // =========================
        // FIREBIRD: Buscar REGISTRO existente
        // =========================
        $sqlIdRegistro = "SELECT * FROM REGISTROS r WHERE r.CVEENTIDAD1 = '$CVEDoc';";
        t("FB REGISTROS SQL => $sqlIdRegistro");
        $gestorIdRegistro = ibase_query($gestor_db, $sqlIdRegistro);

        if ($gestorIdRegistro === false) {
            t("FB REGISTROS ERROR => " . ibase_errmsg());
            throw new Exception("Error leyendo REGISTROS (ver traza).");
        }

        $rowidRegis = ibase_fetch_assoc($gestorIdRegistro);
        if (!$rowidRegis) {
            throw new Exception("No se encontró registro con CVEENTIDAD1 = $CVEDoc");
        }

        $ultimoIdReg = (int)$rowidRegis['ID_REGISTRO'];
        t("REGISTRO encontrado => ID_REGISTRO=$ultimoIdReg");

        // =========================
        // FIREBIRD: Insertar RELACION
        // =========================
        $sqlArchivo = "INSERT INTO RELACION (ID_REGISTRO, ID_DOCTODIG, FECHA_ASOCIACION) 
                   VALUES ($ultimoIdReg, $nuevoDocdig, '$fecha');";
        $rObs = fb_q($sqlArchivo, $gestor_db, "FB RELACION INSERT DOC");

        if ($rObs === false) {
            t("FB RELACION ERROR => " . ibase_errmsg());
            throw new Exception("Error al insertar en RELACION (ver traza).");
        }

        // =========================
        // FIREBIRD: Obtener ID_EMPRESA y Insertar RELACION_DOC_EMPRESA
        // =========================
        $sqlValidarEmpresa = "SELECT ID_EMPRESA, NUM_EMPRESA 
                      FROM EMPRESAS 
                      WHERE NUM_EMPRESA = $empresa;";
        t("FB EMPRESAS SQL => $sqlValidarEmpresa");
        $reslValidar = ibase_query($gestor_db, $sqlValidarEmpresa);

        if ($reslValidar === false) {
            t("FB EMPRESAS ERROR => " . ibase_errmsg());
            throw new Exception("Error NUM_EMPRESA EMPRESAS (ver traza).");
        }

        $rowVal = ibase_fetch_assoc($reslValidar);
        if (!$rowVal) {
            throw new Exception("No se encontró empresa con NUM_EMPRESA = $empresa");
        }

        $idEmpresaFinal = (int)$rowVal['ID_EMPRESA'];

        $sqlArchivo = "INSERT INTO RELACION_DOC_EMPRESA (ID_DOCTODIG, ID_EMPRESA) 
                   VALUES ($nuevoDocdig, $idEmpresaFinal);";
        $rObs = fb_q($sqlArchivo, $gestor_db, "FB RELACION_DOC_EMPRESA INSERT DOC");

        if ($rObs === false) {
            t("FB RELACION_DOC_EMPRESA ERROR => " . ibase_errmsg());
            throw new Exception("Error al insertar en RELACION_DOC_EMPRESA (ver traza).");
        }

        // =========================
        // FIREBIRD: Actualizar TBLCONTROL
        // =========================
        procesarTblControl($gestor_db);

        // Todo bien
        t("=== FIN OK ADJUNTAR ===");
        t_write();

        echo json_encode([
            'status' => 'ok',
            'message' => 'Consultas ejecutadas correctamente (adjuntar)'
        ]);
    } catch (Exception $e) {
        t("EXCEPCION ADJUNTAR => " . $e->getMessage());
        t_write();
        echo json_encode([
            'status' => 'error',
            'message' => 'Error en proceso de adjuntar: ' . $e->getMessage()
        ]);
    }
}

function procesarTblControl($gestor_db)
{
    try {
        // Verificar si existen registros en TBLCONTROL
        $sqlCheck = "SELECT COUNT(*) AS TOTAL FROM TBLCONTROL";
        $check = ibase_query($gestor_db, $sqlCheck);

        if ($check === false) {
            throw new Exception('Error al consultar la tabla TBLCONTROL.');
        }

        $row = ibase_fetch_assoc($check);
        $total = (int)$row['TOTAL'];

        if ($total === 0) {
            // === Insertar registros iniciales ===
            $sqlTblconInt1 = "INSERT INTO TBLCONTROL (ID_CONTROL, ID_TABLA, ULTIMA_CLV) VALUES (1, 1, 2)";
            $rowIn1 = ibase_query($gestor_db, $sqlTblconInt1);
            if ($rowIn1 === false) {
                throw new Exception('Error al insertar primer registro en TBLCONTROL.');
            }

            $sqlTblconInt2 = "INSERT INTO TBLCONTROL (ID_CONTROL, ID_TABLA, ULTIMA_CLV) VALUES (2, 2, 1)";
            $rowIn2 = ibase_query($gestor_db, $sqlTblconInt2);
            if ($rowIn2 === false) {
                throw new Exception('Error al insertar segundo registro en TBLCONTROL.');
            }

            ibase_commit($gestor_db);
        } else {
            // === Actualizar registros existentes ===
            $sqlArchivo1 = "UPDATE TBLCONTROL SET ULTIMA_CLV = ULTIMA_CLV + 1 WHERE ID_CONTROL = 1";
            $rObs1 = ibase_query($gestor_db, $sqlArchivo1);
            if ($rObs1 === false) {
                throw new Exception('Error al actualizar primer registro en TBLCONTROL.');
            }

            $sqlArchivo2 = "UPDATE TBLCONTROL SET ULTIMA_CLV = ULTIMA_CLV + 1 WHERE ID_CONTROL = 2";
            $rObs2 = ibase_query($gestor_db, $sqlArchivo2);
            if ($rObs2 === false) {
                throw new Exception('Error al actualizar segundo registro en TBLCONTROL.');
            }

            ibase_commit($gestor_db);
        }
    } catch (Exception $e) {
        error_log('⚠️ Error en TBLCONTROL: ' . $e->getMessage());
        throw $e; // Relanzar para que sea manejado arriba
    }
}
