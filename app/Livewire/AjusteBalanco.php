<?php

namespace App\Livewire;

use App\Exceptions\RegraDeNegocio;
use App\Livewire\Concerns\SelecionaProduto;
use App\Services\MovimentacaoService;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Component;

class AjusteBalanco extends Component
{
    use SelecionaProduto;

    public string $apurada = '';

    public function conferir(): void
    {
        $this->resetErrorBag();

        $problema = match (true) {
            ! $this->produto() => 'Selecione um produto da lista.',
            $this->inteiro($this->apurada) === null => 'Informe a quantidade apurada na contagem.',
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
            $movimentacoes->registrarAjuste($produto, (int) $this->apurada, auth()->user());
        } catch (RegraDeNegocio $e) {
            return $this->erro($e->getMessage());
        }

        return $this->concluir($produto, "Ajuste de balanço registrado: {$produto->nome}.");
    }

    public function render(): View
    {
        $produto = $this->produto();
        $apurada = $this->inteiro($this->apurada);
        $diferenca = $produto && $apurada !== null ? $apurada - $produto->quantidadeAtual() : null;

        return view('livewire.ajuste-balanco', [
            'produto' => $produto,
            'sugestoes' => $this->sugestoes(),
            'diferenca' => $diferenca,
        ])->layout('layouts.app', ['title' => 'Ajuste de balanço']);
    }
}
