<?php

namespace App\Enums;

enum TipoOrigem: string
{
    case Compra = 'compra';
    case Concessao = 'concessao';
    case Doacao = 'doacao';

    public function rotulo(): string
    {
        return match ($this) {
            self::Compra => 'Compra',
            self::Concessao => 'Concessão',
            self::Doacao => 'Doação',
        };
    }
}
