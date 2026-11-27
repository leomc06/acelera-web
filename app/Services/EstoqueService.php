<?php

namespace App\Services;

use App\Enums\Categoria;
use App\Enums\Situacao;
use App\Models\Produto;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class EstoqueService
{
    // Janela do alerta de validade próxima: 1 mês.
    public const DIAS_ALERTA_VALIDADE = 30;

    /** @return Collection<int, Produto> produtos ativos, em ordem de nome */
    public function filtrar(?string $nome = null, ?Categoria $categoria = null, Situacao $situacao = Situacao::Todos, ?CarbonInterface $hoje = null): Collection
    {
        return $this->base($nome, $categoria)
            ->filter(fn (Produto $p) => $this->atende($p, $situacao, $hoje ?? today()))
            ->values();
    }

    /** @return array<string, int> quantos produtos há em cada situação, indexado pelo valor do enum */
    public function contagens(?string $nome = null, ?Categoria $categoria = null, ?CarbonInterface $hoje = null): array
    {
        $produtos = $this->base($nome, $categoria);

        return collect(Situacao::cases())
            ->mapWithKeys(fn (Situacao $s) => [$s->value => $produtos->filter(fn ($p) => $this->atende($p, $s, $hoje ?? today()))->count()])
            ->all();
    }

    public function atende(Produto $produto, Situacao $situacao, CarbonInterface $hoje): bool
    {
        return match ($situacao) {
            Situacao::Todos => true,
            Situacao::SemEstoque => $produto->estaSemEstoque(),
            Situacao::Critico => $produto->estaCritico(),
            Situacao::AbaixoDoMinimo => $produto->estaAbaixoDoMinimo(),
            Situacao::Vencido => $produto->temLoteVencido($hoje),
            Situacao::ValidadeProxima => $produto->temValidadeProxima($hoje, self::DIAS_ALERTA_VALIDADE),
        };
    }

    // As regras de situação ficam no modelo; com poucas centenas de produtos, filtrar em memória basta.
    private function base(?string $nome, ?Categoria $categoria): Collection
    {
        return Produto::ativos()
            ->comNome($nome)
            ->when($categoria, fn ($q) => $q->where('categoria', $categoria))
            ->with('lotes')
            ->orderBy('nome')
            ->get();
    }
}
