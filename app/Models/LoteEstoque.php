<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

// Saldo de um produto com a mesma data de validade. Não é "lote" de fornecedor (o CEAN não controla lote):
// existe só para saber o que vence primeiro (FEFO) e o que já venceu.
class LoteEstoque extends Model
{
    protected $table = 'lotes_estoque';

    public $timestamps = false;

    protected $fillable = ['data_validade', 'quantidade'];

    protected function casts(): array
    {
        return ['data_validade' => 'date', 'quantidade' => 'integer'];
    }

    public function validade(): ?string
    {
        return $this->data_validade?->toDateString();
    }

    public function estaVencido(CarbonInterface $hoje): bool
    {
        return $this->data_validade !== null && $this->validade() < $hoje->toDateString();
    }

    public function estaProximoDoVencimento(CarbonInterface $hoje, int $diasAlerta): bool
    {
        return $this->data_validade !== null
            && ! $this->estaVencido($hoje)
            && $this->validade() <= $hoje->copy()->addDays($diasAlerta)->toDateString();
    }
}
