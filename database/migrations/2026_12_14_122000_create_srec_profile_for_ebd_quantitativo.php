<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            $perfilId = DB::table('perfils')->whereNull('deleted_at')
                ->whereIn('nome', ['SREC', 'SREC - Secretário Regional de Educação Cristã'])->value('id');
            if (!$perfilId) {
                $perfilId = DB::table('perfils')->insertGetId([
                    'nome' => 'SREC - Secretário Regional de Educação Cristã', 'nivel' => 'R',
                    'created_at' => now(), 'updated_at' => now(), 'deleted_at' => null,
                ]);
            } else {
                DB::table('perfils')->where('id', $perfilId)->where('nivel', '<>', 'R')
                    ->update(['nivel' => 'R', 'updated_at' => now()]);
            }

            foreach (['regiao-menu-relatorio', 'regiao-ebd-quantitativo'] as $nome) {
                $regraId = DB::table('regras')->where('nome', $nome)->whereNull('deleted_at')->value('id');
                if (!$regraId) {
                    $regraId = DB::table('regras')->insertGetId([
                        'nome' => $nome, 'created_at' => now(), 'updated_at' => now(), 'deleted_at' => null,
                    ]);
                }
                $perfis = collect([$perfilId]);
                if ($nome === 'regiao-ebd-quantitativo') {
                    // Preservar os perfis regionais que ja acessavam este relatorio.
                    $perfis = $perfis->merge(DB::table('perfil_regra as pr')
                        ->join('regras as r', 'r.id', '=', 'pr.regra_id')
                        ->join('perfils as p', 'p.id', '=', 'pr.perfil_id')
                        ->where('r.nome', 'regiao-ebd-estatisticas')->whereNull('r.deleted_at')
                        ->where('p.nivel', 'R')->whereNull('p.deleted_at')->pluck('p.id'))->unique();
                }
                foreach ($perfis as $id) {
                    if (!DB::table('perfil_regra')->where('perfil_id', $id)->where('regra_id', $regraId)->exists()) {
                        DB::table('perfil_regra')->insert([
                            'perfil_id' => $id, 'regra_id' => $regraId,
                            'created_at' => now(), 'updated_at' => now(),
                        ]);
                    }
                }
            }
        });
    }

    public function down(): void
    {
        // Preservar o perfil, seus usuarios e permissoes ja atribuidas em producao.
    }
};
