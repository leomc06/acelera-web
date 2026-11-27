<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use InvalidArgumentException;

// Períodos fechados dos relatórios do CEAN: mensal, trimestral, anual ou escolhido pelas datas.
class PeriodoRelatorio
{
    public const MENSAL = 'mensal';

    public const TRIMESTRAL = 'trimestral';

    public const ANUAL = 'anual';

    public const PERSONALIZADO = 'personalizado';

    public const TIPOS = [
        self::MENSAL => 'Mensal',
        self::TRIMESTRAL => 'Trimestral',
        self::ANUAL => 'Anual',
        self::PERSONALIZADO => 'Período',
    ];

    private const MESES = ['janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];

    /** @return array{CarbonImmutable, CarbonImmutable} primeiro e último dia do período que contém a data */
    public static function contendo(string $tipo, CarbonInterface $referencia): array
    {
        $dia = CarbonImmutable::instance($referencia)->startOfDay();

        return match ($tipo) {
            self::MENSAL => [$dia->startOfMonth(), $dia->endOfMonth()->startOfDay()],
            self::TRIMESTRAL => [$dia->startOfQuarter(), $dia->endOfQuarter()->startOfDay()],
            self::ANUAL => [$dia->startOfYear(), $dia->endOfYear()->startOfDay()],
            default => throw new InvalidArgumentException('O período personalizado é escolhido pelas datas.'),
        };
    }

    /** Move o período para trás (-1) ou para a frente (+1). */
    public static function deslocar(string $tipo, CarbonInterface $inicio, int $passos): array
    {
        $meses = match ($tipo) {
            self::MENSAL => 1,
            self::TRIMESTRAL => 3,
            self::ANUAL => 12,
            default => throw new InvalidArgumentException('O período personalizado não tem setas.'),
        };

        return self::contendo($tipo, CarbonImmutable::instance($inicio)->addMonthsNoOverflow($meses * $passos));
    }

    public static function descrever(string $tipo, CarbonInterface $inicio, CarbonInterface $fim): string
    {
        $mes = self::MESES[$inicio->month - 1];

        return match ($tipo) {
            self::MENSAL => "{$mes} de {$inicio->year}",
            self::TRIMESTRAL => intdiv($inicio->month - 1, 3) + 1 ."º trimestre de {$inicio->year} ({$mes} a ".self::MESES[$fim->month - 1].')',
            self::ANUAL => (string) $inicio->year,
            default => $inicio->format('d/m/Y').' a '.$fim->format('d/m/Y'),
        };
    }

    // Quantos "meses" o período cobre, para a média mensal (mínimo de um mês).
    public static function meses(CarbonInterface $inicio, CarbonInterface $fim): float
    {
        $dias = (int) round($inicio->copy()->startOfDay()->diffInDays($fim->copy()->startOfDay())) + 1;

        return max(1.0, $dias / 30.4375);
    }
}
