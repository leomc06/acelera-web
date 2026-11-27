@if ($movimentacoes->isEmpty())
    <p class="suave">Nenhuma movimentação.</p>
@else
    <div class="rolagem">
        <table>
            <thead><tr><th>Data</th><th>Tipo</th><th>Produto</th><th class="num">Qtd.</th><th>Detalhe</th><th>Responsável</th><th></th></tr></thead>
            <tbody>
            @foreach ($movimentacoes as $m)
                <tr wire:key="mov-{{ $m->id }}">
                    <td>{{ $m->data->format('d/m/Y H:i') }}</td>
                    <td><span @class(['selo', 'bom' => $m->tipo->value === 'entrada', 'ruim' => $m->tipo->value === 'saida', 'atencao' => $m->tipo->value === 'ajuste'])>{{ $m->tipo->rotulo() }}</span></td>
                    <td><a href="{{ route('produtos.ficha', $m->produto_id) }}">{{ $m->produto->nome }}</a></td>
                    <td class="num">{{ $m->quantidadeComSinal() }}</td>
                    <td>{{ $m->detalhe() }}
                        @if ($m->motivo) <div class="suave">Motivo: {{ $m->motivo }}</div> @endif
                    </td>
                    <td>{{ $m->responsavel?->nome ?? '—' }}</td>
                    <td>
                        @if ($m->status->value !== 'ativa')
                            <span class="selo ruim">{{ $m->status->rotulo() }}</span>
                        @elseif (auth()->user()->podeAdministrar())
                            <a href="{{ route('movimentacoes.corrigir', $m->id) }}">Corrigir/cancelar</a>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@endif
