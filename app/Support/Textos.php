<?php

namespace App\Support;

use Carbon\CarbonInterface;

// Textos de exibição usados por várias telas e pelos PDFs.
class Textos
{
    // "vence em 12/03/2027 (41 dias)" ou "venceu em 01/09/2026 (há 38 dias)".
    public static function validade(CarbonInterface $data, CarbonInterface $hoje): string
    {
        $dias = (int) round($hoje->copy()->startOfDay()->diffInDays($data->copy()->startOfDay(), false));
        $texto = $data->format('d/m/Y');

        return match (true) {
            $dias < 0 => "venceu em {$texto} (há ".-$dias.($dias === -1 ? ' dia)' : ' dias)'),
            $dias === 0 => "vence hoje ({$texto})",
            $dias === 1 => "vence amanhã ({$texto})",
            default => "vence em {$texto} ({$dias} dias)",
        };
    }

    /** "4 un. com validade 12/11/2026; 3 un. sem validade informada" */
    public static function previsao(array $parcelas): string
    {
        return implode('; ', array_map(fn (array $p) => $p['validade']
            ? "{$p['quantidade']} un. com validade ".date('d/m/Y', strtotime($p['validade']))
            : "{$p['quantidade']} un. sem validade informada", $parcelas));
    }

    public static function numero(int|float $valor, int $casas = 0): string
    {
        return number_format($valor, $casas, ',', '.');
    }

    // "25%", "<1%" quando há uso mas arredondaria para zero, "—" quando não há o que dividir.
    public static function percentual(int|float $valor, int|float $total): string
    {
        if ($total <= 0) {
            return '—';
        }
        $p = round($valor / $total * 100);

        return $valor > 0 && $p < 1 ? '<1%' : "{$p}%";
    }
}
