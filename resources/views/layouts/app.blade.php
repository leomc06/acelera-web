<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ isset($title) ? $title.' · ' : '' }}SIGA-CEAN</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    @auth
        <header class="topo">
            <a class="marca" href="{{ route('painel') }}"><img src="{{ asset('img/cean_logo.png') }}" alt=""> SIGA-CEAN</a>
            <nav>
                <a href="{{ route('painel') }}" @class(['ativo' => request()->routeIs('painel')])>Painel</a>
                <a href="{{ route('estoque') }}" @class(['ativo' => request()->routeIs('estoque', 'produtos.*')])>Estoque</a>
                <a href="{{ route('movimentacoes') }}" @class(['ativo' => request()->routeIs('movimentacoes*')])>Movimentações</a>
                @can('administrar')
                    <a href="{{ route('relatorios.consumo') }}" @class(['ativo' => request()->routeIs('relatorios.consumo')])>Consumo</a>
                    <a href="{{ route('relatorios.categorias') }}" @class(['ativo' => request()->routeIs('relatorios.categorias')])>Por categoria</a>
                    <a href="{{ route('graficos') }}" @class(['ativo' => request()->routeIs('graficos')])>Gráficos</a>
                @endcan
            </nav>
            <form method="post" action="{{ route('sair') }}" class="usuario">
                @csrf
                <span>{{ auth()->user()->nome }} · {{ auth()->user()->perfil->rotulo() }}</span>
                <button class="botao claro">Sair</button>
            </form>
        </header>
    @endauth
    <main>
        @if (session('aviso'))
            <div class="aviso" role="status">{{ session('aviso') }}</div>
        @endif
        {{ $slot ?? '' }}
        @yield('conteudo')
    </main>
</body>
</html>
