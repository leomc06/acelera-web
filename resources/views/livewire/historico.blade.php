<div>
    <h1>Movimentações</h1>
    <div class="campos">
        <label>Buscar (produto, retirante, destino ou documento) <input type="search" wire:model.live.debounce.300ms="busca"></label>
        <label>Tipo
            <select wire:model.live="tipo">
                <option value="">Todos os tipos</option>
                @foreach (\App\Enums\TipoMovimentacao::cases() as $t) <option value="{{ $t->value }}">{{ $t->rotulo() }}</option> @endforeach
            </select>
        </label>
        <label>Situação
            <select wire:model.live="status">
                <option value="">Todas as situações</option>
                @foreach (\App\Enums\StatusMovimentacao::cases() as $s) <option value="{{ $s->value }}">{{ $s->rotulo() }}</option> @endforeach
            </select>
        </label>
    </div>
    <label class="linha"><input type="checkbox" wire:model.live="filtrarPeriodo"> Filtrar por período</label>
    @if ($filtrarPeriodo)
        <div class="campos">
            <label>De <input type="date" wire:model.live="de"></label>
            <label>Até <input type="date" wire:model.live="ate"></label>
        </div>
    @endif
    @if ($periodoInvalido) <p class="erro">A data inicial não pode ser depois da data final.</p> @endif

    <p class="suave">
        {{ $total === 1 ? '1 movimentação encontrada.' : $total.' movimentações encontradas' }}@if ($total > $movimentacoes->count()) — mostrando as {{ $movimentacoes->count() }} mais recentes.@endif
    </p>
    @include('partials.movimentacoes')
    @if ($total > $movimentacoes->count())
        <p><button type="button" class="botao claro" wire:click="mostrarMais">Mostrar mais ({{ $total - $movimentacoes->count() }} restantes)</button></p>
    @endif
</div>
