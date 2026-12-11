<?php

namespace App\Services\ServiceRegiaoRelatorios;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DespesasClerigosPorCategoriaService
{
    public const CONTAS_IDS = [53, 54, 65, 66, 121];

    public function execute(string $inicio, string $fim, int $regiaoId): array
    {
        $dataInicial = Carbon::parse($inicio)->startOfMonth();
        $dataFinal = Carbon::parse($fim)->endOfMonth();
        if ($dataFinal->lt($dataInicial)) {
            throw ValidationException::withMessages(['mes_final' => 'O mês final deve ser igual ou posterior ao inicial.']);
        }
        $meses = ($dataFinal->year - $dataInicial->year) * 12 + $dataFinal->month - $dataInicial->month + 1;
        $cadastros = DB::table('financeiro_plano_contas')->whereIn('id', self::CONTAS_IDS)->get()->keyBy('id');
        $contas = array_map(function ($id) use ($cadastros) {
            $nome = $cadastros->get($id)->nome ?? 'Conta não cadastrada';
            $titulos = [53 => 'Prebendas', 54 => 'Expediente', 65 => 'Anuênio', 66 => 'Aluguel', 121 => 'Excedente'];
            return ['id' => $id, 'nome' => $nome, 'titulo' => $titulos[$id] ?? $id.' - '.$nome];
        }, self::CONTAS_IDS);

        $valores = DB::table('financeiro_lancamentos as fl')
            ->join('financeiro_plano_contas as pc', 'pc.id', '=', 'fl.plano_conta_id')
            ->join('instituicoes_instituicoes as igreja', 'igreja.id', '=', 'fl.instituicao_id')
            ->join('instituicoes_instituicoes as distrito', 'distrito.id', '=', 'igreja.instituicao_pai_id')
            ->leftJoin('pessoas_pessoas as pessoa', 'pessoa.id', '=', 'fl.clerigo_id')
            ->whereIn('pc.id', self::CONTAS_IDS)
            ->where('pc.tipo', 'S')->where('fl.tipo_lancamento', 'S')
            ->where('fl.conciliado', 1)
            ->whereNull('fl.deleted_at')
            ->where(fn ($query) => $query->where('fl.estornado', 0)->orWhereNull('fl.estornado'))
            ->where('igreja.tipo_instituicao_id', 1)
            ->where('distrito.instituicao_pai_id', $regiaoId)
            ->whereBetween('fl.data_movimento', [$dataInicial->toDateString(), $dataFinal->toDateString()])
            ->select('distrito.id as distrito_id', 'distrito.nome as distrito',
                'igreja.id as igreja_id', 'igreja.nome as igreja',
                'fl.clerigo_id', 'pessoa.nome as nome', 'pc.id as conta_id')
            ->selectRaw('CAST(ROUND(SUM(fl.valor) * 100, 0) AS SIGNED) AS valor_centavos')
            ->groupBy('distrito.id', 'distrito.nome', 'igreja.id', 'igreja.nome',
                'fl.clerigo_id', 'pessoa.nome', 'pc.id')
            ->orderBy('distrito.nome')->orderBy('distrito.id')
            ->orderBy('igreja.nome')->orderBy('igreja.id')->orderBy('pessoa.nome')->get();

        $registros = [];
        $totaisContas = array_fill_keys(self::CONTAS_IDS, 0);
        foreach ($valores as $valor) {
            $chave = $valor->igreja_id.':'.($valor->clerigo_id ?? 'nao_especificado');
            $registros[$chave] ??= [
                'distrito' => $valor->distrito, 'igreja' => $valor->igreja,
                'nome' => $valor->nome ?: 'Não especificado',
                'contas' => array_fill_keys(self::CONTAS_IDS, 0), 'valor_centavos' => 0,
            ];
            $centavos = (int) $valor->valor_centavos;
            $registros[$chave]['contas'][(int) $valor->conta_id] += $centavos;
            $registros[$chave]['valor_centavos'] += $centavos;
            $totaisContas[(int) $valor->conta_id] += $centavos;
        }
        foreach ($registros as &$registro) {
            $registro['media_centavos'] = (int) round($registro['valor_centavos'] / $meses, 0, PHP_ROUND_HALF_UP);
        }
        unset($registro);
        $total = array_sum($totaisContas);
        return [
            'registros' => array_values($registros), 'contas' => $contas, 'totais_contas' => $totaisContas,
            'meses' => $meses, 'total_centavos' => $total,
            'media_total_centavos' => (int) round($total / $meses, 0, PHP_ROUND_HALF_UP),
            'contas_nao_cadastradas' => array_values(array_diff(self::CONTAS_IDS, $cadastros->keys()->all())),
        ];
    }
}
