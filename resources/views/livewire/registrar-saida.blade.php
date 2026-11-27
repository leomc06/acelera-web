<div>
    <h1>Registrar saída</h1>
    @include('partials.seletor-produto')

    <form wire:submit="conferir" class="cartao">
        <div class="campos">
            <label>Quantidade <input wire:model.live.debounce.300ms="quantidade" inputmode="numeric"></label>
            <label>Destino <input wire:model="destino" maxlength="255"></label>
            <label>Retirado por <input wire:model="retiradoPor" maxlength="255"></label>
        </div>
        @if ($previsao) <p class="suave">Vai sair de: {{ $previsao }}</p> @endif
        @error('geral') <p class="erro" role="alert">{{ $message }}</p> @enderror

        @if ($confirmando)
            <div class="atencao-caixa" role="alertdialog" aria-label="Confirmar saída">
                <strong>Confirmar saída</strong><br>
                Produto: {{ $produto->nome }}<br>
                Quantidade: {{ $quantidade }}<br>
                Estoque: {{ $produto->quantidadeAtual() }} → {{ $produto->quantidadeAtual() - (int) $quantidade }}<br>
                Destino: {{ $destino }}<br>
                Retirado por: {{ $retiradoPor }}<br>
                @if ($previsao) Sai de: {{ $previsao }} @endif
                <div class="acoes">
                    <button type="button" class="botao" wire:click="confirmar" wire:loading.attr="disabled">Confirmar</button>
                    <button type="button" class="botao claro" wire:click="revisar">Revisar</button>
                </div>
            </div>
        @else
            <button class="botao" wire:loading.attr="disabled">Registrar saída</button>
        @endif
    </form>
</div>
