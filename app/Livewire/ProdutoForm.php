<?php

namespace App\Livewire;

use App\Enums\Categoria;
use App\Exceptions\RegraDeNegocio;
use App\Models\Produto;
use App\Services\ProdutoService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

class ProdutoForm extends Component
{
    #[Locked]
    public ?int $produtoId = null;

    public string $nome = '';

    public string $apresentacao = '';

    public string $categoria = '';

    public string $estoqueMinimo = '';

    // Nome do produto parecido que o usuário precisa confirmar antes de gravar.
    public ?string $parecido = null;

    public function mount(?Produto $produto = null): void
    {
        if ($produto?->exists) {
            $this->produtoId = $produto->id;
            $this->nome = $produto->nome;
            $this->apresentacao = (string) $produto->apresentacao;
            $this->categoria = $produto->categoria->value;
            $this->estoqueMinimo = (string) $produto->estoque_minimo;
        }
    }

    public function updated(): void
    {
        $this->parecido = null;
    }

    public function salvar(ProdutoService $produtos, bool $mesmoParecido = false)
    {
        Gate::authorize('administrar');
        $this->resetErrorBag();
        $dados = $this->validate([
            'nome' => ['required', 'string', 'max:255'],
            'apresentacao' => ['nullable', 'string', 'max:255'],
            'categoria' => ['required', Rule::enum(Categoria::class)],
            'estoqueMinimo' => ['nullable', 'integer', 'min:0', 'max:1000000'],
        ], [
            'nome.required' => 'Informe o nome do produto.',
            'categoria.required' => 'Selecione a categoria.',
            'estoqueMinimo.*' => 'Informe um estoque mínimo válido.',
        ]);
        $minimo = trim($dados['estoqueMinimo'] ?? '') === '' ? null : (int) $dados['estoqueMinimo'];
        $categoria = Categoria::from($dados['categoria']);

        $identico = $produtos->existeIdentico($this->nome, $this->apresentacao, $this->produtoId);
        if (! $identico && ! $mesmoParecido && $existente = $produtos->porNomeSemelhante($this->nome, $this->produtoId)) {
            $this->parecido = $existente->nome;

            return;
        }

        try {
            $produto = $this->produtoId
                ? $produtos->alterar(Produto::findOrFail($this->produtoId), $this->nome, $categoria, $this->apresentacao, $minimo)
                : $produtos->cadastrar($this->nome, $categoria, $this->apresentacao, $minimo);
        } catch (RegraDeNegocio $erro) {
            $this->addError('geral', $erro->getMessage());

            return;
        }

        session()->flash('aviso', ($this->produtoId ? 'Produto atualizado: ' : 'Produto cadastrado: ').$produto->nome.'.');

        return $this->redirectRoute('produtos.ficha', $produto);
    }

    public function render(): View
    {
        $titulo = $this->produtoId ? 'Editar produto' : 'Cadastrar produto';

        return view('livewire.produto-form', ['titulo' => $titulo])->layout('layouts.app', ['title' => $titulo]);
    }
}
