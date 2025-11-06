<?php

namespace Hexagonal\Domain\Repository;

use Hexagonal\Domain\Model\Gasto;
use Hexagonal\Domain\Model\Documento;

interface GastoRepositoryInterface
{
    /**
     * @return Gasto[]
     */
    public function listarGastos(string $empresa): array;

    public function registrarGasto(Gasto $gasto): bool;

    public function adjuntarDocumento(Documento $documento, string $folio): bool;
}
