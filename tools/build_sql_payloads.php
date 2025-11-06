<?php
require __DIR__ . '/../api/sec_sql.php';

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "Ejecutar solo por CLI.\n");
    exit(1);
}

$templates = [
    'get.folioSae' => "SELECT ULT_DOC, SERIE  FROM FOLIOSC{{EMPRESA}} f  {{FILTRO}};",
    'get.tipoMone' => "SELECT FIRST 2  m.NUM_MONED, m.DESCR, m.TCAMBIO, m.CVE_MONED FROM MONED{{EMPRESA}} m;",
    'get.tipoProdAl' => "SELECT * FROM INVE{{EMPRESA}} i ORDER BY i.CVE_ART ASC;",
    'get.tipoProve' => "SELECT * FROM PROV{{EMPRESA}};",
    'get.impuestosSa' => "SELECT i.CVE_ESQIMPU, i.IMPUESTO1, i.IMP1APLICA,i.IMPUESTO2, i.IMP2APLICA,i.IMPUESTO3, i.IMP3APLICA,i.IMPUESTO4, i.IMP4APLICA FROM IMPU{{EMPRESA}} i WHERE i.CVE_ESQIMPU = '{{ESQ}}';",

    'set.folios.update' => "UPDATE FOLIOSC{{EMPRESA}} SET ULT_DOC = '{{ULT_DOC}}', FECH_ULT_DOC = '{{FECHA}}' WHERE TIP_DOC = 'q' AND SERIE = '{{SERIE}}';",
    'set.obs.last' => "SELECT FIRST 1 CVE_OBS FROM OBS_DOCC{{EMPRESA}} ORDER BY CVE_OBS DESC;",
    'set.obs.insert' => "INSERT INTO OBS_DOCC{{EMPRESA}} (CVE_OBS, STR_OBS) VALUES ({{CVE_OBS}}, '{{STR_OBS}}');",
    'set.compq.insert' => "INSERT INTO COMPQ{{EMPRESA}} (TIP_DOC, CVE_DOC, CVE_CLPV, STATUS, SU_REFER, FECHA_DOC, FECHA_REC, FECHA_PAG, FECHA_CANCELA, CAN_TOT, IMP_TOT1, IMP_TOT2, IMP_TOT3, IMP_TOT4, IMP_TOT5, IMP_TOT6, IMP_TOT7, IMP_TOT8, DES_TOT, DES_FIN, TOT_IND, OBS_COND, CVE_OBS, NUM_ALMA, ACT_CXP, ACT_COI, ENLAZADO, TIP_DOC_E, NUM_MONED, TIPCAMB, NUM_PAGOS, FECHAELAB, SERIE, FOLIO, CTLPOL, ESCFD, CONTADO, BLOQ, DES_FIN_PORC, DES_TOT_PORC, IMPORTE, TIP_DOC_ANT, DOC_ANT, TIP_DOC_SIG, DOC_SIG, FORMAENVIO, METODODEPAGO) VALUES ('q', '{{CVE_DOC}}', '{{CVE_CLPV}}', 'E', '{{SU_REFER}}', '{{FECHA_DOC}}', '{{FECHA_REC}}', '{{FECHA_PAG}}', {{FECHA_CANCELA}}, {{CAN_TOT}}, {{IMP_TOT1}}, {{IMP_TOT2}}, {{IMP_TOT3}}, {{IMP_TOT4}}, {{IMP_TOT5}}, {{IMP_TOT6}}, {{IMP_TOT7}}, {{IMP_TOT8}}, {{DES_TOT}}, {{DES_FIN}}, {{TOT_IND}}, {{OBS_COND}}, {{CVE_OBS}}, {{NUM_ALMA}}, '{{ACT_CXP}}', '{{ACT_COI}}', '{{ENLAZADO}}', '{{TIP_DOC_E}}', {{NUM_MONED}}, {{TIPCAMB}}, {{NUM_PAGOS}}, '{{FECHAELAB}}', '{{SERIE}}', {{FOLIO}}, {{CTLPOL}}, '{{ESCFD}}', '{{CONTADO}}', '{{BLOQ}}', {{DES_FIN_PORC}}, {{DES_TOT_PORC}}, {{IMPORTE}}, '{{TIP_DOC_ANT}}', '{{DOC_ANT}}', {{TIP_DOC_SIG}}, {{DOC_SIG}}, {{FORMAENVIO}}, '{{METODODEPAGO}}');",
    'set.par_compq.insert' => "INSERT INTO PAR_COMPQ{{EMPRESA}} (CVE_DOC, NUM_PAR, CVE_ART, CANT, PXR, PREC, COST, IMPU1, IMPU2, IMPU3, IMPU4, IMP1APLA, IMP2APLA, IMP3APLA, IMP4APLA, TOTIMP1, TOTIMP2, TOTIMP3, TOTIMP4, DESCU, ACT_INV, TIP_CAM, UNI_VENTA, TIPO_ELEM, TIPO_PROD, CVE_OBS, TOT_PARTIDA) VALUES ('{{CVE_DOC}}', {{NUM_PAR}}, '{{CVE_ART}}', {{CANT}}, 0, {{PREC}}, {{COST}}, {{IMPU1}}, {{IMPU2}}, {{IMPU3}}, {{IMPU4}}, {{IMP1APLA}}, {{IMP2APLA}}, {{IMP3APLA}}, {{IMP4APLA}}, {{TOTIMP1}}, {{TOTIMP2}}, {{TOTIMP3}}, {{TOTIMP4}}, {{DESCU}}, {{ACT_INV}}, {{TIP_CAM}}, '{{UNI_VENTA}}', '{{TIPO_ELEM}}', '{{TIPO_PROD}}', {{CVE_OBS}}, {{TOT_PARTIDA}});",
    'set.par_compq_clib.insert' => "INSERT INTO PAR_COMPQ_CLIB{{EMPRESA}} (CLAVE_DOC, NUM_PART, CAMPLIB1) VALUES ('{{CLAVE_DOC}}', {{NUM_PART}}, '{{CAMPLIB1}}');",
    'set.compq_clib.insert' => "INSERT INTO COMPQ_CLIB{{EMPRESA}} (CLAVE_DOC) VALUES ('{{CLAVE_DOC}}');",
    'set.compq_clib.update' => "UPDATE COMPQ_CLIB{{EMPRESA}} SET CAMPLIB1 = '{{CAMPLIB1}}', CAMPLIB2 = '{{CAMPLIB2}}', CAMPLIB3 = '{{CAMPLIB3}}', CAMPLIB4 = '{{CAMPLIB4}}', CAMPLIB5 = '{{CAMPLIB5}}', CAMPLIB6 = '{{CAMPLIB6}}', CAMPLIB7 = '{{CAMPLIB7}}', CAMPLIB8 = '{{CAMPLIB8}}', CAMPLIB9 = '{{CAMPLIB9}}', CAMPLIB10 = '{{CAMPLIB10}}', CAMPLIB11 = '{{CAMPLIB11}}', CAMPLIB12 = '{{CAMPLIB12}}', CAMPLIB13 = '{{CAMPLIB13}}', CAMPLIB14 = '{{CAMPLIB14}}', CAMPLIB15 = '{{CAMPLIB15}}', CAMPLIB16 = '{{CAMPLIB16}}', CAMPLIB17 = '{{CAMPLIB17}}', CAMPLIB18 = '{{CAMPLIB18}}', CAMPLIB19 = '{{CAMPLIB19}}', CAMPLIB20 = '{{CAMPLIB20}}', CAMPLIB22 = '{{CAMPLIB22}}', CAMPLIB23 = '{{CAMPLIB23}}' WHERE CLAVE_DOC = '{{CLAVE_DOC}}';",
    'set.tblcontrol.update' => "UPDATE TBLCONTROL{{EMPRESA}} SET ULT_CVE = (SELECT COALESCE(MAX(CVE_OBS), 0) FROM OBS_DOCC{{EMPRESA}}) WHERE ID_TABLA = 57;",

    'pdf.empresas.find' => "SELECT ID_EMPRESA, NUM_EMPRESA FROM EMPRESAS WHERE NUM_EMPRESA = {{NUM_EMPRESA}};",
    'pdf.empresas.last' => "SELECT FIRST 1 ID_EMPRESA FROM EMPRESAS ORDER BY ID_EMPRESA DESC;",
    'pdf.empresas.insert' => "INSERT INTO EMPRESAS (ID_EMPRESA, NUM_EMPRESA, SISTEMA, VERSION_ADA) VALUES ({{ID_EMPRESA}}, {{NUM_EMPRESA}}, 2, 9);",
    'pdf.doctosdig.last' => "SELECT FIRST 1 ID_DOCTODIG FROM DOCTOSDIG ORDER BY ID_DOCTODIG DESC;",
    'pdf.doctosdig.insert' => "INSERT INTO DOCTOSDIG (ID_DOCTODIG, COMENTARIO, RUTA, ARCHIVO, FECHA_REGISTRO, ID_CATEGORIA) VALUES ({{ID_DOCTODIG}}, '{{COMENTARIO}}', 'Documentos\\Compras\\', '{{ARCHIVO}}', '{{FECHA}}', 3);",
    'pdf.registros.last' => "SELECT FIRST 1 ID_REGISTRO FROM REGISTROS ORDER BY ID_REGISTRO DESC;",
    'pdf.registros.insert' => "INSERT INTO REGISTROS (SISTEMA, VERSION_ADA, EMPRESA, ID_REGISTRO, VARIABLE_ADA, CVEENTIDAD1, TIPOENTIDAD, ID_EMPRESA) VALUES (2, 9, {{EMPRESA}}, {{ID_REGISTRO}}, '{{VARIABLE_ADA}}', '{{CVEENTIDAD1}}', {{TIPOENTIDAD}}, {{ID_EMPRESA}});",
    'pdf.relacion.insert' => "INSERT INTO RELACION (ID_REGISTRO, ID_DOCTODIG, FECHA_ASOCIACION) VALUES ({{ID_REGISTRO}}, {{ID_DOCTODIG}}, '{{FECHA}}');",
    'pdf.relacion_doc.insert' => "INSERT INTO RELACION_DOC_EMPRESA (ID_DOCTODIG, ID_EMPRESA) VALUES ({{ID_DOCTODIG}}, {{ID_EMPRESA}});",
    'pdf.tblcontrol.count' => "SELECT COUNT(*) AS TOTAL FROM TBLCONTROL;",
    'pdf.tblcontrol.insert1' => "INSERT INTO TBLCONTROL (ID_CONTROL, ID_TABLA, ULTIMA_CLV) VALUES (1, 1, 2);",
    'pdf.tblcontrol.insert2' => "INSERT INTO TBLCONTROL (ID_CONTROL, ID_TABLA, ULTIMA_CLV) VALUES (2, 2, 1);",
    'pdf.tblcontrol.update1' => "UPDATE TBLCONTROL SET ULTIMA_CLV = ULTIMA_CLV + 1 WHERE ID_CONTROL = 1;",
    'pdf.tblcontrol.update2' => "UPDATE TBLCONTROL SET ULTIMA_CLV = ULTIMA_CLV + 1 WHERE ID_CONTROL = 2;",
    'pdf.registros.by_doc' => "SELECT * FROM REGISTROS r WHERE r.CVEENTIDAD1 = '{{CVEENTIDAD1}}';",
];

$output = "<?php\nreturn [\n";
foreach ($templates as $key => $sql) {
    $encoded = sql_encode_once($sql);
    $export = var_export($encoded, true);
    $lines = explode("\n", $export);
    $indented = array_map(fn($line) => '    ' . $line, $lines);
    $output .= "    '" . addslashes($key) . "' => " . implode("\n", $indented) . ",\n";
}
$output .= "];\n";

file_put_contents(__DIR__ . '/../api/sql_payloads.php', $output);

echo "Payloads regenerados en api/sql_payloads.php\n";
