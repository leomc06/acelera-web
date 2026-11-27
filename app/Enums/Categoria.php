<?php

namespace App\Enums;

// A ordem dos casos é a ordem em que as categorias aparecem nas listas de escolha.
enum Categoria: string
{
    case Medicamento = 'medicamento';
    case Insumo = 'insumo';
    case Alimentar = 'alimentar';
    case EquipamentoHospitalar = 'equipamento_hospitalar';
    case Higiene = 'higiene';
    case Microchip = 'microchip';

    public function rotulo(): string
    {
        return match ($this) {
            self::Medicamento => 'Medicamento',
            self::Insumo => 'Insumo',
            self::Alimentar => 'Alimentar',
            self::EquipamentoHospitalar => 'Equipamento hospitalar',
            self::Higiene => 'Higiene',
            self::Microchip => 'Microchip',
        };
    }
}
