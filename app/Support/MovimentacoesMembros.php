<?php

namespace App\Support;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class MovimentacoesMembros
{
    public static function base(): Builder
    {
        // A reception/exclusion is a historical event, not the current cadastro status.
        return DB::table('membresia_rolpermanente as mr')->whereNull('mr.deleted_at');
    }

    public static function periodo(string $campo, $inicio, $fim): Builder
    {
        if (!in_array($campo, ['dt_recepcao', 'dt_exclusao'], true)) {
            throw new \InvalidArgumentException('Data de movimentacao invalida.');
        }

        return self::base()->whereBetween('mr.'.$campo, [$inicio, $fim]);
    }

    public static function catalogo(string $tipo): Collection
    {
        if (!in_array($tipo, ['R', 'E'], true)) {
            throw new \InvalidArgumentException('Tipo de movimentacao invalido.');
        }

        return DB::table('membresia_situacoes')->where('tipo', $tipo)->orderBy('id')->get(['id', 'descricao']);
    }

    public static function porModalidade(int $igrejaId, string $tipo, $inicio, $fim, ?Collection $situacoes = null): Collection
    {
        if (!in_array($tipo, ['R', 'E'], true)) {
            throw new \InvalidArgumentException('Tipo de movimentacao invalido.');
        }
        $campo = $tipo === 'R' ? 'modo_recepcao_id' : 'modo_exclusao_id';
        $data = $tipo === 'R' ? 'dt_recepcao' : 'dt_exclusao';
        $linhas = self::periodo($data, $inicio, $fim)->where('mr.igreja_id', $igrejaId)
            ->leftJoin('membresia_membros as mm', 'mm.id', '=', 'mr.membro_id')
            ->select('mr.'.$campo.' as situacao_id')->selectRaw('COUNT(*) as total')
            ->selectRaw("SUM(CASE WHEN mm.sexo = 'M' THEN 1 ELSE 0 END) as sexo_masculino")
            ->selectRaw("SUM(CASE WHEN mm.sexo = 'F' THEN 1 ELSE 0 END) as sexo_feminino")
            ->selectRaw("SUM(CASE WHEN mm.sexo IS NULL OR mm.sexo NOT IN ('M', 'F') THEN 1 ELSE 0 END) as sexo_nao_informado")
            ->groupBy('mr.'.$campo)->get()->keyBy('situacao_id');

        // Preserve catalog order for legacy consumers, including retired modes with history.
        $situacoes = $situacoes ?? self::catalogo($tipo);
        $resultado = $situacoes->map(function ($situacao) use ($linhas) {
            $linha = $linhas->get($situacao->id);

            return (object) [
                'situacao_id' => $situacao->id, 'descricao' => $situacao->descricao,
                'total' => (int) ($linha->total ?? 0),
                'sexo_masculino' => (int) ($linha->sexo_masculino ?? 0),
                'sexo_feminino' => (int) ($linha->sexo_feminino ?? 0),
                'sexo_nao_informado' => (int) ($linha->sexo_nao_informado ?? 0),
            ];
        });
        $desconhecidas = $linhas->except($situacoes->pluck('id')->all());
        $resultado->push((object) [
            'situacao_id' => null, 'descricao' => 'Não informado',
            'total' => $desconhecidas->sum('total'),
            'sexo_masculino' => $desconhecidas->sum('sexo_masculino'),
            'sexo_feminino' => $desconhecidas->sum('sexo_feminino'),
            'sexo_nao_informado' => $desconhecidas->sum('sexo_nao_informado'),
        ]);

        return $resultado;
    }
}
