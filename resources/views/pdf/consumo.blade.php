@extends('pdf.layout')

@section('titulo', 'Relatório de Consumo')

@section('corpo')
    @php($ajustes = $itens->sum('ajustes'))
    @if ($categoria) <div>Categoria: {{ $categoria->rotulo() }}</div> @endif
    <p>{{ $itens->count() }} produto(s) com movimentação • Entradas: {{ $itens->sum('entradas') }} • Saídas: {{ $itens->sum('saidas') }} • Ajustes: {{ $ajustes > 0 ? '+'.$ajustes : $ajustes }}</p>
    <table>
        <thead><tr><th>Produto</th><th class="num">Entradas</th><th class="num">Saídas</th><th class="num">Ajustes</th><th class="num">Média/mês</th><th class="num">Estoque</th></tr></thead>
        <tbody>
        @foreach ($itens as $i)
            <tr>
                <td>{{ $i['produto']->nome }}</td>
                <td class="num">{{ $i['entradas'] }}</td>
                <td class="num">{{ $i['saidas'] }}</td>
                <td class="num">{{ $i['ajustes'] > 0 ? '+'.$i['ajustes'] : $i['ajustes'] }}</td>
                <td class="num">{{ \App\Support\Textos::numero($i['media'], 1) }}</td>
                <td class="num">{{ $i['produto']->quantidadeAtual() }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
@endsection
