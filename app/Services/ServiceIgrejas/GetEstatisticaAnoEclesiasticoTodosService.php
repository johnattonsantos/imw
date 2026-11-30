<?php

namespace App\Services\ServiceIgrejas;

use App\Models\InstituicoesInstituicao;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GetEstatisticaAnoEclesiasticoTodosService
{
    public function execute(array $params = [])
    {
        $getIgrejas = app(GetIgrejas::class)->execute(['somente_ativas' => false]);
        $params['_catalogo_R'] = \App\Support\MovimentacoesMembros::catalogo('R');
        $params['_catalogo_E'] = \App\Support\MovimentacoesMembros::catalogo('E');
    
        $membresias = [];
        foreach($getIgrejas as $igreja){
            //$ano = isset($params['ano']) ? $params['ano'] : date('Y');
            //$dataReferencia = $this->handleDataReferencia($ano);
            $membrosRecebidos =  $this->handleEstatisticaRecepcao($igreja->id, $params);            
            $membrosExcluidos =  $this->handleEstatisticaExclusao($igreja->id, $params);
            $rolAtual         =  $this->handleTotalRolAtual($igreja->id, $params);
            $rolAnterior      =  \App\Support\MembrosNaData::porSexo(
                \App\Support\MembrosNaData::comCadastro($params['data_inicial'] ?? Carbon::today()->startOfYear(), true)->where('mr.igreja_id', $igreja->id)
            );
            $membresias [] = [
                'igreja'           =>  $igreja,
                //'ano'              =>  $ano,
                'membrosRecebidos' =>  $membrosRecebidos,
                'membrosExcluidos' =>  $membrosExcluidos,
                'rolAtual'         =>  $rolAtual,
                'rolAnterior'      =>  $rolAnterior,
            ];
        }
        return $membresias;        
    }

    private function handleDataReferencia($ano): string
    {
        $dataHoje = Carbon::today()->startOfDay();
        $dataReferencia = Carbon::parse("$ano-11-01")->startOfDay();

        return $dataHoje->lessThan($dataReferencia)
            ? sprintf('%s-11-01', $ano - 2)
            : sprintf('%s-11-01', $ano);
    }

    private function handleEstatisticaRecepcao($igrejaId, $params)
    {
        return \App\Support\MovimentacoesMembros::porModalidade($igrejaId, 'R',
            $params['data_inicial'] ?? Carbon::today()->startOfYear(), $params['data_final'] ?? Carbon::today(), $params['_catalogo_R'] ?? null);
    }

    private function handleEstatisticaExclusao($igrejaId, $params)
    {
        return \App\Support\MovimentacoesMembros::porModalidade($igrejaId, 'E',
            $params['data_inicial'] ?? Carbon::today()->startOfYear(), $params['data_final'] ?? Carbon::today(), $params['_catalogo_E'] ?? null);
    }

    private function handleTotalRolatual($igrejaId, $params)
    {
        return \App\Support\MembrosNaData::porSexo(
            \App\Support\MembrosNaData::comCadastro($params['data_final'] ?? Carbon::today())
                ->where('mr.igreja_id', $igrejaId)
        );
    }

}
