<div>
    <h1>Registrar entrada</h1>
    @include('partials.seletor-produto')

    <form wire:submit="conferir" class="cartao">
        <div class="campos">
            <label>Quantidade <input wire:model.live.debounce.300ms="quantidade" inputmode="numeric"></label>
            <label>Tipo de origem
                <select wire:model.live="tipoOrigem">
                    <option value="">Selecione…</option>
                    @foreach (\App\Enums\TipoOrigem::cases() as $t)
                        <option value="{{ $t->value }}">{{ $t->rotulo() }}</option>
                    @endforeach
                </select>
            </label>
            <label>Identificação da origem (ex.: AF) <input wire:model="identificacaoOrigem" maxlength="255"></label>
            <label>Documento (nota fiscal ou pedido) <input wire:model="documento" maxlength="255"></label>
            <label>Detalhe da origem (ex.: doador) <input wire:model="detalheOrigem" maxlength="255"></label>
        </div>
        <label class="linha"><input type="checkbox" wire:model.live="possuiValidade"> Possui data de validade</label>
        @if ($possuiValidade)
            <label>Validade <input type="date" wire:model.live="validade"></label>
        @endif
        @error('geral') <p class="erro" role="alert">{{ $message }}</p> @enderror

        @if ($confirmando)
            <div class="atencao-caixa" role="alertdialog" aria-label="Confirmar entrada">
                <strong>Confirmar entrada</strong><br>
                Produto: {{ $produto->nome }}<br>
                Quantidade: {{ $quantidade }}<br>
                Estoque: {{ $produto->quantidadeAtual() }} → {{ $produto->quantidadeAtual() + (int) $quantidade }}<br>
                Origem: {{ \App\Enums\TipoOrigem::from($tipoOrigem)->rotulo() }}
                @if ($data)
                    <br>Validade: {{ $data->format('d/m/Y') }} @if ($data->lt(today())) <strong class="erro">(JÁ VENCIDA)</strong> @endif
                @endif
                <div class="acoes">
                    <button type="button" class="botao" wire:click="confirmar" wire:loading.attr="disabled">Confirmar</button>
                    <button type="button" class="botao claro" wire:click="revisar">Revisar</button>
                </div>
            </div>
        @else
            <button class="botao" wire:loading.attr="disabled">Registrar entrada</button>
        @endif
    </form>
</div>
