@php($hoje = today())
@if ($produto->estaSemEstoque())
    <span class="selo ruim">SEM ESTOQUE</span>
@elseif ($produto->estaCritico())
    <span class="selo ruim">Estoque crítico</span>
@elseif ($produto->estaAbaixoDoMinimo())
    <span class="selo ruim">Abaixo do mínimo</span>
@endif
@if ($produto->temLoteVencido($hoje))
    <span class="selo ruim">VENCIDO</span>
@elseif ($produto->temValidadeProxima($hoje, \App\Services\EstoqueService::DIAS_ALERTA_VALIDADE))
    <span class="selo atencao">Validade próxima</span>
@endif
