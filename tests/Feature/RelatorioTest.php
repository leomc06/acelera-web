<?php

namespace Tests\Feature;

use App\Enums\Categoria;
use App\Models\Movimentacao;
use App\Services\RelatorioService;
use App\Support\PeriodoRelatorio;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\EstoqueTestCase;

class RelatorioTest extends EstoqueTestCase
{
    private function relatorio(): RelatorioService
    {
        return app(RelatorioService::class);
    }

    public function test_agrega_por_produto_e_ignora_o_que_foi_desfeito(): void
    {
        $p = $this->produto();
        $this->entrada($p, 20);
        $cancelada = $this->saida($p, 5);
        $this->saida($p, 3);
        $this->movimentacoes()->cancelar($cancelada->id, 'Engano');
        $this->movimentacoes()->registrarAjuste($p, 15); // 17 -> 15

        $item = $this->relatorio()->consumo(today(), today())->sole();

        $this->assertSame([20, 3, -2], [$item['entradas'], $item['saidas'], $item['ajustes']]);
        $this->assertCount(0, $this->relatorio()->consumo(today()->subDays(30), today()->subDays(10)));
    }

    public function test_filtra_categoria_ordena_por_consumo_e_calcula_media(): void
    {
        foreach (['A' => [5, Categoria::Medicamento], 'B' => [30, Categoria::Medicamento], 'C' => [50, Categoria::Alimentar]] as $nome => [$qtd, $categoria]) {
            $p = $this->produto($nome, categoria: $categoria);
            $this->entrada($p, 100);
            $this->saida($p, $qtd);
        }

        $itens = $this->relatorio()->consumo(today()->startOfMonth(), today()->endOfMonth(), Categoria::Medicamento, true);

        $this->assertSame(['B', 'A'], $itens->pluck('produto.nome')->all());
        $this->assertEquals(30, $itens[0]['media']);
    }

    public function test_consumo_por_categoria(): void
    {
        $saidas = ['Beta' => 4, 'Alfa' => 4, 'Soro' => 7, 'Parado' => 0];
        foreach ($saidas as $nome => $qtd) {
            $p = $this->produto($nome, null);
            $this->entrada($p, 20);
            if ($qtd) {
                $this->saida($p, $qtd);
            }
        }

        $linhas = $this->relatorio()->porCategoria(today(), today())->keyBy(fn ($l) => $l['categoria']->value);
        $medicamento = $linhas['medicamento'];

        $this->assertCount(count(Categoria::cases()), $linhas);
        $this->assertSame([4, 65, 15, 1], [$medicamento['produtos'], $medicamento['estoque'], $medicamento['saidas'], $medicamento['semSaida']]);
        $this->assertSame(['Soro', 'Alfa', 'Beta'], $medicamento['usados']->pluck('produto.nome')->all());
        $this->assertSame('Beta', $medicamento['menosUsado']['produto']->nome);
        $this->assertNull($linhas['higiene']['maisUsado']);
        $this->assertSame(0, Movimentacao::where('quantidade', 0)->count());
    }

    public static function periodos(): array
    {
        return [
            ['mensal', '2026-02-17', '2026-02-01', '2026-02-28', 'fevereiro de 2026'],
            ['trimestral', '2026-05-10', '2026-04-01', '2026-06-30', '2º trimestre de 2026 (abril a junho)'],
            ['trimestral', '2026-12-31', '2026-10-01', '2026-12-31', '4º trimestre de 2026 (outubro a dezembro)'],
            ['anual', '2026-08-08', '2026-01-01', '2026-12-31', '2026'],
        ];
    }

    #[DataProvider('periodos')]
    public function test_periodos_fechados(string $tipo, string $referencia, string $inicio, string $fim, string $descricao): void
    {
        [$i, $f] = PeriodoRelatorio::contendo($tipo, CarbonImmutable::parse($referencia));

        $this->assertSame([$inicio, $fim], [$i->toDateString(), $f->toDateString()]);
        $this->assertSame($descricao, PeriodoRelatorio::descrever($tipo, $i, $f));
    }

    public function test_periodo_anterior_e_proximo_atravessam_o_ano(): void
    {
        [$i, $f] = PeriodoRelatorio::deslocar('mensal', CarbonImmutable::parse('2026-01-01'), -1);
        $this->assertSame(['2025-12-01', '2025-12-31'], [$i->toDateString(), $f->toDateString()]);

        [$i, $f] = PeriodoRelatorio::deslocar('trimestral', CarbonImmutable::parse('2026-10-01'), 1);
        $this->assertSame(['2027-01-01', '2027-03-31'], [$i->toDateString(), $f->toDateString()]);
    }
}
