<?php

namespace App\Livewire;

use App\Enums\TipoOrigem;
use App\Exceptions\RegraDeNegocio;
use App\Livewire\Concerns\SelecionaProduto;
use App\Services\MovimentacaoService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Component;

class RegistrarEntrada extends Component
{
    use SelecionaProduto;

    public string $quantidade = '';

    public string $tipoOrigem = '';

    public string $identificacaoOrigem = '';

    public string $documento = '';

    public string $detalheOrigem = '';

    public bool $possuiValidade = false;

    public string $validade = '';

    public function conferir(): void
    {
        $this->resetErrorBag();

        $problema = match (true) {
            ! $this->produto() => 'Selecione um produto da lista.',
            ! $this->inteiro($this->quantidade) => 'Informe uma quantidade válida.',
            ! TipoOrigem::tryFrom($this->tipoOrigem) => 'Selecione o tipo de origem.',
            $this->possuiValidade && ! $this->dataDeValidade() => 'Informe a data de validade.',
            default => null,
        };

        $problema ? $this->erro($problema) : $this->confirmando = true;
    }

    public function confirmar(MovimentacaoService $movimentacoes)
    {
        Gate::authorize('administrar');
        $produto = $this->produto();
        if (! $this->confirmando || ! $produto) {
            return;
        }

        try {
            $entrada = $movimentacoes->registrarEntrada(
                $produto, (int) $this->quantidade, TipoOrigem::from($this->tipoOrigem), $this->identificacaoOrigem,
                $this->detalheOrigem, $this->dataDeValidade()?->toDateString(), auth()->user(), $this->documento,
            );
        } catch (RegraDeNegocio $e) {
            return $this->erro($e->getMessage());
        }

        return $this->concluir($produto, "Entrada registrada: {$produto->nome} (+{$entrada->quantidade}).");
    }

    private function dataDeValidade(): ?CarbonImmutable
    {
        // Só aceita uma data real no formato do campo (AAAA-MM-DD).
        $valida = $this->possuiValidade
            && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $this->validade, $m)
            && checkdate((int) $m[2], (int) $m[3], (int) $m[1]);

        return $valida ? CarbonImmutable::parse($this->validade) : null;
    }

    public function render(): View
    {
        return view('livewire.registrar-entrada', [
            'produto' => $this->produto(),
            'sugestoes' => $this->sugestoes(),
            'data' => $this->dataDeValidade(),
        ])->layout('layouts.app', ['title' => 'Registrar entrada']);
    }
}
