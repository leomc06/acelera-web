@extends('layouts.app', ['title' => 'Painel'])

@section('conteudo')
    <h1>Painel</h1>
    <div class="grade">
        @foreach ($situacoes as $s)
            @php($n = $contagens[$s->value])
            <a href="{{ route('estoque', $s === \App\Enums\Situacao::Todos ? [] : ['situacao' => $s->value]) }}"
               @class(['quadro', 'alerta' => $n > 0 && $s !== \App\Enums\Situacao::Todos])>
                <strong>{{ $n }}</strong>
                {{ $s->rotulo() }}
            </a>
        @endforeach
    </div>

    <h2>Últimas movimentações</h2>
    @include('partials.movimentacoes')
    <p><a href="{{ route('movimentacoes') }}">Ver todas</a></p>
@endsection
