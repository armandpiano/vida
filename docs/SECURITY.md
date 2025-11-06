# Seguridad de la API de Gastos

## Resumen

Se añadió una barrera de seguridad basada en HMAC + lista blanca de IP para proteger los endpoints que ejecutan SQL sobre Firebird. Todos los accesos deben pasar por `api/auth_gate.php`, el cual valida la firma, el origen y evita ataques de repetición.

## auth_gate.php

* Verifica que la IP remota se encuentre en la lista permitida (162.240.157.70 por defecto).
* Comprueba las cabeceras `X-API-Timestamp`, `X-API-Nonce` y `X-API-Signature`.
* Rechaza peticiones con timestamp desfasado más de 5 minutos o nonces reutilizados.
* Expone el cuerpo crudo y el nonce como `$GLOBALS['_RAW_BODY_']` y `$GLOBALS['_NONCE_']` para que otras capas (por ejemplo `sec_sql.php`) puedan aprovecharlos.

## sec_sql.php

* Las consultas SQL viven como arreglos de bytes en `api/sql_payloads.php`.
* `sql_reveal()` recompone la consulta utilizando la sal y el nonce recibido; si la firma no coincide se lanza una excepción.
* `sql_encode_once()` es una utilidad CLI para generar nuevos arreglos cuando se actualice una consulta. No debe ejecutarse en producción.

## Rotación de secretos y IPs

1. Actualizar el valor de `API_GATE_SECRET` en `api/auth_gate.php` y `API_PROXY_SECRET` en `api_gastos_proxy.php`.
2. Regenerar los arreglos SQL si se desea cambiar la sal global (ejecutar `php tools/build_sql_payloads.php`).
3. Ajustar la constante `API_ALLOWED_IPS` en `auth_gate.php` para reflejar la nueva IP del proxy.
4. Redistribuir el proxy (`api_gastos_proxy.php`) en la VPS con el nuevo secreto.

## Depuración

Se eliminaron archivos temporales de depuración (`debug_sql.txt`, `debug_input_raw.txt`, etc.). Cualquier logging deberá realizarse fuera del repositorio o mediante herramientas externas.

## Procedimiento de despliegue seguro

1. Copiar la carpeta `api/` completa al servidor del cliente (sobrescribiendo los endpoints existentes).
2. Asegurarse de que Apache respete el `.htaccess` que impide el acceso directo a los archivos sensibles.
3. Actualizar la configuración del proxy en la VPS (`api_gastos_proxy.php`) para usar la nueva firma.
4. Probar con `curl` (ver ejemplo en el README de la VPS) que las peticiones firmadas funcionan y que las peticiones sin firma son rechazadas.
