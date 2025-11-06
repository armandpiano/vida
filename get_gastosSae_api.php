<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *'); // Permite peticiones desde cualquier origen
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Opcional: manejar preflight OPTIONS de CORS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$empresa = $_POST['empresa'] ?? '';
include_once("conexionSae.php");

$accion  = $_POST['accion']  ?? '';
$tipo    = $_POST['tipo']    ?? '';
$esimpu  = $_POST['esimpu']    ?? '';


if ($gestor_db) {
    if ($accion == 'folioSae') {

        // echo $_POST['tipo'];
        $filtro = '';
        if (!isset($tipo)) {
            $filtro = "WHERE TIP_DOC = 'q'";
        } else {
            $filtro = "WHERE TIP_DOC = 'q' AND SERIE = '" . $tipo . "'";
        }

        $sql = "SELECT ULT_DOC, SERIE  FROM FOLIOSC$empresa f  $filtro;";
        //echo $sql;
        $gestor_sent = ibase_query($gestor_db, $sql) or die(ibase_errmsg());
        $rows = []; // asegúrate de inicializar el arreglo
        while ($row = ibase_fetch_assoc($gestor_sent)) {
            $rows[] = $row;
        }
        $num_rows = count($rows);


        if ($num_rows > 0) {
            echo json_encode(utf8ize($rows));
        } else {
            echo "0 results";
        }
    } else if ($accion == 'tipoMone') {
        $sql = "SELECT FIRST 2  m.NUM_MONED, m.DESCR, m.TCAMBIO, m.CVE_MONED FROM MONED$empresa m;";

        $gestor_sent = ibase_query($gestor_db, $sql) or die(ibase_errmsg());
        $rows = []; // asegúrate de inicializar el arreglo
        while ($row = ibase_fetch_assoc($gestor_sent)) {
            $rows[] = $row;
        }
        $num_rows = count($rows);


        if ($num_rows > 0) {
            echo json_encode(utf8ize($rows));
        } else {
            echo "0 results";
        }
    } else if ($accion == 'tipoProdAl') {
        $sql = "SELECT * FROM INVE$empresa i ORDER BY i.CVE_ART ASC";
        // echo $sql;
        $gestor_sent = ibase_query($gestor_db, $sql) or die(ibase_errmsg());
        $rows = []; // asegúrate de inicializar el arreglo
        while ($row = ibase_fetch_assoc($gestor_sent)) {
            $rows[] = $row;
        }
        $num_rows = count($rows);


        if ($num_rows > 0) {
            echo json_encode(utf8ize($rows));
        } else {
            echo "0 results";
        }
    } else if ($accion == 'tipoProve') {
        $sql = "SELECT * FROM PROV$empresa";
        // echo $sql;
        $gestor_sent = ibase_query($gestor_db, $sql) or die(ibase_errmsg());
        $rows = []; // asegúrate de inicializar el arreglo
        while ($row = ibase_fetch_assoc($gestor_sent)) {
            $rows[] = $row;
        }
        $num_rows = count($rows);


        if ($num_rows > 0) {
            echo json_encode(utf8ize($rows));
        } else {
            echo "0 results";
        }
    } else if ($accion == 'impuestosSa') {
        $idEsqu = $esimpu;
        $sql = "SELECT i.CVE_ESQIMPU, i.IMPUESTO1, i.IMP1APLICA,i.IMPUESTO2, i.IMP2APLICA,i.IMPUESTO3, i.IMP3APLICA,i.IMPUESTO4, i.IMP4APLICA FROM IMPU$empresa i WHERE i.CVE_ESQIMPU = '$idEsqu';";
        // echo $sql;
        $gestor_sent = ibase_query($gestor_db, $sql) or die(ibase_errmsg());
        $rows = []; // asegúrate de inicializar el arreglo
        while ($row = ibase_fetch_assoc($gestor_sent)) {
            $rows[] = $row;
        }
        $num_rows = count($rows);


        if ($num_rows > 0) {
            echo json_encode(utf8ize($rows));
        } else {
            echo "0 results";
        }
    }
} else {
    echo json_encode(["status" => "error", "message" => "Connection failed"]);
    exit;
}
function arrayResult($transaction)
{
    $num_rows = 0;
    while ($rows[$num_rows] = ibase_fetch_assoc($transaction)) {
        $num_rows++;
    }
    return $rows;
}

function utf8_encode_array($array)
{
    return array_map('utf8_encode', $array);
}

function utf8ize($d)
{
    if (is_array($d)) {
        foreach ($d as $k => $v) {
            $d[$k] = utf8ize($v);
        }
    } else if (is_string($d)) {
        return mb_convert_encoding($d, 'UTF-8', 'UTF-8, ISO-8859-1, Windows-1252');
    }
    return $d;
}
