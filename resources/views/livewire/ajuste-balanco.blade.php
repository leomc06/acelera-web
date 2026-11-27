<div>
    <h1>Ajuste de balanço</h1>
    @include('partials.seletor-produto')

    <form wire:submit="conferir" class="cartao">
        <label>Quantidade apurada na contagem <input wire:model.live.debounce.300ms="apurada" inputmode="numeric"></label>
        @if ($diferenca !== null)
            <p class="suave">
                @if ($diferenca === 0) Sem diferença em relação ao sistema.
                @elseif ($diferenca > 0) Diferença: +{{ $diferenca }} (o estoque aumenta)
                @else Diferença: {{ $diferenca }} (o estoque diminui)
                @endif
            </p>
        @endif
        @error('geral') <p class="erro" role="alert">{{ $message }}</p> @enderror

        @if ($confirmando)
            <div class="atencao-caixa" role="alertdialog" aria-label="Confirmar ajuste">
                <strong>Confirmar ajuste de balanço</strong><br>
                Produto: {{ $produto->nome }}<br>
                Estoque: {{ $produto->quantidadeAtual() }} → {{ $apurada }}
                <div class="acoes">
                    <button type="button" class="botao" wire:click="confirmar" wire:loading.attr="disabled">Confirmar</button>
                    <button type="button" class="botao claro" wire:click="revisar">Revisar</button>
                </div>
            </div>
        @else
            <button class="botao" wire:loading.attr="disabled">Registrar ajuste</button>
        @endif
    </form>
</div>
