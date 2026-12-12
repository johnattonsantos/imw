<?php

namespace App\Services\ServiceRegiaoRelatorios;

use App\Traits\Identifiable;
use Carbon\Carbon;

class InvestimentoClerigoService
{
    public function execute(?string $mesInicial, ?string $mesFinal): array
    {
        $data = ['titulo' => 'Investimentos em clérigos', 'despesasClerigos' => null];
        if (!$mesInicial || !$mesFinal) {
            return $data;
        }
        $inicio = Carbon::createFromFormat('!Y-m', $mesInicial)->startOfMonth();
        $fim = Carbon::createFromFormat('!Y-m', $mesFinal)->endOfMonth();
        $regiao = Identifiable::fetchtSessionRegiao();
        $data['titulo'] .= ' - período '.$inicio->format('m/Y').' a '.$fim->format('m/Y');
        $data['despesasClerigos'] = app(DespesasClerigosPorCategoriaService::class)
            ->execute($inicio->toDateString(), $fim->toDateString(), (int) $regiao->id);
        return $data;
    }
}
