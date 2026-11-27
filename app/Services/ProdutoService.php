<?php

namespace App\Services;

use App\Enums\Categoria;
use App\Exceptions\RegraDeNegocio;
use App\Models\Produto;
use Illuminate\Database\UniqueConstraintViolationException;

class ProdutoService
{
    public function cadastrar(string $nome, Categoria $categoria, ?string $apresentacao = null, ?int $estoqueMinimo = null): Produto
    {
        return $this->salvar(new Produto, $nome, $categoria, $apresentacao, $estoqueMinimo);
    }

    public function alterar(Produto $produto, string $nome, Categoria $categoria, ?string $apresentacao, ?int $estoqueMinimo): Produto
    {
        return $this->salvar($produto, $nome, $categoria, $apresentacao, $estoqueMinimo);
    }

    // Produto idêntico = mesmo nome e mesma apresentação, sem diferenciar maiúsculas.
    public function existeIdentico(string $nome, ?string $apresentacao, ?int $ignorarId = null): bool
    {
        return Produto::query()
            ->when($ignorarId, fn ($q) => $q->whereKeyNot($ignorarId))
            ->whereRaw('lower(nome) = lower(?)', [trim($nome)])
            ->whereRaw("lower(coalesce(apresentacao, '')) = lower(?)", [trim((string) $apresentacao)])
            ->exists();
    }

    // Nomes que só diferem em pontuação ou espaços: a tela avisa e deixa o usuário decidir.
    public function porNomeSemelhante(string $nome, ?int $ignorarId = null): ?Produto
    {
        $procurado = $this->normalizar($nome);

        return Produto::ativos()->orderBy('id')->get()
            ->first(fn (Produto $p) => $p->id !== $ignorarId && $this->normalizar($p->nome) === $procurado);
    }

    private function salvar(Produto $produto, string $nome, Categoria $categoria, ?string $apresentacao, ?int $estoqueMinimo): Produto
    {
        $nome = trim($nome);
        $apresentacao = trim((string) $apresentacao) ?: null;
        if ($nome === '') {
            throw new RegraDeNegocio('Informe o nome do produto.');
        }
        if ($estoqueMinimo !== null && $estoqueMinimo < 0) {
            throw new RegraDeNegocio('O estoque mínimo não pode ser negativo.');
        }
        $repetido = "Já existe um produto \"{$nome}\" com a mesma apresentação.";
        if ($this->existeIdentico($nome, $apresentacao, $produto->id)) {
            throw new RegraDeNegocio($repetido);
        }

        try {
            $produto->fill([
                'nome' => $nome,
                'categoria' => $categoria,
                'apresentacao' => $apresentacao,
                'estoque_minimo' => $estoqueMinimo,
            ])->save();
        } catch (UniqueConstraintViolationException) {
            throw new RegraDeNegocio($repetido); // dois cadastros iguais ao mesmo tempo
        }

        return $produto;
    }

    private function normalizar(string $nome): string
    {
        return mb_strtoupper(preg_replace('/[^\p{L}\p{N}]/u', '', $nome));
    }
}
