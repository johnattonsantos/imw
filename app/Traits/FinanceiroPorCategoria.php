<?php

namespace App\Traits;

use App\Models\FinanceiroPlanoContaCategoria;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

trait FinanceiroPorCategoria
{
    public static function fetch($dataInicial, $dataFinal, $regiao, $categoriaId, string $movimentacao = 'categoria')
    {
        $categoria = self::categoria($categoriaId);
        $clerigos = Str::lower(Str::ascii(trim((string) ($categoria->nome ?? '')))) === 'clerigos';
        if (!in_array($movimentacao, ['categoria', 'dizimos', 'despesas'], true) || (!$clerigos && $movimentacao !== 'categoria')) {
            throw ValidationException::withMessages(['movimentacao' => 'Selecione um filtro válido para a categoria.']);
        }

        $base = DB::table('financeiro_lancamentos as fl')
            ->join('financeiro_plano_contas as fpl', 'fpl.id', '=', 'fl.plano_conta_id')
            ->leftJoin('financeiro_plano_contas_categoria as fpcc', 'fpcc.id', '=', 'fpl.plano_contas_categoria_id')
            ->join('instituicoes_instituicoes as ii', 'ii.id', '=', 'fl.instituicao_id')
            ->join('instituicoes_instituicoes as iip', 'iip.id', '=', 'ii.instituicao_pai_id')
            ->where('iip.instituicao_pai_id', $regiao->id)
            ->whereBetween('fl.data_movimento', [$dataInicial, $dataFinal]);

        if ($movimentacao === 'categoria') {
            $base->where('fpl.plano_contas_categoria_id', $categoriaId);
        } else {
            $base->where('ii.tipo_instituicao_id', 1)->whereNull('fl.deleted_at');
            if ($movimentacao === 'dizimos') {
                $base->where('fl.tipo_lancamento', 'E')->where('fpl.tipo', 'E')
                    ->where(fn ($q) => $q->where('fpl.numeracao', '1.01')->orWhere('fpl.numeracao', 'like', '1.01.%'));
            } else {
                // Despesas pastorais, anuenio/excedente ou pagamento explicitamente ligado a um clerigo.
                $base->where('fl.tipo_lancamento', 'S')->where('fpl.tipo', 'S')
                    ->where(fn ($q) => $q->where('fpl.numeracao', '2.02')
                        ->orWhere('fpl.numeracao', 'like', '2.02.%')
                        ->orWhereIn('fpl.numeracao', ['2.01.15', '2.01.16'])
                        ->orWhere('fl.clerigo_id', '>', 0));
            }
        }

        $totalGeral = (clone $base)->selectRaw('IFNULL(SUM(fl.valor), 0.0) AS valor')->first();
        $distritos = (clone $base)->select('iip.id', 'iip.nome as distrito')
            ->selectRaw('IFNULL(SUM(fl.valor), 0.0) AS valor')
            ->groupBy('iip.id', 'iip.nome')->orderBy('iip.nome')->get();
        $dados = [];
        foreach ($distritos as $distrito) {
            $campos = ['iip.id', 'iip.nome', 'ii.id', 'ii.nome', 'fpcc.nome', 'fpl.id', 'fpl.numeracao', 'fpl.nome'];
            $query = (clone $base)->where('iip.id', $distrito->id)
                ->select('ii.nome as igreja', 'fpcc.nome', 'fpl.numeracao as conta_numero', 'fpl.nome as conta_descricao')
                ->selectRaw('IFNULL(SUM(fl.valor), 0.0) AS valor');
            if ($clerigos) {
                $query->leftJoin('pessoas_pessoas as pessoa', 'pessoa.id', '=', 'fl.clerigo_id')
                    ->addSelect('fl.clerigo_id', 'pessoa.nome as clerigo');
                $campos = array_merge($campos, ['fl.clerigo_id', 'pessoa.nome']);
            }
            $igrejas = $query->groupBy($campos)->orderBy('ii.nome')->orderBy('fpl.numeracao')->get();
            if ($clerigos) {
                $igrejas->each(function ($linha) use ($movimentacao) {
                    $linha->clerigo = $linha->clerigo ?: (($movimentacao === 'despesas' || $linha->clerigo_id) ? 'Clérigo não informado' : '-');
                });
            }
            $dados['dados'][] = (object) ['distrito' => $distrito, 'igrejas' => $igrejas];
        }
        if ($distritos->isNotEmpty()) {
            $dados['TotalGeral'] = $totalGeral;
        }
        return $dados;
    }

    public static function categorias()
    {
        return FinanceiroPlanoContaCategoria::orderBy('nome', 'ASC')->get();
    }

    public static function categoria($id)
    {
        return FinanceiroPlanoContaCategoria::where('id', $id)->first();
    }
}
