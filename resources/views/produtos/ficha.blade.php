@extends('layouts.app', ['title' => $produto->nome])

@section('conteudo')
    <p><a href="{{ route('estoque') }}">← Estoque</a></p>
    <h1>{{ $produto->nome }}</h1>
    <p class="suave">{{ $produto->categoria->rotulo() }}@if ($produto->apresentacao) · {{ $produto->apresentacao }}@endif</p>

    <div class="cartao">
        <strong style="font-size:2rem">{{ $produto->quantidadeAtual() }}</strong> em estoque
        <div class="suave">
            @if ($produto->estoque_minimo !== null)
                Estoque mínimo: {{ $produto->estoque_minimo }}@if ($produto->percentualDoMinimo() !== null) ({{ $produto->percentualDoMinimo() }}% do mínimo)@endif
            @else
                Estoque mínimo não definido.
            @endif
        </div>
        <div>@include('partials.alertas')</div>
    </div>

    <div class="acoes">
        <a class="botao" href="{{ route('saida', ['produto' => $produto->id]) }}">Registrar saída</a>
        @can('administrar')
            <a class="botao claro" href="{{ route('entrada', ['produto' => $produto->id]) }}">Registrar entrada</a>
            <a class="botao claro" href="{{ route('ajuste', ['produto' => $produto->id]) }}">Ajuste de balanço</a>
            <a class="botao claro" href="{{ route('produtos.editar', $produto) }}">Editar</a>
        @endcan
    </div>

    <h2>Saldos por validade (na ordem em que saem)</h2>
    @forelse ($produto->lotesEmOrdemDeSaida() as $lote)
        <div class="cartao">
            <strong>{{ $loop->iteration }}º · {{ $lote->quantidade }} un.</strong>
            — {{ $lote->data_validade ? \App\Support\Textos::validade($lote->data_validade, today()) : 'sem validade informada (sai por último)' }}
        </div>
    @empty
        <p class="suave">Nada em estoque.</p>
    @endforelse

    <h2>Últimas movimentações</h2>
    @include('partials.movimentacoes')
@endsection
