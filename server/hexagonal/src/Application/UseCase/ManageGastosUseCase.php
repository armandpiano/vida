<?php

namespace Hexagonal\Application\UseCase;

use Hexagonal\Domain\Model\Documento;
use Hexagonal\Domain\Model\Gasto;
use Hexagonal\Domain\Repository\GastoRepositoryInterface;

final class ManageGastosUseCase
{
    public function __construct(private GastoRepositoryInterface $repository)
    {
    }

    public function listar(string $empresa): array
    {
        return $this->repository->listarGastos($empresa);
    }

    public function registrar(Gasto $gasto): bool
    {
        return $this->repository->registrarGasto($gasto);
    }

    public function adjuntar(Documento $documento, string $folio): bool
    {
        return $this->repository->adjuntarDocumento($documento, $folio);
    }
}
