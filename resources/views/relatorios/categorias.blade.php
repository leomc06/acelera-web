@extends('layouts.app', ['title' => 'Relatório por categoria'])

@section('conteudo')
    <h1>Relatório por categoria</h1>
    @include('partials.periodo', ['rota' => 'relatorios.categorias'])

    @php($maisUsada = $linhas->first(fn ($l) => $l['saidas'] > 0))
    <div class="grade">
        <div class="quadro"><strong>{{ \App\Support\Textos::numero($total) }}</strong> unidades usadas</div>
        <div class="quadro"><strong>{{ $linhas->where('saidas', '>', 0)->count() }}</strong> categorias com uso</div>
        <div class="quadro"><strong style="font-size:1.2rem">{{ $maisUsada ? $maisUsada['categoria']->rotulo() : '—' }}</strong> categoria mais usada</div>
    </div>

    @if ($total === 0)
        <p>Nenhuma saída registrada neste período.</p>
    @else
        <div class="acoes"><a class="botao" href="{{ route('relatorios.categorias.pdf', request()->query()) }}">Baixar PDF</a></div>
    @endif

    @foreach ($linhas as $l)
        <div class="cartao">
            <h2 style="margin-top:0">{{ $l['categoria']->rotulo() }}</h2>
            @include('partials.resumo-categoria')
        </div>
    @endforeach
@endsection
