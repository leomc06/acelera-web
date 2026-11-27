<?php

namespace App\Enums;

// Situações de alerta usadas para filtrar o Estoque.
enum Situacao: string
{
    case Todos = 'todos';
    case SemEstoque = 'sem_estoque';
    case Critico = 'critico';
    case AbaixoDoMinimo = 'abaixo_do_minimo';
    case ValidadeProxima = 'validade_proxima';
    case Vencido = 'vencido';

    public function rotulo(): string
    {
        return match ($this) {
            self::Todos => 'Todos',
            self::SemEstoque => 'Sem estoque',
            self::Critico => 'Estoque crítico',
            self::AbaixoDoMinimo => 'Abaixo do mínimo',
            self::ValidadeProxima => 'Validade próxima',
            self::Vencido => 'Vencidos',
        };
    }
}
