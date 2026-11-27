@extends('pdf.layout')

@section('titulo', 'Relatório por Categoria')

@section('corpo')
    <p>Unidades usadas no período: {{ \App\Support\Textos::numero($total) }}</p>
    @foreach ($linhas as $l)
        <h2>{{ $l['categoria']->rotulo() }}</h2>
        @include('partials.resumo-categoria')
    @endforeach
@endsection
