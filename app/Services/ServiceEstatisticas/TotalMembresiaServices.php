<?php
namespace App\Services\ServiceEstatisticas;

use App\Traits\Identifiable;
use Illuminate\Support\Facades\DB;

class TotalMembresiaServices
{
    public function execute($tipo)
    {
        $regiao_id = Identifiable::fetchtSessionRegiao()->id;

        if ($tipo == 'igreja') {
            // Consulta para igrejas agrupadas por distrito
            $resultado = DB::table('instituicoes_instituicoes as iilocal')
                ->leftJoinSub(\App\Support\MembrosNaData::ativos()->where('mr.regiao_id', $regiao_id)->select('mr.*'), 'mm', function ($join) {
                    $join->on('iilocal.id', '=', 'mm.igreja_id');
                })
                ->leftJoin('instituicoes_instituicoes as iipai', 'iipai.id', '=', 'iilocal.instituicao_pai_id')
                ->whereIn('iilocal.instituicao_pai_id', function ($query) use ($regiao_id) {
                    $query->select('ii.id')
                        ->from('instituicoes_instituicoes as ii')
                        ->where('ii.regiao_id', $regiao_id)
                        ->where('ii.tipo_instituicao_id', 2)
                        ->whereNull('ii.deleted_at')
                        ->whereNull('ii.data_encerramento');
                })
                ->whereNull('iipai.data_encerramento')
                ->where('iilocal.tipo_instituicao_id', 1)
                ->select(
                    'iipai.id as distrito_id',
                    'iipai.nome as distrito_nome',
                    'iilocal.id as igreja_id',
                    'iilocal.nome as igreja_nome',
                    DB::raw('COUNT(mm.id) AS total_membros')
                )
                ->groupBy('iipai.id', 'iipai.nome', 'iilocal.id', 'iilocal.nome')
                ->orderBy('iipai.nome')
                ->orderBy('iilocal.nome')
                ->get();
        } else {
            // Consulta para distritos
            $resultado = DB::table('instituicoes_instituicoes as ii')
                ->leftJoinSub(\App\Support\MembrosNaData::ativos()->where('mr.regiao_id', $regiao_id)->select('mr.*'), 'mm', function ($join) {
                    $join->on('ii.id', '=', 'mm.distrito_id');
                })
                ->where('ii.regiao_id', $regiao_id)
                ->where('ii.tipo_instituicao_id', 2)
                ->whereNull('ii.deleted_at')
                ->whereNull('ii.data_encerramento')
                ->select(
                    'ii.id as distrito_id',
                    'ii.nome as distrito_nome',
                    DB::raw('COUNT(mm.distrito_id) AS total_membros')
                )
                ->groupBy('ii.id', 'ii.nome')
                ->orderBy('ii.nome', 'asc')
                ->get();
        }

        // Calcula o total geral
        $totalGeral = $resultado->sum('total_membros');

        return [
            'regiao' => $regiao_id,
            'resultado' => $resultado,
            'totalGeral' => $totalGeral
        ];
    }
}
