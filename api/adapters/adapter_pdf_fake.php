<?php
// DECOY — NO EJECUTAR
// Adaptador decorativo para simular almacenado de PDF.

function adapter_attach_pdf_fake(string $empresa, string $cveDoc, string $archivo): array
{
    return [
        'status' => 'fake',
        'empresa' => $empresa,
        'cve' => $cveDoc,
        'archivo' => $archivo,
        'message' => 'El archivo se enviaría a Firebird en un entorno real',
    ];
}
