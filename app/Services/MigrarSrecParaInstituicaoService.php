<?php

namespace App\Services;

use App\Models\InstituicoesTipoInstituicao;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class MigrarSrecParaInstituicaoService
{
    public const PERFIS_ANTIGOS = ['SREC', 'SREC - Secretário Regional de Educação Cristã'];

    public function executar(): void
    {
        DB::transaction(function () {
            $agora = now();
            $tipoId = DB::table('instituicoes_tiposinstituicao')
                ->where('nome', InstituicoesTipoInstituicao::SREC_NOME)->whereNull('deleted_at')->value('id');
            if (!$tipoId) {
                $tipoId = DB::table('instituicoes_tiposinstituicao')->insertGetId([
                    'nome' => InstituicoesTipoInstituicao::SREC_NOME, 'sigla' => 'S',
                    'cor' => '03A9F4', 'hierarquia' => 4,
                    'created_at' => $agora, 'updated_at' => $agora, 'deleted_at' => null,
                ]);
            }
            $administradorId = DB::table('perfils')->where('nome', 'Administrador')
                ->whereNull('deleted_at')->orderBy('id')->value('id');
            if (!$administradorId) {
                $administradorId = DB::table('perfils')->insertGetId([
                    'nome' => 'Administrador', 'nivel' => 'I', 'created_at' => $agora,
                    'updated_at' => $agora, 'deleted_at' => null,
                ]);
            }
            $regioes = DB::table('instituicoes_instituicoes')
                ->where('tipo_instituicao_id', InstituicoesTipoInstituicao::REGIAO)
                ->where('ativo', 1)->whereNull('deleted_at')->whereNull('data_encerramento')->get()->keyBy('id');
            // Classificar cadastros existentes; nao duplicar nem unir secretarias distintas.
            DB::table('instituicoes_instituicoes')
                ->whereIn('instituicao_pai_id', $regioes->keys())
                ->whereIn('tipo_instituicao_id', [InstituicoesTipoInstituicao::SECRETARIA, InstituicoesTipoInstituicao::SECRETARIA_REGIONAL])
                ->whereNull('deleted_at')->where(function ($query) {
                    $query->where('nome', 'like', 'SREC%')
                        ->orWhere('nome', 'Secretaria Regional de Educação Cristã');
                })->update(['tipo_instituicao_id' => $tipoId, 'updated_at' => $agora]);

            $antigos = DB::table('perfils')->whereIn('nome', self::PERFIS_ANTIGOS)->pluck('id');
            $vinculos = DB::table('perfil_user')->whereIn('perfil_id', $antigos)->orderBy('id')->get();
            foreach ($vinculos as $vinculo) {
                $origem = DB::table('instituicoes_instituicoes')->where('id', $vinculo->instituicao_id)->first();
                if (!$origem) {
                    throw new RuntimeException('Vinculo SREC '.$vinculo->id.' sem instituicao. Nenhuma alteracao foi aplicada.');
                }
                if ((int) $origem->tipo_instituicao_id === (int) $tipoId) {
                    $destino = $origem;
                } elseif ($regioes->has($origem->id)) {
                    $candidatos = DB::table('instituicoes_instituicoes')
                        ->where('tipo_instituicao_id', $tipoId)->where('instituicao_pai_id', $origem->id)
                        ->where('ativo', 1)->whereNull('deleted_at')->whereNull('data_encerramento')->get();
                    $canonicos = $candidatos->filter(fn ($i) => mb_strtolower(trim($i->nome)) === mb_strtolower('Secretaria Regional de Educação Cristã'));
                    if ($canonicos->count() === 1) {
                        $destino = $canonicos->first();
                    } elseif ($candidatos->count() === 1) {
                        $destino = $candidatos->first();
                    } elseif ($candidatos->isEmpty()) {
                        $id = DB::table('instituicoes_instituicoes')->insertGetId([
                            'nome' => 'SREC - '.$origem->nome, 'tipo_instituicao_id' => $tipoId,
                            'instituicao_pai_id' => $origem->id, 'regiao_id' => $origem->id,
                            'ativo' => 1, 'inss' => 0, 'created_at' => $agora, 'updated_at' => $agora,
                        ]);
                        $destino = DB::table('instituicoes_instituicoes')->where('id', $id)->first();
                    } else {
                        throw new RuntimeException('Mais de uma SREC na regiao '.$origem->id.'. Defina a instituicao correta antes de migrar.');
                    }
                } else {
                    throw new RuntimeException('Vinculo SREC '.$vinculo->id.' fora de uma regiao valida. Nenhuma alteracao foi aplicada.');
                }
                if (!$destino->ativo || $destino->deleted_at || $destino->data_encerramento || !$regioes->has($destino->instituicao_pai_id)) {
                    throw new RuntimeException('Instituicao SREC inativa ou sem regiao valida no vinculo '.$vinculo->id.'.');
                }
                $existente = DB::table('perfil_user')->where('user_id', $vinculo->user_id)
                    ->where('instituicao_id', $destino->id)->where('perfil_id', $administradorId)->exists();
                if ($existente) {
                    DB::table('perfil_user')->where('id', $vinculo->id)->delete();
                } else {
                    DB::table('perfil_user')->where('id', $vinculo->id)->update([
                        'instituicao_id' => $destino->id, 'perfil_id' => $administradorId, 'updated_at' => $agora,
                    ]);
                }
            }
            DB::table('perfil_regra')->whereIn('perfil_id', $antigos)->delete();
            DB::table('perfils')->whereIn('id', $antigos)->whereNull('deleted_at')
                ->update(['deleted_at' => $agora, 'updated_at' => $agora]);
        });
    }
}
