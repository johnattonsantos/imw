<?php

namespace App\Http\Middleware;

use App\Models\InstituicoesTipoInstituicao;
use App\Support\PerfilJuridico;
use Closure;
use Illuminate\Http\Request;

class RestringePerfilJuridico
{
    public function handle(Request $request, Closure $next)
    {
        if (!$request->user() || !PerfilJuridico::ativo()) {
            return $next($request);
        }

        if ($request->routeIs('logout', 'selecionarPerfil', 'postPerfil', 'locale.update', 'login')) {
            return $next($request);
        }

        $perfil = session('session_perfil');
        $vinculoValido = $request->user()->perfis()
            ->where('perfil_user.perfil_id', data_get($perfil, 'perfil_id'))
            ->where('perfil_user.instituicao_id', data_get($perfil, 'instituicao_id'))
            ->exists();
        $regiaoValida = \App\Models\InstituicoesInstituicao::query()
            ->whereKey(data_get($perfil, 'instituicao_id'))
            ->where('tipo_instituicao_id', InstituicoesTipoInstituicao::REGIAO)
            ->exists();

        abort_unless($vinculoValido && $regiaoValida, 403, 'Perfil Jurídico sem vínculo regional válido.');

        if ($request->routeIs('dashboard') && $request->isMethod('GET')) {
            return redirect()->route('regiao.juridico.acoes.index');
        }

        abort_unless($request->routeIs('regiao.juridico.*'), 403, 'Este perfil possui acesso somente ao Jurídico.');

        return $next($request);
    }
}
