@extends('layouts.app', ['title' => 'Relatório de consumo'])

@section('conteudo')
    <h1>Relatório de consumo</h1>
    @include('partials.periodo', ['rota' => 'relatorios.consumo'])

    <form method="get" class="campos">
        @include('partials.periodo-campos')
        <label>Categoria
            <select name="categoria">
                <option value="">Todas as categorias</option>
                @foreach (\App\Enums\Categoria::cases() as $c)
                    <option value="{{ $c->value }}" @selected($categoria === $c)>{{ $c->rotulo() }}</option>
                @endforeach
            </select>
        </label>
        <label>Ordenar por
            <select name="ordem">
                <option value="nome">Nome do produto</option>
                <option value="consumo" @selected($ordem === 'consumo')>Maior consumo (saídas)</option>
            </select>
        </label>
        <label>Buscar produto <input type="search" name="busca" value="{{ $busca }}"></label>
        <div class="acoes"><button class="botao">Filtrar</button></div>
    </form>

    @php($ajustes = $itens->sum('ajustes'))
    <div class="grade">
        <div class="quadro"><strong>{{ $itens->count() }}</strong> produtos</div>
        <div class="quadro"><strong>{{ $itens->sum('entradas') }}</strong> entradas</div>
        <div class="quadro"><strong>{{ $itens->sum('saidas') }}</strong> saídas</div>
        <div class="quadro"><strong>{{ $ajustes > 0 ? '+'.$ajustes : $ajustes }}</strong> ajustes</div>
    </div>

    @if ($itens->isEmpty())
        <p>Nenhuma movimentação encontrada no período.
            @if ($semMovimento && $ultima && ! $periodo->erro)
                A última movimentação registrada é de {{ $ultima->format('m/Y') }}; use "Anterior" ou "Próximo" para chegar até lá.
            @endif
        </p>
    @else
        <div class="acoes"><a class="botao" href="{{ route('relatorios.consumo.pdf', request()->query()) }}">Baixar PDF</a></div>
        <div class="rolagem">
            <table>
                <thead><tr><th>Produto</th><th class="num">Entradas</th><th class="num">Saídas</th><th class="num">Ajustes</th><th class="num">Média/mês</th><th class="num">Estoque</th></tr></thead>
                <tbody>
                @foreach ($itens as $i)
                    <tr>
                        <td><a href="{{ route('produtos.ficha', $i['produto']) }}">{{ $i['produto']->nome }}</a></td>
                        <td class="num">{{ $i['entradas'] }}</td>
                        <td class="num">{{ $i['saidas'] }}</td>
                        <td class="num">{{ $i['ajustes'] > 0 ? '+'.$i['ajustes'] : $i['ajustes'] }}</td>
                        <td class="num">{{ \App\Support\Textos::numero($i['media'], 1) }}</td>
                        <td class="num">{{ $i['produto']->quantidadeAtual() }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
