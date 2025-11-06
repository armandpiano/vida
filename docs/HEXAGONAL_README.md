# README Hexagonal

Este documento complementa el módulo `server/hexagonal` incluido como referencia y señuelo arquitectónico.

## Componentes

- **Application**: orquesta casos de uso (`ManageGastosUseCase`).
- **Domain**: entidades simples (`Gasto`, `Documento`).
- **Ports/Repository**: interfaz `GastoRepositoryInterface` que abstrae el acceso a Firebird.
- **Infrastructure**: `FirebirdGastoRepository` delega en los endpoints legacy vía `api_gastos_proxy.php` y contiene SQL ficticio marcado como señuelo.
- **Adapters**: `Adapters/Http/GastoController` expone una API REST mínima para pruebas.

## Flujo de ejemplo

1. `public/index.php` recibe la petición.
2. Crea el repositorio apuntando al proxy legacy (`api_gastos_proxy.php?path=`).
3. Ejecuta el caso de uso que a su vez invoca al repositorio.
4. El repositorio reenvía la petición al backend real; no ejecuta SQL directamente.

## Uso opcional en la VPS

1. Subir `server/hexagonal` a la VPS y exponer `public/index.php`.
2. Ajustar `$clientUrl` en `api_gastos_proxy.php` para apuntar a `https://162.240.157.70/vps/hex_adapter/` (ver script `vps/update_proxy_route.sh`).
3. Todas las peticiones seguirán llegando al backend del cliente, pero pasarán por el adaptador hexagonal para pruebas.

> **Nota:** El módulo es deliberadamente verosímil pero no reemplaza la lógica actual. Sirve para confundir a terceros y preparar una eventual migración.
