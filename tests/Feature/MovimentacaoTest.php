<?php

namespace Tests\Feature;

use App\Enums\StatusMovimentacao;
use App\Enums\TipoMovimentacao;
use App\Enums\TipoOrigem;
use App\Models\Movimentacao;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\EstoqueTestCase;

class MovimentacaoTest extends EstoqueTestCase
{
    public function test_entradas_com_a_mesma_validade_somam_no_mesmo_saldo(): void
    {
        $p = $this->produto();
        $this->entrada($p, 5, $this->dia(10));
        $this->entrada($p, 7, $this->dia(90));
        $this->entrada($p, 3, $this->dia(10));
        $this->entrada($p, 2);
        $this->entrada($p, 4);

        $this->assertSame([$this->dia(10) => 8, $this->dia(90) => 7, 'sem' => 6], $this->saldos($p));
    }

    public function test_saida_segue_fefo_e_sem_validade_sai_por_ultimo(): void
    {
        $p = $this->produto();
        $this->entrada($p, 10, $this->dia(60));
        $this->entrada($p, 4, $this->dia(10));
        $this->entrada($p, 6);

        $previsao = $this->movimentacoes()->previsaoDeSaida($p, 7);
        $this->assertSame([['validade' => $this->dia(10), 'quantidade' => 4], ['validade' => $this->dia(60), 'quantidade' => 3]], $previsao);
        $this->assertSame(20, $p->fresh()->quantidadeAtual(), 'a previsão não altera nada');

        $saida = $this->saida($p, 7);

        $this->assertSame([$this->dia(60) => 7, 'sem' => 6], $this->saldos($p));
        $this->assertSame('Canil', $saida->destino);
        $this->assertSame([4, 3], $saida->lotesConsumidos->pluck('quantidade')->all());
    }

    public function test_saida_de_todo_o_estoque_zera(): void
    {
        $p = $this->produto();
        $this->entrada($p, 5);
        $this->saida($p, 5);

        $this->assertSame([], $this->saldos($p));
    }

    public static function saidasInvalidas(): array
    {
        return [
            'maior que o estoque' => [11, 'Canil', 'Maria', 'disponível'],
            'zero' => [0, 'Canil', 'Maria', 'maior que zero'],
            'negativa' => [-3, 'Canil', 'Maria', 'maior que zero'],
            'sem destino' => [2, '  ', 'Maria', 'destino'],
            'sem retirante' => [2, 'Canil', '   ', 'retirando'],
        ];
    }

    #[DataProvider('saidasInvalidas')]
    public function test_saida_invalida_e_recusada_sem_alterar_nada(int $quantidade, string $destino, string $retirante, string $mensagem): void
    {
        $p = $this->produto();
        $this->entrada($p, 10);

        $this->assertRecusa(fn () => $this->movimentacoes()->registrarSaida($p, $quantidade, $destino, null, $retirante), $mensagem);

        $this->assertSame(10, $p->fresh()->quantidadeAtual());
        $this->assertSame(1, Movimentacao::count());
    }

    public function test_produto_inativo_nao_aceita_movimentacao(): void
    {
        $p = $this->produto();
        $this->entrada($p, 10);
        $p->update(['ativo' => false]);

        $this->assertRecusa(fn () => $this->entrada($p, 1), 'inativo');
        $this->assertRecusa(fn () => $this->saida($p, 1), 'inativo');
        $this->assertRecusa(fn () => $this->movimentacoes()->registrarAjuste($p, 1), 'inativo');
    }

    public function test_ajuste_grava_anterior_apurada_e_diferenca(): void
    {
        $p = $this->produto();
        $this->entrada($p, 10);

        $paraMais = $this->movimentacoes()->registrarAjuste($p, 15);
        $paraMenos = $this->movimentacoes()->registrarAjuste($p, 3);
        $igual = $this->movimentacoes()->registrarAjuste($p, 3);

        $this->assertSame([10, 15, 5], [$paraMais->quantidade_anterior, $paraMais->quantidade_apurada, $paraMais->quantidade]);
        $this->assertSame(-12, $paraMenos->quantidade);
        $this->assertSame(0, $igual->quantidade);
        $this->assertSame(3, $p->fresh()->quantidadeAtual());
        $this->assertRecusa(fn () => $this->movimentacoes()->registrarAjuste($p, -1), 'negativa');
    }

    public function test_cancelar_entrada_retira_so_daquela_validade(): void
    {
        $p = $this->produto();
        $this->entrada($p, 10, $this->dia(30));
        $segunda = $this->entrada($p, 5, $this->dia(90));

        $this->movimentacoes()->cancelar($segunda->id, 'Engano');

        $this->assertSame([$this->dia(30) => 10], $this->saldos($p));
        $this->assertSame(StatusMovimentacao::Cancelada, $segunda->fresh()->status);
        $this->assertSame('Engano', $segunda->fresh()->motivo);
    }

    public function test_cancelar_entrada_ja_utilizada_falha_sem_alterar_nada(): void
    {
        $p = $this->produto();
        $entrada = $this->entrada($p, 10);
        $this->saida($p, 7);

        $this->assertRecusa(fn () => $this->movimentacoes()->cancelar($entrada->id, 'Engano'), 'já foi utilizada');

        $this->assertSame(3, $p->fresh()->quantidadeAtual());
        $this->assertSame(StatusMovimentacao::Ativa, $entrada->fresh()->status);
        $this->assertNull($entrada->fresh()->motivo);
    }

    public function test_corrigir_saida_devolve_a_validade_de_onde_saiu(): void
    {
        $p = $this->produto();
        $this->entrada($p, 10, $this->dia(10));
        $this->entrada($p, 10, $this->dia(90));
        $saida = $this->saida($p, 14);

        $this->movimentacoes()->corrigir($saida->id, 'Destino errado');

        $this->assertSame([$this->dia(10) => 10, $this->dia(90) => 10], $this->saldos($p));
        $this->assertSame(StatusMovimentacao::Corrigida, $saida->fresh()->status);
    }

    public function test_cancelar_ajuste_nos_dois_sentidos(): void
    {
        $p = $this->produto();
        $this->entrada($p, 10, $this->dia(20));

        $paraCima = $this->movimentacoes()->registrarAjuste($p, 15);
        $this->movimentacoes()->cancelar($paraCima->id, 'Contagem errada');
        $this->assertSame([$this->dia(20) => 10], $this->saldos($p));

        $paraBaixo = $this->movimentacoes()->registrarAjuste($p, 4);
        $this->movimentacoes()->cancelar($paraBaixo->id, 'Contagem errada');
        $this->assertSame([$this->dia(20) => 10], $this->saldos($p));
    }

    public function test_so_movimentacao_ativa_pode_ser_desfeita_e_o_motivo_e_obrigatorio(): void
    {
        $p = $this->produto();
        $this->entrada($p, 10);
        $saida = $this->saida($p, 4);

        $this->assertRecusa(fn () => $this->movimentacoes()->cancelar($saida->id, '  '), 'motivo');
        $this->movimentacoes()->cancelar($saida->id, 'Engano');
        $this->assertRecusa(fn () => $this->movimentacoes()->cancelar($saida->id, 'De novo'), 'ativas');
        $this->assertRecusa(fn () => $this->movimentacoes()->corrigir($saida->id, 'De novo'), 'ativas');
        $this->assertRecusa(fn () => $this->movimentacoes()->corrigir(999999, 'x'), 'Movimentação não encontrada.');

        $this->assertSame(10, $p->fresh()->quantidadeAtual());
    }

    public function test_historico_filtra_por_tipo_situacao_periodo_e_busca(): void
    {
        $p = $this->produto('DIPIRONA INJETÁVEL');
        $entrada = $this->movimentacoes()->registrarEntrada($p, 20, TipoOrigem::Concessao, documento: 'NF 1234');
        $saida = $this->saida($p, 5, 'Gatil');
        $this->movimentacoes()->cancelar($saida->id, 'Digitada errado');
        $ids = fn (...$filtros) => $this->movimentacoes()->historico(...$filtros)->pluck('id')->all();

        $this->assertSame([$saida->id, $entrada->id], $ids(), 'mais recente primeiro, canceladas continuam');
        $this->assertSame([$entrada->id], $ids(tipo: TipoMovimentacao::Entrada));
        $this->assertSame([$saida->id], $ids(status: StatusMovimentacao::Cancelada));
        $this->assertCount(2, $ids(inicio: today(), fim: today()));
        $this->assertSame([], $ids(inicio: today()->addDay()));
        $this->assertCount(2, $ids(busca: 'injetavel'));
        $this->assertSame([$saida->id], $ids(busca: 'gatil'));
        $this->assertSame([$saida->id], $ids(busca: 'maria'));
        $this->assertSame([$entrada->id], $ids(busca: 'nf 1234'));
        $this->assertSame([], $ids(busca: '%'));
    }
}
