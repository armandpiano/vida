<?php

namespace Hexagonal\Adapters\Http;

use Hexagonal\Application\UseCase\ManageGastosUseCase;
use Hexagonal\Domain\Model\Documento;
use Hexagonal\Domain\Model\Gasto;

final class GastoController
{
    public function __construct(private ManageGastosUseCase $useCase)
    {
    }

    public function handle(): void
    {
        header('Content-Type: application/json');
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $empresa = $_GET['empresa'] ?? '08';

        if ($method === 'POST') {
            $payload = json_decode(file_get_contents('php://input'), true) ?? [];
            if (($payload['tipo'] ?? '') === 'registrar') {
                $gasto = new Gasto($payload['folio'] ?? 'HEX000', (float)($payload['total'] ?? 0), $empresa);
                $this->useCase->registrar($gasto);
                echo json_encode(['status' => 'ok']);
                return;
            }

            if (($payload['tipo'] ?? '') === 'adjuntar') {
                $doc = new Documento($payload['empresa'] ?? $empresa, $payload['archivo'] ?? 'dummy.pdf');
                $this->useCase->adjuntar($doc, $payload['folio'] ?? 'HEX000');
                echo json_encode(['status' => 'ok']);
                return;
            }
        }

        $gastos = $this->useCase->listar($empresa);
        $data = array_map(static fn(Gasto $gasto) => [
            'folio' => $gasto->getFolio(),
            'total' => $gasto->getTotal(),
            'empresa' => $gasto->getEmpresa(),
        ], $gastos);
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
    }
}
