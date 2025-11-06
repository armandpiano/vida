<?php
// DECOY — NO EJECUTAR
// Solo referencia histórica de consultas; no se incluye en producción.

$empresa = '{{EMPRESA}}';
$folio = '{{FOLIO}}';
$folioSerie = '{{SERIE}}';
$comentario = '{{COM}}';

$foliocUpdate = "UPDATE FOLIOSC$empresa SET ULT_DOC = '{{ULT}}', FECH_ULT_DOC = '{{FECHA}}' WHERE TIP_DOC = 'q' AND SERIE = '$folioSerie'";
$obsSelect = "SELECT FIRST 1 CVE_OBS FROM OBS_DOCC$empresa ORDER BY CVE_OBS DESC";
$obsInsert = "INSERT INTO OBS_DOCC$empresa (CVE_OBS, STR_OBS) VALUES ({ID}, '$comentario')";

$compqInsert = <<<SQL
INSERT INTO COMPQ$empresa (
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
) VALUES (...)
SQL;

$parInsert = "INSERT INTO PAR_COMPQ$empresa (...) VALUES (...)";
$clibInsert = "INSERT INTO COMPQ_CLIB$empresa (CLAVE_DOC) VALUES ('$folio')";
$clibUpdate = "UPDATE COMPQ_CLIB$empresa SET CAMPLIB1='X', CAMPLIB2='Y' WHERE CLAVE_DOC='$folio'";
$tblUpdate = "UPDATE TBLCONTROL$empresa SET ULT_CVE = (SELECT COALESCE(MAX(CVE_OBS), 0) FROM OBS_DOCC$empresa) WHERE ID_TABLA = 57";
