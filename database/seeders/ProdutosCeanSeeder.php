<?php

namespace Database\Seeders;

use App\Enums\Categoria;
use App\Models\Produto;
use App\Support\ImportadorHistoricoCean;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

// Produtos, quantidades e histórico da planilha real do CEAN (os mesmos do protótipo em C#).
class ProdutosCeanSeeder extends Seeder
{
    public function run(): void
    {
        if (Produto::exists()) {
            return; // não duplica nem sobrescreve o que já foi cadastrado
        }

        DB::transaction(function () {
            $categorias = $this->ler('categorias');
            foreach ($this->ler('medicamentos') as [$nome, $quantidade]) {
                $produto = Produto::create(['nome' => $nome, 'categoria' => $categorias[$nome] ?? Categoria::Medicamento->value]);
                if ($quantidade > 0) {
                    $produto->adicionar($quantidade, null);
                }
            }

            // Histórico: só registro. O estoque já reflete a planilha.
            app(ImportadorHistoricoCean::class)->importar($this->ler('historico'));
        });
    }

    private function ler(string $nome): array
    {
        return json_decode(file_get_contents(database_path("dados/{$nome}.json")), true, flags: JSON_THROW_ON_ERROR);
    }
}
