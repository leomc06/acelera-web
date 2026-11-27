<?php

namespace App\Enums;

enum Perfil: string
{
    case Administrativo = 'administrativo';
    case Veterinario = 'veterinario';

    public function rotulo(): string
    {
        return match ($this) {
            self::Administrativo => 'Administrativo',
            self::Veterinario => 'Veterinário',
        };
    }
}
