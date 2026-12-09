<?php

namespace App\Http\Middleware;

use App\Models\InstituicoesInstituicao;
use App\Models\InstituicoesTipoInstituicao;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AcessoJuridicoRegional
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        abort_unless($user, 403);

        $session = session('session_perfil');
        $perfil = $user->perfis()
            ->where('perfil_user.perfil_id', data_get($session, 'perfil_id'))
            ->where('perfil_user.instituicao_id', data_get($session, 'instituicao_id'))
            ->where('perfils.nivel', 'R')
            ->first(['perfils.nome']);
        $nome = Str::lower(Str::ascii(trim((string) ($perfil->nome ?? ''))));
        abort_unless(in_array($nome, ['juridico', 'administrador regiao', 'administrador - regiao'], true),
            403, 'Acesso permitido somente ao Jurídico e ao Administrador da Região.');

        $regiaoValida = InstituicoesInstituicao::query()
            ->whereKey(data_get($session, 'instituicao_id'))
            ->where('tipo_instituicao_id', InstituicoesTipoInstituicao::REGIAO)
            ->exists();
        abort_unless($regiaoValida, 403, 'Selecione uma região para acessar o Jurídico.');

        return $next($request);
    }
}
