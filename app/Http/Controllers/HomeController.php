<?php

namespace App\Http\Controllers;

use App\Models\InstituicoesInstituicao;
use App\Models\InstituicoesTipoInstituicao;
use App\Models\FinanceiroPlanoConta;
use App\Models\PerfilUser;
use App\Services\ServicePerfil\IdentificaPerfilService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class HomeController extends Controller
{
    public function dashboard(Request $request)
    {
        $igrejaId = session()->get('session_perfil')->instituicao_id;
        $instituicao = InstituicoesInstituicao::where('id', $igrejaId)->first();
        $perfilNome = (string) data_get(session('session_perfil'), 'perfil_nome', '');
        $isIgrejaLocal = (int) ($instituicao->tipo_instituicao_id ?? 0) === InstituicoesTipoInstituicao::IGREJA_LOCAL;
        $isPerfilPastor = mb_strtolower(trim($perfilNome)) === 'pastor';

        if ($isIgrejaLocal && ! $isPerfilPastor) {
            return view('dashboard-perfil-local', [
                'nomeUsuario' => (string) (Auth::user()->name ?? 'Usuário'),
            ]);
        }

        $anoAtual = (int) Carbon::now()->year;
        $sanitizeAno = fn ($value) => $this->sanitizeAno($value, $anoAtual);

        $anoVisitantes = $sanitizeAno($request->input('ano_visitantes', $anoAtual));
        $anoRol = $sanitizeAno($request->input('ano_rol', $anoAtual));
        $anoFinanceiro = $sanitizeAno($request->input('ano_financeiro', $anoAtual));
        $anoDistrito = $sanitizeAno($request->input('ano_distrito', $anoAtual));
        $sexoMembresia = $this->sanitizeSexo($request->input('sexo_membresia'));
        $statusMembresia = $this->sanitizeStatus($request->input('status_membresia')) ?? 'A';
        $anosDisponiveis = range($anoAtual, $anoAtual - 10);

        $dataReferenciaMembros = $this->dataReferenciaMembros($anoDistrito);

        $activeMembrosCount = \App\Support\MembrosNaData::comCadastro($dataReferenciaMembros)
            ->where('mr.igreja_id', $igrejaId)
            ->count();

        $vinculosLocais = \App\Support\TotaisVinculos::naData('igreja', $igrejaId);
        $activeCongregadosCount = $vinculosLocais[1];
        $activeVisitantesCount = $vinculosLocais[2];
        $totalAtivos = \App\Support\MembrosNaData::comCadastro($dataReferenciaMembros)
            ->where('mr.igreja_id', $igrejaId)
            ->count();


        $totalInativos = \App\Support\MembrosNaData::ultimos($dataReferenciaMembros)
            ->where('mr.igreja_id', $igrejaId)
            ->where('mr.dt_exclusao', '<=', $dataReferenciaMembros)
            ->count();

        $visitantesPorMesCompleto = $this->buildVinculoPorMes($igrejaId, $anoVisitantes, 'V', $sexoMembresia, $statusMembresia);
        $congregadosPorMesCompleto = $this->buildVinculoPorMes($igrejaId, $anoVisitantes, 'C', $sexoMembresia, $statusMembresia);
        $membrosPorMesCompleto = $this->buildVinculoPorMes($igrejaId, $anoVisitantes, 'M', $sexoMembresia, $statusMembresia);
        $rolData = $this->buildRolPorMes($igrejaId, $anoRol);
        $financeiroData = $this->buildFinanceiroPorMes($igrejaId, $anoFinanceiro);

        $distritoEvolucaoDatasets = [];
        $distritoEntradasPorMes = array_fill(1, 12, 0);
        $distritoSaidasPorMes = array_fill(1, 12, 0);
        $distritoTopIgrejasLabels = [];
        $distritoTopIgrejasTotais = [];
        $distritoVinculosTotais = [0, 0, 0];
        $distritoSexoTotais = [0, 0, 0];
        $distritoStatusRolTotais = [0, 0];
        $distritoCrescimentoAcumulado = array_fill(1, 12, 0);
        $distritoCrescimentoIgrejasLabels = [];
        $distritoCrescimentoIgrejasTotais = [];
        $distritoEntradasIgrejasLabels = [];
        $distritoEntradasIgrejasTotais = [];
        $distritoSaidasIgrejasLabels = [];
        $distritoSaidasIgrejasTotais = [];
        $distritoIgrejas = collect();
        $regiaoEvolucaoDatasets = [];
        $regiaoEntradasPorMes = array_fill(1, 12, 0);
        $regiaoSaidasPorMes = array_fill(1, 12, 0);
        $regiaoTopDistritosLabels = [];
        $regiaoTopDistritosTotais = [];
        $regiaoVinculosTotais = [0, 0, 0];
        $regiaoSexoTotais = [0, 0, 0];
        $regiaoStatusRolLabels = [];
        $regiaoStatusRolTotais = [];
        $regiaoCrescimentoAcumulado = array_fill(1, 12, 0);
        $regiaoCrescimentoDistritosLabels = [];
        $regiaoCrescimentoDistritosTotais = [];
        $regiaoEntradasIgrejasLabels = [];
        $regiaoEntradasIgrejasTotais = [];
        $regiaoSaidasIgrejasLabels = [];
        $regiaoSaidasIgrejasTotais = [];
        $regiaoDistritos = collect();
        $regiaoIgrejasPorDistrito = [];

        if (($instituicao->tipoInstituicao->sigla ?? null) === 'D') {
            $distritoIgrejas = DB::table('instituicoes_instituicoes as ii')
                ->where('ii.instituicao_pai_id', $igrejaId)
                ->where('ii.tipo_instituicao_id', InstituicoesTipoInstituicao::IGREJA_LOCAL)
                ->whereNull('ii.deleted_at')
                ->select('ii.id', 'ii.nome')
                ->distinct()
                ->orderBy('ii.nome')
                ->get();

            $topIgrejas = \App\Support\MembrosNaData::comCadastro($dataReferenciaMembros)
                ->join('instituicoes_instituicoes as ii', 'ii.id', '=', DB::raw('mr.igreja_id'))
                ->select('ii.id', 'ii.nome', DB::raw('COUNT(mr.id) as total'))
                ->whereRaw('mr.distrito_id' . ' = ?', [$igrejaId])
                ->groupBy('ii.id', 'ii.nome')
                ->orderByDesc('total')
                ->limit(10)
                ->get();

            $distritoTopIgrejasLabels = $topIgrejas->pluck('nome')->values()->all();
            $distritoTopIgrejasTotais = $topIgrejas->pluck('total')->map(fn ($v) => (int) $v)->values()->all();

            $distritoEvolucaoDatasets = $this->evolucaoIgrejas($topIgrejas->take(5), $anoDistrito, $igrejaId);
            $entradasRows = \App\Support\MovimentacoesMembros::base()
                ->select(DB::raw('MONTH(dt_recepcao) as mes'), DB::raw('COUNT(id) as total'))
                ->where('distrito_id', $igrejaId)
                ->whereBetween('dt_recepcao', $this->ecclesiasticalDateRange($anoDistrito))
                ->groupBy(DB::raw('MONTH(dt_recepcao)'))
                ->pluck('total', 'mes')
                ->toArray();

            foreach ($entradasRows as $mes => $total) {
                $distritoEntradasPorMes[(int) $mes] = (int) $total;
            }

            $saidasRows = \App\Support\MovimentacoesMembros::base()
                ->select(DB::raw('MONTH(dt_exclusao) as mes'), DB::raw('COUNT(id) as total'))
                ->where('distrito_id', $igrejaId)
                ->whereNotNull('dt_exclusao')
                ->whereBetween('dt_exclusao', $this->ecclesiasticalDateRange($anoDistrito))
                ->groupBy(DB::raw('MONTH(dt_exclusao)'))
                ->pluck('total', 'mes')
                ->toArray();

            foreach ($saidasRows as $mes => $total) {
                $distritoSaidasPorMes[(int) $mes] = (int) $total;
            }

            $distritoVinculosTotais = \App\Support\TotaisVinculos::naData('distrito', $igrejaId, $dataReferenciaMembros);

            $sexoAgg = \App\Support\MembrosNaData::comCadastro($dataReferenciaMembros)
                ->select(
                    DB::raw("SUM(CASE WHEN mm.sexo = 'M' THEN 1 ELSE 0 END) as masculino"),
                    DB::raw("SUM(CASE WHEN mm.sexo = 'F' THEN 1 ELSE 0 END) as feminino"),
                    DB::raw("SUM(CASE WHEN mm.sexo IS NULL OR mm.sexo = '' OR mm.sexo NOT IN ('M','F') THEN 1 ELSE 0 END) as nao_informado")
                )
                ->whereRaw('mr.distrito_id' . ' = ?', [$igrejaId])
                ->first();

            $distritoSexoTotais = [
                (int) ($sexoAgg->masculino ?? 0),
                (int) ($sexoAgg->feminino ?? 0),
                (int) ($sexoAgg->nao_informado ?? 0),
            ];

            $statusRolAgg = \App\Support\MembrosNaData::ultimos($dataReferenciaMembros)
                ->selectRaw('SUM(CASE WHEN mr.dt_exclusao IS NULL OR mr.dt_exclusao > ? THEN 1 ELSE 0 END) as ativos', [$dataReferenciaMembros])
                ->selectRaw('SUM(CASE WHEN mr.dt_exclusao <= ? THEN 1 ELSE 0 END) as inativos', [$dataReferenciaMembros])
                ->where('mr.distrito_id', $igrejaId)
                ->when(isset($igrejaDistritoId), fn ($query) => $query->where('mr.igreja_id', $igrejaDistritoId))
                ->first();

            $distritoStatusRolTotais = [
                (int) ($statusRolAgg->ativos ?? 0),
                (int) ($statusRolAgg->inativos ?? 0),
            ];

            $saldoAcumulado = 0;
            foreach ($this->ecclesiasticalMonthOrder() as $mes) {
                $saldoAcumulado += ((int) $distritoEntradasPorMes[$mes]) - ((int) $distritoSaidasPorMes[$mes]);
                $distritoCrescimentoAcumulado[$mes] = $saldoAcumulado;
            }

            $rankingCrescimento = \App\Support\MovimentacoesMembros::base()
                ->join('instituicoes_instituicoes as ii', 'ii.id', '=', 'mr.igreja_id')
                ->select(
                    'ii.nome',
                    DB::raw($this->ecclesiasticalNetCountSql('mr.dt_recepcao', 'mr.dt_exclusao', $anoDistrito) . ' as total')
                )
                ->where('mr.distrito_id', $igrejaId)
                ->groupBy('ii.nome')
                ->orderByDesc('total')
                ->limit(10)
                ->get();

            $distritoCrescimentoIgrejasLabels = $rankingCrescimento->pluck('nome')->values()->all();
            $distritoCrescimentoIgrejasTotais = $rankingCrescimento->pluck('total')->map(fn ($v) => (int) $v)->values()->all();

            $rankingEntradas = \App\Support\MovimentacoesMembros::base()
                ->join('instituicoes_instituicoes as ii', 'ii.id', '=', 'mr.igreja_id')
                ->select(
                    'ii.nome',
                    DB::raw($this->ecclesiasticalCountSql('mr.dt_recepcao', $anoDistrito) . ' as total')
                )
                ->where('mr.distrito_id', $igrejaId)
                ->groupBy('ii.nome')
                ->orderByDesc('total')
                ->limit(10)
                ->get();

            $distritoEntradasIgrejasLabels = $rankingEntradas->pluck('nome')->values()->all();
            $distritoEntradasIgrejasTotais = $rankingEntradas->pluck('total')->map(fn ($v) => (int) $v)->values()->all();

            $rankingSaidas = \App\Support\MovimentacoesMembros::base()
                ->join('instituicoes_instituicoes as ii', 'ii.id', '=', 'mr.igreja_id')
                ->select(
                    'ii.nome',
                    DB::raw($this->ecclesiasticalCountSql('mr.dt_exclusao', $anoDistrito) . ' as total')
                )
                ->where('mr.distrito_id', $igrejaId)
                ->groupBy('ii.nome')
                ->orderByDesc('total')
                ->limit(10)
                ->get();

            $distritoSaidasIgrejasLabels = $rankingSaidas->pluck('nome')->values()->all();
            $distritoSaidasIgrejasTotais = $rankingSaidas->pluck('total')->map(fn ($v) => (int) $v)->values()->all();
        }

        if (($instituicao->tipoInstituicao->sigla ?? null) === 'R') {
            $regiaoDistritos = DB::table('instituicoes_instituicoes as ii')
                ->where('ii.instituicao_pai_id', $igrejaId)
                ->where('ii.tipo_instituicao_id', InstituicoesTipoInstituicao::DISTRITO)
                ->whereNull('ii.deleted_at')
                ->select('ii.id', 'ii.nome')
                ->distinct()
                ->orderBy('ii.nome')
                ->get();

            $regiaoIgrejasPorDistrito = DB::table('instituicoes_instituicoes as ii')
                ->whereIn('ii.instituicao_pai_id', $regiaoDistritos->pluck('id'))
                ->where('ii.tipo_instituicao_id', InstituicoesTipoInstituicao::IGREJA_LOCAL)
                ->whereNull('ii.deleted_at')
                ->select('ii.instituicao_pai_id as distrito_id', 'ii.id', 'ii.nome')
                ->distinct()
                ->orderBy('ii.nome')
                ->get()
                ->groupBy('distrito_id')
                ->map(fn ($items) => $items->map(fn ($item) => [
                    'id' => (int) $item->id,
                    'nome' => $item->nome,
                ])->values()->all())
                ->toArray();

            $topDistritos = \App\Support\MembrosNaData::comCadastro($dataReferenciaMembros)
                ->join('instituicoes_instituicoes as ii', 'ii.id', '=', 'mr.distrito_id')
                ->select('ii.id', 'ii.nome', DB::raw('COUNT(mr.id) as total'))
                ->where('mr.regiao_id', $igrejaId)
                ->groupBy('ii.id', 'ii.nome')
                ->orderByDesc('total')
                ->limit(10)
                ->get();

            $regiaoTopDistritosLabels = $topDistritos->pluck('nome')->values()->all();
            $regiaoTopDistritosTotais = $topDistritos->pluck('total')->map(fn ($v) => (int) $v)->values()->all();

            $regiaoSerie = array_fill(1, 12, 0);

            $entradasRows = \App\Support\MovimentacoesMembros::base()
                ->select(DB::raw('MONTH(mr.dt_recepcao) as mes'), DB::raw('COUNT(mr.id) as total'))
                ->where('mr.regiao_id', $igrejaId)
                ->whereBetween('mr.dt_recepcao', $this->ecclesiasticalDateRange($anoDistrito))
                ->groupBy(DB::raw('MONTH(mr.dt_recepcao)'))
                ->pluck('total', 'mes')
                ->toArray();
            foreach ($entradasRows as $mes => $total) {
                $regiaoEntradasPorMes[(int) $mes] = (int) $total;
            }

            $saidasRows = \App\Support\MovimentacoesMembros::base()
                ->select(DB::raw('MONTH(mr.dt_exclusao) as mes'), DB::raw('COUNT(mr.id) as total'))
                ->where('mr.regiao_id', $igrejaId)
                ->whereNotNull('mr.dt_exclusao')
                ->whereBetween('mr.dt_exclusao', $this->ecclesiasticalDateRange($anoDistrito))
                ->groupBy(DB::raw('MONTH(mr.dt_exclusao)'))
                ->pluck('total', 'mes')
                ->toArray();
            foreach ($saidasRows as $mes => $total) {
                $regiaoSaidasPorMes[(int) $mes] = (int) $total;
            }

            foreach ($this->ecclesiasticalMonthOrder() as $mes) {
                $entradas = (int) ($regiaoEntradasPorMes[$mes] ?? 0);
                $saidas = (int) ($regiaoSaidasPorMes[$mes] ?? 0);
                $regiaoSerie[$mes] = $entradas - $saidas;
            }

            $regiaoEvolucaoDatasets[] = [
                'label' => 'Região',
                'data' => $this->mapMonthlyValuesToEcclesiasticalOrder($regiaoSerie),
            ];

            $regiaoVinculosTotais = \App\Support\TotaisVinculos::naData('regiao', $igrejaId, $dataReferenciaMembros);
            $sexoAgg = \App\Support\MembrosNaData::comCadastro($dataReferenciaMembros)
                ->select(
                    DB::raw("SUM(CASE WHEN mm.sexo = 'M' THEN 1 ELSE 0 END) as masculino"),
                    DB::raw("SUM(CASE WHEN mm.sexo = 'F' THEN 1 ELSE 0 END) as feminino"),
                    DB::raw("SUM(CASE WHEN mm.sexo IS NULL OR mm.sexo = '' OR mm.sexo NOT IN ('M','F') THEN 1 ELSE 0 END) as nao_informado")
                )
                ->whereRaw('mr.regiao_id' . ' = ?', [$igrejaId])
                ->first();
            $regiaoSexoTotais = [
                (int) ($sexoAgg->masculino ?? 0),
                (int) ($sexoAgg->feminino ?? 0),
                (int) ($sexoAgg->nao_informado ?? 0),
            ];

            $funcoesAgg = \App\Support\MembrosNaData::comCadastro($dataReferenciaMembros)
                ->leftJoin('membresia_funcoeseclesiasticas as mfe', 'mfe.id', '=', 'mm.funcao_eclesiastica_id')
                ->select(
                    DB::raw("COALESCE(NULLIF(TRIM(mfe.descricao), ''), 'Sem função') as funcao"),
                    DB::raw('COUNT(mr.id) as total')
                )
                ->where('mr.regiao_id', $igrejaId)
                ->groupBy('mm.funcao_eclesiastica_id', 'mfe.descricao')
                ->orderByDesc('total')
                ->get();

            $regiaoStatusRolLabels = $funcoesAgg->pluck('funcao')->values()->all();
            $regiaoStatusRolTotais = $funcoesAgg->pluck('total')->map(fn ($v) => (int) $v)->values()->all();
            if (empty($regiaoStatusRolLabels)) {
                $regiaoStatusRolLabels = ['Sem dados'];
                $regiaoStatusRolTotais = [0];
            }

            $saldoAcumulado = 0;
            foreach ($this->ecclesiasticalMonthOrder() as $mes) {
                $saldoAcumulado += ((int) $regiaoEntradasPorMes[$mes]) - ((int) $regiaoSaidasPorMes[$mes]);
                $regiaoCrescimentoAcumulado[$mes] = $saldoAcumulado;
            }

            $rankingCrescimento = \App\Support\MovimentacoesMembros::base()
                ->join('instituicoes_instituicoes as ii', 'ii.id', '=', 'mr.distrito_id')
                ->select(
                    'ii.nome',
                    DB::raw($this->ecclesiasticalNetCountSql('mr.dt_recepcao', 'mr.dt_exclusao', $anoDistrito) . ' as total')
                )
                ->where('mr.regiao_id', $igrejaId)
                ->groupBy('ii.nome')
                ->orderByDesc('total')
                ->limit(10)
                ->get();
            $regiaoCrescimentoDistritosLabels = $rankingCrescimento->pluck('nome')->values()->all();
            $regiaoCrescimentoDistritosTotais = $rankingCrescimento->pluck('total')->map(fn ($v) => (int) $v)->values()->all();

            $rankingEntradas = \App\Support\MovimentacoesMembros::base()
                ->join('instituicoes_instituicoes as ii', 'ii.id', '=', 'mr.igreja_id')
                ->select(
                    'ii.nome',
                    DB::raw($this->ecclesiasticalCountSql('mr.dt_recepcao', $anoDistrito) . ' as total')
                )
                ->where('mr.regiao_id', $igrejaId)
                ->groupBy('ii.nome')
                ->orderByDesc('total')
                ->limit(10)
                ->get();
            $regiaoEntradasIgrejasLabels = $rankingEntradas->pluck('nome')->values()->all();
            $regiaoEntradasIgrejasTotais = $rankingEntradas->pluck('total')->map(fn ($v) => (int) $v)->values()->all();

            $rankingSaidas = \App\Support\MovimentacoesMembros::base()
                ->join('instituicoes_instituicoes as ii', 'ii.id', '=', 'mr.igreja_id')
                ->select(
                    'ii.nome',
                    DB::raw($this->ecclesiasticalCountSql('mr.dt_exclusao', $anoDistrito) . ' as total')
                )
                ->where('mr.regiao_id', $igrejaId)
                ->groupBy('ii.nome')
                ->orderByDesc('total')
                ->limit(10)
                ->get();
            $regiaoSaidasIgrejasLabels = $rankingSaidas->pluck('nome')->values()->all();
            $regiaoSaidasIgrejasTotais = $rankingSaidas->pluck('total')->map(fn ($v) => (int) $v)->values()->all();
        }

        return view('dashboard', [
            'exibirMensagemPastor' => $isIgrejaLocal && $isPerfilPastor
                ? app(\App\Services\MensagemPastorService::class)->registrar($request)
                : false,
            'activeMembrosCount' => $activeMembrosCount,
            'activeCongregadosCount' => $activeCongregadosCount,
            'activeVisitantesCount' => $activeVisitantesCount,
            'totalAtivos' => $totalAtivos,
            'totalInativos' => $totalInativos,
            'visitantesPorMes' => $visitantesPorMesCompleto,
            'congregadosPorMes' => $congregadosPorMesCompleto,
            'membrosPorMes' => $membrosPorMesCompleto,
            'entradasRolPorMes' => $rolData['entradas'],
            'saidasRolPorMes' => $rolData['saidas'],
            'crescimentoLiquidoRolPorMes' => $rolData['crescimento'],
            'entradasFinanceiroPorMes' => $financeiroData['entradas'],
            'saidasFinanceiroPorMes' => $financeiroData['saidas'],
            'anoVisitantes' => $anoVisitantes,
            'anoRol' => $anoRol,
            'anoFinanceiro' => $anoFinanceiro,
            'anoDistrito' => $anoDistrito,
            'labelsMeses' => $this->ecclesiasticalMonthLabels(),
            'sexoMembresia' => $sexoMembresia,
            'statusMembresia' => $statusMembresia,
            'anosDisponiveis' => $anosDisponiveis,
            'distritoEvolucaoDatasets' => $distritoEvolucaoDatasets,
            'distritoEntradasPorMes' => $this->mapMonthlyValuesToEcclesiasticalOrder($distritoEntradasPorMes),
            'distritoSaidasPorMes' => $this->mapMonthlyValuesToEcclesiasticalOrder($distritoSaidasPorMes),
            'distritoTopIgrejasLabels' => $distritoTopIgrejasLabels,
            'distritoTopIgrejasTotais' => $distritoTopIgrejasTotais,
            'distritoVinculosTotais' => $distritoVinculosTotais,
            'distritoSexoTotais' => $distritoSexoTotais,
            'distritoStatusRolTotais' => $distritoStatusRolTotais,
            'distritoCrescimentoAcumulado' => $this->mapMonthlyValuesToEcclesiasticalOrder($distritoCrescimentoAcumulado),
            'distritoCrescimentoIgrejasLabels' => $distritoCrescimentoIgrejasLabels,
            'distritoCrescimentoIgrejasTotais' => $distritoCrescimentoIgrejasTotais,
            'distritoEntradasIgrejasLabels' => $distritoEntradasIgrejasLabels,
            'distritoEntradasIgrejasTotais' => $distritoEntradasIgrejasTotais,
            'distritoSaidasIgrejasLabels' => $distritoSaidasIgrejasLabels,
            'distritoSaidasIgrejasTotais' => $distritoSaidasIgrejasTotais,
            'distritoIgrejas' => $distritoIgrejas,
            'regiaoEvolucaoDatasets' => $regiaoEvolucaoDatasets,
            'regiaoEntradasPorMes' => $this->mapMonthlyValuesToEcclesiasticalOrder($regiaoEntradasPorMes),
            'regiaoSaidasPorMes' => $this->mapMonthlyValuesToEcclesiasticalOrder($regiaoSaidasPorMes),
            'regiaoTopDistritosLabels' => $regiaoTopDistritosLabels,
            'regiaoTopDistritosTotais' => $regiaoTopDistritosTotais,
            'regiaoVinculosTotais' => $regiaoVinculosTotais,
            'regiaoSexoTotais' => $regiaoSexoTotais,
            'regiaoStatusRolLabels' => $regiaoStatusRolLabels,
            'regiaoStatusRolTotais' => $regiaoStatusRolTotais,
            'regiaoCrescimentoAcumulado' => $this->mapMonthlyValuesToEcclesiasticalOrder($regiaoCrescimentoAcumulado),
            'regiaoCrescimentoDistritosLabels' => $regiaoCrescimentoDistritosLabels,
            'regiaoCrescimentoDistritosTotais' => $regiaoCrescimentoDistritosTotais,
            'regiaoEntradasIgrejasLabels' => $regiaoEntradasIgrejasLabels,
            'regiaoEntradasIgrejasTotais' => $regiaoEntradasIgrejasTotais,
            'regiaoSaidasIgrejasLabels' => $regiaoSaidasIgrejasLabels,
            'regiaoSaidasIgrejasTotais' => $regiaoSaidasIgrejasTotais,
            'regiaoDistritos' => $regiaoDistritos,
            'regiaoIgrejasPorDistrito' => $regiaoIgrejasPorDistrito,
            'instituicao' => $instituicao
        ]);
    }

    public function chartData(Request $request)
    {
        $igrejaId = (int) session()->get('session_perfil')->instituicao_id;
        $instituicao = InstituicoesInstituicao::with('tipoInstituicao')->find($igrejaId);
        $perfilSigla = $instituicao->tipoInstituicao->sigla ?? null;
        $anoAtual = (int) Carbon::now()->year;
        $ano = $this->sanitizeAno($request->input('ano', $anoAtual), $anoAtual);
        $sexo = $this->sanitizeSexo($request->input('sexo'));
        $status = $this->sanitizeStatus($request->input('status'));
        $chart = (string) $request->input('chart', '');

        $allowedCharts = [
            'visitantes',
            'rol_entradas_saidas',
            'rol_crescimento',
            'financeiro',
            'distrito_evolucao',
            'distrito_entradas_saidas',
            'distrito_top_igrejas',
            'distrito_vinculos',
            'distrito_sexo_membros',
            'distrito_status_rol',
            'distrito_crescimento_acumulado',
            'distrito_crescimento_igrejas',
            'distrito_entradas_igrejas',
            'distrito_saidas_igrejas',
            'regiao_evolucao_distritos',
            'regiao_entradas_saidas',
            'regiao_top_distritos',
            'regiao_vinculos',
            'regiao_sexo_membros',
            'regiao_status_rol',
            'regiao_crescimento_acumulado',
            'regiao_crescimento_distritos',
            'regiao_entradas_igrejas',
            'regiao_saidas_igrejas',
        ];
        if (!in_array($chart, $allowedCharts, true)) {
            return response()->json(['message' => 'Grafico invalido.'], 422);
        }

        if (str_starts_with($chart, 'distrito_') && $perfilSigla !== 'D') {
            return response()->json(['message' => 'Grafico indisponivel para este perfil.'], 403);
        }
        if (str_starts_with($chart, 'regiao_') && $perfilSigla !== 'R') {
            return response()->json(['message' => 'Grafico indisponivel para este perfil.'], 403);
        }
        $igrejaDistritoId = str_starts_with($chart, 'distrito_')
            ? $this->sanitizeIgrejaDistritoId($request->input('igreja_id'), $igrejaId)
            : null;
        $distritoRegiaoId = str_starts_with($chart, 'regiao_')
            ? $this->sanitizeDistritoRegiaoId($request->input('distrito_id'), $igrejaId)
            : null;
        $igrejaRegiaoId = str_starts_with($chart, 'regiao_')
            ? $this->sanitizeIgrejaRegiaoId($request->input('igreja_id'), $igrejaId, $distritoRegiaoId)
            : null;

        $dataReferenciaMembros = $this->dataReferenciaMembros($ano);

        $labelsMeses = $this->ecclesiasticalMonthLabels();

        if ($chart === 'visitantes') {
            $status = $status ?? 'A';
            $visitantes = $this->buildVinculoPorMes($igrejaId, $ano, 'V', $sexo, $status);
            $congregados = $this->buildVinculoPorMes($igrejaId, $ano, 'C', $sexo, $status);
            $membros = $this->buildVinculoPorMes($igrejaId, $ano, 'M', $sexo, $status);

            return response()->json([
                'chart' => $chart,
                'ano' => $ano,
                'sexo' => $sexo,
                'status' => $status,
                'labels' => $labelsMeses,
                'datasets' => [
                    [
                        'label' => 'Visitantes',
                        'data' => array_values($visitantes),
                    ],
                    [
                        'label' => 'Congregados',
                        'data' => array_values($congregados),
                    ],
                    [
                        'label' => 'Membros',
                        'data' => array_values($membros),
                    ],
                ],
            ]);
        }

        if ($chart === 'rol_entradas_saidas') {
            $rolData = $this->buildRolPorMes($igrejaId, $ano);

            return response()->json([
                'chart' => $chart,
                'ano' => $ano,
                'labels' => $labelsMeses,
                'datasets' => [
                    [
                        'label' => 'Entradas',
                        'data' => array_values($rolData['entradas']),
                    ],
                    [
                        'label' => 'Saidas',
                        'data' => array_values($rolData['saidas']),
                    ],
                ],
            ]);
        }

        if ($chart === 'rol_crescimento') {
            $rolData = $this->buildRolPorMes($igrejaId, $ano);

            return response()->json([
                'chart' => $chart,
                'ano' => $ano,
                'labels' => $labelsMeses,
                'datasets' => [
                    [
                        'label' => 'Crescimento Liquido',
                        'data' => array_values($rolData['crescimento']),
                    ],
                ],
            ]);
        }

        if ($chart === 'distrito_evolucao') {
            $topIgrejas = \App\Support\MembrosNaData::comCadastro($dataReferenciaMembros)
                ->join('instituicoes_instituicoes as ii', 'ii.id', '=', DB::raw('mr.igreja_id'))
                ->select('ii.id', 'ii.nome', DB::raw('COUNT(mr.id) as total'))
                ->whereRaw('mr.distrito_id' . ' = ?', [$igrejaId])
                ->when($igrejaDistritoId !== null, fn ($query) => $query->whereRaw('mr.igreja_id' . ' = ?', [$igrejaDistritoId]))
                ->groupBy('ii.id', 'ii.nome')
                ->orderByDesc('total')
                ->limit(5)
                ->get();

            $datasets = $this->evolucaoIgrejas($topIgrejas, $ano, $igrejaId);
            return response()->json([
                'chart' => $chart,
                'ano' => $ano,
                'labels' => $labelsMeses,
                'datasets' => $datasets,
            ]);
        }

        if ($chart === 'distrito_entradas_saidas') {
            $entradasPorMes = array_fill(1, 12, 0);
            $saidasPorMes = array_fill(1, 12, 0);

            $entradasRows = \App\Support\MovimentacoesMembros::base()
                ->select(DB::raw('MONTH(dt_recepcao) as mes'), DB::raw('COUNT(id) as total'))
                ->where('distrito_id', $igrejaId)
                ->whereBetween('dt_recepcao', $this->ecclesiasticalDateRange($ano))
                ->when($igrejaDistritoId !== null, fn ($query) => $query->where('igreja_id', $igrejaDistritoId))
                ->groupBy(DB::raw('MONTH(dt_recepcao)'))
                ->pluck('total', 'mes')
                ->toArray();

            foreach ($entradasRows as $mes => $total) {
                $entradasPorMes[(int) $mes] = (int) $total;
            }

            $saidasRows = \App\Support\MovimentacoesMembros::base()
                ->select(DB::raw('MONTH(dt_exclusao) as mes'), DB::raw('COUNT(id) as total'))
                ->where('distrito_id', $igrejaId)
                ->whereNotNull('dt_exclusao')
                ->whereBetween('dt_exclusao', $this->ecclesiasticalDateRange($ano))
                ->when($igrejaDistritoId !== null, fn ($query) => $query->where('igreja_id', $igrejaDistritoId))
                ->groupBy(DB::raw('MONTH(dt_exclusao)'))
                ->pluck('total', 'mes')
                ->toArray();

            foreach ($saidasRows as $mes => $total) {
                $saidasPorMes[(int) $mes] = (int) $total;
            }

            return response()->json([
                'chart' => $chart,
                'ano' => $ano,
                'labels' => $labelsMeses,
                'datasets' => [
                    [
                        'label' => 'Entradas',
                        'data' => $this->mapMonthlyValuesToEcclesiasticalOrder($entradasPorMes),
                    ],
                    [
                        'label' => 'Saidas',
                        'data' => $this->mapMonthlyValuesToEcclesiasticalOrder($saidasPorMes),
                    ],
                ],
            ]);
        }

        if ($chart === 'distrito_top_igrejas') {
            $topIgrejas = \App\Support\MembrosNaData::comCadastro($dataReferenciaMembros)
                ->join('instituicoes_instituicoes as ii', 'ii.id', '=', DB::raw('mr.igreja_id'))
                ->select('ii.nome', DB::raw('COUNT(mr.id) as total'))
                ->whereRaw('mr.distrito_id' . ' = ?', [$igrejaId])
                ->when($igrejaDistritoId !== null, fn ($query) => $query->whereRaw('mr.igreja_id' . ' = ?', [$igrejaDistritoId]))
                ->groupBy('ii.nome')
                ->orderByDesc('total')
                ->limit(10)
                ->get();

            return response()->json([
                'chart' => $chart,
                'ano' => $ano,
                'labels' => $topIgrejas->pluck('nome')->values()->all(),
                'datasets' => [
                    [
                        'label' => 'Membros',
                        'data' => $topIgrejas->pluck('total')->map(fn ($v) => (int) $v)->values()->all(),
                    ],
                ],
            ]);
        }

        if ($chart === 'distrito_vinculos') {
            return response()->json([
                'chart' => $chart, 'ano' => $ano,
                'labels' => ['Membros', 'Congregados', 'Visitantes'],
                'datasets' => [[
                    'label' => 'Cadastros',
                    'data' => \App\Support\TotaisVinculos::naData('distrito', $igrejaId, $dataReferenciaMembros, null, $igrejaDistritoId),
                ]],
            ]);
        }

        if ($chart === 'distrito_sexo_membros') {
            $sexoAgg = \App\Support\MembrosNaData::comCadastro($dataReferenciaMembros)
                ->select(
                    DB::raw("SUM(CASE WHEN mm.sexo = 'M' THEN 1 ELSE 0 END) as masculino"),
                    DB::raw("SUM(CASE WHEN mm.sexo = 'F' THEN 1 ELSE 0 END) as feminino"),
                    DB::raw("SUM(CASE WHEN mm.sexo IS NULL OR mm.sexo = '' OR mm.sexo NOT IN ('M','F') THEN 1 ELSE 0 END) as nao_informado")
                )
                ->whereRaw('mr.distrito_id' . ' = ?', [$igrejaId])
                ->when($igrejaDistritoId !== null, fn ($query) => $query->whereRaw('mr.igreja_id' . ' = ?', [$igrejaDistritoId]))
                ->first();

            return response()->json([
                'chart' => $chart,
                'ano' => $ano,
                'labels' => ['Masculino', 'Feminino', 'Não informado'],
                'datasets' => [
                    [
                        'label' => 'Membros',
                        'data' => [
                            (int) ($sexoAgg->masculino ?? 0),
                            (int) ($sexoAgg->feminino ?? 0),
                            (int) ($sexoAgg->nao_informado ?? 0),
                        ],
                    ],
                ],
            ]);
        }

        if ($chart === 'distrito_status_rol') {
            $statusRolAgg = \App\Support\MembrosNaData::ultimos($dataReferenciaMembros)
                ->selectRaw('SUM(CASE WHEN mr.dt_exclusao IS NULL OR mr.dt_exclusao > ? THEN 1 ELSE 0 END) as ativos', [$dataReferenciaMembros])
                ->selectRaw('SUM(CASE WHEN mr.dt_exclusao <= ? THEN 1 ELSE 0 END) as inativos', [$dataReferenciaMembros])
                ->where('mr.distrito_id', $igrejaId)
                ->when(isset($igrejaDistritoId), fn ($query) => $query->where('mr.igreja_id', $igrejaDistritoId))
                ->first();

            return response()->json([
                'chart' => $chart,
                'ano' => $ano,
                'labels' => ['Ativos', 'Inativos'],
                'datasets' => [
                    [
                        'label' => 'Membros no Rol',
                        'data' => [
                            (int) ($statusRolAgg->ativos ?? 0),
                            (int) ($statusRolAgg->inativos ?? 0),
                        ],
                    ],
                ],
            ]);
        }

        if ($chart === 'distrito_crescimento_acumulado') {
            $entradasPorMes = array_fill(1, 12, 0);
            $saidasPorMes = array_fill(1, 12, 0);
            $crescimentoAcumulado = array_fill(1, 12, 0);

            $entradasRows = \App\Support\MovimentacoesMembros::base()
                ->select(DB::raw('MONTH(dt_recepcao) as mes'), DB::raw('COUNT(id) as total'))
                ->where('distrito_id', $igrejaId)
                ->whereBetween('dt_recepcao', $this->ecclesiasticalDateRange($ano))
                ->when($igrejaDistritoId !== null, fn ($query) => $query->where('igreja_id', $igrejaDistritoId))
                ->groupBy(DB::raw('MONTH(dt_recepcao)'))
                ->pluck('total', 'mes')
                ->toArray();
            foreach ($entradasRows as $mes => $total) {
                $entradasPorMes[(int) $mes] = (int) $total;
            }

            $saidasRows = \App\Support\MovimentacoesMembros::base()
                ->select(DB::raw('MONTH(dt_exclusao) as mes'), DB::raw('COUNT(id) as total'))
                ->where('distrito_id', $igrejaId)
                ->whereNotNull('dt_exclusao')
                ->whereBetween('dt_exclusao', $this->ecclesiasticalDateRange($ano))
                ->when($igrejaDistritoId !== null, fn ($query) => $query->where('igreja_id', $igrejaDistritoId))
                ->groupBy(DB::raw('MONTH(dt_exclusao)'))
                ->pluck('total', 'mes')
                ->toArray();
            foreach ($saidasRows as $mes => $total) {
                $saidasPorMes[(int) $mes] = (int) $total;
            }

            $saldoAcumulado = 0;
            foreach ($this->ecclesiasticalMonthOrder() as $mes) {
                $saldoAcumulado += ((int) $entradasPorMes[$mes]) - ((int) $saidasPorMes[$mes]);
                $crescimentoAcumulado[$mes] = $saldoAcumulado;
            }

            return response()->json([
                'chart' => $chart,
                'ano' => $ano,
                'labels' => $labelsMeses,
                'datasets' => [
                    [
                        'label' => 'Crescimento Líquido Acumulado',
                        'data' => $this->mapMonthlyValuesToEcclesiasticalOrder($crescimentoAcumulado),
                    ],
                ],
            ]);
        }

        if ($chart === 'distrito_crescimento_igrejas') {
            $rankingCrescimento = \App\Support\MovimentacoesMembros::base()
                ->join('instituicoes_instituicoes as ii', 'ii.id', '=', 'mr.igreja_id')
                ->select(
                    'ii.nome',
                    DB::raw($this->ecclesiasticalNetCountSql('mr.dt_recepcao', 'mr.dt_exclusao', $ano) . ' as total')
                )
                ->where('mr.distrito_id', $igrejaId)
                ->when($igrejaDistritoId !== null, fn ($query) => $query->where('mr.igreja_id', $igrejaDistritoId))
                ->groupBy('ii.nome')
                ->orderByDesc('total')
                ->limit(10)
                ->get();

            return response()->json([
                'chart' => $chart,
                'ano' => $ano,
                'labels' => $rankingCrescimento->pluck('nome')->values()->all(),
                'datasets' => [
                    [
                        'label' => 'Saldo',
                        'data' => $rankingCrescimento->pluck('total')->map(fn ($v) => (int) $v)->values()->all(),
                    ],
                ],
            ]);
        }

        if ($chart === 'distrito_entradas_igrejas') {
            $rankingEntradas = \App\Support\MovimentacoesMembros::base()
                ->join('instituicoes_instituicoes as ii', 'ii.id', '=', 'mr.igreja_id')
                ->select(
                    'ii.nome',
                    DB::raw($this->ecclesiasticalCountSql('mr.dt_recepcao', $ano) . ' as total')
                )
                ->where('mr.distrito_id', $igrejaId)
                ->when($igrejaDistritoId !== null, fn ($query) => $query->where('mr.igreja_id', $igrejaDistritoId))
                ->groupBy('ii.nome')
                ->orderByDesc('total')
                ->limit(10)
                ->get();

            return response()->json([
                'chart' => $chart,
                'ano' => $ano,
                'labels' => $rankingEntradas->pluck('nome')->values()->all(),
                'datasets' => [
                    [
                        'label' => 'Entradas',
                        'data' => $rankingEntradas->pluck('total')->map(fn ($v) => (int) $v)->values()->all(),
                    ],
                ],
            ]);
        }

        if ($chart === 'distrito_saidas_igrejas') {
            $rankingSaidas = \App\Support\MovimentacoesMembros::base()
                ->join('instituicoes_instituicoes as ii', 'ii.id', '=', 'mr.igreja_id')
                ->select(
                    'ii.nome',
                    DB::raw($this->ecclesiasticalCountSql('mr.dt_exclusao', $ano) . ' as total')
                )
                ->where('mr.distrito_id', $igrejaId)
                ->when($igrejaDistritoId !== null, fn ($query) => $query->where('mr.igreja_id', $igrejaDistritoId))
                ->groupBy('ii.nome')
                ->orderByDesc('total')
                ->limit(10)
                ->get();

            return response()->json([
                'chart' => $chart,
                'ano' => $ano,
                'labels' => $rankingSaidas->pluck('nome')->values()->all(),
                'datasets' => [
                    [
                        'label' => 'Saídas',
                        'data' => $rankingSaidas->pluck('total')->map(fn ($v) => (int) $v)->values()->all(),
                    ],
                ],
            ]);
        }

        if ($chart === 'regiao_evolucao_distritos') {
            $movimentos = $this->movimentosPorMes('regiao_id', $igrejaId, $ano, $distritoRegiaoId, $igrejaRegiaoId);
            $datasets = [['label' => 'Região', 'data' => $movimentos['crescimento']]];
            return response()->json([
                'chart' => $chart,
                'ano' => $ano,
                'labels' => $labelsMeses,
                'datasets' => $datasets,
            ]);
        }

        if ($chart === 'regiao_entradas_saidas') {
            $entradasPorMes = array_fill(1, 12, 0);
            $saidasPorMes = array_fill(1, 12, 0);

            $entradasRows = \App\Support\MovimentacoesMembros::base()
                ->select(DB::raw('MONTH(mr.dt_recepcao) as mes'), DB::raw('COUNT(mr.id) as total'))
                ->where('mr.regiao_id', $igrejaId)
                ->whereBetween('mr.dt_recepcao', $this->ecclesiasticalDateRange($ano))
                ->when($distritoRegiaoId !== null, fn ($query) => $query->where('mr.distrito_id', $distritoRegiaoId))
                ->when($igrejaRegiaoId !== null, fn ($query) => $query->where('mr.igreja_id', $igrejaRegiaoId))
                ->groupBy(DB::raw('MONTH(mr.dt_recepcao)'))
                ->pluck('total', 'mes')
                ->toArray();
            foreach ($entradasRows as $mes => $total) {
                $entradasPorMes[(int) $mes] = (int) $total;
            }

            $saidasRows = \App\Support\MovimentacoesMembros::base()
                ->select(DB::raw('MONTH(mr.dt_exclusao) as mes'), DB::raw('COUNT(mr.id) as total'))
                ->where('mr.regiao_id', $igrejaId)
                ->whereNotNull('mr.dt_exclusao')
                ->whereBetween('mr.dt_exclusao', $this->ecclesiasticalDateRange($ano))
                ->when($distritoRegiaoId !== null, fn ($query) => $query->where('mr.distrito_id', $distritoRegiaoId))
                ->when($igrejaRegiaoId !== null, fn ($query) => $query->where('mr.igreja_id', $igrejaRegiaoId))
                ->groupBy(DB::raw('MONTH(mr.dt_exclusao)'))
                ->pluck('total', 'mes')
                ->toArray();
            foreach ($saidasRows as $mes => $total) {
                $saidasPorMes[(int) $mes] = (int) $total;
            }

            return response()->json([
                'chart' => $chart,
                'ano' => $ano,
                'labels' => $labelsMeses,
                'datasets' => [
                    ['label' => 'Entradas', 'data' => $this->mapMonthlyValuesToEcclesiasticalOrder($entradasPorMes)],
                    ['label' => 'Saidas', 'data' => $this->mapMonthlyValuesToEcclesiasticalOrder($saidasPorMes)],
                ],
            ]);
        }

        if ($chart === 'regiao_top_distritos') {
            $topDistritos = \App\Support\MembrosNaData::comCadastro($dataReferenciaMembros)
                ->join('instituicoes_instituicoes as ii', 'ii.id', '=', 'mr.distrito_id')
                ->select('ii.nome', DB::raw('COUNT(mr.id) as total'))
                ->where('mr.regiao_id', $igrejaId)
                ->when($distritoRegiaoId !== null, fn ($query) => $query->where('mr.distrito_id', $distritoRegiaoId))
                ->when($igrejaRegiaoId !== null, fn ($query) => $query->where('mr.igreja_id', $igrejaRegiaoId))
                ->groupBy('ii.nome')
                ->orderByDesc('total')
                ->limit(10)
                ->get();

            return response()->json([
                'chart' => $chart,
                'ano' => $ano,
                'labels' => $topDistritos->pluck('nome')->values()->all(),
                'datasets' => [[
                    'label' => 'Membros Ativos',
                    'data' => $topDistritos->pluck('total')->map(fn ($v) => (int) $v)->values()->all(),
                ]],
            ]);
        }

        if ($chart === 'regiao_vinculos') {
            $totaisVinculos = \App\Support\TotaisVinculos::naData('regiao', $igrejaId, $dataReferenciaMembros, $distritoRegiaoId, $igrejaRegiaoId);
            return response()->json([
                'chart' => $chart,
                'ano' => $ano,
                'labels' => ['Membros', 'Congregados', 'Visitantes'],
                'datasets' => [[
                    'label' => 'Cadastros',
                    'data' => [
                        ...$totaisVinculos,
                    ],
                ]],
            ]);
        }

        if ($chart === 'regiao_sexo_membros') {
            $sexoAgg = \App\Support\MembrosNaData::comCadastro($dataReferenciaMembros)
                ->select(
                    DB::raw("SUM(CASE WHEN mm.sexo = 'M' THEN 1 ELSE 0 END) as masculino"),
                    DB::raw("SUM(CASE WHEN mm.sexo = 'F' THEN 1 ELSE 0 END) as feminino"),
                    DB::raw("SUM(CASE WHEN mm.sexo IS NULL OR mm.sexo = '' OR mm.sexo NOT IN ('M','F') THEN 1 ELSE 0 END) as nao_informado")
                )
                ->whereRaw('mr.regiao_id' . ' = ?', [$igrejaId])
                ->when($distritoRegiaoId !== null, fn ($query) => $query->whereRaw('mr.distrito_id' . ' = ?', [$distritoRegiaoId]))
                ->when($igrejaRegiaoId !== null, fn ($query) => $query->whereRaw('mr.igreja_id' . ' = ?', [$igrejaRegiaoId]))
                ->first();

            return response()->json([
                'chart' => $chart,
                'ano' => $ano,
                'labels' => ['Masculino', 'Feminino', 'Nao informado'],
                'datasets' => [[
                    'label' => 'Membros',
                    'data' => [
                        (int) ($sexoAgg->masculino ?? 0),
                        (int) ($sexoAgg->feminino ?? 0),
                        (int) ($sexoAgg->nao_informado ?? 0),
                    ],
                ]],
            ]);
        }

        if ($chart === 'regiao_status_rol') {
            $funcoesAgg = \App\Support\MembrosNaData::comCadastro($dataReferenciaMembros)
                ->leftJoin('membresia_funcoeseclesiasticas as mfe', 'mfe.id', '=', 'mm.funcao_eclesiastica_id')
                ->select(
                    DB::raw("COALESCE(NULLIF(TRIM(mfe.descricao), ''), 'Sem função') as funcao"),
                    DB::raw('COUNT(mr.id) as total')
                )
                ->where('mr.regiao_id', $igrejaId)
                ->when($distritoRegiaoId !== null, fn ($query) => $query->where('mr.distrito_id', $distritoRegiaoId))
                ->when($igrejaRegiaoId !== null, fn ($query) => $query->where('mr.igreja_id', $igrejaRegiaoId))
                ->groupBy('mm.funcao_eclesiastica_id', 'mfe.descricao')
                ->orderByDesc('total')
                ->get();

            $labels = $funcoesAgg->pluck('funcao')->values()->all();
            $totais = $funcoesAgg->pluck('total')->map(fn ($v) => (int) $v)->values()->all();
            if (empty($labels)) {
                $labels = ['Sem dados'];
                $totais = [0];
            }

            return response()->json([
                'chart' => $chart,
                'ano' => $ano,
                'labels' => $labels,
                'datasets' => [[
                    'label' => 'Funções Eclesiásticas',
                    'data' => $totais,
                ]],
            ]);
        }

        if ($chart === 'regiao_crescimento_acumulado') {
            $entradasPorMes = array_fill(1, 12, 0);
            $saidasPorMes = array_fill(1, 12, 0);
            $crescimentoAcumulado = array_fill(1, 12, 0);

            $entradasRows = \App\Support\MovimentacoesMembros::base()
                ->select(DB::raw('MONTH(mr.dt_recepcao) as mes'), DB::raw('COUNT(mr.id) as total'))
                ->where('mr.regiao_id', $igrejaId)
                ->whereBetween('mr.dt_recepcao', $this->ecclesiasticalDateRange($ano))
                ->when($distritoRegiaoId !== null, fn ($query) => $query->where('mr.distrito_id', $distritoRegiaoId))
                ->when($igrejaRegiaoId !== null, fn ($query) => $query->where('mr.igreja_id', $igrejaRegiaoId))
                ->groupBy(DB::raw('MONTH(mr.dt_recepcao)'))
                ->pluck('total', 'mes')
                ->toArray();
            foreach ($entradasRows as $mes => $total) {
                $entradasPorMes[(int) $mes] = (int) $total;
            }

            $saidasRows = \App\Support\MovimentacoesMembros::base()
                ->select(DB::raw('MONTH(mr.dt_exclusao) as mes'), DB::raw('COUNT(mr.id) as total'))
                ->where('mr.regiao_id', $igrejaId)
                ->whereNotNull('mr.dt_exclusao')
                ->whereBetween('mr.dt_exclusao', $this->ecclesiasticalDateRange($ano))
                ->when($distritoRegiaoId !== null, fn ($query) => $query->where('mr.distrito_id', $distritoRegiaoId))
                ->when($igrejaRegiaoId !== null, fn ($query) => $query->where('mr.igreja_id', $igrejaRegiaoId))
                ->groupBy(DB::raw('MONTH(mr.dt_exclusao)'))
                ->pluck('total', 'mes')
                ->toArray();
            foreach ($saidasRows as $mes => $total) {
                $saidasPorMes[(int) $mes] = (int) $total;
            }

            $saldoAcumulado = 0;
            foreach ($this->ecclesiasticalMonthOrder() as $mes) {
                $saldoAcumulado += ((int) $entradasPorMes[$mes]) - ((int) $saidasPorMes[$mes]);
                $crescimentoAcumulado[$mes] = $saldoAcumulado;
            }

            return response()->json([
                'chart' => $chart,
                'ano' => $ano,
                'labels' => $labelsMeses,
                'datasets' => [[
                    'label' => 'Crescimento Liquido Acumulado',
                    'data' => $this->mapMonthlyValuesToEcclesiasticalOrder($crescimentoAcumulado),
                ]],
            ]);
        }

        if ($chart === 'regiao_crescimento_distritos') {
            $rankingCrescimento = \App\Support\MovimentacoesMembros::base()
                ->join('instituicoes_instituicoes as ii', 'ii.id', '=', 'mr.distrito_id')
                ->select(
                    'ii.nome',
                    DB::raw($this->ecclesiasticalNetCountSql('mr.dt_recepcao', 'mr.dt_exclusao', $ano) . ' as total')
                )
                ->where('mr.regiao_id', $igrejaId)
                ->when($distritoRegiaoId !== null, fn ($query) => $query->where('mr.distrito_id', $distritoRegiaoId))
                ->when($igrejaRegiaoId !== null, fn ($query) => $query->where('mr.igreja_id', $igrejaRegiaoId))
                ->groupBy('ii.nome')
                ->orderByDesc('total')
                ->limit(10)
                ->get();

            return response()->json([
                'chart' => $chart,
                'ano' => $ano,
                'labels' => $rankingCrescimento->pluck('nome')->values()->all(),
                'datasets' => [[
                    'label' => 'Saldo',
                    'data' => $rankingCrescimento->pluck('total')->map(fn ($v) => (int) $v)->values()->all(),
                ]],
            ]);
        }

        if ($chart === 'regiao_entradas_igrejas') {
            $rankingEntradas = \App\Support\MovimentacoesMembros::base()
                ->join('instituicoes_instituicoes as ii', 'ii.id', '=', 'mr.igreja_id')
                ->select(
                    'ii.nome',
                    DB::raw($this->ecclesiasticalCountSql('mr.dt_recepcao', $ano) . ' as total')
                )
                ->where('mr.regiao_id', $igrejaId)
                ->when($distritoRegiaoId !== null, fn ($query) => $query->where('mr.distrito_id', $distritoRegiaoId))
                ->when($igrejaRegiaoId !== null, fn ($query) => $query->where('mr.igreja_id', $igrejaRegiaoId))
                ->groupBy('ii.nome')
                ->orderByDesc('total')
                ->limit(10)
                ->get();

            return response()->json([
                'chart' => $chart,
                'ano' => $ano,
                'labels' => $rankingEntradas->pluck('nome')->values()->all(),
                'datasets' => [[
                    'label' => 'Entradas',
                    'data' => $rankingEntradas->pluck('total')->map(fn ($v) => (int) $v)->values()->all(),
                ]],
            ]);
        }

        if ($chart === 'regiao_saidas_igrejas') {
            $rankingSaidas = \App\Support\MovimentacoesMembros::base()
                ->join('instituicoes_instituicoes as ii', 'ii.id', '=', 'mr.igreja_id')
                ->select(
                    'ii.nome',
                    DB::raw($this->ecclesiasticalCountSql('mr.dt_exclusao', $ano) . ' as total')
                )
                ->where('mr.regiao_id', $igrejaId)
                ->when($distritoRegiaoId !== null, fn ($query) => $query->where('mr.distrito_id', $distritoRegiaoId))
                ->when($igrejaRegiaoId !== null, fn ($query) => $query->where('mr.igreja_id', $igrejaRegiaoId))
                ->groupBy('ii.nome')
                ->orderByDesc('total')
                ->limit(10)
                ->get();

            return response()->json([
                'chart' => $chart,
                'ano' => $ano,
                'labels' => $rankingSaidas->pluck('nome')->values()->all(),
                'datasets' => [[
                    'label' => 'Saidas',
                    'data' => $rankingSaidas->pluck('total')->map(fn ($v) => (int) $v)->values()->all(),
                ]],
            ]);
        }

        $financeiroData = $this->buildFinanceiroPorMes($igrejaId, $ano);

        return response()->json([
            'chart' => $chart,
            'ano' => $ano,
            'labels' => $labelsMeses,
            'datasets' => [
                [
                    'label' => 'Entradas (R$)',
                    'data' => array_values($financeiroData['entradas']),
                ],
                [
                    'label' => 'Saidas (R$)',
                    'data' => array_values($financeiroData['saidas']),
                ],
            ],
        ]);
    }


    public function selecionarPerfil()
    {
        // Obter o ID do usuário autenticado
        $userID = Auth::id();

        // Consultar as Instituicoes dos Usuários Autenticados
        $perfils = PerfilUser::where('user_id', $userID)
            ->join('instituicoes_instituicoes', 'instituicoes_instituicoes.id', '=', 'perfil_user.instituicao_id')
            ->join('perfils', 'perfils.id', '=', 'perfil_user.perfil_id')
            ->select(
                'instituicoes_instituicoes.id as instituicao_id',
                'instituicoes_instituicoes.nome as instituicao_nome',
                'perfils.id as perfil_id',
                'perfils.nome as perfil_nome'
            )
            ->get();

        return view('selecionarPerfil', ['perfils' => $perfils]);
    }

    public function postPerfil(Request $request)
    {
        if ($request->has('instituicao_id')) {

            $vinculo = PerfilUser::query()
                ->join('perfils', 'perfils.id', '=', 'perfil_user.perfil_id')
                ->join('instituicoes_instituicoes as i', 'i.id', '=', 'perfil_user.instituicao_id')
                ->where('perfil_user.user_id', Auth::id())
                ->where('perfil_user.instituicao_id', $request->input('instituicao_id'))
                ->where('perfil_user.perfil_id', $request->input('perfil_id'))
                ->whereNull('perfils.deleted_at')
                ->select('i.id as instituicao_id', 'i.nome as instituicao_nome', 'perfils.id as perfil_id', 'perfils.nome as perfil_nome')
                ->first();
            abort_unless($vinculo, 403, 'Perfil não vinculado ao usuário.');

            $perfil = app(IdentificaPerfilService::class)->execute(
                $vinculo->instituicao_id,
                $vinculo->instituicao_nome,
                $vinculo->perfil_id,
                $vinculo->perfil_nome,
            );

            session(['session_perfil' => $perfil]);

            return redirect()->route('dashboard');
        } else {
            return redirect()->back()->with('error', __('A seleção de um perfil é obrigatória. Por favor, selecione.'));
        }
    }

    private function sanitizeAno($value, int $anoAtual): int
    {
        $ano = (int) $value;
        if ($ano < 2000 || $ano > ($anoAtual + 1)) {
            return $anoAtual;
        }

        return $ano;
    }

    private function sanitizeSexo($value): ?string
    {
        $sexo = strtoupper(trim((string) $value));
        if ($sexo === 'M' || $sexo === 'F') {
            return $sexo;
        }

        return null;
    }

    private function sanitizeStatus($value): ?string
    {
        $status = strtoupper(trim((string) $value));
        if ($status === 'A' || $status === 'I') {
            return $status;
        }

        return null;
    }

    private function sanitizeIgrejaDistritoId($value, int $distritoId): ?int
    {
        $igrejaId = $this->idFiltroInstituicao($value, 'igreja_id');
        if ($igrejaId === null) {
            return null;
        }

        $exists = DB::table('instituicoes_instituicoes')
            ->where('instituicao_pai_id', $distritoId)
            ->where('tipo_instituicao_id', InstituicoesTipoInstituicao::IGREJA_LOCAL)
            ->where('id', $igrejaId)
            ->whereNull('deleted_at')
            ->exists();

        if (!$exists) {
            throw \Illuminate\Validation\ValidationException::withMessages(['igreja_id' => 'Igreja fora do distrito selecionado.']);
        }

        return $igrejaId;
    }

    private function sanitizeDistritoRegiaoId($value, int $regiaoId): ?int
    {
        $distritoId = $this->idFiltroInstituicao($value, 'distrito_id');
        if ($distritoId === null) {
            return null;
        }

        $exists = DB::table('instituicoes_instituicoes')
            ->where('instituicao_pai_id', $regiaoId)
            ->where('tipo_instituicao_id', InstituicoesTipoInstituicao::DISTRITO)
            ->where('id', $distritoId)
            ->whereNull('deleted_at')
            ->exists();

        if (!$exists) {
            throw \Illuminate\Validation\ValidationException::withMessages(['distrito_id' => 'Distrito fora da regiao selecionada.']);
        }

        return $distritoId;
    }

    private function sanitizeIgrejaRegiaoId($value, int $regiaoId, ?int $distritoId = null): ?int
    {
        $igrejaId = $this->idFiltroInstituicao($value, 'igreja_id');
        if ($igrejaId === null) {
            return null;
        }

        $query = DB::table('instituicoes_instituicoes as igreja')
            ->join('instituicoes_instituicoes as distrito', 'distrito.id', '=', 'igreja.instituicao_pai_id')
            ->where('distrito.instituicao_pai_id', $regiaoId)
            ->where('distrito.tipo_instituicao_id', InstituicoesTipoInstituicao::DISTRITO)
            ->where('igreja.tipo_instituicao_id', InstituicoesTipoInstituicao::IGREJA_LOCAL)
            ->whereNull('igreja.deleted_at')->whereNull('distrito.deleted_at')
            ->where('igreja.id', $igrejaId);

        if ($distritoId !== null) {
            $query->where('distrito.id', $distritoId);
        }

        if (!$query->exists()) {
            throw \Illuminate\Validation\ValidationException::withMessages(['igreja_id' => 'Igreja fora da regiao ou distrito selecionado.']);
        }

        return $igrejaId;
    }

    private function idFiltroInstituicao($value, string $campo): ?int
    {
        if ($value === null || $value === '' || $value === 'all') {
            return null;
        }
        if (!ctype_digit((string) $value) || (int) $value <= 0) {
            throw \Illuminate\Validation\ValidationException::withMessages([$campo => 'Instituicao invalida.']);
        }

        return (int) $value;
    }

    private function dataReferenciaMembros(int $ano): string
    {
        return $ano === (int) Carbon::today()->year
            ? Carbon::today()->toDateString()
            : $this->ecclesiasticalDateRange($ano)[1]->toDateString();
    }

    private function ecclesiasticalDateRange(int $ano): array
    {
        return [
            Carbon::create($ano - 1, 11, 1)->startOfDay(),
            Carbon::create($ano, 10, 31)->endOfDay(),
        ];
    }

    private function ecclesiasticalMonthOrder(): array
    {
        return [11, 12, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10];
    }

    private function ecclesiasticalMonthLabels(): array
    {
        return ['Nov', 'Dez', 'Jan', 'Fev', 'Mar', 'Abr', 'Mai', 'Jun', 'Jul', 'Ago', 'Set', 'Out'];
    }

    private function mapMonthlyValuesToEcclesiasticalOrder(array $values): array
    {
        $ordered = [];
        foreach ($this->ecclesiasticalMonthOrder() as $month) {
            $ordered[] = $values[$month] ?? 0;
        }

        return $ordered;
    }

    private function ecclesiasticalCountSql(string $column, int $ano): string
    {
        [$start, $end] = $this->ecclesiasticalDateRange($ano);
        $startSql = $start->format('Y-m-d H:i:s');
        $endSql = $end->format('Y-m-d H:i:s');

        return "SUM(CASE WHEN {$column} BETWEEN '{$startSql}' AND '{$endSql}' THEN 1 ELSE 0 END)";
    }

    private function ecclesiasticalNetCountSql(string $entradaColumn, string $saidaColumn, int $ano): string
    {
        return $this->ecclesiasticalCountSql($entradaColumn, $ano) . ' - ' . $this->ecclesiasticalCountSql($saidaColumn, $ano);
    }

    private function buildVinculoPorMes(int $igrejaId, int $ano, string $vinculo, ?string $sexo = null, ?string $status = null): array
    {
        if ($vinculo === 'M') {
            $referencia = $this->dataReferenciaMembros($ano);
            $query = \App\Support\MembrosNaData::ultimos($referencia)
                ->leftJoin('membresia_membros as mm', 'mm.id', '=', 'mr.membro_id')
                ->where('mr.igreja_id', $igrejaId);
            if ($status === 'A') {
                $query->where(fn ($q) => $q->whereNull('mr.dt_exclusao')->orWhere('mr.dt_exclusao', '>', $referencia));
            } elseif ($status === 'I') {
                $query->where('mr.dt_exclusao', '<=', $referencia);
            }
        } else {
            $query = DB::table('membresia_membros as mm')->where('mm.vinculo', $vinculo)
                ->where('mm.igreja_id', $igrejaId)->whereNull('mm.deleted_at')
                ->when($status !== null, fn ($q) => $q->where('mm.status', $status));
        }
        // This chart groups cadastros by creation month, not the total stock or reception events.
        $resultByMonth = $query->whereBetween('mm.created_at', $this->ecclesiasticalDateRange($ano))
            ->when($sexo !== null, fn ($q) => $q->where('mm.sexo', $sexo))
            ->selectRaw('MONTH(mm.created_at) as month, COUNT(*) as count')
            ->groupBy(DB::raw('MONTH(mm.created_at)'))->pluck('count', 'month');
        $fullResult = array_fill(1, 12, 0);
        foreach ($resultByMonth as $month => $count) {
            $fullResult[(int) $month] = (int) $count;
        }

        return $this->mapMonthlyValuesToEcclesiasticalOrder($fullResult);
    }

    private function evolucaoIgrejas($igrejas, int $ano, int $distritoId): array
    {
        [$inicio, $fim] = $this->ecclesiasticalDateRange($ano);
        $series = [];
        foreach ($igrejas as $igreja) {
            $series[$igreja->id] = array_fill(1, 12, 0);
        }
        foreach (['dt_recepcao' => 1, 'dt_exclusao' => -1] as $campo => $sinal) {
            $contagens = \App\Support\MovimentacoesMembros::periodo($campo, $inicio, $fim)
                ->where('mr.distrito_id', $distritoId)->whereIn('mr.igreja_id', array_keys($series))
                ->select('mr.igreja_id')->selectRaw('MONTH(mr.'.$campo.') as mes, COUNT(*) as total')
                ->groupBy('mr.igreja_id', DB::raw('MONTH(mr.'.$campo.')'))->get();
            foreach ($contagens as $contagem) {
                $series[$contagem->igreja_id][(int) $contagem->mes] += $sinal * (int) $contagem->total;
            }
        }

        return $igrejas->map(fn ($igreja) => [
            'label' => $igreja->nome,
            'data' => $this->mapMonthlyValuesToEcclesiasticalOrder($series[$igreja->id]),
        ])->values()->all();
    }

    private function movimentosPorMes(string $coluna, int $id, int $ano, ?int $distritoId = null, ?int $igrejaId = null): array
    {
        if (!in_array($coluna, ['regiao_id', 'distrito_id', 'igreja_id'], true)) {
            throw new \InvalidArgumentException('Escopo de movimentacao invalido.');
        }
        [$inicio, $fim] = $this->ecclesiasticalDateRange($ano);
        $series = [];
        foreach (['entradas' => 'dt_recepcao', 'saidas' => 'dt_exclusao'] as $nome => $campo) {
            $contagens = \App\Support\MovimentacoesMembros::periodo($campo, $inicio, $fim)
                ->where('mr.'.$coluna, $id)
                ->when($distritoId !== null, fn ($q) => $q->where('mr.distrito_id', $distritoId))
                ->when($igrejaId !== null, fn ($q) => $q->where('mr.igreja_id', $igrejaId))
                ->selectRaw('MONTH(mr.'.$campo.') as mes, COUNT(*) as total')
                ->groupBy(DB::raw('MONTH(mr.'.$campo.')'))->pluck('total', 'mes');
            $series[$nome] = array_map(fn ($mes) => (int) ($contagens[$mes] ?? 0), $this->ecclesiasticalMonthOrder());
        }
        $series['crescimento'] = array_map(fn ($entrada, $saida) => $entrada - $saida, $series['entradas'], $series['saidas']);

        return $series;
    }

    private function buildRolPorMes(int $igrejaId, int $ano): array
    {
        $entradasRolPorMes = \App\Support\MovimentacoesMembros::base()
            ->select(
                DB::raw('MONTH(dt_recepcao) as month'),
                DB::raw('COUNT(*) as count')
            )
            ->where('igreja_id', $igrejaId)
            ->whereBetween('dt_recepcao', $this->ecclesiasticalDateRange($ano))
            ->groupBy(DB::raw('MONTH(dt_recepcao)'))
            ->orderBy(DB::raw('MONTH(dt_recepcao)'))
            ->get()
            ->pluck('count', 'month')
            ->toArray();

        $saidasRolPorMes = \App\Support\MovimentacoesMembros::base()
            ->select(
                DB::raw('MONTH(dt_exclusao) as month'),
                DB::raw('COUNT(*) as count')
            )
            ->where('igreja_id', $igrejaId)
            ->whereNotNull('dt_exclusao')
            ->whereBetween('dt_exclusao', $this->ecclesiasticalDateRange($ano))
            ->groupBy(DB::raw('MONTH(dt_exclusao)'))
            ->orderBy(DB::raw('MONTH(dt_exclusao)'))
            ->get()
            ->pluck('count', 'month')
            ->toArray();

        $entradas = array_fill(1, 12, 0);
        foreach ($entradasRolPorMes as $month => $count) {
            $entradas[(int) $month] = (int) $count;
        }

        $saidas = array_fill(1, 12, 0);
        foreach ($saidasRolPorMes as $month => $count) {
            $saidas[(int) $month] = (int) $count;
        }

        $crescimento = array_fill(1, 12, 0);
        foreach ($this->ecclesiasticalMonthOrder() as $mes) {
            $crescimento[$mes] = $entradas[$mes] - $saidas[$mes];
        }

        return [
            'entradas' => $this->mapMonthlyValuesToEcclesiasticalOrder($entradas),
            'saidas' => $this->mapMonthlyValuesToEcclesiasticalOrder($saidas),
            'crescimento' => $this->mapMonthlyValuesToEcclesiasticalOrder($crescimento),
        ];
    }

    private function buildFinanceiroPorMes(int $igrejaId, int $ano): array
    {
        $entradasFinanceiroPorMes = DB::table('financeiro_lancamentos')
            ->select(
                DB::raw('MONTH(data_lancamento) as month'),
                DB::raw('SUM(valor) as total')
            )
            ->where('instituicao_id', $igrejaId)
            ->where('tipo_lancamento', FinanceiroPlanoConta::TP_ENTRADA)
            ->whereBetween('data_lancamento', $this->ecclesiasticalDateRange($ano))
            ->groupBy(DB::raw('MONTH(data_lancamento)'))
            ->orderBy(DB::raw('MONTH(data_lancamento)'))
            ->get()
            ->pluck('total', 'month')
            ->toArray();

        $saidasFinanceiroPorMes = DB::table('financeiro_lancamentos')
            ->select(
                DB::raw('MONTH(data_lancamento) as month'),
                DB::raw('SUM(valor) as total')
            )
            ->where('instituicao_id', $igrejaId)
            ->where('tipo_lancamento', FinanceiroPlanoConta::TP_SAIDA)
            ->whereBetween('data_lancamento', $this->ecclesiasticalDateRange($ano))
            ->groupBy(DB::raw('MONTH(data_lancamento)'))
            ->orderBy(DB::raw('MONTH(data_lancamento)'))
            ->get()
            ->pluck('total', 'month')
            ->toArray();

        $entradas = array_fill(1, 12, 0);
        foreach ($entradasFinanceiroPorMes as $month => $total) {
            $entradas[(int) $month] = (float) $total;
        }

        $saidas = array_fill(1, 12, 0);
        foreach ($saidasFinanceiroPorMes as $month => $total) {
            $saidas[(int) $month] = (float) $total;
        }

        return [
            'entradas' => $this->mapMonthlyValuesToEcclesiasticalOrder($entradas),
            'saidas' => $this->mapMonthlyValuesToEcclesiasticalOrder($saidas),
        ];
    }
}
