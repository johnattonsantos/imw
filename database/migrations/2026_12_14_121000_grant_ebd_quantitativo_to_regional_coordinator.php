<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            $perfis = DB::table('perfils')->whereNull('deleted_at')
                ->whereIn('nome', ['Coordenador Regional EBD', 'Coordenador Regional da EBD']);
            $ids = (clone $perfis)->pluck('id');
            if ($ids->isEmpty()) {
                return;
            }
            // O coordenador regional deve ser oferecido para instituicoes de nivel regional.
            $perfis->where('nivel', '<>', 'R')->update(['nivel' => 'R', 'updated_at' => now()]);
            foreach (['regiao-menu-relatorio', 'regiao-ebd-estatisticas'] as $nome) {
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
        // Nao revogar permissoes compartilhadas nem rebaixar um perfil regional para igreja.
    }
};
