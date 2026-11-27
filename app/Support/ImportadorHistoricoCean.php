<?php

namespace App\Support;

use App\Enums\TipoMovimentacao;
use App\Enums\TipoOrigem;
use App\Models\Movimentacao;
use App\Models\Produto;

// Transforma as linhas da aba ATIVIDADE da planilha do CEAN em movimentações. Não altera o estoque.
class ImportadorHistoricoCean
{
    // Nomes com erro de digitação na aba ATIVIDADE => nome da aba de estoque. Só entram os casos em que juntar
    // os nomes não afasta o histórico do estoque atual da planilha.
    public const EQUIVALENCIAS = [
        'MELOXICAM - 0,5 MG - CAPSULA' => 'MELOXICAN - 0,5 MG - CAPSULA',
        'AURITOP, GEO OTOLÓGICO 30 ML' => 'AURITOP, GEL OTOLÓGICO 30 ML',
        'AFOXOLANER, NEXGARD 136 MG - 25/50 KG - CAIXA COM 3 COMP' => 'NEXGARD, AFOXOLANER 136 MG - 25/50 KG - CAIXA COM 3 COMP',
    ];

    /**
     * @param  list<array{data: string, entrada: bool, produto: string, quantidade: int, observacao: string}>  $linhas
     * @return array{importadas: int, semProduto: list<array>, saldos: array<int, int>}
     */
    public function importar(array $linhas): array
    {
        $porNome = Produto::all()->keyBy('nome');
        $saldos = [];
        $semProduto = [];
        $importadas = 0;

        foreach ($linhas as $linha) {
            $produto = $porNome->get(self::EQUIVALENCIAS[$linha['produto']] ?? $linha['produto']);
            if (! $produto) {
                $semProduto[] = $linha;

                continue;
            }

            $saldo = $saldos[$produto->id] ?? 0;
            $observacao = trim($linha['observacao']);
            $quantidade = $linha['quantidade'];
            $consumido = 0;

            if ($this->comecaCom($observacao, 'BALAN')) {
                // "BALANÇO" é a correção após conferência física: vira ajuste.
                $diferenca = $linha['entrada'] ? $quantidade : -$quantidade;
                $campos = [
                    'tipo' => TipoMovimentacao::Ajuste,
                    'quantidade' => $diferenca,
                    'quantidade_anterior' => $saldo,
                    'quantidade_apurada' => $saldo + $diferenca,
                ];
                $consumido = max(0, -$diferenca);
                $saldo += $diferenca;
            } elseif ($linha['entrada']) {
                $campos = ['tipo' => TipoMovimentacao::Entrada, 'quantidade' => $quantidade] + $this->origem($observacao);
                $saldo += $quantidade;
            } else {
                $campos = ['tipo' => TipoMovimentacao::Saida, 'quantidade' => $quantidade, 'destino' => $observacao ?: 'Não informado'];
                $consumido = $quantidade;
                $saldo -= $quantidade;
            }

            $movimentacao = Movimentacao::create($campos + ['produto_id' => $produto->id, 'data' => $linha['data']]);
            if ($consumido > 0) {
                $movimentacao->lotesConsumidos()->create(['quantidade' => $consumido]);
            }
            $saldos[$produto->id] = $saldo;
            $importadas++;
        }

        return ['importadas' => $importadas, 'semProduto' => $semProduto, 'saldos' => $saldos];
    }

    private function origem(string $observacao): array
    {
        if ($this->comecaCom($observacao, 'COMPRA')) {
            $af = preg_match('/\bAF\s+(\d+\/\d+)/iu', $observacao, $m) ? $m[1] : null;

            return [
                'tipo_origem' => TipoOrigem::Compra,
                'identificacao_origem' => $af,
                'detalhe_origem' => $af ? null : $this->depoisDoPontoEVirgula($observacao),
            ];
        }
        if ($this->comecaCom($observacao, 'DOA')) {
            return ['tipo_origem' => TipoOrigem::Doacao, 'detalhe_origem' => $this->depoisDoPontoEVirgula($observacao)];
        }

        // ex.: "SANTA CASA" — a planilha não diz se foi compra, concessão ou doação
        return ['detalhe_origem' => $observacao ?: null];
    }

    private function comecaCom(string $texto, string $inicio): bool
    {
        return str_starts_with(mb_strtoupper($texto), $inicio);
    }

    private function depoisDoPontoEVirgula(string $texto): ?string
    {
        $partes = explode(';', $texto, 2);

        return trim($partes[1] ?? '') ?: null;
    }
}
