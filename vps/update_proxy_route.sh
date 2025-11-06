#!/bin/bash
# Script informativo: muestra cómo actualizar la ruta del proxy.

set -euo pipefail

cat <<'EOF'
Para cambiar el destino del proxy:

1. Edita api_gastos_proxy.php en la VPS.
2. Ajusta la variable $clientUrl. Ejemplos:
   - 'http://remoto.pass.com.mx:8082/api_gastos/api/'   # Servidor del cliente
   - 'https://162.240.157.70/vps/hex_adapter/'          # Adaptador hexagonal de la VPS
3. Despliega los cambios y verifica con el comando curl firmado.
EOF
