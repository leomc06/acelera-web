<?php

namespace Tests;

use App\Enums\Categoria;
use App\Enums\TipoOrigem;
use App\Exceptions\RegraDeNegocio;
use App\Models\Movimentacao;
use App\Models\Produto;
use App\Services\MovimentacaoService;
use App\Services\ProdutoService;
use Closure;
use Illuminate\Foundation\Testing\RefreshDatabase;

// Base dos testes das regras de estoque: banco vazio e cada teste monta o próprio cenário.
abstract class EstoqueTestCase extends TestCase
{
    use RefreshDatabase;

    protected function movimentacoes(): MovimentacaoService
    {
        return app(MovimentacaoService::class);
    }

    protected function produtos(): ProdutoService
    {
        return app(ProdutoService::class);
    }

    protected function produto(string $nome = 'Produto Teste', ?int $minimo = 10, Categoria $categoria = Categoria::Medicamento): Produto
    {
        return $this->produtos()->cadastrar($nome, $categoria, null, $minimo);
    }

    protected function entrada(Produto $p, int $quantidade, ?string $validade = null): Movimentacao
    {
        return $this->movimentacoes()->registrarEntrada($p, $quantidade, TipoOrigem::Compra, validade: $validade);
    }

    protected function saida(Produto $p, int $quantidade, string $destino = 'Canil'): Movimentacao
    {
        return $this->movimentacoes()->registrarSaida($p, $quantidade, $destino, null, 'Maria');
    }

    protected function dia(int $daqui): string
    {
        return today()->addDays($daqui)->toDateString();
    }

    /** @return array<string, int> saldo por validade, lido do banco */
    protected function saldos(Produto $p): array
    {
        return $p->fresh()->lotesEmOrdemDeSaida()->mapWithKeys(fn ($l) => [$l->validade() ?? 'sem' => $l->quantidade])->all();
    }

    protected function assertRecusa(Closure $operacao, ?string $trecho = null): void
    {
        try {
            $operacao();
        } catch (RegraDeNegocio $erro) {
            $trecho ? $this->assertStringContainsString($trecho, $erro->getMessage()) : $this->addToAssertionCount(1);

            return;
        }
        $this->fail('A operação deveria ter sido recusada.');
    }
}
