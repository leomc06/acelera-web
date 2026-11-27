@if ($produto)
    <div class="cartao">
        <strong>{{ $produto->nome }}</strong>
        <div class="suave">Disponível em estoque: {{ $produto->quantidadeAtual() }}</div>
        <button type="button" class="botao claro" wire:click="trocarProduto">Trocar produto</button>
    </div>
@else
    <label>Produto
        <input type="search" wire:model.live.debounce.250ms="buscaProduto" placeholder="Digite parte do nome" autofocus>
    </label>
    <ul class="sugestoes">
        @forelse ($sugestoes as $s)
            <li wire:key="sug-{{ $s->id }}"><button type="button" wire:click="escolher({{ $s->id }})">{{ $s->nome }} <span class="suave">({{ $s->quantidadeAtual() }})</span></button></li>
        @empty
            <li class="suave" style="padding:8px 10px">Nenhum produto encontrado.</li>
        @endforelse
    </ul>
@endif
