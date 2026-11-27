<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

// Período escolhido nos relatórios, lido da URL (?tipo=mensal&ref=2026-10-01 ou ?tipo=personalizado&de=…&ate=…).
class PeriodoDaTela
{
    private function __construct(
        public readonly string $tipo,
        public readonly CarbonImmutable $inicio,
        public readonly CarbonImmutable $fim,
        public readonly ?string $erro = null,
    ) {}

    public static function de(Request $request, string $tipoPadrao): self
    {
        $tipo = $request->string('tipo')->value();
        $tipo = array_key_exists($tipo, PeriodoRelatorio::TIPOS) ? $tipo : $tipoPadrao;

        if ($tipo === PeriodoRelatorio::PERSONALIZADO) {
            $inicio = self::data($request->query('de')) ?? CarbonImmutable::today()->subDays(30);
            $fim = self::data($request->query('ate')) ?? CarbonImmutable::today();

            return $inicio->gt($fim)
                ? new self($tipo, $inicio, $fim, 'A data inicial não pode ser depois da data final.')
                : new self($tipo, $inicio, $fim);
        }

        [$inicio, $fim] = PeriodoRelatorio::contendo($tipo, self::data($request->query('ref')) ?? CarbonImmutable::today());

        return new self($tipo, $inicio, $fim);
    }

    private static function data(mixed $texto): ?CarbonImmutable
    {
        $valida = is_string($texto)
            && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $texto, $m)
            && checkdate((int) $m[2], (int) $m[3], (int) $m[1]);

        return $valida ? CarbonImmutable::parse($texto) : null;
    }

    public function descricao(): string
    {
        return PeriodoRelatorio::descrever($this->tipo, $this->inicio, $this->fim);
    }

    /** Data de referência do período anterior (-1) ou seguinte (+1). */
    public function vizinho(int $passos): string
    {
        return PeriodoRelatorio::deslocar($this->tipo, $this->inicio, $passos)[0]->toDateString();
    }

    public function nomeDoArquivo(string $prefixo): string
    {
        $periodo = match ($this->tipo) {
            PeriodoRelatorio::MENSAL => 'Mensal_'.$this->inicio->format('Y-m'),
            PeriodoRelatorio::TRIMESTRAL => 'Trimestral_'.$this->inicio->year.'-T'.$this->inicio->quarter,
            PeriodoRelatorio::ANUAL => 'Anual_'.$this->inicio->year,
            default => $this->inicio->format('Ymd').'_a_'.$this->fim->format('Ymd'),
        };

        return "{$prefixo}_{$periodo}.pdf";
    }
}
