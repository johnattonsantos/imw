<?php

namespace App\Http\Middleware;

use App\Support\AcessoSrec;
use Closure;
use Illuminate\Http\Request;

class RestringeRelatoriosSrec
{
    public function handle(Request $request, Closure $next)
    {
        if (!$request->is('regiao/*') || !AcessoSrec::ativo()) {
            return $next($request);
        }
        $rotas = array_merge(array_keys(AcessoSrec::EBD_MENUS), array_keys(AcessoSrec::GCEU_MENUS), [
            'regiao.relatorio.membrosministerio',
            'regiao.carta-pastoral-visualizar-html', 'regiao.carta-pastoral.pdf',
        ]);
        $leitura = $request->isMethod('GET') || $request->isMethod('HEAD');
        $permitido = ($leitura && $request->routeIs(...$rotas))
            || ($request->isMethod('POST') && $request->routeIs('regiao.relatorio.membrosministerio-pdf'));
        abort_unless($permitido && $request->user() && $request->user()->hasPerfilRegra('regiao-menu-relatorio'),
            403, 'A SREC possui acesso aos relatórios de Membros por Ministério, EBD e GCEU.');
        return $next($request);
    }
}
