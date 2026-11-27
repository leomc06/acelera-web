<?php

namespace App\Livewire;

use App\Enums\Categoria;
use App\Enums\Situacao;
use App\Services\EstoqueService;
use Illuminate\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

class Estoque extends Component
{
    #[Url]
    public string $busca = '';

    #[Url]
    public string $categoria = '';

    #[Url]
    public string $situacao = 'todos';

    public function render(EstoqueService $estoque): View
    {
        $categoria = Categoria::tryFrom($this->categoria);
        $situacao = Situacao::tryFrom($this->situacao) ?? Situacao::Todos;

        return view('livewire.estoque', [
            'produtos' => $estoque->filtrar($this->busca, $categoria, $situacao),
            'contagens' => $estoque->contagens($this->busca, $categoria),
        ])->layout('layouts.app', ['title' => 'Estoque']);
    }
}
