<?php

use App\Http\Controllers\FichaProdutoController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\PainelController;
use App\Http\Controllers\RelatorioController;
use App\Livewire\AjusteBalanco;
use App\Livewire\CorrigirCancelar;
use App\Livewire\Estoque;
use App\Livewire\Historico;
use App\Livewire\ProdutoForm;
use App\Livewire\RegistrarEntrada;
use App\Livewire\RegistrarSaida;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/entrar', [LoginController::class, 'formulario'])->name('login');
    Route::post('/entrar', [LoginController::class, 'entrar']);
});

Route::middleware('auth')->group(function () {
    Route::post('/sair', [LoginController::class, 'sair'])->name('sair');

    // Os dois perfis: consultar e registrar saída.
    Route::get('/', PainelController::class)->name('painel');
    Route::livewire('/estoque', Estoque::class)->name('estoque');
    Route::get('/produtos/{produto}', FichaProdutoController::class)->whereNumber('produto')->name('produtos.ficha');
    Route::livewire('/movimentacoes', Historico::class)->name('movimentacoes');
    Route::livewire('/saida', RegistrarSaida::class)->middleware('can:registrar-saida')->name('saida');

    // Só o Administrativo.
    Route::middleware('can:administrar')->group(function () {
        Route::livewire('/produtos/novo', ProdutoForm::class)->name('produtos.novo');
        Route::livewire('/produtos/{produto}/editar', ProdutoForm::class)->whereNumber('produto')->name('produtos.editar');
        Route::livewire('/entrada', RegistrarEntrada::class)->name('entrada');
        Route::livewire('/ajuste', AjusteBalanco::class)->name('ajuste');
        Route::livewire('/movimentacoes/{movimentacao}/corrigir', CorrigirCancelar::class)->whereNumber('movimentacao')->name('movimentacoes.corrigir');
        Route::get('/relatorios/consumo', [RelatorioController::class, 'consumo'])->name('relatorios.consumo');
        Route::get('/relatorios/consumo/pdf', [RelatorioController::class, 'consumoPdf'])->name('relatorios.consumo.pdf');
        Route::get('/relatorios/categorias', [RelatorioController::class, 'categorias'])->name('relatorios.categorias');
        Route::get('/relatorios/categorias/pdf', [RelatorioController::class, 'categoriasPdf'])->name('relatorios.categorias.pdf');
        Route::get('/graficos', [RelatorioController::class, 'graficos'])->name('graficos');
    });
});
