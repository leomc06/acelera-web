<?php

namespace App\Livewire;

use App\Exceptions\RegraDeNegocio;
use App\Models\Movimentacao;
use App\Services\MovimentacaoService;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

class CorrigirCancelar extends Component
{
    #[Locked]
    public int $movimentacaoId;

    public string $motivo = '';

    public function mount(Movimentacao $movimentacao): void
    {
        $this->movimentacaoId = $movimentacao->id;
    }

    public function corrigir(MovimentacaoService $movimentacoes)
    {
        return $this->executar($movimentacoes->corrigir(...), 'corrigida', ' Agora registre a movimentação certa.');
    }

    public function cancelar(MovimentacaoService $movimentacoes)
    {
        return $this->executar($movimentacoes->cancelar(...), 'cancelada', '');
    }

    private function executar(callable $acao, string $resultado, string $lembrete)
    {
        Gate::authorize('administrar');
        $this->resetErrorBag();

        try {
            $acao($this->movimentacaoId, $this->motivo);
        } catch (RegraDeNegocio $e) {
            $this->addError('motivo', $e->getMessage());

            return;
        }

        session()->flash('aviso', "Movimentação {$resultado}. O estoque foi atualizado.{$lembrete}");

        return $this->redirectRoute('movimentacoes');
    }

    public function render(): View
    {
        return view('livewire.corrigir-cancelar', [
            'movimentacao' => Movimentacao::with('produto')->findOrFail($this->movimentacaoId),
        ])->layout('layouts.app', ['title' => 'Corrigir ou cancelar']);
    }
}
