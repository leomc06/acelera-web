<?php

namespace App\Enums;

enum StatusMovimentacao: string
{
    case Ativa = 'ativa';
    case Corrigida = 'corrigida';
    case Cancelada = 'cancelada';

    public function rotulo(): string
    {
        return ucfirst($this->value);
    }
}
