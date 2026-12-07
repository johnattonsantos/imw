<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

abstract class RegrasEbdPerfilIgrejaSeeder extends Seeder
{
    abstract protected function nomePerfil(): string;

    public function run(): void
    {
        DB::transaction(function () {
            $nomePerfil = $this->nomePerfil();
            $perfis = DB::table('perfils')->where('nome', $nomePerfil)->where('nivel', 'I')
                ->whereNull('deleted_at')->lockForUpdate()->get(['id']);
            if ($perfis->count() !== 1) {
                throw new \RuntimeException('Perfil '.$nomePerfil.' de igreja local nao identificado de forma unica.');
            }
            $perfilId = $perfis->first()->id;

            foreach (RegrasEbdTableSeeder::REGRAS as $nome) {
                $possuiRegra = DB::table('perfil_regra as pr')->join('regras as r', 'r.id', '=', 'pr.regra_id')
                    ->where('pr.perfil_id', $perfilId)->where('r.nome', $nome)->whereNull('r.deleted_at')->exists();
                if ($possuiRegra) {
                    continue;
                }
                $regraId = DB::table('regras')->where('nome', $nome)->whereNull('deleted_at')->orderBy('id')->value('id');
                if ($regraId === null) {
                    $regraId = DB::table('regras')->insertGetId([
                        'nome' => $nome, 'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
                if (!DB::table('perfil_regra')->where('perfil_id', $perfilId)->where('regra_id', $regraId)->exists()) {
                    DB::table('perfil_regra')->insert([
                        'perfil_id' => $perfilId, 'regra_id' => $regraId,
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
            }
        });
    }
}
