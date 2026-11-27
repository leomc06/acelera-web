@php($n = fn ($v) => \App\Support\Textos::numero($v))
@if ($l['produtos'] === 0)
    <div>Nenhum produto cadastrado nesta categoria.</div>
@else
    <div>{{ $l['produtos'] }} produto(s) · {{ $n($l['estoque']) }} un. em estoque · {{ $n($l['saidas']) }} un. usadas no período ({{ \App\Support\Textos::percentual($l['saidas'], $total) }} do total)</div>
    <div>@if ($l['maisUsado']) Mais usado: {{ $l['maisUsado']['produto']->nome }} ({{ $n($l['maisUsado']['saidas']) }} un.) @else Nenhuma saída neste período. @endif</div>
    @if ($l['menosUsado']) <div>Menos usado: {{ $l['menosUsado']['produto']->nome }} ({{ $n($l['menosUsado']['saidas']) }} un.)</div> @endif
    @if ($l['semSaida'] > 0) <div>{{ $l['semSaida'] }} produto(s) sem nenhuma saída no período.</div> @endif
@endif
