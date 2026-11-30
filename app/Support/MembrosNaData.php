<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\Expression;
use Illuminate\Support\Facades\DB;

class MembrosNaData
{
    public static function ultimos($data = null, string $coluna = 'regiao_id', bool $abertura = false): Builder
    {
        if (!in_array($coluna, ['regiao_id', 'distrito_id', 'igreja_id'], true)) {
            throw new \InvalidArgumentException('Coluna de membresia invalida.');
        }

        $data = self::normalizarData($data);
        $operador = $abertura ? '<' : '<=';

        // The snapshot must not depend on current status or lastrec, which change after transfers.
        return DB::table('membresia_rolpermanente as mr')
            ->whereNull('mr.deleted_at')
            ->where('mr.dt_recepcao', $operador, $data)
            ->whereNotExists(function ($query) use ($data, $operador, $coluna) {
                $query->selectRaw('1')->from('membresia_rolpermanente as posterior')
                    ->whereColumn('posterior.membro_id', 'mr.membro_id')
                    ->whereColumn('posterior.regiao_id', 'mr.regiao_id')
                    ->whereColumn('posterior.'.$coluna, 'mr.'.$coluna)
                    ->whereNull('posterior.deleted_at')
                    ->where('posterior.dt_recepcao', $operador, $data)
                    ->where(function ($query) {
                        $query->whereColumn('posterior.dt_recepcao', '>', 'mr.dt_recepcao')
                            ->orWhere(function ($query) {
                                $query->whereColumn('posterior.dt_recepcao', 'mr.dt_recepcao')
                                    ->whereColumn('posterior.id', '>', 'mr.id');
                            });
                    });
            });
    }

    public static function ativos($data = null, bool $abertura = false): Builder
    {
        $data = self::normalizarData($data);

        return self::ultimos($data, 'regiao_id', $abertura)
            ->where(function ($query) use ($data, $abertura) {
                $query->whereNull('mr.dt_exclusao')
                    ->orWhere('mr.dt_exclusao', $abertura ? '>=' : '>', $data);
            });
    }

    public static function comCadastro($data = null, bool $abertura = false): Builder
    {
        return self::ativos($data, $abertura)->leftJoin('membresia_membros as mm', 'mm.id', '=', 'mr.membro_id');
    }

    private static function normalizarData($data)
    {
        return $data instanceof Expression ? $data : Carbon::parse($data ?? Carbon::today())->toDateString();
    }

    public static function noEscopo($distritoId, $regiaoId = null, $data = null): Builder
    {
        return self::comCadastro($data)
            ->when($regiaoId !== null, fn ($query) => $query->where('mr.regiao_id', $regiaoId))
            ->when($distritoId !== 'all' && !empty($distritoId), fn ($query) => $query->where('mr.distrito_id', $distritoId));
    }

    public static function condicao($data, bool $abertura = false): array
    {
        $query = self::ativos($data, $abertura);

        return [substr($query->getGrammar()->compileWheres($query), 6), $query->getBindings()];
    }

    public static function porSexo(Builder $query): object
    {
        return $query->selectRaw("COUNT(*) as total,
            COALESCE(SUM(CASE WHEN mm.sexo = 'M' THEN 1 ELSE 0 END), 0) as sexo_masculino,
            COALESCE(SUM(CASE WHEN mm.sexo = 'F' THEN 1 ELSE 0 END), 0) as sexo_feminino,
            COALESCE(SUM(CASE WHEN mm.sexo IS NULL OR mm.sexo NOT IN ('M', 'F') THEN 1 ELSE 0 END), 0) as sexo_nao_informado")
            ->first();
    }
}
