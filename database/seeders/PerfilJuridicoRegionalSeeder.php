<?php

namespace Database\Seeders;

use App\Support\PerfilJuridico;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PerfilJuridicoRegionalSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $perfis = DB::table('perfils')->where('nome', PerfilJuridico::NOME)
                ->where('nivel', 'R')->whereNull('deleted_at')->lockForUpdate()->get();
            if ($perfis->count() > 1) {
                throw new \RuntimeException('Existe mais de um perfil Jurídico regional ativo. Revise antes de continuar.');
            }

            $perfilId = $perfis->first()->id ?? DB::table('perfils')->insertGetId([
                'nome' => PerfilJuridico::NOME, 'nivel' => 'R', 'created_at' => now(), 'updated_at' => now(),
            ]);

            $perfilIds = DB::table('perfils')->where('nivel', 'R')->whereNull('deleted_at')
                ->whereIn('nome', array_merge([PerfilJuridico::NOME], PerfilJuridico::ADMINISTRADORES_REGIONAIS))
                ->pluck('id');

            foreach (PerfilJuridico::REGRAS as $nome) {
                $regraId = DB::table('regras')->where('nome', $nome)->whereNull('deleted_at')->min('id');
                if (!$regraId) {
                    $regraId = DB::table('regras')->insertGetId([
                        'nome' => $nome, 'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
                foreach ($perfilIds as $destinoId) {
                    $existe = DB::table('perfil_regra as pr')->join('regras as r', 'r.id', '=', 'pr.regra_id')
                        ->where('pr.perfil_id', $destinoId)->where('r.nome', $nome)->whereNull('r.deleted_at')->exists();
                    if (!$existe) {
                        DB::table('perfil_regra')->insert([
                            'perfil_id' => $destinoId, 'regra_id' => $regraId, 'created_at' => now(), 'updated_at' => now(),
                        ]);
                    }
                }
            }

            // O perfil dedicado nao herda permissoes de outros modulos.
            DB::table('perfil_regra')->where('perfil_id', $perfilId)->whereNotIn('regra_id',
                DB::table('regras')->select('id')->whereIn('nome', PerfilJuridico::REGRAS)->whereNull('deleted_at')
            )->delete();
        });
    }
}
