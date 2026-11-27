<?php

namespace Tests\Feature;

use App\Enums\Categoria;
use App\Enums\TipoMovimentacao;
use App\Enums\TipoOrigem;
use App\Models\LoteEstoque;
use App\Models\Movimentacao;
use App\Models\Produto;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Tests\EstoqueTestCase;

// Os mesmos números conferidos no protótipo em C# contra a planilha original.
class DadosCeanTest extends EstoqueTestCase
{
    // Semeia aqui (e não com $seed) para os dados do CEAN não vazarem para os outros testes.
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function quantidade(string $nome): int
    {
        return Produto::where('nome', $nome)->sole()->quantidadeAtual();
    }

    public function test_produtos_quantidades_e_categorias_da_planilha(): void
    {
        $this->assertSame(134, Produto::count());
        $this->assertSame(4878, (int) LoteEstoque::sum('quantidade'));
        $this->assertSame(2, User::count());
        $this->assertSame(269, $this->quantidade('CLORIDRATO DE TRAMADOL - 50 MG - INJETÁVEL, AMPOLA'));
        $this->assertSame(400, $this->quantidade('MICROCHIP'));
        $this->assertSame(0, $this->quantidade('DIPIRONA 500 MG - ORAL, FRASCO 10 ML'));
        $this->assertSame(4, Produto::where('categoria', '!=', Categoria::Medicamento)->count());
        $this->assertSame(2, Produto::where('categoria', Categoria::Higiene)->count());
    }

    public function test_historico_importado(): void
    {
        $this->assertSame(713, Movimentacao::count());
        $this->assertSame(218, Movimentacao::where('tipo', TipoMovimentacao::Ajuste)->count());
        $this->assertSame(100, Movimentacao::where('tipo', TipoMovimentacao::Entrada)->count());
        $this->assertSame(395, Movimentacao::where('tipo', TipoMovimentacao::Saida)->count());
        $this->assertSame(19, Movimentacao::where('tipo_origem', TipoOrigem::Compra)->count());
        $this->assertSame(18, Movimentacao::where('tipo_origem', TipoOrigem::Compra)->whereNotNull('identificacao_origem')->count());
        $this->assertTrue(Movimentacao::where('identificacao_origem', '002000/2025')->exists());
    }

    public function test_cancelar_saida_importada_devolve_ao_estoque(): void
    {
        $saida = Movimentacao::where('tipo', TipoMovimentacao::Saida)->where('quantidade', '>', 0)->orderBy('id')->first();
        $antes = $saida->produto->quantidadeAtual();

        $this->movimentacoes()->cancelar($saida->id, 'Teste');

        $this->assertSame($antes + $saida->quantidade, $saida->produto->fresh()->quantidadeAtual());
    }

    public function test_semear_de_novo_nao_duplica(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(134, Produto::count());
        $this->assertSame(713, Movimentacao::count());
    }
}
