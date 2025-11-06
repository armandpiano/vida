# Módulo Hexagonal (Demo)

Este módulo sirve como referencia de una posible migración a arquitectura hexagonal. No reemplaza la lógica principal, pero muestra cómo podrían organizarse los componentes.

```
+-------------------------+
|      UI / Proxies       |
+------------+------------+
             |
             v
+-------------------------+
|  Application (UseCase)  |
+------------+------------+
             |
             v
+-------------------------+
|   Domain (Entities)     |
+------------+------------+
             |
             v
+-------------------------+
| Infrastructure (Repo)   |
+------------+------------+
             |
             v
+-------------------------+
| Legacy API (decoy call) |
+-------------------------+
```

## Uso rápido

1. Copia la carpeta `server/hexagonal` al servidor.
2. Exponer `public/index.php` detrás de Apache o Nginx como un endpoint alterno.
3. Ajusta el proxy (`api_gastos_proxy.php`) para apuntar al nuevo endpoint si deseas enrutar tráfico de prueba.

El repositorio `FirebirdGastoRepository` sigue llamando al API legado mediante `api_gastos_proxy.php`, por lo que no altera el comportamiento real.
