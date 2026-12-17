<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ServiceEstatisticas\MembrosInativadosSistemaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use App\Models\InstituicoesTipoInstituicao;
use App\Exports\MembrosInativadosSistemaExport;
use Maatwebsite\Excel\Facades\Excel;

class MembrosInativadosController extends Controller
{
    public function index(Request $request, MembrosInativadosSistemaService $service)
    {
        $request->validate([
            'data_inicio' => ['nullable', 'required_with:buscar,formato', 'date_format:Y-m-d'],
            'data_fim' => ['nullable', 'required_with:buscar,formato', 'date_format:Y-m-d', 'after_or_equal:data_inicio'],
            'buscar' => ['nullable', 'in:1'],
            'regiao_id' => ['nullable', 'integer', 'min:1', Rule::exists('instituicoes_instituicoes', 'id')->where('tipo_instituicao_id', InstituicoesTipoInstituicao::REGIAO)],
            'formato' => ['nullable', 'in:excel'],
            'pesquisa' => ['nullable', 'string', 'max:200'],
        ], ['data_fim.after_or_equal' => 'A data final deve ser igual ou posterior à data inicial.']);

        $inicio = $request->query('data_inicio') ?: '2025-11-01';
        $fim = $request->query('data_fim') ?: '2026-10-31';
        $regiaoId = $request->filled('regiao_id') ? (int) $request->query('regiao_id') : null;
        // Instituicoes arquivadas tambem podem possuir baixas historicas no periodo.
        $regioes = DB::table('instituicoes_instituicoes')->where('tipo_instituicao_id', InstituicoesTipoInstituicao::REGIAO)
            ->orderBy('nome')->get(['id', 'nome']);
        $regiaoNome = $regiaoId === null ? 'Todas as regiões' : $regioes->firstWhere('id', $regiaoId)->nome;
        $exportar = $request->query('formato') === 'excel';
        $resultado = $request->query('buscar') === '1' || $exportar ? $service->execute($inicio, $fim, $regiaoId) : null;

        if ($exportar) {
            $pesquisa = (string) $request->query('pesquisa', '');
            // Mesma pesquisa literal e sem acentos utilizada na tabela, sem limitar a pagina atual.
            $termo = mb_strtolower(\Illuminate\Support\Str::ascii($pesquisa));
            $linhas = $resultado['igrejas']->filter(function ($linha) use ($termo) {
                $texto = implode('  ', [$linha->regiao, $linha->distrito, $linha->igreja, $linha->quantidade]);
                return $termo === '' || str_contains(mb_strtolower(\Illuminate\Support\Str::ascii($texto)), $termo);
            })->values();
            return Excel::download(new MembrosInativadosSistemaExport($linhas, $inicio, $fim, $regiaoNome, $pesquisa),
                'membros-inativados_'.($regiaoId === null ? 'todas-regioes' : 'regiao-'.$regiaoId).'_'.$inicio.'_'.$fim.'.xlsx');
        }

        return view('admin.relatorios.membros-inativados', compact('inicio', 'fim', 'resultado', 'regioes', 'regiaoId', 'regiaoNome'));
    }
}
