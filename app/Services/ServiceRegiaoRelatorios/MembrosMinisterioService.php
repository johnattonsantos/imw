<?php

namespace App\Services\ServiceRegiaoRelatorios;

use App\Models\InstituicoesInstituicao;
use App\Support\PeriodoEclesiastico;
use App\Traits\Identifiable;
use App\Traits\MembrosMinisterioUtils;
use Carbon\Carbon;

class MembrosMinisterioService
{
    use MembrosMinisterioUtils;
    use Identifiable;

    public function execute($dataInicial, $dataFinal, $tipo, $distritoId, $periodoAnos = null)
    {
        [$dataInicial, $dataFinal, $periodoAnos] = $this->normalizarPeriodo($dataInicial, $dataFinal, $periodoAnos);

        $tipo ??= 'M'; 

        $regiao = Identifiable::fetchtSessionRegiao();
        if (\App\Support\AcessoSrec::ativo()) {
            $distritoId = $distritoId ?: 'all';
            abort_unless($distritoId === 'all' || InstituicoesInstituicao::query()->whereKey($distritoId)
                ->where('tipo_instituicao_id', \App\Models\InstituicoesTipoInstituicao::DISTRITO)
                ->where('instituicao_pai_id', $regiao->id)->exists(), 403, 'Distrito fora da região da SREC.');
        }

        return [
            'lancamentos' => MembrosMinisterioUtils::fetch($dataInicial, $dataFinal, $tipo, $distritoId, $regiao->id),
            'distritos'   => Identifiable::fetchDistritosByRegiao($regiao->id),
            'instituicao' => InstituicoesInstituicao::find($distritoId),
            'regiao'      => $regiao,
            'dataInicial' => $dataInicial,
            'dataFinal'   => $dataFinal,
            'periodoAnos' => $periodoAnos,
            'distritoId'  => $distritoId,
        ];
    }

    private function normalizarPeriodo($dataInicial, $dataFinal, $periodoAnos): array
    {
        $dataFinal = $dataFinal ? Carbon::parse($dataFinal) : Carbon::now();

        if ($periodoAnos !== null && $periodoAnos !== '') {
            $periodoAnos = max(1, min(6, (int) $periodoAnos));
            [$dataInicial, $dataFinal] = PeriodoEclesiastico::porQuantidadeAnos($periodoAnos, $dataFinal);

            return [$dataInicial->format('Y-m-d'), $dataFinal->format('Y-m-d'), $periodoAnos];
        }

        $dataInicial = $dataInicial ? Carbon::parse($dataInicial) : $dataFinal->copy()->subYearsNoOverflow(1);
        $limiteInicial = $dataFinal->copy()->subYearsNoOverflow(6);

        if ($dataInicial->lt($limiteInicial) || $dataInicial->gt($dataFinal)) {
            $dataInicial = $limiteInicial;
        }

        return [$dataInicial->format('Y-m-d'), $dataFinal->format('Y-m-d'), null];
    }
}
