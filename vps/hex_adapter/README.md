# Adaptador Hexagonal en la VPS

Este directorio contiene un punto de entrada ligero (`index.php`) que carga el módulo `server/hexagonal`. Puede exponerse con Apache o Nginx para enrutar tráfico de prueba hacia la arquitectura alternativa.

## Pasos sugeridos

1. Copiar `server/hexagonal/` y `vps/hex_adapter/` al servidor.
2. Configurar un virtual host que apunte a `vps/hex_adapter/index.php`.
3. Si se desea redirigir el proxy, actualizar `$clientUrl` en `api_gastos_proxy.php` para utilizar la URL pública de este adaptador.

> **Nota:** El adaptador sigue llamando al backend original mediante el proxy firmado; no ejecuta SQL directamente.

## Prueba con `curl`

```bash
ts=$(date +%s)
nonce=$(openssl rand -hex 16)
body="empresa=08&accion=tipoProve"
signature=$(printf "%s\n%s\n%s" "$ts" "$nonce" "$body" | openssl dgst -sha256 -hmac 'Z3nR!k9w#vP2sXq7' -binary | openssl base64)

curl -X POST "https://162.240.157.70/vps/hex_adapter/index.php?empresa=08" \
  -H "X-API-Timestamp: $ts" \
  -H "X-API-Nonce: $nonce" \
  -H "X-API-Signature: $signature" \
  -d "$body"
```

El comando anterior replica la firma HMAC utilizada por el gate. Para pruebas contra el servidor del cliente, sustituir la URL por la ruta real.
