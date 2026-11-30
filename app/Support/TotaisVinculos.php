<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class TotaisVinculos
{
    public static function cadastros(string $vinculo, $data = null): Builder
    {
        if (!in_array($vinculo, ['C', 'V'], true)) {
            throw new \InvalidArgumentException('Vinculo de cadastro invalido.');
        }

        // These cadastros have no status history: use the same current active set in every summary.
        return DB::table('membresia_membros as mm')
            ->where('mm.vinculo', $vinculo)->where('mm.status', 'A')->whereNull('mm.deleted_at')
            ->where('mm.created_at', '<=', Carbon::parse($data ?? Carbon::today())->endOfDay());
    }

    public static function naData(string $nivel, int $id, $data = null, ?int $distritoId = null, ?int $igrejaId = null): array
    {
        if (!in_array($nivel, ['regiao', 'distrito', 'igreja'], true)) {
            throw new \InvalidArgumentException('Nivel de membresia invalido.');
        }
        $membros = MembrosNaData::ativos($data)->where('mr.'.$nivel.'_id', $id)
            ->when($distritoId !== null, fn ($q) => $q->where('mr.distrito_id', $distritoId))
            ->when($igrejaId !== null, fn ($q) => $q->where('mr.igreja_id', $igrejaId))->count();
        $totais = [$membros];
        foreach (['C', 'V'] as $vinculo) {
            $totais[] = self::cadastros($vinculo, $data)->where('mm.'.$nivel.'_id', $id)
                ->when($distritoId !== null, fn ($q) => $q->where('mm.distrito_id', $distritoId))
                ->when($igrejaId !== null, fn ($q) => $q->where('mm.igreja_id', $igrejaId))->count();
        }

        return $totais;
    }
}
