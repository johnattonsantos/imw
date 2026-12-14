<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            $perfis = DB::table('perfils')->where('nivel', 'R')->whereNull('deleted_at')
                ->whereIn('nome', ['Administrador Região', 'Administrador - Região',
                    'Administrador Regiao', 'Administrador - Regiao'])->pluck('id');

            foreach (['regiao-menu-relatorio', 'regiao-ebd-estatisticas'] as $nome) {
                $regraId = DB::table('regras')->where('nome', $nome)->whereNull('deleted_at')->value('id');
                if (!$regraId) {
                    $regraId = DB::table('regras')->insertGetId([
                        'nome' => $nome, 'created_at' => now(), 'updated_at' => now(), 'deleted_at' => null,
                    ]);
                }
                foreach ($perfis as $perfilId) {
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
        // Permissoes compartilhadas podem ser anteriores a esta correcao; nao as revogar.
    }
};
