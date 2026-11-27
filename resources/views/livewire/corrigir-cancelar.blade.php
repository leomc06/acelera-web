<div>
    <p><a href="{{ route('movimentacoes') }}">← Movimentações</a></p>
    <h1>Corrigir ou cancelar movimentação</h1>
    <div class="cartao">
        <strong>{{ $movimentacao->tipo->rotulo() }} · {{ $movimentacao->produto->nome }} ({{ $movimentacao->quantidadeComSinal() }})</strong>
        <div>{{ $movimentacao->detalhe() }}</div>
        <div class="suave">{{ $movimentacao->data->format('d/m/Y H:i') }} · {{ $movimentacao->status->rotulo() }}</div>
    </div>

    @if ($movimentacao->status === \App\Enums\StatusMovimentacao::Ativa)
        <div class="cartao">
            <label>Motivo <textarea wire:model="motivo" rows="3" maxlength="255"></textarea></label>
            @error('motivo') <p class="erro" role="alert">{{ $message }}</p> @enderror
            <p class="suave">As duas ações desfazem o efeito no estoque e mantêm o registro no histórico.</p>
            <div class="acoes">
                <button type="button" class="botao" wire:click="corrigir" wire:confirm="Marcar como corrigida e desfazer o efeito no estoque?" wire:loading.attr="disabled">Corrigir</button>
                <button type="button" class="botao perigo" wire:click="cancelar" wire:confirm="Cancelar a movimentação e desfazer o efeito no estoque?" wire:loading.attr="disabled">Cancelar movimentação</button>
            </div>
        </div>
    @else
        <p>Somente movimentações ativas podem ser corrigidas ou canceladas. Motivo registrado: {{ $movimentacao->motivo }}</p>
    @endif
</div>
