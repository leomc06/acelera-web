@extends('layouts.app', ['title' => 'Gráficos'])

@section('conteudo')
    <h1>Gráficos por categoria</h1>
    @include('partials.periodo', ['rota' => 'graficos'])
    <p class="suave">O período vale para o uso (saídas); o estoque atual e o número de produtos são sempre de hoje.</p>

    <form method="get" class="campos">
        @include('partials.periodo-campos')
        <label>Mostrar
            <select name="metrica" onchange="this.form.submit()">
                <option value="estoque" @selected($metrica === 'estoque')>Estoque atual (unidades)</option>
                <option value="saidas" @selected($metrica === 'saidas')>Uso no período (saídas)</option>
                <option value="produtos" @selected($metrica === 'produtos')>Produtos cadastrados</option>
            </select>
        </label>
        <label>Tipo de gráfico
            <select name="forma" onchange="this.form.submit()">
                <option value="bar" @selected($forma === 'bar')>Barras</option>
                <option value="pie" @selected($forma === 'pie')>Pizza</option>
                <option value="doughnut" @selected($forma === 'doughnut')>Rosca</option>
            </select>
        </label>
        <label>Detalhar categoria
            <select name="categoria" onchange="this.form.submit()">
                @foreach (\App\Enums\Categoria::cases() as $c)
                    <option value="{{ $c->value }}" @selected($categoria === $c)>{{ $c->rotulo() }}</option>
                @endforeach
            </select>
        </label>
        <label>Produtos
            <select name="menos" onchange="this.form.submit()">
                <option value="0">Mais usados</option>
                <option value="1" @selected($menos)>Menos usados</option>
            </select>
        </label>
        <noscript><button class="botao">Atualizar</button></noscript>
    </form>

    <div class="cartao grafico"><canvas id="principal" role="img" aria-label="Gráfico por categoria"></canvas></div>
    <div class="rolagem grafico">
        <table>
            <thead><tr><th>Categoria</th><th class="num">Valor</th><th class="num">%</th></tr></thead>
            <tbody>
            @foreach ($rotulos as $i => $rotulo)
                <tr><td>{{ $rotulo }}</td><td class="num">{{ \App\Support\Textos::numero($valores[$i]) }}</td><td class="num">{{ \App\Support\Textos::percentual($valores[$i], $valores->sum()) }}</td></tr>
            @endforeach
            </tbody>
        </table>
    </div>

    <h2>{{ $categoria->rotulo() }}: produtos {{ $menos ? 'menos' : 'mais' }} usados</h2>
    @if ($totalUsados === 0)
        <p>Nenhuma saída desta categoria neste período.</p>
    @else
        <div class="cartao grafico"><canvas id="detalhe" role="img" aria-label="Produtos da categoria"></canvas></div>
        @if ($totalUsados > 10)
            <p class="suave">Mostrando 10 dos {{ $totalUsados }} produtos que tiveram saída no período. Produtos sem nenhuma saída não aparecem.</p>
        @endif
    @endif

    <script src="{{ asset('js/chart.umd.min.js') }}"></script>
    <script>
        const cores = ['#087f78', '#f59b24', '#169b62', '#d95757', '#5b6ee1', '#9b59b6'];
        const forma = @js($forma);
        new Chart(document.getElementById('principal'), {
            type: forma,
            data: { labels: @js($rotulos), datasets: [{ data: @js($valores), backgroundColor: cores }] },
            options: { plugins: { legend: { display: forma !== 'bar' } }, aspectRatio: forma === 'bar' ? 2 : 1.6 },
        });
        const detalhe = document.getElementById('detalhe');
        if (detalhe) {
            new Chart(detalhe, {
                type: 'bar',
                data: { labels: @js($detalheRotulos), datasets: [{ label: 'Saídas', data: @js($detalheValores), backgroundColor: '#087f78' }] },
                options: { indexAxis: 'y', plugins: { legend: { display: false } }, aspectRatio: 1.4 },
            });
        }
    </script>
@endsection
