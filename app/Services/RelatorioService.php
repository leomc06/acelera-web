<?php

namespace App\Services;

use App\Enums\Categoria;
use App\Enums\StatusMovimentacao;
use App\Enums\TipoMovimentacao;
use App\Models\Movimentacao;
use App\Models\Produto;
use App\Support\PeriodoRelatorio;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

// Só contam movimentações ativas: canceladas e corrigidas já tiveram o efeito desfeito.
class RelatorioService
{
    /**
     * Entradas, saídas e ajustes de cada produto no período (os dois dias inclusive).
     *
     * @return Collection<int, array{produto: Produto, entradas: int, saidas: int, ajustes: int, media: float}>
     */
    public function consumo(CarbonInterface $inicio, CarbonInterface $fim, ?Categoria $categoria = null, bool $porMaiorConsumo = false): Collection
    {
        $meses = PeriodoRelatorio::meses($inicio, $fim);

        $itens = $this->ativasNoPeriodo($inicio, $fim)
            ->when($categoria, fn ($q) => $q->whereRelation('produto', 'categoria', $categoria))
            ->with('produto.lotes')
            ->get()
            ->groupBy('produto_id')
            ->map(function (Collection $doProduto) use ($meses) {
                $soma = fn (TipoMovimentacao $tipo) => (int) $doProduto->where('tipo', $tipo)->sum('quantidade');

                return [
                    'produto' => $doProduto->first()->produto,
                    'entradas' => $soma(TipoMovimentacao::Entrada),
                    'saidas' => $soma(TipoMovimentacao::Saida),
                    'ajustes' => $soma(TipoMovimentacao::Ajuste),
                    'media' => round($soma(TipoMovimentacao::Saida) / $meses, 1),
                ];
            })
            ->values()
            ->sortBy(fn (array $i) => $i['produto']->nome);

        return ($porMaiorConsumo ? $itens->sortByDesc('saidas') : $itens)->values();
    }

    /**
     * Uma linha para cada categoria, mesmo as sem produto ou sem uso. "Uso" = saídas ativas no período.
     * "menosUsado" é o menor ENTRE OS QUE TIVERAM SAÍDA e só existe se ao menos dois produtos saíram.
     */
    public function porCategoria(CarbonInterface $inicio, CarbonInterface $fim): Collection
    {
        $saidas = $this->ativasNoPeriodo($inicio, $fim)
            ->where('tipo', TipoMovimentacao::Saida)
            ->groupBy('produto_id')
            ->selectRaw('produto_id, sum(quantidade) as total')
            ->pluck('total', 'produto_id');

        $ativos = Produto::ativos()->with('lotes')->orderBy('nome')->get();

        return collect(Categoria::cases())->map(function (Categoria $categoria) use ($ativos, $saidas) {
            $produtos = $ativos->where('categoria', $categoria);
            $usados = $produtos
                ->map(fn (Produto $p) => ['produto' => $p, 'saidas' => (int) ($saidas[$p->id] ?? 0)])
                ->filter(fn (array $c) => $c['saidas'] > 0)
                ->sortByDesc('saidas') // a ordenação é estável: empates continuam em ordem de nome
                ->values();

            return [
                'categoria' => $categoria,
                'produtos' => $produtos->count(),
                'estoque' => (int) $produtos->sum(fn (Produto $p) => $p->quantidadeAtual()),
                'saidas' => (int) $usados->sum('saidas'),
                'maisUsado' => $usados->first(),
                'menosUsado' => $usados->count() > 1 ? $usados->last() : null,
                'semSaida' => $produtos->count() - $usados->count(),
                'usados' => $usados,
            ];
        });
    }

    // Para orientar o usuário quando o período escolhido está vazio.
    public function dataDaUltimaMovimentacao(): ?CarbonInterface
    {
        return Movimentacao::query()->latest('data')->first()?->data;
    }

    private function ativasNoPeriodo(CarbonInterface $inicio, CarbonInterface $fim): Builder
    {
        return Movimentacao::query()
            ->where('status', StatusMovimentacao::Ativa)
            ->whereBetween('data', [$inicio->copy()->startOfDay(), $fim->copy()->endOfDay()]);
    }
}
