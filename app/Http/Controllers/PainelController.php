<?php

namespace App\Http\Controllers;

use App\Enums\Situacao;
use App\Services\EstoqueService;
use App\Services\MovimentacaoService;
use Illuminate\View\View;

class PainelController extends Controller
{
    public function __invoke(EstoqueService $estoque, MovimentacaoService $movimentacoes): View
    {
        return view('painel', [
            'contagens' => $estoque->contagens(),
            'situacoes' => Situacao::cases(),
            'movimentacoes' => $movimentacoes->historico()->with('produto', 'responsavel')->limit(8)->get(),
        ]);
    }
}
