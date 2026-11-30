<?php

namespace App\Traits;

use App\Models\VwEstatisticaEscolaridade;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

trait EstatisticaEscolaridadeUtils
{
    public static function fetch($distritoId, $regiaoId = null): Collection
    {
        $base = \App\Support\MembrosNaData::noEscopo($distritoId, $regiaoId)
            ->leftJoin('membresia_formacoes as mf', 'mf.id', '=', 'mm.escolaridade_id')
            ->selectRaw('COALESCE(mf.descricao, "Não informado") as escolaridade, COUNT(*) as total')
            ->groupBy('mf.descricao')->get()->keyBy('escolaridade');
        $result = DB::table('membresia_formacoes')->orderBy('id')->pluck('descricao')
            ->push('Não informado')->merge($base->keys())->unique()->values()
            ->map(fn ($descricao) => (object) ['escolaridade' => $descricao, 'total' => (int) ($base[$descricao]->total ?? 0)]);
        $total = $result->sum('total');

        $escolaridadesComPercentual = $result->map(function ($escolaridade) use ($total) {
            if (empty($escolaridade->escolaridade)) {
                $escolaridade->escolaridade = "Não informado";
            }
            $escolaridade->percentual = ($total > 0) ? ($escolaridade->total * 100) / $total : 0;
            return $escolaridade;
        });

        return $escolaridadesComPercentual;
    }
}
