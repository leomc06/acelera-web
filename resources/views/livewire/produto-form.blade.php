<div>
    <h1>{{ $titulo }}</h1>
    <form wire:submit="salvar" class="cartao">
        <label>Nome <input wire:model="nome" maxlength="255" autofocus></label>
        @error('nome') <p class="erro">{{ $message }}</p> @enderror
        <label>Apresentação / especificação <input wire:model="apresentacao" maxlength="255"></label>
        <div class="campos">
            <label>Categoria
                <select wire:model="categoria">
                    <option value="">Selecione…</option>
                    @foreach (\App\Enums\Categoria::cases() as $c)
                        <option value="{{ $c->value }}">{{ $c->rotulo() }}</option>
                    @endforeach
                </select>
            </label>
            <label>Estoque mínimo (opcional) <input wire:model="estoqueMinimo" inputmode="numeric"></label>
        </div>
        @error('categoria') <p class="erro">{{ $message }}</p> @enderror
        @error('estoqueMinimo') <p class="erro">{{ $message }}</p> @enderror
        @error('geral') <p class="erro" role="alert">{{ $message }}</p> @enderror

        @if ($parecido)
            <div class="atencao-caixa" role="alert">
                Já existe um produto cadastrado como "{{ $parecido }}". Deseja cadastrar mesmo assim?
                <div class="acoes">
                    <button type="button" class="botao" wire:click="salvar(true)" wire:loading.attr="disabled">Cadastrar mesmo assim</button>
                    <button type="button" class="botao claro" wire:click="$set('parecido', null)">Cancelar</button>
                </div>
            </div>
        @else
            <button class="botao" wire:loading.attr="disabled">Salvar</button>
        @endif
    </form>
</div>
