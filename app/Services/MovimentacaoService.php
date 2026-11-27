<?php

namespace App\Services;

use App\Enums\StatusMovimentacao;
use App\Enums\TipoMovimentacao;
use App\Enums\TipoOrigem;
use App\Exceptions\RegraDeNegocio;
use App\Models\Movimentacao;
use App\Models\Produto;
use App\Models\User;
use Carbon\CarbonInterface;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

// Toda alteração de estoque passa por aqui: transação com o produto bloqueado, para que dois usuários
// ao mesmo tempo não gastem o mesmo saldo.
class MovimentacaoService
{
    public function registrarEntrada(
        Produto $produto, int $quantidade, TipoOrigem $tipoOrigem, ?string $identificacaoOrigem = null,
        ?string $detalheOrigem = null, ?string $validade = null, ?User $responsavel = null, ?string $documento = null,
    ): Movimentacao {
        return $this->comProdutoBloqueado($produto, function (Produto $p) use ($quantidade, $tipoOrigem, $identificacaoOrigem, $detalheOrigem, $validade, $responsavel, $documento) {
            $this->validar($p, $quantidade);
            $p->adicionar($quantidade, $validade);

            return $this->gravar($p, TipoMovimentacao::Entrada, $quantidade, $responsavel, [
                'tipo_origem' => $tipoOrigem,
                'identificacao_origem' => $this->limpar($identificacaoOrigem),
                'documento' => $this->limpar($documento),
                'detalhe_origem' => $this->limpar($detalheOrigem),
                'data_validade' => $validade,
            ]);
        });
    }

    public function registrarSaida(Produto $produto, int $quantidade, ?string $destino, ?User $responsavel, ?string $retiradoPor): Movimentacao
    {
        return $this->comProdutoBloqueado($produto, function (Produto $p) use ($quantidade, $destino, $responsavel, $retiradoPor) {
            $this->validar($p, $quantidade);
            $destino = $this->limpar($destino) ?? throw new RegraDeNegocio('Informe o destino da saída.');
            $retiradoPor = $this->limpar($retiradoPor) ?? throw new RegraDeNegocio('Informe quem está retirando o produto.');

            $consumidos = $p->consumir($quantidade);
            $saida = $this->gravar($p, TipoMovimentacao::Saida, $quantidade, $responsavel, [
                'destino' => $destino,
                'retirado_por' => $retiradoPor,
            ]);
            $this->gravarLotes($saida, $consumidos);

            return $saida;
        });
    }

    public function registrarAjuste(Produto $produto, int $quantidadeApurada, ?User $responsavel = null): Movimentacao
    {
        return $this->comProdutoBloqueado($produto, function (Produto $p) use ($quantidadeApurada, $responsavel) {
            $this->exigirAtivo($p);
            if ($quantidadeApurada < 0) {
                throw new RegraDeNegocio('A quantidade apurada não pode ser negativa.');
            }

            $anterior = $p->quantidadeAtual();
            $diferenca = $quantidadeApurada - $anterior;
            $consumidos = [];
            if ($diferenca > 0) {
                $p->adicionar($diferenca, null);
            } elseif ($diferenca < 0) {
                $consumidos = $p->consumir(-$diferenca);
            }

            $ajuste = $this->gravar($p, TipoMovimentacao::Ajuste, $diferenca, $responsavel, [
                'quantidade_anterior' => $anterior,
                'quantidade_apurada' => $quantidadeApurada,
            ]);
            $this->gravarLotes($ajuste, $consumidos);

            return $ajuste;
        });
    }

    // De quais validades uma saída retiraria a quantidade, com as mesmas regras da saída. Não altera nada.
    public function previsaoDeSaida(Produto $produto, int $quantidade): array
    {
        $this->validar($produto, $quantidade);

        return $produto->previsaoFefo($quantidade);
    }

    // Filtros opcionais e combináveis; o mais recente vem primeiro. As datas incluem o dia inteiro.
    public function historico(
        ?Produto $produto = null, ?CarbonInterface $inicio = null, ?CarbonInterface $fim = null,
        ?TipoMovimentacao $tipo = null, ?StatusMovimentacao $status = null, ?string $busca = null,
    ): Builder {
        $busca = trim((string) $busca);
        $padrao = '%'.addcslashes($busca, '%_\\').'%';

        return Movimentacao::query()
            ->when($produto, fn ($q) => $q->where('produto_id', $produto->id))
            ->when($inicio, fn ($q) => $q->where('data', '>=', $inicio->copy()->startOfDay()))
            ->when($fim, fn ($q) => $q->where('data', '<=', $fim->copy()->endOfDay()))
            ->when($tipo, fn ($q) => $q->where('tipo', $tipo))
            ->when($status, fn ($q) => $q->where('status', $status))
            // busca por produto, retirante, destino ou documento
            ->when($busca !== '', fn ($q) => $q->where(fn ($q) => $q
                ->whereHas('produto', fn ($p) => $p->comNome($busca))
                ->orWhereRaw('unaccent(retirado_por) ILIKE unaccent(?)', [$padrao])
                ->orWhereRaw('unaccent(destino) ILIKE unaccent(?)', [$padrao])
                ->orWhereRaw('unaccent(documento) ILIKE unaccent(?)', [$padrao])))
            ->orderByDesc('data')
            ->orderByDesc('id');
    }

    // Corrigir e cancelar desfazem o efeito no estoque; a movimentação fica no histórico com o motivo.
    public function corrigir(int $movimentacaoId, ?string $motivo): void
    {
        $this->desfazer($movimentacaoId, $motivo, StatusMovimentacao::Corrigida);
    }

    public function cancelar(int $movimentacaoId, ?string $motivo): void
    {
        $this->desfazer($movimentacaoId, $motivo, StatusMovimentacao::Cancelada);
    }

    private function desfazer(int $movimentacaoId, ?string $motivo, StatusMovimentacao $novoStatus): void
    {
        $motivo = $this->limpar($motivo) ?? throw new RegraDeNegocio('Informe o motivo antes de continuar.');

        DB::transaction(function () use ($movimentacaoId, $motivo, $novoStatus) {
            $movimentacao = Movimentacao::lockForUpdate()->find($movimentacaoId)
                ?? throw new RegraDeNegocio('Movimentação não encontrada.');
            if ($movimentacao->status !== StatusMovimentacao::Ativa) {
                throw new RegraDeNegocio('Somente movimentações ativas podem ser corrigidas ou canceladas.');
            }

            $produto = Produto::lockForUpdate()->findOrFail($movimentacao->produto_id);
            match (true) {
                $movimentacao->tipo === TipoMovimentacao::Entrada => $produto->removerDoLote($movimentacao->data_validade?->toDateString(), $movimentacao->quantidade),
                $movimentacao->tipo === TipoMovimentacao::Ajuste && $movimentacao->quantidade > 0 => $produto->removerDoLote(null, $movimentacao->quantidade),
                // saída ou ajuste para baixo: devolve cada parcela à validade de onde saiu
                default => $movimentacao->lotesConsumidos->each(fn ($l) => $produto->adicionar($l->quantidade, $l->data_validade?->toDateString())),
            };

            $movimentacao->update(['status' => $novoStatus, 'motivo' => $motivo]);
        });
    }

    private function comProdutoBloqueado(Produto $produto, Closure $operacao): Movimentacao
    {
        $movimentacao = DB::transaction(fn () => $operacao(Produto::lockForUpdate()->findOrFail($produto->id)));
        $produto->unsetRelation('lotes'); // quem chamou passa a ver o saldo novo

        return $movimentacao;
    }

    private function gravar(Produto $produto, TipoMovimentacao $tipo, int $quantidade, ?User $responsavel, array $campos): Movimentacao
    {
        return Movimentacao::create($campos + [
            'tipo' => $tipo,
            'produto_id' => $produto->id,
            'quantidade' => $quantidade,
            'data' => now(),
            'user_id' => $responsavel?->id,
        ]);
    }

    private function gravarLotes(Movimentacao $movimentacao, array $consumidos): void
    {
        foreach ($consumidos as $parcela) {
            $movimentacao->lotesConsumidos()->create(['data_validade' => $parcela['validade'], 'quantidade' => $parcela['quantidade']]);
        }
    }

    private function validar(Produto $produto, int $quantidade): void
    {
        $this->exigirAtivo($produto);
        if ($quantidade <= 0) {
            throw new RegraDeNegocio('A quantidade deve ser maior que zero.');
        }
    }

    private function exigirAtivo(Produto $produto): void
    {
        if (! $produto->ativo) {
            throw new RegraDeNegocio("O produto '{$produto->nome}' está inativo e não aceita movimentações.");
        }
    }

    private function limpar(?string $texto): ?string
    {
        return trim((string) $texto) === '' ? null : trim($texto);
    }
}
