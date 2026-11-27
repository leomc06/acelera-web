<?php

namespace App\Livewire\Concerns;

use App\Models\Produto;
use Illuminate\Support\Collection;
use Livewire\Attributes\Locked;

// Escolha de um produto já cadastrado (nunca texto livre), usada nas telas de movimentação.
trait SelecionaProduto
{
    #[Locked]
    public ?int $produtoId = null;

    public string $buscaProduto = '';

    // Confirmação pendente: qualquer mudança nos campos exige conferir de novo.
    #[Locked]
    public bool $confirmando = false;

    public function mount(): void
    {
        $this->produtoId = Produto::ativos()->find(request()->integer('produto'))?->id;
    }

    public function updated(): void
    {
        $this->confirmando = false;
        $this->resetErrorBag();
    }

    public function escolher(int $id): void
    {
        $this->produtoId = Produto::ativos()->findOrFail($id)->id;
        $this->buscaProduto = '';
        $this->updated();
    }

    public function trocarProduto(): void
    {
        $this->produtoId = null;
        $this->updated();
    }

    public function revisar(): void
    {
        $this->confirmando = false;
    }

    protected function produto(): ?Produto
    {
        return $this->produtoId ? Produto::with('lotes')->find($this->produtoId) : null;
    }

    protected function sugestoes(): Collection
    {
        return $this->produtoId ? collect() : Produto::ativos()->comNome($this->buscaProduto)->with('lotes')->orderBy('nome')->limit(20)->get();
    }

    protected function inteiro(string $texto): ?int
    {
        $texto = trim($texto);

        return ctype_digit($texto) && strlen($texto) <= 7 ? (int) $texto : null;
    }

    protected function erro(string $mensagem): void
    {
        $this->confirmando = false;
        $this->addError('geral', $mensagem);
    }

    protected function concluir(Produto $produto, string $aviso)
    {
        session()->flash('aviso', $aviso." Estoque agora: {$produto->fresh()->quantidadeAtual()}.");

        return $this->redirectRoute('produtos.ficha', $produto);
    }
}
