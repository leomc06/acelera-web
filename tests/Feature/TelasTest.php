<?php

namespace Tests\Feature;

use App\Livewire\CorrigirCancelar;
use App\Livewire\ProdutoForm;
use App\Livewire\RegistrarEntrada;
use App\Livewire\RegistrarSaida;
use App\Models\Movimentacao;
use App\Models\Produto;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Livewire\Livewire;
use Tests\EstoqueTestCase;

class TelasTest extends EstoqueTestCase
{
    private const SO_DO_ADMINISTRATIVO = [
        '/produtos/novo', '/entrada', '/ajuste', '/relatorios/consumo', '/relatorios/categorias', '/graficos',
        '/relatorios/consumo/pdf?tipo=anual&ref=2026-01-01', '/relatorios/categorias/pdf?tipo=anual&ref=2026-01-01',
    ];

    private function administrador(): User
    {
        return User::where('login', 'admin')->sole();
    }

    // Semeia aqui (e não com $seed) para os dados do CEAN não vazarem para os outros testes.
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_telas_abrem_para_o_administrativo(): void
    {
        $this->actingAs($this->administrador());
        $produto = Produto::first();
        $movimentacao = Movimentacao::first();

        foreach (['/', '/estoque', "/produtos/{$produto->id}", "/produtos/{$produto->id}/editar", '/movimentacoes',
            "/movimentacoes/{$movimentacao->id}/corrigir", '/saida', "/entrada?produto={$produto->id}",
            '/graficos?tipo=anual&ref=2026-01-01&forma=pie&menos=1', '/relatorios/consumo?tipo=personalizado&de=2026-12-01&ate=2026-01-01',
            ...self::SO_DO_ADMINISTRATIVO] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_veterinario_consulta_e_registra_saida_mas_nao_administra(): void
    {
        $this->actingAs(User::where('login', 'vet')->sole());
        $id = Produto::first()->id;
        $mov = Movimentacao::first()->id;

        foreach (['/', '/estoque', "/produtos/{$id}", '/movimentacoes', '/saida'] as $url) {
            $this->get($url)->assertOk();
        }
        foreach ([...self::SO_DO_ADMINISTRATIVO, "/produtos/{$id}/editar", "/movimentacoes/{$mov}/corrigir"] as $url) {
            $this->get($url)->assertForbidden();
        }
        Livewire::test(RegistrarEntrada::class)->call('confirmar')->assertForbidden();
        Livewire::test(CorrigirCancelar::class, ['movimentacao' => Movimentacao::first()])->set('motivo', 'x')->call('cancelar')->assertForbidden();
        Livewire::test(ProdutoForm::class)->set('nome', 'Intruso')->set('categoria', 'insumo')->call('salvar')->assertForbidden();
    }

    public function test_saida_pede_conferencia_antes_de_gravar(): void
    {
        $this->actingAs(User::where('login', 'vet')->sole());
        $produto = Produto::where('nome', 'MICROCHIP')->sole();
        $antes = Movimentacao::count();

        $tela = Livewire::test(RegistrarSaida::class)
            ->call('escolher', $produto->id)
            ->set('quantidade', '3')->set('destino', 'Canil')->set('retiradoPor', 'Maria');

        $tela->call('confirmar'); // sem conferir não grava
        $this->assertSame($antes, Movimentacao::count());

        $tela->call('conferir')->assertSet('confirmando', true)->assertSee('400 → 397');
        $tela->set('quantidade', '4')->assertSet('confirmando', false); // mudou: conferir de novo
        $tela->call('conferir')->call('confirmar')->assertRedirect(route('produtos.ficha', $produto));

        $this->assertSame(396, $produto->fresh()->quantidadeAtual());
        $this->assertSame('vet', Movimentacao::latest('id')->first()->responsavel->login);
    }

    public function test_cadastro_avisa_nome_parecido(): void
    {
        $this->actingAs($this->administrador());

        $tela = Livewire::test(ProdutoForm::class)->set('nome', 'microchip!')->set('categoria', 'microchip')->call('salvar');
        $tela->assertSee('cadastrar mesmo assim');
        $this->assertSame(134, Produto::count());

        $tela->call('salvar', true)->assertHasNoErrors();
        $this->assertSame(135, Produto::count());
    }

    public function test_pdf_e_gerado(): void
    {
        $resposta = $this->actingAs($this->administrador())->get('/relatorios/consumo/pdf?tipo=anual&ref=2026-01-01');

        $resposta->assertDownload('Relatorio_Consumo_CEAN_Anual_2026.pdf');
        $this->assertStringStartsWith('%PDF', $resposta->getContent());
    }
}
