<?php

namespace App\Support;

use App\Models\InstituicoesTipoInstituicao;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AcessoMovimentacoesSrec
{
    public static function contexto(User $usuario): ?array
    {
        $session = session('session_perfil');
        $vinculo = DB::table('perfil_user as pu')
            ->join('perfils as p', 'p.id', '=', 'pu.perfil_id')
            ->join('instituicoes_instituicoes as i', 'i.id', '=', 'pu.instituicao_id')
            ->join('instituicoes_tiposinstituicao as t', 't.id', '=', 'i.tipo_instituicao_id')
            ->where('pu.user_id', $usuario->id)->where('pu.perfil_id', data_get($session, 'perfil_id'))
            ->where('pu.instituicao_id', data_get($session, 'instituicao_id'))
            ->whereNull('p.deleted_at')->whereNull('i.deleted_at')->whereNull('i.data_encerramento')
            ->where('i.ativo', 1)->whereNull('t.deleted_at')
            ->first(['p.nome as perfil', 'p.nivel', 'i.id', 'i.nome', 'i.tipo_instituicao_id', 'i.instituicao_pai_id', 't.nome as tipo']);
        if (!$vinculo) {
            return null;
        }
        if ($vinculo->perfil === 'Administrador' && $vinculo->tipo === InstituicoesTipoInstituicao::SREC_NOME) {
            $regiao = DB::table('instituicoes_instituicoes')->where('id', $vinculo->instituicao_pai_id)
                ->where('tipo_instituicao_id', InstituicoesTipoInstituicao::REGIAO)
                ->where('ativo', 1)->whereNull('deleted_at')->whereNull('data_encerramento')->first(['id', 'nome']);
            return $regiao ? ['regiao_id' => (int) $regiao->id, 'regiao_nome' => $regiao->nome, 'srec_id' => (int) $vinculo->id] : null;
        }
        if ((int) $vinculo->tipo_instituicao_id === InstituicoesTipoInstituicao::REGIAO && $vinculo->nivel === 'R'
            && in_array($vinculo->perfil, ['Administrador Região', 'Administrador - Região', 'Administrador Regiao', 'Administrador - Regiao'], true)) {
            return ['regiao_id' => (int) $vinculo->id, 'regiao_nome' => $vinculo->nome, 'srec_id' => null];
        }
        return null;
    }
}
