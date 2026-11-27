<?php

namespace App\Http\Controllers;

use App\Enums\Categoria;
use App\Models\Produto;
use App\Services\RelatorioService;
use App\Support\PeriodoDaTela;
use App\Support\PeriodoRelatorio;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class RelatorioController extends Controller
{
    public function __construct(private readonly RelatorioService $relatorios) {}

    public function consumo(Request $request): View
    {
        return view('relatorios.consumo', $this->dadosDeConsumo($request) + [
            'ultima' => $this->relatorios->dataDaUltimaMovimentacao(),
        ]);
    }

    public function consumoPdf(Request $request): Response
    {
        $dados = $this->dadosDeConsumo($request);
        abort_if($dados['periodo']->erro !== null || $dados['itens']->isEmpty(), 404);

        return Pdf::loadView('pdf.consumo', $dados)->setPaper('a4')
            ->download($dados['periodo']->nomeDoArquivo('Relatorio_Consumo_CEAN'));
    }

    public function categorias(Request $request): View
    {
        return view('relatorios.categorias', $this->dadosPorCategoria($request));
    }

    public function categoriasPdf(Request $request): Response
    {
        $dados = $this->dadosPorCategoria($request);
        abort_if($dados['periodo']->erro !== null || $dados['total'] === 0, 404);

        return Pdf::loadView('pdf.categorias', $dados)->setPaper('a4')
            ->download($dados['periodo']->nomeDoArquivo('Relatorio_Categoria_CEAN'));
    }

    public function graficos(Request $request): View
    {
        // O padrão é o ano todo: é onde está o histórico do CEAN.
        $periodo = PeriodoDaTela::de($request, PeriodoRelatorio::ANUAL);
        $linhas = $this->relatorios->porCategoria($periodo->inicio, $periodo->fim);

        $maisUsada = $linhas->where('saidas', '>', 0)->sortByDesc('saidas')->first()['categoria'] ?? Categoria::Medicamento;
        $categoria = Categoria::tryFrom($request->string('categoria')->value()) ?? $maisUsada;
        $menos = $request->boolean('menos');

        $usados = $linhas->first(fn ($l) => $l['categoria'] === $categoria)['usados'];
        $detalhe = ($menos ? $usados->sortBy([['saidas', 'asc']]) : $usados)->take(10)->values();

        $metrica = in_array($request->query('metrica'), ['estoque', 'saidas', 'produtos'], true) ? $request->query('metrica') : 'estoque';
        $forma = in_array($request->query('forma'), ['bar', 'pie', 'doughnut'], true) ? $request->query('forma') : 'bar';

        return view('relatorios.graficos', [
            'periodo' => $periodo,
            'metrica' => $metrica,
            'forma' => $forma,
            'categoria' => $categoria,
            'menos' => $menos,
            'rotulos' => $linhas->map(fn ($l) => $l['categoria']->rotulo()),
            'valores' => $linhas->pluck($metrica),
            'totalUsados' => $usados->count(),
            'detalheRotulos' => $detalhe->map(fn ($c) => Str::limit($c['produto']->nome, 45, '…')),
            'detalheValores' => $detalhe->pluck('saidas'),
        ]);
    }

    private function dadosDeConsumo(Request $request): array
    {
        $periodo = PeriodoDaTela::de($request, PeriodoRelatorio::MENSAL);
        $categoria = Categoria::tryFrom($request->string('categoria')->value());
        $ordem = $request->query('ordem') === 'consumo' ? 'consumo' : 'nome';
        $busca = trim($request->string('busca')->value());

        $itens = $periodo->erro ? collect() : $this->relatorios->consumo($periodo->inicio, $periodo->fim, $categoria, $ordem === 'consumo');
        $semMovimento = $itens->isEmpty();
        if ($busca !== '') {
            // mesma regra da busca do estoque: sem diferenciar acentos nem maiúsculas
            $ids = Produto::comNome($busca)->pluck('id')->flip();
            $itens = $itens->filter(fn ($i) => $ids->has($i['produto']->id))->values();
        }

        return compact('periodo', 'categoria', 'ordem', 'busca', 'itens', 'semMovimento');
    }

    private function dadosPorCategoria(Request $request): array
    {
        $periodo = PeriodoDaTela::de($request, PeriodoRelatorio::ANUAL);
        $linhas = $periodo->erro ? collect() : $this->relatorios->porCategoria($periodo->inicio, $periodo->fim);

        return [
            'periodo' => $periodo,
            // categorias com mais uso no topo; as sem produto ficam por último
            'linhas' => $linhas->sortBy([['saidas', 'desc'], ['produtos', 'desc']])->values(),
            'total' => (int) $linhas->sum('saidas'),
        ];
    }
}
