<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            $ids = DB::table('perfils')->where('nivel', 'R')->whereNull('deleted_at')
                ->whereIn('nome', ['Administrador Região', 'Administrador - Região',
                    'Administrador Regiao', 'Administrador - Regiao',
                    'Coordenador Regional EBD', 'Coordenador Regional da EBD',
                    'SREC', 'SREC - Secretário Regional de Educação Cristã'])->pluck('id');
            foreach (['regiao-menu-relatorio', 'regiao-ebd-lista-superintendentes', 'regiao-ebd-lista-professores'] as $nome) {
                $regraId = DB::table('regras')->where('nome', $nome)->whereNull('deleted_at')->value('id');
                if (!$regraId) {
                    $regraId = DB::table('regras')->insertGetId([
                        'nome' => $nome, 'created_at' => now(), 'updated_at' => now(), 'deleted_at' => null,
                    ]);
                }
                foreach ($ids as $perfilId) {
                    if (!DB::table('perfil_regra')->where('perfil_id', $perfilId)->where('regra_id', $regraId)->exists()) {
                        DB::table('perfil_regra')->insert([
                            'perfil_id' => $perfilId, 'regra_id' => $regraId,
                            'created_at' => now(), 'updated_at' => now(),
                        ]);
                    }
                }
            }
        });
    }

    public function down(): void
    {
        // Preservar permissoes compartilhadas e atribuicoes realizadas pela administracao.
    }
};
