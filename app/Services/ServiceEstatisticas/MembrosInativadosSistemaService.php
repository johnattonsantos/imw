<?php

namespace App\Services\ServiceEstatisticas;

use App\Models\InstituicoesTipoInstituicao;
use App\Support\MovimentacoesMembros;
use Carbon\Carbon;

class MembrosInativadosSistemaService
{
    public function execute(string $inicio, string $fim, ?int $regiaoId = null): array
    {
        // Contar a baixa historica, nao o status atual ou o ultimo rol do membro.
        $igrejas = MovimentacoesMembros::base()
            ->join('instituicoes_instituicoes as igreja', function ($join) {
                $join->on('igreja.id', '=', 'mr.igreja_id')
                    ->where('igreja.tipo_instituicao_id', InstituicoesTipoInstituicao::IGREJA_LOCAL);
            })
            ->leftJoin('instituicoes_instituicoes as regiao', function ($join) {
                $join->on('regiao.id', '=', 'mr.regiao_id')
                    ->where('regiao.tipo_instituicao_id', InstituicoesTipoInstituicao::REGIAO);
            })
            ->leftJoin('instituicoes_instituicoes as distrito', function ($join) {
                $join->on('distrito.id', '=', 'mr.distrito_id')
                    ->where('distrito.tipo_instituicao_id', InstituicoesTipoInstituicao::DISTRITO);
            })
            ->leftJoin('membresia_situacoes as situacao', 'situacao.id', '=', 'mr.modo_exclusao_id')
            ->where('mr.dt_exclusao', '>=', $inicio)
            ->where('mr.dt_exclusao', '<', Carbon::parse($fim)->addDay()->toDateString())
            ->when($regiaoId !== null, fn ($query) => $query->where('mr.regiao_id', $regiaoId))
            ->where(function ($query) {
                // Mudanca interna entre sede/congregacao nao e inativacao da igreja.
                $query->whereNull('situacao.tipo')->orWhere('situacao.tipo', '<>', 'T');
            })
            ->select(['mr.regiao_id', 'mr.igreja_id', 'regiao.nome as regiao', 'igreja.nome as igreja'])
            // Preservar uma linha por igreja mesmo se o distrito mudou no periodo.
            ->selectRaw("GROUP_CONCAT(DISTINCT COALESCE(distrito.nome, 'Distrito não informado no histórico') ORDER BY distrito.nome SEPARATOR ' / ') as distrito")
            ->selectRaw("COUNT(DISTINCT NULLIF(mr.membro_id, '')) as quantidade")
            ->groupBy('mr.regiao_id', 'mr.igreja_id', 'regiao.nome', 'igreja.nome')
            ->havingRaw("COUNT(DISTINCT NULLIF(mr.membro_id, '')) > 0")
            ->orderBy('regiao.nome')->orderByRaw('MIN(distrito.nome)')->orderBy('igreja.nome')->get()
            ->map(function ($linha) {
                $linha->regiao = $linha->regiao ?: 'Região não informada no histórico'.($linha->regiao_id ? ' (ID '.$linha->regiao_id.')' : '');
                $linha->quantidade = (int) $linha->quantidade;
                return $linha;
            });

        return ['igrejas' => $igrejas, 'total' => (int) $igrejas->sum('quantidade')];
    }
}
