<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class AcessoFinanceiroSrec
{
    public function handle(Request $request, Closure $next)
    {
        abort_unless($request->user() && $request->user()->podeVerMovimentacoesSrec(), 403,
            'Relatório exclusivo do Administrador Regional e do Administrador da SREC.');
        return $next($request);
    }
}
