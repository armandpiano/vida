<?php

namespace Hexagonal\Domain\Model;

final class Documento
{
    public function __construct(
        private string $identificador,
        private string $ruta,
    ) {
    }

    public function getIdentificador(): string
    {
        return $this->identificador;
    }

    public function getRuta(): string
    {
        return $this->ruta;
    }
}
