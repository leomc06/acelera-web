<div>
    <h1>Estoque</h1>
    <div class="acoes">
        <a class="botao" href="{{ route('saida') }}">Registrar saída</a>
        @can('administrar')
            <a class="botao claro" href="{{ route('entrada') }}">Registrar entrada</a>
            <a class="botao claro" href="{{ route('ajuste') }}">Ajuste de balanço</a>
            <a class="botao claro" href="{{ route('produtos.novo') }}">Novo produto</a>
        @endcan
    </div>

    <div class="campos">
        <label>Buscar por nome
            <input type="search" wire:model.live.debounce.300ms="busca">
        </label>
        <label>Categoria
            <select wire:model.live="categoria">
                <option value="">Todas as categorias</option>
                @foreach (\App\Enums\Categoria::cases() as $c)
                    <option value="{{ $c->value }}">{{ $c->rotulo() }}</option>
                @endforeach
            </select>
        </label>
    </div>

    <div class="acoes">
        @foreach (\App\Enums\Situacao::cases() as $s)
            <button type="button" wire:click="$set('situacao', '{{ $s->value }}')" @class(['botao', 'claro' => $situacao !== $s->value, 'ativo' => $situacao === $s->value])>
                {{ $s->rotulo() }} ({{ $contagens[$s->value] }})
            </button>
        @endforeach
    </div>

    <p class="suave">{{ $produtos->count() === 1 ? '1 produto encontrado.' : $produtos->count().' produtos encontrados.' }}</p>
    <div class="rolagem">
        <table>
            <thead><tr><th>Produto</th><th>Categoria</th><th class="num">Qtd.</th><th class="num">Mínimo</th><th>Validade mais próxima</th><th>Situação</th></tr></thead>
            <tbody>
            @foreach ($produtos as $produto)
                @php($proximo = $produto->lotesEmOrdemDeSaida()->first())
                <tr wire:key="produto-{{ $produto->id }}">
                    <td><a href="{{ route('produtos.ficha', $produto) }}">{{ $produto->nome }}</a>
                        @if ($produto->apresentacao) <div class="suave">{{ $produto->apresentacao }}</div> @endif</td>
                    <td>{{ $produto->categoria->rotulo() }}</td>
                    <td class="num"><span @class(['selo', 'bom' => $produto->estaSaudavel(), 'ruim' => ! $produto->estaSaudavel()])>{{ $produto->quantidadeAtual() }}</span></td>
                    <td class="num">{{ $produto->estoque_minimo ?? '—' }}</td>
                    <td>{{ $proximo?->data_validade ? \App\Support\Textos::validade($proximo->data_validade, today()) : '—' }}</td>
                    <td>@include('partials.alertas')</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
