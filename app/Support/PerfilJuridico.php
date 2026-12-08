<?php

namespace App\Support;

use App\Models\Perfil;
use Illuminate\Support\Str;

class PerfilJuridico
{
    public const NOME = 'Jurídico';

    public const REGRAS = [
        'juridico-regiao',
        'juridico-regiao-acoes',
        'juridico-regiao-acoes-novo',
        'juridico-regiao-acoes-editar',
        'juridico-regiao-acoes-excluir',
        'juridico-regiao-advogados',
        'juridico-regiao-advogados-novo',
        'juridico-regiao-advogados-editar',
        'juridico-regiao-advogados-excluir',
        'juridico-regiao-relatorios',
    ];

    public static function ativo(): bool
    {
        $id = (int) data_get(session('session_perfil'), 'perfil_id', 0);
        if (!$id) {
            return false;
        }

        // O nome enviado pelo navegador nao determina a restricao do perfil.
        $key = 'perfil_juridico_'.$id;
        $request = request();
        if (!$request->attributes->has($key)) {
            $perfil = Perfil::withTrashed()->find($id, ['id', 'nome', 'nivel']);
            $request->attributes->set($key, $perfil
                && $perfil->nivel === Perfil::NIVEL_REGIAO
                && Str::lower(Str::ascii(trim($perfil->nome))) === 'juridico');
        }

        return (bool) $request->attributes->get($key);
    }
}
