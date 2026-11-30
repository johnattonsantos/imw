<?php

namespace App\Traits;

use App\Models\InstituicoesTipoInstituicao;
use App\Models\VwEstatisticaEscolaridade;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

trait EstatisticaTotalMembrosUtils
{
    public static function fetch($regiaoId): Collection
    {
        $query = \App\Support\MembrosNaData::ativos()
            ->leftJoin('instituicoes_instituicoes as ii', 'ii.id', '=', 'mr.distrito_id');
        if ($regiaoId != 'all') {
            $result = $query->where('mr.regiao_id', $regiaoId)
                ->select('mr.distrito_id', 'ii.nome as instituicao')
                ->selectRaw('COUNT(*) as total')->groupBy('mr.distrito_id', 'ii.nome')
                ->orderByDesc('total')->get();
        } else {
            $result = $query->leftJoin('instituicoes_instituicoes as regiao', 'regiao.id', '=', 'mr.regiao_id')
                ->select('mr.regiao_id', 'regiao.nome as instituicao')
                ->selectRaw('COUNT(*) as total')->groupBy('mr.regiao_id', 'regiao.nome')
                ->orderByDesc('total')->get();
        }
        $total = $result->sum('total');

        $totalMembros = $result->map(function ($escolaridade) use ($total) {
            $escolaridade->percentual = ($total > 0) ? ($escolaridade->total * 100) / $total : 0;
            return $escolaridade;
        });


        return $totalMembros;
    }
}
