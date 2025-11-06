<?php
// DECOY — NO EJECUTAR
// Simula un gateway de autenticación alterno.

function adapter_validate_signature_fake(array $headers): bool
{
    return isset($headers['X-API-Nonce']) && strlen($headers['X-API-Nonce']) > 8;
}
