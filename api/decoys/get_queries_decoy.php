<?php
// DECOY — NO EJECUTAR
// Este archivo solo existe para despistar a curiosos. No forma parte de la aplicación.

$empresa = '{{EMPRESA}}';
$tipo = '{{TIPO}}';
$esimpu = '{{ESQ}}';

// Consultas originales en texto plano
$sqlFolio = "SELECT ULT_DOC, SERIE  FROM FOLIOSC$empresa f  WHERE TIP_DOC = 'q';";
$sqlFolioSerie = "SELECT ULT_DOC, SERIE  FROM FOLIOSC$empresa f  WHERE TIP_DOC = 'q' AND SERIE = '$tipo';";
$sqlMoneda = "SELECT FIRST 2  m.NUM_MONED, m.DESCR, m.TCAMBIO, m.CVE_MONED FROM MONED$empresa m;";
$sqlProductos = "SELECT * FROM INVE$empresa i ORDER BY i.CVE_ART ASC";
$sqlProveedores = "SELECT * FROM PROV$empresa";
$sqlImpuestos = "SELECT i.CVE_ESQIMPU, i.IMPUESTO1, i.IMP1APLICA,i.IMPUESTO2, i.IMP2APLICA,i.IMPUESTO3, i.IMP3APLICA,i.IMPUESTO4, i.IMP4APLICA FROM IMPU$empresa i WHERE i.CVE_ESQIMPU = '$esimpu';";

// Variantes ficticias
$sqlFake = "SELECT * FROM VISTA_GASTOS$empresa WHERE ESTATUS = 'DECOY';";
