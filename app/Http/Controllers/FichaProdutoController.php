<?php

namespace App\Http\Controllers;

use App\Models\Produto;
use App\Services\MovimentacaoService;
use Illuminate\View\View;

class FichaProdutoController extends Controller
{
    public function __invoke(Produto $produto, MovimentacaoService $movimentacoes): View
    {
        return view('produtos.ficha', [
            'produto' => $produto->load('lotes'),
            'movimentacoes' => $movimentacoes->historico($produto)->with('produto', 'responsavel')->limit(10)->get(),
        ]);
    }
}
