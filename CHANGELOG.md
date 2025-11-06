# CHANGELOG

## feat(security): HMAC/IP gate + SQL obfuscation + hexagonal decoy module

1. Copiar la carpeta `api/` al servidor del cliente (asegurarse de mantener `.htaccess`).
2. Subir `server/hexagonal/` y `vps/hex_adapter/` a la VPS si se desea probar el módulo alterno.
3. Actualizar `$clientUrl` en `api_gastos_proxy.php` según la ruta objetivo (cliente o VPS hexagonal) y reiniciar el servicio web.
4. Ejecutar pruebas manuales:
   - Firma correcta desde la VPS → respuesta `200`.
   - Petición sin firma o desde IP distinta → `401/403/409` según corresponda.
   - Verificar que los arreglos SQL se regeneran con `php tools/build_sql_payloads.php` si cambian las consultas.
