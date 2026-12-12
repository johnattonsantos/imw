<?php

namespace App\Http\Controllers;

use App\Services\ServiceIgrejas\CnpjIgreja;
use App\Services\ServiceIgrejas\ContaBancariaIgreja;
use App\Services\ServiceIgrejas\ContatoIgreja;
use App\Services\ServiceIgrejas\GetEstatisticaAnoEclesiasticoTodosService;
use App\Services\ServiceIgrejas\Igrejas;
use App\Services\ServiceRegiaoRelatorios\EstatisticaEscolaridadeService;
use App\Services\ServiceRegiaoRelatorios\EstatisticaEstadoCivilService;
use App\Services\ServiceRegiaoRelatorios\EstatisticaGeneroPorcentagemService;
use App\Services\ServiceRegiaoRelatorios\EstatisticaGeneroService;
use App\Services\ServiceRegiaoRelatorios\EstatisticasGceuService;
use App\Services\ServiceRegiaoRelatorios\AspirantesIgrejasService;
use App\Services\ServiceRegiaoRelatorios\AcompanhamentoValidacoesService;
use App\Services\ServiceRegiaoRelatorios\EstatisticaTotalMembrosService;
use App\Services\ServiceRegiaoRelatorios\LancamentoIgrejasService;
use App\Services\ServiceRegiaoRelatorios\LivroRazaoGeralService;
use App\Services\ServiceRegiaoRelatorios\FinanceiroPorCategoriaService;
use App\Services\ServiceRegiaoRelatorios\IgrejasPorClerigosService;
use App\Services\ServiceRegiaoRelatorios\IgrejasPorPastoresService;
use App\Services\ServiceRegiaoRelatorios\MapaoRegionalService;
use App\Services\ServiceRegiaoRelatorios\MembrosMinisterioService;
use App\Services\ServiceRegiaoRelatorios\OrcamentoService;
use App\Services\ServiceRegiaoRelatorios\PerfilMembrosExcluidosService;
use App\Services\ServiceRegiaoRelatorios\PerfilMembrosRecebidosService;
use App\Services\ServiceRegiaoRelatorios\QuantidadeMembrosService;
use App\Services\ServiceRegiaoRelatorios\SaldoIgrejasService;
use App\Services\ServiceRegiaoRelatorios\VariacaoFinanceiraService;
use App\Services\ServiceRelatorio\IdentificaDadosRelatorioCongregadosService;
use App\Services\ServiceRelatorio\IdentificaDadosRelatorioConjugesHierarquiaService;
use App\Services\ServiceRelatorioClerigoPrebendas\ClerigoAniversariantes;
use App\Services\ServiceRelatorioClerigoPrebendas\ClerigoCategorias;
use App\Services\ServiceRelatorioClerigoPrebendas\ClerigoDados;
use App\Services\ServiceRelatorioClerigoPrebendas\ClerigoEsposas;
use App\Services\ServiceRelatorioClerigoPrebendas\ClerigoStatus;
use App\Services\ServiceRelatorioClerigoPrebendas\ClerigoVinculos;
use App\Traits\Identifiable;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf as FacadePdf;

class RegiaoRelatorioController extends Controller
{
    //Membresia
    public function mapao(Request $request)
    {
        $data = app(MapaoRegionalService::class)->execute();

        return view('regiao.relatorios.mapao', $data);
    }

    public function membrosministerio(Request $request)
    {
        $dataInicial = $request->input('data_inicial');
        $dataFinal = $request->input('data_final');
        $periodoAnos = $request->input('periodo_anos');
        $tipo = 'M';
        $distritoId = $request->input('distrito');

        $data = app(MembrosMinisterioService::class)->execute($dataInicial, $dataFinal, $tipo, $distritoId, $periodoAnos);
        return view('regiao.relatorios.membrosministerio', $data);
    }

    public function membrosministerioPdf(Request $request)
    {
        $dataInicial = $request->input('dt_inicial', $request->input('data_inicial'));
        $dataFinal = $request->input('dt_final', $request->input('data_final'));
        $periodoAnos = $request->input('periodo_anos');
        $tipo = 'M';
        $distritoId = $request->input('distrito');

        $data = app(MembrosMinisterioService::class)->execute($dataInicial, $dataFinal, $tipo, $distritoId, $periodoAnos);

        $pdf = FacadePdf::loadView('regiao.relatorios.membrosministerio_pdf', $data)
            ->setPaper('a4', 'landscape');

        return $pdf->stream('relatorio_membrosministerio.pdf' . date('YmdHis'));
    }


    public function quantidademembros(Request $request)
    {
        $dataInicial = $request->input('data_inicial');
        $dataFinal = $request->input('data_final');
        $periodoAnos = $request->input('periodo_anos');
        $distritoId = $request->input('distrito');

        $data = app(QuantidadeMembrosService::class)->execute($dataInicial, $dataFinal, $distritoId, $periodoAnos);
        return view('regiao.relatorios.quantidademembros', $data);
    }

    public function quantidademembrosPdf(Request $request)
    {
        $dataInicial = $request->input('data_inicial');
        $dataFinal = $request->input('data_final');
        $periodoAnos = $request->input('periodo_anos');
        $distritoId = $request->input('distrito');

        $data = app(QuantidadeMembrosService::class)->execute($dataInicial, $dataFinal, $distritoId, $periodoAnos);
        $pdf = FacadePdf::loadView('regiao.relatorios.quantidademembros_pdf', $data)
            ->setPaper('a4', 'landscape');

        return $pdf->stream('relatorio_quantidademembros.pdf' . date('YmdHis'));
    }

    public function esposasDePastores()
    {
        try {
            $regiaoId = Identifiable::fetchtSessionRegiao()->id;

            $esposas = \Illuminate\Support\Facades\DB::table('pessoas_pessoas as pp')
                ->join('pessoas_dependentes as pd', 'pd.pessoa_id', '=', 'pp.id')
                ->leftJoin('instituicoes_instituicoes as igreja', 'igreja.id', '=', 'pp.igreja_id')
                ->leftJoin('instituicoes_instituicoes as distrito', 'distrito.id', '=', 'pp.distrito_id')
                ->select(
                    'distrito.nome as distrito_nome',
                    'igreja.nome as igreja_nome',
                    'pd.nome as esposa_nome',
                    'pd.data_nascimento as esposa_data_nascimento',
                    'pp.nome as pastor_nome',
                    'pp.telefone_preferencial as pastor_telefone'
                )
                ->where('pp.regiao_id', $regiaoId)
                ->whereIn('pp.situacao_id', [1, 4, 8])
                ->where('pd.parentesco', 'Cônjuge')
                ->orderBy('distrito.nome')
                ->orderBy('igreja.nome')
                ->orderBy('pd.nome')
                ->get();

            return view('relatorios.esposas-de-pastores', compact('esposas'));
        } catch (\Exception $e) {
            return redirect()->back()->with('error', __('Não foi possível abrir a página de relatórios de esposas de pastores'));
        }
    }


    public function estatisticagenero(Request $request)
    {
        $dataInicial = $request->input('data_inicial');
        $dataFinal = $request->input('data_final');
        $periodoAnos = $request->input('periodo_anos');
        $tipo = 'M';
        $distritoId = $request->input('distrito');

        $data = app(EstatisticaGeneroService::class)->execute($dataInicial, $dataFinal, $tipo, $distritoId, $periodoAnos);
        return view('regiao.relatorios.estatisticagenero', $data);
    }

    public function estatisticageneroPdf(Request $request)
    {
        $dataInicial = $request->input('data_inicial');
        $dataFinal = $request->input('data_final');
        $periodoAnos = $request->input('periodo_anos');
        $tipo = 'M';
        $distritoId = $request->input('distrito');

        $data = app(EstatisticaGeneroService::class)->execute($dataInicial, $dataFinal, $tipo, $distritoId, $periodoAnos);

        $pdf = FacadePdf::loadView('regiao.relatorios.estatisticagenero_pdf', $data)
            ->setPaper('a4', 'landscape');

        return $pdf->stream('relatorio_estatisticagenero.pdf' . date('YmdHis'));
    }

    public function estatisticasGceu(Request $request)
    {
        $data = app(EstatisticasGceuService::class)->execute(
            $request->input('distrito_id'),
            $request->input('igreja_id')
        );

        return view('regiao.relatorios.estatisticas-gceu', $data);
    }

    public function conjuges()
    {
        $data = app(IdentificaDadosRelatorioConjugesHierarquiaService::class)->executeRegiao();

        return view('relatorios.conjuges-hierarquia', $data + [
            'breadcrumbGrupo' => 'Relatórios Regionais',
        ]);
    }

    public function congregados()
    {
        $data = app(IdentificaDadosRelatorioCongregadosService::class)->executeRegiao();

        return view('relatorios.congregados', $data);
    }

    public function acompanhamentoValidacoes()
    {
        $data = app(AcompanhamentoValidacoesService::class)->execute();

        return view('regiao.relatorios.acompanhamento-validacoes', $data);
    }

    public function perfilMembrosRecebidos(Request $request)
    {
        $request->merge([
            'data_inicial' => $request->input('data_inicial') ?: now()->startOfYear()->toDateString(),
            'data_final' => $request->input('data_final') ?: now()->toDateString(),
        ]);

        $validated = $request->validate([
            'data_inicial' => ['required', 'date'],
            'data_final' => ['required', 'date', 'after_or_equal:data_inicial'],
        ], [
            'data_final.after_or_equal' => 'A data final deve ser igual ou posterior à data inicial.',
        ]);

        $dataInicial = $validated['data_inicial'];
        $dataFinal = $validated['data_final'];
        $data = app(PerfilMembrosRecebidosService::class)->execute($dataInicial, $dataFinal);

        return view('regiao.relatorios.perfil-membros-recebidos', $data);
    }

    public function perfilMembrosExcluidos(Request $request)
    {
        $request->merge([
            'data_inicial' => $request->input('data_inicial') ?: now()->startOfYear()->toDateString(),
            'data_final' => $request->input('data_final') ?: now()->toDateString(),
        ]);

        $validated = $request->validate([
            'data_inicial' => ['required', 'date'],
            'data_final' => ['required', 'date', 'after_or_equal:data_inicial'],
        ], [
            'data_final.after_or_equal' => 'A data final deve ser igual ou posterior à data inicial.',
        ]);

        $data = app(PerfilMembrosExcluidosService::class)->execute(
            $validated['data_inicial'],
            $validated['data_final']
        );

        return view('regiao.relatorios.perfil-membros-excluidos', $data);
    }

    //Escorlaridade
    public function estatisticaescolaridade(Request $request)
    {

        $distritoId = $request->input('distrito');


        $data = app(EstatisticaEscolaridadeService::class)->execute($distritoId);


        return view('regiao.estatisticas.estatisticaescolaridade', $data);
    }

    public function estatisticaescolaridadePdf(Request $request)
    {
        $distritoId = $request->input('distrito');
        $data = app(EstatisticaEscolaridadeService::class)->execute($distritoId);

        $pdf = FacadePdf::loadView('regiao.estatisticas.estatisticaescolaridade_pdf', $data)
            ->setPaper('a4', 'landscape');

        return $pdf->stream('relatorio_estatisticaescolaridade.pdf' . date('YmdHis'));
    }
    public function estatisticaestadocivil(Request $request)
    {

        $distritoId = $request->input('distrito');
        $vinculo = $request->input('vinculo');


        $data = app(EstatisticaEstadoCivilService::class)->execute($distritoId, $vinculo);


        return view('regiao.estatisticas.estatisticaestadocivil', $data);
    }

    public function estatisticaestadocivilPdf(Request $request)
    {
        $distritoId = $request->input('distrito');
        $vinculo = $request->input('vinculo');


        $data = app(EstatisticaEstadoCivilService::class)->execute($distritoId, $vinculo);

        $pdf = FacadePdf::loadView('regiao.estatisticas.estatisticaestadocivil_pdf', $data)
            ->setPaper('a4', 'landscape');

        return $pdf->stream('relatorio_estatisticaestadocivil.pdf' . date('YmdHis'));
    }
    public function estatisticageneroporcentagem(Request $request)
    {

        $distritoId = $request->input('distrito');


        $data = app(EstatisticaGeneroPorcentagemService::class)->execute($distritoId );


        return view('regiao.estatisticas.estatisticagenero', $data);
    }

    public function estatisticageneroporcentagemPdf(Request $request)
    {
        $distritoId = $request->input('distrito');


        $data = app(EstatisticaGeneroPorcentagemService::class)->execute($distritoId);

        $pdf = FacadePdf::loadView('regiao.estatisticas.estatisticagenero_pdf', $data)
            ->setPaper('a4', 'landscape');

        return $pdf->stream('relatorio_estatisticageneroporcentagem.pdf' . date('YmdHis'));
    }
    public function estatisticatotalmembros(Request $request)
    {
        $regiaoId = $request->input('regiao');

        $data = app(EstatisticaTotalMembrosService::class)->execute($regiaoId);
        return view('regiao.estatisticas.estatisticatotalmembros', $data);
    }

    public function estatisticatotalmembrosPdf(Request $request)
    {
        $regiaoId = $request->input('regiao');
        $data = app(EstatisticaTotalMembrosService::class)->execute($regiaoId);

        $pdf = FacadePdf::loadView('regiao.estatisticas.estatisticatotalmembros_pdf', $data)
            ->setPaper('a4', 'landscape');

        return $pdf->stream('relatorio_quantidademembros.pdf' . date('YmdHis'));
    }


    //Financeiro
    public function lancamentodasigrejas(Request $request)
    {
        $dt = $request->input('dtano');
        $igrejaId = $request->input('igreja_id');
        $regiao = Identifiable::fetchtSessionRegiao();

        $data = app(LancamentoIgrejasService::class)->execute($dt, $igrejaId, $regiao);
        return view('regiao.relatorios.lancamentodasigrejas', $data);
    }


    public function variacaofinanceira(Request $request)
    {
        $dataInicial = $request->input('dt_inicial');
        $dataFinal = $request->input('dt_final');
        $distritoId = $request->input('distrito');

        $data = app(VariacaoFinanceiraService::class)->execute($dataInicial, $dataFinal, $distritoId);

        return view('regiao.relatorios.variacaofinanceira', $data);
    }

    public function variacaofinanceiraPdf(Request $request)
    {

        $dataInicial = $request->input('dt_inicial');
        $dataFinal = $request->input('dt_final');
        $distritoId = $request->input('distrito');

        $data = app(VariacaoFinanceiraService::class)->execute($dataInicial, $dataFinal, $distritoId);

        $pdf = FacadePdf::loadView('regiao.relatorios.variacaofinanceira_pdf', $data)
            ->setPaper('a4', 'landscape');

        return $pdf->stream('relatorio_variacaofinanceira.pdf' . date('YmdHis'));
    }

    public function orcamento(Request $request)
    {
        $dt = $request->input('dtano');
        $distritoId = $request->input('distrito');

        $data = app(OrcamentoService::class)->execute($dt, $distritoId);
        return view('regiao.relatorios.orcamento', $data);
    }

    public function orcamentoPdf(Request $request)
    {
        $dt = $request->input('dtano');
        $distritoId = $request->input('distrito');

        $data = app(OrcamentoService::class)->execute($dt, $distritoId);

        $pdf = FacadePdf::loadView('regiao.relatorios.orcamento_pdf', $data)
            ->setPaper('a4', 'landscape');

        return $pdf->stream('relatorio_orcamento.pdf' . date('YmdHis'));
    }


    public function livrorazaogeral(Request $request)
    {
        $dataInicial = $request->input('dt_inicial');
        $dataFinal = $request->input('dt_final');
        $distrtoId = $request->input('distrito');
        $igrejaId = $request->input('igreja');

        $data = app(LivroRazaoGeralService::class)->execute($dataInicial, $dataFinal, $distrtoId, $igrejaId);

        return view('regiao.relatorios.livrorazaogeral', $data);
    }

    public function livrorazaogeralPdf(Request $request)
    {
        $dataInicial = $request->input('dt_inicial');
        $dataFinal = $request->input('dt_final');
        $distritoId = $request->input('distrito');
        $igrejaId = $request->input('igreja');

        $data = app(LivroRazaoGeralService::class)->execute($dataInicial, $dataFinal, $distritoId, $igrejaId);

        $pdf = FacadePdf::loadView('regiao.relatorios.livrorazaogeral_pdf', $data)
            ->setPaper('a4', 'landscape');

        return $pdf->stream('relatorio_livrorazaogeral.pdf' . date('YmdHis'));
    }

    public function saldodasigrejas(Request $request)
    {
        $dt = $request->input('dt');
        $distrtoId = $request->input('distrito');
        $data = app(SaldoIgrejasService::class)->execute($dt, $distrtoId);
        return view('regiao.relatorios.saldodasigrejas', $data);
    }

    public function saldodasigrejasPdf(Request $request)
    {
        $dt = $request->input('dt');
        $distrtoId = $request->input('distrito');

        $data = app(SaldoIgrejasService::class)->execute($dt, $distrtoId);

        $pdf = FacadePdf::loadView('regiao.relatorios.saldodasigrejas_pdf', $data)
            ->setPaper('a4', 'landscape');

        return $pdf->stream('relatorio_saldodasigrejas.pdf' . date('YmdHis'));
    }

    public function lancamentodasigrejasPdf(Request $request)
    {

        $dt = $request->input('dtano');
        $igrejaId = $request->input('igreja_id');
        $regiao = Identifiable::fetchtSessionRegiao();

        $data = app(LancamentoIgrejasService::class)->execute($dt, $igrejaId, $regiao);

        $pdf = FacadePdf::loadView('regiao.relatorios.lancamentodasigrejas_pdf', $data)
            ->setPaper('a4', 'landscape');

        return $pdf->stream('relatorio_lancamentodasigrejas.pdf' . date('YmdHis'));
    }

    public function clerigoAniversariante(Request $request)
    {
        $data = app(ClerigoAniversariantes::class)->execute($request->all());
        return view('regiao.relatorios.clerigos-prebendas.clerigos-aniversariantes', $data);
    }

    public function clerigoEsposa(Request $request)
    {
        $data = app(ClerigoEsposas::class)->execute($request->all());
        return view('regiao.relatorios.clerigos-prebendas.clerigos-esposas', $data);
    }

    public function clerigoDados(Request $request)
    {
        $data = app(ClerigoDados::class)->execute($request->all());
        return view('regiao.relatorios.clerigos-prebendas.clerigos-dados', $data);
    }

    public function clerigoCategoria(Request $request)
    {
        $data = app(ClerigoCategorias::class)->execute($request->all());
        return view('regiao.relatorios.clerigos-prebendas.clerigos-categorias', $data);
    }

    public function clerigoStatus(Request $request)
    {
        $data = app(ClerigoStatus::class)->execute($request->all());
        return view('regiao.relatorios.clerigos-prebendas.clerigos-status', $data);
    }

    public function clerigoVinculos(Request $request)
    {
        $data = app(ClerigoVinculos::class)->execute($request->all());
        return view('regiao.relatorios.clerigos-prebendas.clerigos-vinculos', $data);
    }

    public function CongregacaoPorIgreja(Request $request){
        $data = app(Igrejas::class)->execute($request->all());
        return view('regiao.relatorios.igreja.congregacoes-por-igreja', $data);
    }

    public function AspirantePorIgreja(Request $request)
    {
        $data = app(AspirantesIgrejasService::class)->execute($request->all());
        return view('regiao.relatorios.igreja.aspirantes', $data);
    }

    public function cnpjIgreja(Request $request)
    {
        $data = app(CnpjIgreja::class)->execute($request->all());

        return view('regiao.relatorios.igreja.cnpj-igrejas', $data);
    }

    public function contatoIgreja(Request $request)
    {
        $data = app(ContatoIgreja::class)->execute($request->all());
        return view('regiao.relatorios.igreja.contato-igrejas', $data);
    }

    public function ContaBancariaIgreja(Request $request)
    {
        $data = app(ContaBancariaIgreja::class)->execute($request->all());
        return view('regiao.relatorios.igreja.conta-bancaria-igrejas', $data);
    }

    public function igrejasPorPastores(Request $request)
    {
        $data = app(IgrejasPorPastoresService::class)->execute($request->all());
        return view('regiao.relatorios.igreja.igrejas-por-pastores', $data);
    }

    public function igrejasPorClerigos(Request $request)
    {
        $data = app(IgrejasPorClerigosService::class)->execute($request->all());
        return view('regiao.relatorios.igreja.igrejas-por-clerigos', $data);
    }

    public function clerigoPorIgreja(Request $request)
    {
        $data = app(IgrejasPorClerigosService::class)->execute($request->all());
        return view('regiao.relatorios.igreja.clerigo-por-igreja', $data);
    }

    public function anoEclesiastico(Request $request)
    {
        $dataInicial = isset($request->data_inicial) ? formatDate($request->data_inicial) : '';
        $dataFinal = isset($request->data_final) ? formatDate($request->data_final) : '';
        $data['membresias'] = app(GetEstatisticaAnoEclesiasticoTodosService::class)->execute($request->all());
        $data['titulo'] = "IMW - RELATÓRIO MAPA ESTATÍSTICO DE MEMBROS - DE $dataInicial ATÉ  $dataFinal";
        return view('regiao.relatorios.igreja.membresias', $data);
    }

    public function financeiroPorCategoria(Request $request)
    {
        // Preserva links mensais gerados antes de separar os dois relatorios.
        if ((!$request->has('dt_inicial') && $request->filled('mes_inicial'))
            || (!$request->has('dt_final') && $request->filled('mes_final'))) {
            $request->validate([
                'mes_inicial' => ['nullable', 'date_format:Y-m'],
                'mes_final' => ['nullable', 'date_format:Y-m'],
            ]);
            if (!$request->has('dt_inicial') && $request->filled('mes_inicial')) {
                $request->merge(['dt_inicial' => \Carbon\Carbon::createFromFormat('!Y-m', $request->input('mes_inicial'))->startOfMonth()->toDateString()]);
            }
            if (!$request->has('dt_final') && $request->filled('mes_final')) {
                $request->merge(['dt_final' => \Carbon\Carbon::createFromFormat('!Y-m', $request->input('mes_final'))->endOfMonth()->toDateString()]);
            }
        }
        if ($request->hasAny(['categoria', 'dt_inicial', 'dt_final'])) {
            $request->validate([
                'categoria' => ['required', 'integer', 'exists:financeiro_plano_contas_categoria,id'],
                'dt_inicial' => ['required', 'date_format:Y-m-d'],
                'dt_final' => ['required', 'date_format:Y-m-d', 'after_or_equal:dt_inicial'],
            ]);
        }
        $data = app(FinanceiroPorCategoriaService::class)->execute(
            $request->input('dt_inicial'), $request->input('dt_final'), $request->input('categoria')
        );
        return view('regiao.relatorios.financeiro-por-categotia', $data);
    }

    public function investimentoClerigo(Request $request)
    {
        // O seletor exibe MM/AAAA; a consulta continua recebendo o mes canonico AAAA-MM.
        foreach (['mes_inicial', 'mes_final'] as $campo) {
            $valor = $request->input($campo);
            if (is_string($valor) && preg_match('~^(0[1-9]|1[0-2])/([0-9]{4})$~', trim($valor), $partes)) {
                $request->merge([$campo => $partes[2].'-'.$partes[1]]);
            }
        }
        // Links anteriores com datas continuam abrindo o periodo mensal correspondente.
        foreach (['mes_inicial' => 'dt_inicial', 'mes_final' => 'dt_final'] as $mes => $data) {
            if (!$request->has($mes) && $request->filled($data)) {
                $valor = $request->input($data);
                $request->merge([$mes => is_string($valor) ? substr($valor, 0, 7) : $valor]);
            }
        }
        if ($request->hasAny(['mes_inicial', 'mes_final'])) {
            $request->validate([
                'mes_inicial' => ['required', 'date_format:Y-m'],
                'mes_final' => ['required', 'date_format:Y-m', 'after_or_equal:mes_inicial'],
            ]);
        }
        $dataInicial = $request->input('mes_inicial');
        $dataFinal = $request->input('mes_final');
        $data = app(\App\Services\ServiceRegiaoRelatorios\InvestimentoClerigoService::class)->execute($dataInicial, $dataFinal);
        return view('regiao.relatorios.investimento-clerigo', $data);
    }
}
