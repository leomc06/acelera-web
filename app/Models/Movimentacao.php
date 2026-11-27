<?php

namespace App\Models;

use App\Enums\StatusMovimentacao;
use App\Enums\TipoMovimentacao;
use App\Enums\TipoOrigem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Movimentacao extends Model
{
    protected $table = 'movimentacoes';

    public $timestamps = false;

    protected $guarded = ['id'];

    protected $attributes = ['status' => 'ativa'];

    protected function casts(): array
    {
        return [
            'tipo' => TipoMovimentacao::class,
            'status' => StatusMovimentacao::class,
            'tipo_origem' => TipoOrigem::class,
            'data' => 'datetime',
            'data_validade' => 'date',
            'quantidade' => 'integer',
            'quantidade_anterior' => 'integer',
            'quantidade_apurada' => 'integer',
        ];
    }

    public function produto(): BelongsTo
    {
        return $this->belongsTo(Produto::class);
    }

    public function responsavel(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function lotesConsumidos(): HasMany
    {
        return $this->hasMany(MovimentacaoLote::class);
    }

    // "+5", "-3": entradas somam, saídas tiram e o ajuste já guarda o sinal da diferença.
    public function quantidadeComSinal(): string
    {
        return match ($this->tipo) {
            TipoMovimentacao::Entrada => '+'.$this->quantidade,
            TipoMovimentacao::Saida => '-'.$this->quantidade,
            TipoMovimentacao::Ajuste => ($this->quantidade >= 0 ? '+' : '').$this->quantidade,
        };
    }

    public function detalhe(): string
    {
        $partes = match ($this->tipo) {
            TipoMovimentacao::Entrada => [
                $this->tipo_origem?->rotulo() ?? 'Origem não informada',
                $this->identificacao_origem ? "id. origem {$this->identificacao_origem}" : null,
                $this->documento ? "doc. {$this->documento}" : null,
                $this->detalhe_origem,
                $this->data_validade ? 'val. '.$this->data_validade->format('d/m/Y') : null,
            ],
            TipoMovimentacao::Saida => [
                "Destino: {$this->destino}",
                $this->retirado_por ? "Retirado por: {$this->retirado_por}" : null,
            ],
            TipoMovimentacao::Ajuste => ["Balanço: {$this->quantidade_anterior} → {$this->quantidade_apurada}"],
        };

        return implode(' · ', array_filter($partes));
    }
}
