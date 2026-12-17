<?php

namespace App\Support;

use App\Models\InstituicoesTipoInstituicao;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AcessoSrec
{
    public const REGRAS = [
        'regiao-menu-relatorio',
        'regiao-ebd-quantitativo',
        'regiao-ebd-lista-superintendentes',
        'regiao-ebd-lista-professores',
        'regiao-relatorio-membros-ministerio',
        'gceu-regiao-relatorios',
        'gceu-regiao-lista-gceu',
        'gceu-regiao-relatorio-carta-pastoral',
        'gceu-regiao-lista-funcoes',
        'gceu-regiao-lista-aniversariantes',
        'regiao-estatistica-gceu',
    ];

    public const EBD_MENUS = [
        'regiao.relatorio.ebd.quantitativo' => 'Quantitativo EBD',
        'regiao.relatorio.ebd.lista-superintendentes' => 'Contato superintendentes',
        'regiao.relatorio.ebd.lista-professores' => 'Contato professores',
    ];

    public const GCEU_MENUS = [
        'regiao.relatorio.estatisticas.gceu' => 'Estatísticas GCEU',
        'regiao.relatorio.gceu' => 'Lista GCEU',
        'regiao.relatorio.carta-pastoral-regiao' => 'Carta Pastoral',
        'regiao.relatorio.funcoes.gceu' => 'Lista Função',
        'regiao.relatorio.aniversariantes.gceu' => 'Lista Aniversariantes',
    ];

    public static function ativo(): bool
    {
        return self::instituicao() !== null;
    }

    private static function instituicao(): ?object
    {
        return DB::table('instituicoes_instituicoes as i')
            ->join('instituicoes_tiposinstituicao as tipo', 'tipo.id', '=', 'i.tipo_instituicao_id')
            ->where('i.id', data_get(session('session_perfil'), 'instituicao_id'))
            ->where('tipo.nome', InstituicoesTipoInstituicao::SREC_NOME)
            ->whereNull('tipo.deleted_at')->first(['i.id', 'i.instituicao_pai_id', 'i.ativo', 'i.deleted_at', 'i.data_encerramento']);
    }

    public static function permite(User $usuario, string $regra): ?bool
    {
        $regional = preg_match('/^(regiao-|gceu-regiao-|relatorio-clerigos-)/', $regra) || $regra === 'financeiro-por-categoria';
        if (!$regional && !in_array($regra, self::REGRAS, true)) {
            return null;
        }
        $session = session('session_perfil');
        $instituicao = self::instituicao();
        if (!$instituicao) {
            return null;
        }
        if (!in_array($regra, self::REGRAS, true) || !$instituicao->ativo || $instituicao->deleted_at || $instituicao->data_encerramento
            || (int) $instituicao->instituicao_pai_id !== (int) data_get($session, 'instituicoes.regiao.id')) {
            return false;
        }
        // A permissao pertence ao administrador desta pasta, nao ao administrador de qualquer igreja.
        return $usuario->perfis()->where('perfil_user.instituicao_id', $instituicao->id)
            ->where('perfil_user.perfil_id', data_get($session, 'perfil_id'))
            ->where('perfils.nome', 'Administrador')
            ->whereExists(function ($query) use ($instituicao) {
                $query->selectRaw('1')->from('instituicoes_instituicoes as regiao')
                    ->where('regiao.id', $instituicao->instituicao_pai_id)
                    ->where('regiao.tipo_instituicao_id', InstituicoesTipoInstituicao::REGIAO)
                    ->where('regiao.ativo', 1)->whereNull('regiao.deleted_at')->whereNull('regiao.data_encerramento');
            })->exists();
    }
}
