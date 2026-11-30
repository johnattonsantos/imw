<?php

namespace App\Traits;

use App\Models\InstituicoesTipoInstituicao;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

trait EstatisticaGeneroUtils
{
    public static function fetch($dataInicial, $dataFinal, $tipo, $distritoId, $regiaoId = null): Collection
    {
        [$inicialSql, $inicialBindings] = \App\Support\MembrosNaData::condicao($dataInicial, true);
        [$finalSql, $finalBindings] = \App\Support\MembrosNaData::condicao($dataFinal);
        $results = DB::table('membresia_rolpermanente as mr')
            ->leftJoin('membresia_membros as mm', 'mm.id', '=', 'mr.membro_id')
            ->join('instituicoes_instituicoes as ii', 'ii.id', '=', 'mr.igreja_id')
            ->select('ii.id', 'ii.nome', 'dist.nome as distrito')
            ->leftJoin('instituicoes_instituicoes as dist', function ($join) {
                $join->on('ii.instituicao_pai_id', '=', 'dist.id')
                    ->where('dist.tipo_instituicao_id', InstituicoesTipoInstituicao::DISTRITO);
            })
            ->selectRaw("COUNT(CASE WHEN {$inicialSql} THEN mr.id END) as total_x", $inicialBindings)
            ->selectRaw("COUNT(CASE WHEN {$finalSql} THEN mr.id END) as total_y", $finalBindings)
            ->selectRaw("COUNT(CASE WHEN {$inicialSql} AND mm.sexo = 'M' THEN mr.id END) as total_masculino_x", $inicialBindings)
            ->selectRaw("COUNT(CASE WHEN {$finalSql} AND mm.sexo = 'M' THEN mr.id END) as total_masculino_y", $finalBindings)
            ->selectRaw("COUNT(CASE WHEN {$inicialSql} AND mm.sexo = 'F' THEN mr.id END) as total_feminino_x", $inicialBindings)
            ->selectRaw("COUNT(CASE WHEN {$finalSql} AND mm.sexo = 'F' THEN mr.id END) as total_feminino_y", $finalBindings)
            ->where('ii.tipo_instituicao_id', 1)
            ->when(
                $distritoId == 'all' && $regiaoId,
                fn ($query) => $query->whereIn(
                    'ii.instituicao_pai_id',
                    Identifiable::fetchDistritosIdByRegiao($regiaoId)
                ),
                fn ($query) => $query->where('ii.instituicao_pai_id', $distritoId)
            )
            ->groupBy('ii.id', 'ii.nome', 'dist.nome')
            ->havingRaw('total_x > 0 OR total_y > 0')
            ->orderBy('dist.nome', 'asc')
            ->orderBy('ii.nome', 'asc')
            ->get();

        return $results;
    }
}
