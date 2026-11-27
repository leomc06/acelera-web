<?php

namespace Tests\Feature;

use App\Enums\Categoria;
use App\Enums\Situacao;
use App\Services\EstoqueService;
use App\Support\Textos;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\EstoqueTestCase;

class ProdutoEEstoqueTest extends EstoqueTestCase
{
    public static function saudes(): array
    {
        // quantidade, mínimo, saudável, abaixo do mínimo, crítico
        return [
            [11, 10, true, false, false],
            [10, 10, false, true, false],
            [6, 10, false, true, false],
            [5, 10, false, true, true],
            [0, 10, false, true, true],
            [1, null, true, false, false],
            [0, null, false, false, false],
        ];
    }

    #[DataProvider('saudes')]
    public function test_situacao_em_relacao_ao_minimo(int $quantidade, ?int $minimo, bool $saudavel, bool $abaixo, bool $critico): void
    {
        $p = $this->produto(minimo: $minimo);
        if ($quantidade > 0) {
            $this->entrada($p, $quantidade);
        }
        $p = $p->fresh();

        $this->assertSame([$saudavel, $abaixo, $critico, $quantidade === 0], [$p->estaSaudavel(), $p->estaAbaixoDoMinimo(), $p->estaCritico(), $p->estaSemEstoque()]);
    }

    public function test_percentual_em_relacao_ao_minimo(): void
    {
        $p = $this->produto(minimo: 50);
        $this->entrada($p, 63);

        $this->assertSame(126, $p->fresh()->percentualDoMinimo());
        $this->assertNull($this->produto('Outro', null)->percentualDoMinimo());
    }

    public function test_alertas_de_validade_e_filtros(): void
    {
        $this->entrada($this->produto('Vence hoje', null), 5, $this->dia(0));
        $this->entrada($this->produto('No limite', null), 5, $this->dia(30));
        $this->entrada($this->produto('Fora da janela', null), 5, $this->dia(31));
        $this->entrada($this->produto('Sem data', null), 5);
        $vencido = $this->produto('Vencido', null);
        $this->entrada($vencido, 5, $this->dia(-1));
        $this->entrada($vencido, 5, $this->dia(5));
        $estoque = app(EstoqueService::class);
        $nomes = fn (Situacao $s) => $estoque->filtrar(situacao: $s)->pluck('nome')->all();

        $this->assertSame(['Vencido'], $nomes(Situacao::Vencido));
        $this->assertSame(['No limite', 'Vence hoje'], $nomes(Situacao::ValidadeProxima));
        $this->assertSame(2, $estoque->contagens()[Situacao::ValidadeProxima->value]);
        $this->assertSame(5, $estoque->contagens()[Situacao::Todos->value]);
    }

    public function test_saldo_vencido_ja_consumido_nao_alerta(): void
    {
        $p = $this->produto();
        $this->entrada($p, 10, $this->dia(-10));
        $this->saida($p, 10);

        $this->assertFalse($p->fresh()->temLoteVencido(today()));
        $this->assertSame([], app(EstoqueService::class)->filtrar(situacao: Situacao::Vencido)->all());
    }

    public function test_busca_ignora_acentos_e_maiusculas_e_combina_com_categoria(): void
    {
        $this->produto('CLORIDRATO DE LIDOCAÍNA INJETÁVEL');
        $this->produto('Ração 100%', categoria: Categoria::Alimentar);
        $estoque = app(EstoqueService::class);

        $this->assertCount(1, $estoque->filtrar('  lidocaina '));
        $this->assertCount(1, $estoque->filtrar('injetavel'));
        $this->assertCount(1, $estoque->filtrar('RACAO', Categoria::Alimentar));
        $this->assertCount(0, $estoque->filtrar('racao', Categoria::Medicamento));
        $this->assertCount(1, $estoque->filtrar('%'), 'o % digitado é texto, não curinga');
        $this->assertCount(0, $estoque->filtrar('_'));
    }

    public function test_cadastro_apara_espacos_e_valida(): void
    {
        $p = $this->produtos()->cadastrar('  DIPIRONA  ', Categoria::Medicamento, '  ampola ', 5);

        $this->assertSame(['DIPIRONA', 'ampola'], [$p->nome, $p->apresentacao]);
        $this->assertRecusa(fn () => $this->produtos()->cadastrar('   ', Categoria::Insumo), 'nome');
        $this->assertRecusa(fn () => $this->produtos()->cadastrar('X', Categoria::Insumo, null, -1), 'negativo');
    }

    public function test_produto_identico_e_recusado_mas_outra_apresentacao_nao(): void
    {
        $original = $this->produtos()->cadastrar('Dipirona 500mg', Categoria::Medicamento, 'Comprimido');
        $outro = $this->produtos()->cadastrar('Ração', Categoria::Alimentar, null, 3);

        $this->assertRecusa(fn () => $this->produtos()->cadastrar(' DIPIRONA 500MG ', Categoria::Medicamento, ' comprimido '), 'Já existe');
        $this->assertRecusa(fn () => $this->produtos()->alterar($outro, 'dipirona 500mg', Categoria::Medicamento, 'Comprimido', 9), 'Já existe');
        $this->assertSame(['Ração', 3], [$outro->fresh()->nome, $outro->fresh()->estoque_minimo]);

        $this->produtos()->cadastrar('Dipirona 500mg', Categoria::Medicamento, 'Injetável');
        $this->produtos()->alterar($original, 'Dipirona 500mg', Categoria::Medicamento, 'Comprimido', 8);
        $this->assertSame(8, $original->fresh()->estoque_minimo);
    }

    public function test_nome_parecido_e_detectado(): void
    {
        $p = $this->produto('SULFATO DE MORFINA - INJETÁVEL, AMPOLA');

        $this->assertNotNull($this->produtos()->porNomeSemelhante('sulfato de morfina injetável ampola'));
        $this->assertNull($this->produtos()->porNomeSemelhante('Dipirona'));
        $this->assertNull($this->produtos()->porNomeSemelhante($p->nome, $p->id));
    }

    public function test_texto_da_validade(): void
    {
        $hoje = today()->setDate(2026, 10, 9);

        $this->assertSame('vence amanhã (10/10/2026)', Textos::validade($hoje->copy()->addDay(), $hoje));
        $this->assertSame('venceu em 08/10/2026 (há 1 dia)', Textos::validade($hoje->copy()->subDay(), $hoje));
        $this->assertSame('vence em 19/10/2026 (10 dias)', Textos::validade($hoje->copy()->addDays(10), $hoje));
        $this->assertSame('<1%', Textos::percentual(1, 4621));
        $this->assertSame('—', Textos::percentual(5, 0));
    }
}
