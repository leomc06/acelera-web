{{-- Escolha do período: tipo, setas ou datas. $rota é a tela atual. --}}
<div class="acoes">
    @foreach (\App\Support\PeriodoRelatorio::TIPOS as $valor => $nome)
        <a @class(['botao', 'claro' => $periodo->tipo !== $valor, 'ativo' => $periodo->tipo === $valor])
           href="{{ route($rota, array_merge(request()->except(['tipo', 'ref', 'de', 'ate']), ['tipo' => $valor])) }}">{{ $nome }}</a>
    @endforeach
</div>
@if ($periodo->tipo === 'personalizado')
    <form method="get" class="campos">
        <input type="hidden" name="tipo" value="personalizado">
        @foreach (request()->except(['tipo', 'ref', 'de', 'ate']) as $nome => $valor)
            @if (is_string($valor)) <input type="hidden" name="{{ $nome }}" value="{{ $valor }}"> @endif
        @endforeach
        <label>De <input type="date" name="de" value="{{ $periodo->inicio->toDateString() }}"></label>
        <label>Até <input type="date" name="ate" value="{{ $periodo->fim->toDateString() }}"></label>
        <div class="acoes"><button class="botao">Aplicar</button></div>
    </form>
@else
    <div class="acoes">
        <a class="botao claro" href="{{ route($rota, array_merge(request()->query(), ['tipo' => $periodo->tipo, 'ref' => $periodo->vizinho(-1)])) }}">← Anterior</a>
        <strong style="align-self:center">{{ $periodo->descricao() }}</strong>
        <a class="botao claro" href="{{ route($rota, array_merge(request()->query(), ['tipo' => $periodo->tipo, 'ref' => $periodo->vizinho(1)])) }}">Próximo →</a>
    </div>
@endif
@if ($periodo->erro) <p class="erro">{{ $periodo->erro }}</p> @endif
