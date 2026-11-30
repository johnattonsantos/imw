<?php

namespace App\Traits;

use App\Models\VwEstatisticaEscolaridade;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

trait EstatisticaGeneroPorcentagemUtils
{
    public static function fetch($distritoId, $regiaoId = null): Collection
    {
        $query = \App\Support\MembrosNaData::noEscopo($distritoId, $regiaoId)
            ->selectRaw("CASE WHEN mm.sexo IN ('M', 'F') THEN mm.sexo ELSE 'Não informado' END as sexo, COUNT(*) as total")
            ->groupBy('sexo');
        $result = $query->get();


        $totais = [
            'M' => 0,
            'F' => 0,
            'Não informado' => 0
        ];

        foreach ($result as $item) {
            $totais[$item->sexo] = $item->total;
        }

        $totalGeral = array_sum($totais);


        $estatisticas = collect([
            (object) [
                'sexo' => 'Masculino',
                'total' => $totais['M'],
                'percentual' => ($totalGeral > 0) ? ($totais['M'] * 100) / $totalGeral : 0
            ],
            (object) [
                'sexo' => 'Feminino',
                'total' => $totais['F'],
                'percentual' => ($totalGeral > 0) ? ($totais['F'] * 100) / $totalGeral : 0
            ],
            (object) [
                'sexo' => 'Não informado',
                'total' => $totais['Não informado'],
                'percentual' => ($totalGeral > 0) ? ($totais['Não informado'] * 100) / $totalGeral : 0
            ]
        ]);

        return $estatisticas;
    }
}
