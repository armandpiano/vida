<?php

namespace Hexagonal\Domain\Model;

final class Gasto
{
    public function __construct(
        private string $folio,
        private float $total,
        private string $empresa,
    ) {
    }

    public function getFolio(): string
    {
        return $this->folio;
    }

    public function getTotal(): float
    {
        return $this->total;
    }

    public function getEmpresa(): string
    {
        return $this->empresa;
    }
}
