<?php

namespace App\Services\ServiceRegiaoRelatorios;

use Illuminate\Support\Facades\DB;

class FinanceiroClerigosPorContaService
{
    public function execute(string $inicio, string $fim, int $regiaoId, int $categoriaId): array
    {
        // Mantem o criterio financeiro da categoria: sem novos filtros de tipo ou conciliacao.
        $valores = DB::table('financeiro_lancamentos as fl')
            ->join('financeiro_plano_contas as pc', 'pc.id', '=', 'fl.plano_conta_id')
            ->join('instituicoes_instituicoes as igreja', 'igreja.id', '=', 'fl.instituicao_id')
            ->join('instituicoes_instituicoes as distrito', 'distrito.id', '=', 'igreja.instituicao_pai_id')
            ->leftJoin('pessoas_pessoas as pessoa', 'pessoa.id', '=', 'fl.clerigo_id')
            ->where('pc.plano_contas_categoria_id', $categoriaId)
            ->where('igreja.tipo_instituicao_id', 1)
            ->where('distrito.instituicao_pai_id', $regiaoId)
            ->whereBetween('fl.data_movimento', [$inicio, $fim])
            ->select('distrito.id as distrito_id', 'distrito.nome as distrito',
                'igreja.id as igreja_id', 'igreja.nome as igreja', 'fl.clerigo_id', 'pessoa.nome as clerigo',
                'pc.id as conta_id', 'pc.numeracao as conta_numero', 'pc.nome as conta_nome')
            ->selectRaw('CAST(ROUND(SUM(fl.valor) * 100, 0) AS SIGNED) AS centavos')
            ->groupBy('distrito.id', 'distrito.nome', 'igreja.id', 'igreja.nome', 'fl.clerigo_id',
                'pessoa.nome', 'pc.id', 'pc.numeracao', 'pc.nome')
            ->orderBy('distrito.nome')->orderBy('distrito.id')
            ->orderBy('igreja.nome')->orderBy('igreja.id')->orderBy('pessoa.nome')
            ->get();

        $contas = $valores->unique('conta_id')->sort(function ($a, $b) {
            return strnatcmp((string) $a->conta_numero, (string) $b->conta_numero)
                ?: ((int) $a->conta_id <=> (int) $b->conta_id);
        })->map(fn ($v) => [
            'id' => (int) $v->conta_id,
            'titulo' => trim($v->conta_numero.' - '.$v->conta_nome, ' -'),
        ])->values()->all();

        $registros = [];
        $igrejas = [];
        $distritos = [];
        $total = ['contas' => [], 'total' => 0];
        foreach ($valores as $valor) {
            $chave = $valor->igreja_id.':'.($valor->clerigo_id ?? 'nao_informado');
            if (!isset($registros[$chave])) {
                $registros[$chave] = [
                    'distrito_id' => (int) $valor->distrito_id, 'distrito' => $valor->distrito,
                    'igreja_id' => (int) $valor->igreja_id, 'igreja' => $valor->igreja,
                    'clerigo_id' => $valor->clerigo_id,
                    'clerigo' => $valor->clerigo ?: 'Clérigo não informado',
                    'contas' => [], 'total' => 0,
                ];
            }
            $igrejas[$valor->igreja_id] ??= [
                'distrito' => $valor->distrito, 'igreja' => $valor->igreja,
                'contas' => [], 'total' => 0,
            ];
            $distritos[$valor->distrito_id] ??= [
                'distrito' => $valor->distrito, 'contas' => [], 'total' => 0,
            ];
            $centavos = (int) $valor->centavos;
            $contaId = (int) $valor->conta_id;
            $this->somar($registros[$chave], $contaId, $centavos);
            $this->somar($igrejas[$valor->igreja_id], $contaId, $centavos);
            $this->somar($distritos[$valor->distrito_id], $contaId, $centavos);
            $this->somar($total, $contaId, $centavos);
        }

        return [
            'contas' => $contas, 'registros' => array_values($registros),
            'igrejas' => array_values($igrejas), 'distritos' => array_values($distritos), 'total' => $total,
        ];
    }

    private function somar(array &$linha, int $contaId, int $centavos): void
    {
        $linha['contas'][$contaId] = ($linha['contas'][$contaId] ?? 0) + $centavos;
        $linha['total'] += $centavos;
    }
}
