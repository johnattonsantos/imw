<?php

namespace App\Services\ServiceIgrejas;

use App\Models\InstituicoesInstituicao;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class GetEstatisticaAnoEclesiasticoService
{
    public function execute(InstituicoesInstituicao $igreja, $ano = null)
    {
        $dataReferencia = $this->handleDataReferencia($ano ?? date('Y'));
        $membrosRecebidos = $this->handleEstatisticaRecepcao($igreja->id, $dataReferencia);
        $membrosExcluidos = $this->handleEstatisticaExclusao($igreja->id, $dataReferencia);
        $rolAtual         = $this->handleTotalRolAtual($igreja->id);
        $rolAnterior = \App\Support\MembrosNaData::porSexo(
            \App\Support\MembrosNaData::comCadastro($dataReferencia, true)->where('mr.igreja_id', $igreja->id)
        );

        return [
            'igreja'           => $igreja,
            'ano'              => $ano,
            'membrosRecebidos' => $membrosRecebidos,
            'membrosExcluidos' => $membrosExcluidos,
            'rolAtual'         => $rolAtual,
            'rolAnterior'      => $rolAnterior,
        ];
    }

    private function handleDataReferencia($ano): string
    {
        $dataHoje = Carbon::today()->startOfDay();
        $dataReferencia = Carbon::parse("$ano-11-01")->startOfDay();

        return $dataHoje->lessThan($dataReferencia)
            ? sprintf('%s-11-01', $ano - 2)
            : sprintf('%s-11-01', $ano);
    }

    private function handleEstatisticaRecepcao($igrejaId, $dataReferencia)
    {
        return \App\Support\MovimentacoesMembros::porModalidade($igrejaId, 'R', $dataReferencia, Carbon::today()->toDateString());
    }

    private function handleEstatisticaExclusao($igrejaId, $dataReferencia)
    {
        return \App\Support\MovimentacoesMembros::porModalidade($igrejaId, 'E', $dataReferencia, Carbon::today()->toDateString());
    }

    private function handleTotalRolatual($igrejaId)
    {
        return \App\Support\MembrosNaData::porSexo(
            \App\Support\MembrosNaData::comCadastro()->where('mr.igreja_id', $igrejaId)
        );
    }

}