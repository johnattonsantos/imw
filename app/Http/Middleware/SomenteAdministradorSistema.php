<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SomenteAdministradorSistema
{
    public function handle(Request $request, Closure $next)
    {
        $usuario = $request->user();
        abort_unless($usuario && $usuario->podeVerMembrosInativados(), 403, 'Relatório exclusivo do Administrador do Sistema.');

        return $next($request);
    }
}
