<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MovimentacaoLote extends Model
{
    public $timestamps = false;

    protected $fillable = ['data_validade', 'quantidade'];

    protected function casts(): array
    {
        return ['data_validade' => 'date', 'quantidade' => 'integer'];
    }
}
