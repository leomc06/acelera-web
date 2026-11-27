<?php

namespace App\Models;

use App\Enums\Categoria;
use App\Exceptions\RegraDeNegocio;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Produto extends Model
{
    // Percentual do estoque mínimo a partir do qual o alerta passa a ser "crítico".
    private const LIMIAR_CRITICO = 0.5;

    protected $fillable = ['nome', 'apresentacao', 'categoria', 'estoque_minimo', 'ativo'];

    protected $attributes = ['ativo' => true];

    protected function casts(): array
    {
        return ['categoria' => Categoria::class, 'estoque_minimo' => 'integer', 'ativo' => 'boolean'];
    }

    public function lotes(): HasMany
    {
        return $this->hasMany(LoteEstoque::class);
    }

    public function movimentacoes(): HasMany
    {
        return $this->hasMany(Movimentacao::class);
    }

    public function scopeAtivos(Builder $consulta): void
    {
        $consulta->where('ativo', true);
    }

    // Pesquisa por trecho do nome, ignorando maiúsculas e acentos. Termo vazio encontra tudo.
    public function scopeComNome(Builder $consulta, ?string $termo): void
    {
        $termo = trim((string) $termo);
        if ($termo !== '') {
            $consulta->whereRaw('unaccent(produtos.nome) ILIKE unaccent(?)', ['%'.addcslashes($termo, '%_\\').'%']);
        }
    }

    public function quantidadeAtual(): int
    {
        return (int) $this->lotes->sum('quantidade');
    }

    public function percentualDoMinimo(): ?int
    {
        return $this->estoque_minimo ? (int) round($this->quantidadeAtual() / $this->estoque_minimo * 100) : null;
    }

    // Zerado é zerado, haja ou não estoque mínimo definido (a planilha do CEAN não informa o mínimo).
    public function estaSemEstoque(): bool
    {
        return $this->quantidadeAtual() === 0;
    }

    // Indicador verde/vermelho: vermelho = zerado, ou na/abaixo do mínimo.
    public function estaSaudavel(): bool
    {
        return ! $this->estaSemEstoque() && ! $this->estaAbaixoDoMinimo();
    }

    public function estaAbaixoDoMinimo(): bool
    {
        return $this->estoque_minimo !== null && $this->quantidadeAtual() <= $this->estoque_minimo;
    }

    public function estaCritico(): bool
    {
        return $this->estoque_minimo !== null && $this->quantidadeAtual() <= $this->estoque_minimo * self::LIMIAR_CRITICO;
    }

    // Validade só conta para o que ainda está em estoque (saldos zerados são apagados).
    public function temLoteVencido(CarbonInterface $hoje): bool
    {
        return $this->lotes->contains(fn (LoteEstoque $l) => $l->estaVencido($hoje));
    }

    // Quem já tem saldo vencido aparece como vencido, e não também como "próximo".
    public function temValidadeProxima(CarbonInterface $hoje, int $diasAlerta): bool
    {
        return ! $this->temLoteVencido($hoje)
            && $this->lotes->contains(fn (LoteEstoque $l) => $l->estaProximoDoVencimento($hoje, $diasAlerta));
    }

    /** Saldos na ordem em que saem (FEFO): vence primeiro, sai primeiro; sem validade sai por último. */
    public function lotesEmOrdemDeSaida(): Collection
    {
        return $this->lotes->sortBy(fn (LoteEstoque $l) => $l->validade() ?? '9999-12-31')->values();
    }

    /**
     * De quais validades uma quantidade sairia. Não altera nada.
     *
     * @return list<array{validade: ?string, quantidade: int}>
     */
    public function previsaoFefo(int $quantidade): array
    {
        if ($quantidade > $this->quantidadeAtual()) {
            throw new RegraDeNegocio("Quantidade solicitada ({$quantidade}) maior que a disponível ({$this->quantidadeAtual()}) para {$this->nome}.");
        }

        $previsao = [];
        foreach ($this->lotesEmOrdemDeSaida() as $lote) {
            if ($quantidade <= 0) {
                break;
            }
            $daqui = min($lote->quantidade, $quantidade);
            $previsao[] = ['validade' => $lote->validade(), 'quantidade' => $daqui];
            $quantidade -= $daqui;
        }

        return $previsao;
    }

    // Os métodos abaixo gravam no banco: chame-os dentro de uma transação com o produto bloqueado.

    /** @return list<array{validade: ?string, quantidade: int}> o que saiu de cada validade */
    public function consumir(int $quantidade): array
    {
        $consumidos = $this->previsaoFefo($quantidade);
        foreach ($consumidos as $parcela) {
            $this->retirarDoLote($this->lote($parcela['validade']), $parcela['quantidade']);
        }

        return $consumidos;
    }

    // Entradas com a mesma validade (ou ambas sem validade) somam no mesmo saldo.
    public function adicionar(int $quantidade, ?string $validade): void
    {
        $lote = $this->lote($validade);
        if ($lote) {
            $lote->increment('quantidade', $quantidade);
        } else {
            $this->lotes->push($this->lotes()->create(['data_validade' => $validade, 'quantidade' => $quantidade]));
        }
    }

    // Desfaz uma entrada. Falha se o estoque daquela validade já foi usado.
    public function removerDoLote(?string $validade, int $quantidade): void
    {
        $lote = $this->lote($validade);
        if (! $lote || $lote->quantidade < $quantidade) {
            throw new RegraDeNegocio("Não é possível desfazer: parte das {$quantidade} unidades de '{$this->nome}' dessa entrada já foi utilizada.");
        }
        $this->retirarDoLote($lote, $quantidade);
    }

    private function lote(?string $validade): ?LoteEstoque
    {
        return $this->lotes->first(fn (LoteEstoque $l) => $l->validade() === $validade);
    }

    private function retirarDoLote(LoteEstoque $lote, int $quantidade): void
    {
        if ($lote->quantidade === $quantidade) {
            $lote->delete();
            $this->setRelation('lotes', $this->lotes->reject(fn (LoteEstoque $l) => $l->is($lote))->values());
        } else {
            $lote->decrement('quantidade', $quantidade);
        }
    }
}
