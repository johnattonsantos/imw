<?php

namespace App\Http\Controllers;

use App\Support\AcessoMovimentacoesSrec;
use App\Services\ServiceFinanceiroRelatorios\MovimentacoesSrecService;
use Illuminate\Http\Request;

class MovimentacoesSrecController extends Controller
{
    public function index(Request $request, MovimentacoesSrecService $service)
    {
        $contexto = $request->user() ? AcessoMovimentacoesSrec::contexto($request->user()) : null;
        abort_unless($contexto, 403);
        $regras = [
            'srec_id' => ['nullable', 'integer', 'min:1'],
            'data_inicio' => ['nullable', 'date_format:Y-m-d'],
            'data_fim' => ['nullable', 'date_format:Y-m-d'],
            'tipo' => ['nullable', 'in:E,S'],
            'situacao' => ['nullable', 'in:todos,consolidado,pendente,estornado,excluido'],
            'buscar' => ['nullable', 'in:1'],
        ];
        if ($request->filled('data_inicio')) {
            $regras['data_fim'][] = 'after_or_equal:data_inicio';
        }
        $request->validate($regras);
        $instituicoes = $service->instituicoes($contexto);
        $filtros = $request->only(['srec_id', 'data_inicio', 'data_fim', 'tipo', 'situacao']);
        $filtros['situacao'] = $filtros['situacao'] ?? 'todos';
        $selecionada = $request->filled('srec_id') ? (int) $request->query('srec_id') : $contexto['srec_id'];
        abort_if($selecionada !== null && !$instituicoes->contains('id', $selecionada), 403, 'SREC fora do seu acesso.');
        $filtros['srec_id'] = $selecionada;
        $ids = $selecionada !== null ? [$selecionada] : $instituicoes->pluck('id')->all();
        $resultado = $request->query('buscar') === '1' ? $service->execute($ids, $filtros) : null;
        return view('financeiro.relatorios.movimentacoes-srec', compact('contexto', 'instituicoes', 'filtros', 'resultado'));
    }
}
