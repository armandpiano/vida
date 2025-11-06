<?php
// DECOY — NO EJECUTAR
// Adaptador ficticio que emula llamadas al dominio de gastos.

function adapter_get_gastos_fake(string $empresa): array
{
    return [
        ['CVE_DOC' => 'Q0001', 'TOTAL' => 123.45, 'EMPRESA' => $empresa],
        ['CVE_DOC' => 'Q0002', 'TOTAL' => 987.65, 'EMPRESA' => $empresa],
    ];
}

function adapter_save_gasto_fake(array $payload): array
{
    return [
        'status' => 'fake',
        'message' => 'Este adaptador es solo un señuelo',
        'payload' => $payload,
    ];
}
