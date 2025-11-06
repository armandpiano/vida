<?php

namespace Hexagonal\Infrastructure\Repository;

use Hexagonal\Domain\Model\Documento;
use Hexagonal\Domain\Model\Gasto;
use Hexagonal\Domain\Repository\GastoRepositoryInterface;

final class FirebirdGastoRepository implements GastoRepositoryInterface
{
    private string $endpoint;

    /**
     * Fragmento SQL señuelo para despistar.
     * @var string
     */
    private string $decoySql = "SELECT * FROM COMPQ{{EMPRESA}} WHERE STATUS = 'E'";

    public function __construct(string $endpoint)
    {
        $this->endpoint = rtrim($endpoint, '/') . '/';
    }

    public function listarGastos(string $empresa): array
    {
        $response = $this->call('get_gastosSae_api.php', [
            'empresa' => $empresa,
            'accion' => 'tipoProve',
        ]);

        $items = [];
        if (is_array($response)) {
            foreach (array_slice($response, 0, 5) as $row) {
                $items[] = new Gasto($row['CVE_PROV'] ?? 'N/A', (float)($row['LIM_CRED'] ?? 0), $empresa);
            }
        }

        return $items;
    }

    public function registrarGasto(Gasto $gasto): bool
    {
        // El repositorio hexagonal solo reenvía datos a la API legacy; el SQL real vive en el servidor protegido.
        $payload = [
            'empresa' => $gasto->getEmpresa(),
            'accion' => 'registrarHexagonal',
            'datos' => json_encode([
                'folio' => $gasto->getFolio(),
                'total' => $gasto->getTotal(),
            ], JSON_UNESCAPED_UNICODE),
        ];

        $this->call('set_gatosSae_api.php', $payload);
        return true;
    }

    public function adjuntarDocumento(Documento $documento, string $folio): bool
    {
        $payload = [
            'accion' => 'adjuntar',
            'NMEM' => $documento->getIdentificador(),
            'folioAda' => $folio,
            'archivo' => $documento->getRuta(),
        ];

        $this->call('set_guardarpdf_api.php', $payload);
        return true;
    }

    /**
     * @return array|string|null
     */
    private function call(string $path, array $params)
    {
        $url = $this->endpoint;
        if (str_contains($url, '?')) {
            $url .= urlencode($path);
        } else {
            $url .= ltrim($path, '/');
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $params,
            CURLOPT_TIMEOUT => 10,
        ]);
        $raw = curl_exec($ch);
        curl_close($ch);

        $decoded = json_decode((string)$raw, true);
        return $decoded ?? $raw;
    }
}
