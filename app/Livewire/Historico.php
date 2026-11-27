<?php

namespace App\Livewire;

use App\Enums\StatusMovimentacao;
use App\Enums\TipoMovimentacao;
use App\Services\MovimentacaoService;
use Carbon\CarbonImmutable;
use Illuminate\View\View;
use Livewire\Component;

class Historico extends Component
{
    // Desenhar centenas de linhas de uma vez deixa a tela lenta: mostra um bloco e "Mostrar mais" traz o próximo.
    private const BLOCO = 100;

    public string $busca = '';

    public string $tipo = '';

    public string $status = '';

    public bool $filtrarPeriodo = false;

    public string $de = '';

    public string $ate = '';

    public int $limite = self::BLOCO;

    public function mount(): void
    {
        $this->de = today()->subDays(30)->toDateString();
        $this->ate = today()->toDateString();
    }

    public function updated(string $campo): void
    {
        if ($campo !== 'limite') {
            $this->limite = self::BLOCO;
        }
    }

    public function mostrarMais(): void
    {
        $this->limite += self::BLOCO;
    }

    private function data(string $texto): ?CarbonImmutable
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $texto) ? CarbonImmutable::parse($texto) : null;
    }

    public function render(MovimentacaoService $movimentacoes): View
    {
        $inicio = $this->filtrarPeriodo ? $this->data($this->de) : null;
        $fim = $this->filtrarPeriodo ? $this->data($this->ate) : null;
        $periodoInvalido = $inicio && $fim && $inicio->gt($fim);

        $consulta = $movimentacoes->historico(
            inicio: $periodoInvalido ? null : $inicio,
            fim: $periodoInvalido ? null : $fim,
            tipo: TipoMovimentacao::tryFrom($this->tipo),
            status: StatusMovimentacao::tryFrom($this->status),
            busca: $this->busca,
        );

        return view('livewire.historico', [
            'total' => (clone $consulta)->count(),
            'movimentacoes' => $consulta->with('produto', 'responsavel')->limit(max(self::BLOCO, $this->limite))->get(),
            'periodoInvalido' => $periodoInvalido,
        ])->layout('layouts.app', ['title' => 'Movimentações']);
    }
}
