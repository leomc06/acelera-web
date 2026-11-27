<?php

namespace App\Livewire;

use App\Exceptions\RegraDeNegocio;
use App\Livewire\Concerns\SelecionaProduto;
use App\Services\MovimentacaoService;
use App\Support\Textos;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Component;

class RegistrarSaida extends Component
{
    use SelecionaProduto;

    public string $quantidade = '';

    public string $destino = '';

    public string $retiradoPor = '';

    public function conferir(): void
    {
        $this->resetErrorBag();
        $produto = $this->produto();
        $quantidade = $this->inteiro($this->quantidade);

        $problema = match (true) {
            ! $produto => 'Selecione um produto da lista.',
            ! $quantidade => 'Informe uma quantidade válida.',
            trim($this->destino) === '' => 'Informe o destino.',
            trim($this->retiradoPor) === '' => 'Informe quem está retirando o produto.',
            $quantidade > $produto->quantidadeAtual() => "Estoque insuficiente: há apenas {$produto->quantidadeAtual()} unidade(s) de \"{$produto->nome}\".",
            default => null,
        };

        $problema ? $this->erro($problema) : $this->confirmando = true;
    }

    public function confirmar(MovimentacaoService $movimentacoes)
    {
        Gate::authorize('registrar-saida');
        $produto = $this->produto();
        if (! $this->confirmando || ! $produto) {
            return;
        }

        try {
            $saida = $movimentacoes->registrarSaida($produto, (int) $this->quantidade, $this->destino, auth()->user(), $this->retiradoPor);
        } catch (RegraDeNegocio $e) {
            return $this->erro($e->getMessage());
        }

        return $this->concluir($produto, "Saída registrada: {$produto->nome} (−{$saida->quantidade}).");
    }

    public function render(MovimentacaoService $movimentacoes): View
    {
        $produto = $this->produto();
        $quantidade = $this->inteiro($this->quantidade);

        // Mostra de quais validades a saída vai tirar o produto (FEFO). Só exibe: quem decide é o serviço.
        $previsao = $produto && $produto->ativo && $quantidade && $quantidade <= $produto->quantidadeAtual()
            ? Textos::previsao($movimentacoes->previsaoDeSaida($produto, $quantidade))
            : null;

        return view('livewire.registrar-saida', [
            'produto' => $produto,
            'sugestoes' => $this->sugestoes(),
            'previsao' => $previsao,
        ])->layout('layouts.app', ['title' => 'Registrar saída']);
    }
}
