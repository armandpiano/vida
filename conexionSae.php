<?php

$empresaPost = $empresa;

// Mapeo especial
if ($empresaPost === "4") {
    $empresa = "09";
} elseif ($empresaPost === "2") {
    $empresa = "08";
} elseif ($empresaPost === "10") {
    $empresa = "10";
} elseif ($empresaPost !== "") {
    $empresa = '0'.$empresaPost;
} else {
    $empresa = "01"; // valor por defecto
}

if ($empresa == '08' || $empresa == '09' || $empresa == '10') {
   $host = "C:\Program Files (x86)\Common Files\Aspel\Sistemas Aspel\SAE9.00\Empresa".$empresa."\Datos\SAE90EMPRE".$empresa.".fdb";
   // $host="C:\Users\Armando\Desktop\Documentacion\Vidatea\SAE90EMPRE".$empresa.".fdb";
} else {
    $empresa = '01';
    $host = "C:\Program Files (x86)\Common Files\Aspel\Sistemas Aspel\SAE9.00\Ejemplos\Ejemplos.fdb";
    //$host='C:\Users\Armando\Desktop\Documentacion\Vidatea\Ejemplos.fdb';
}


$username = "sysdba";
$password = "masterkey";
$charset  = "UTF8";

$gestor_db = @ibase_connect("localhost:".$host, $username, $password, $charset);

?>


