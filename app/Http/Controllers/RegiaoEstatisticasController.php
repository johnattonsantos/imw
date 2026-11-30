<?php

namespace App\Http\Controllers;

use App\Exports\MembresiaExport;
use App\Http\Controllers\Controller;
use App\Services\EstatisticaClerigosService\HistoricoNomeacoes;
use App\Services\EstatisticaClerigosService\TotalTicketMedio;
use App\Services\ServiceEstatisticas\TotalMembresiaServices;
use App\Services\ServiceRegiaoRelatorios\IdentificaDadosRegiaoRelatorioMembresiaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf as FacadePdf;
use App\Traits\Identifiable;
use Carbon\Carbon;
use Maatwebsite\Excel\Facades\Excel;
use PDF;
class RegiaoEstatisticasController extends Controller
{
    public function membrosAtivosInativos(Request $request)
    {
        $params = $request->validate([
            'periodo' => 'nullable|in:1,2,3,4,5,6',
            'nivel' => 'nullable|in:regiao,distrito,igreja',
            'referencia' => 'nullable|date_format:Y-m-d|before_or_equal:today',
        ]);
        $periodo = (int) ($params['periodo'] ?? 1);
        $nivel = $params['nivel'] ?? 'regiao';
        $referencia = Carbon::parse($params['referencia'] ?? Carbon::today()->toDateString());
        $regiao = Identifiable::fetchtSessionRegiao();
        $linhas = app(\App\Services\ServiceEstatisticas\MembrosAtivosInativosService::class)
            ->execute($regiao->id, $periodo, $nivel, $referencia);

        return view('regiao.estatisticas.membros-ativos-inativos', compact('regiao', 'periodo', 'nivel', 'referencia', 'linhas'));
    }

    protected $excel;
     public function __construct(\Maatwebsite\Excel\Exporter $excel)
    {
        $this->excel = $excel;
    }
    public function totalMembresia(Request $request)
    {
        $checkIgreja = $request->input('checkIgreja', 'distrito'); // Padrão para 'distrito' se nada for selecionado

        $dados = app(TotalMembresiaServices::class)->execute($checkIgreja);

        return view('regiao.estatisticas.totalmembresia', [
            'regiao' => $dados['regiao'],
            'dados' => $dados['resultado'],
            'totalGeral' => $dados['totalGeral'],
            'tipo' => $checkIgreja // Passa o tipo para a view
        ]);
    }



    public function estatisticaEvolucao(Request $request)
    {
        // Capturar os anos do request
        $anoinicio = (int) $request->input('anoinicio', date('Y') - 4);
        $anofinal = (int) $request->input('anofinal', date('Y'));
        $distritoId = $request->input('distrito_id', 'all');
        $igrejaId = $request->input('igreja_id', 'all');
        //$regiao_id = auth()->user()->pessoa->regiao_id;
        $regiao = Identifiable::fetchtSessionRegiao();
        $regiao_id = $regiao->id;
        $distritos = Identifiable::fetchDistritosByRegiao($regiao_id)
            ->filter(function ($instituicao) {
                return (int) ($instituicao->ativo ?? 0) === 1;
            })
            ->values();
        $igrejas = (is_numeric($distritoId) && (int) $distritoId > 0)
            ? Identifiable::fetchIgrejasByDistrito((int) $distritoId)
                ->filter(function ($instituicao) {
                    return (int) ($instituicao->ativo ?? 0) === 1;
                })
                ->values()
            : collect();
        // ===========================
        // 🔹 Criar colunas de contagem de membros por ano
        // ===========================
        $instituicoes_pais = DB::table('instituicoes_instituicoes as inst')
            ->select('inst.id', 'inst.nome as instituicao', 'inst.instituicao_pai_id')
            ->where('inst.instituicao_pai_id', $regiao_id)->where('inst.tipo_instituicao_id', 2)
            ->whereNull('inst.data_encerramento')->where('inst.ativo', 1)
            ->when(is_numeric($distritoId) && (int) $distritoId > 0, fn ($q) => $q->where('inst.id', (int) $distritoId))
            ->orderBy('inst.nome')->get()->all();
        $instituicoes_filhos = DB::table('instituicoes_instituicoes as inst')
            ->select('inst.id', 'inst.nome as instituicao', 'inst.instituicao_pai_id')
            ->whereIn('inst.instituicao_pai_id', array_column($instituicoes_pais, 'id'))
            ->where('inst.tipo_instituicao_id', 1)->whereNull('inst.data_encerramento')->where('inst.ativo', 1)
            ->when(is_numeric($igrejaId) && (int) $igrejaId > 0, fn ($q) => $q->where('inst.id', (int) $igrejaId))
            ->orderBy('inst.nome')->get()->all();

        $datas = ['total_membros' => \Carbon\Carbon::today()->toDateString()];
        for ($ano = $anoinicio; $ano <= $anofinal; $ano++) {
            $datas[$ano] = \Carbon\Carbon::create($ano, 12, 31)->min(\Carbon\Carbon::today())->toDateString();
        }
        foreach ($datas as $campo => $data) {
            foreach (['distrito_id' => $instituicoes_pais, 'igreja_id' => $instituicoes_filhos] as $coluna => $instituicoes) {
                $contagens = \App\Support\MembrosNaData::ativos($data)->where('mr.regiao_id', $regiao_id)
                    ->select('mr.'.$coluna)->selectRaw('COUNT(*) as total')->groupBy('mr.'.$coluna)
                    ->pluck('total', $coluna);
                foreach ($instituicoes as $instituicao) {
                    $instituicao->{(string) $campo} = (int) ($contagens[$instituicao->id] ?? 0);
                }
            }
        }
        return view('regiao.estatisticas.evolucao', compact(
            'instituicoes_pais',
            'instituicoes_filhos',
            'anoinicio',
            'anofinal',
            'distritos',
            'igrejas',
            'distritoId',
            'igrejaId'
        ));
    }


    public function historiconomeacoes(Request $request)
    {
        $visao = $request->input('visao');
        $data = app(HistoricoNomeacoes::class)->execute($visao);
        return view('regiao.estatisticas.estatisticanomeacoes', $data);
    }


    public function historiconomeacoesPdf(Request $request)
    {
        $visao = $request->input('visao');
        $data = app(HistoricoNomeacoes::class)->execute($visao);

        $pdf = FacadePdf::loadView('regiao.estatisticas.estatisticanomeacoes_pdf', $data)
            ->setPaper('a4', 'landscape');

        return $pdf->stream('relatorio_estatisticanomeacoes.pdf' . date('YmdHis'));
    }
    public function ticketmedio(Request $request)
    {
        $anoinicio =  $request->input('anoinicio', date('Y') - 4);
        $anofinal =  $request->input('anofinal', date('Y'));
        $data = app(TotalTicketMedio::class)->execute($anoinicio, $anofinal);
        return view('regiao.estatisticas.clerigos.estatisticaticketmedio', data: $data);
    }

    public function ticketmedioPdf(Request $request)
    {
        $anoinicio =  $request->input('anoinicio', date('Y') - 4);
        $anofinal =  $request->input('anofinal', date('Y'));
        $data = app(TotalTicketMedio::class)->execute($anoinicio, $anofinal);
        $pdf = FacadePdf::loadView('regiao.estatisticas.estatisticaticketmedio_pdf', $data)
            ->setPaper('a4', 'landscape');

        return $pdf->stream('relatorio_estatisticaticketmedio.pdf' . date('YmdHis'));
    }

    public function membresia(Request $request)
    {
        try {
            $data = app(IdentificaDadosRegiaoRelatorioMembresiaService::class)->execute($request->all());

            if ($request->ajax()) {
                return view('regiao.ajax.membresia', $data);
            }
            return view('regiao.membresia', $data);

        } catch (\Exception $e) {
            dd($e);
            return redirect()->back()->with('error', __('Não foi possível abrir a página de relatórios de membresia, escolha um vínculo: Membro, Congregado ou Visitante'));
        }
    }

    public function membresiaExportar(Request $request)
    {
        try {
            $params = $request->all();
            $regiao = Identifiable::fetchtSessionRegiao();
            $txt = 'membresia-'.$regiao->nome.'-'.Carbon::now();
            $params['regiao_nome'] = $regiao->nome;
            return Excel::download(new MembresiaExport($params), slugDoc($txt).".xlsx");
        } catch (\Exception $e) {
            dd($e);
            return redirect()->back()->with('error', __('Não foi possível abrir a página de relatórios de membresia, escolha um vínculo: Membro, Congregado ou Visitante'));
        }
    }

    public function membresiaExportarPdf(Request $request)
    {
        try {
            $regiao = Identifiable::fetchtSessionRegiao();
            $txt = 'membresia-'.$regiao->nome.'-'.Carbon::now();
            $data['regiao_nome'] = $regiao->nome;

            $data = app(IdentificaDadosRegiaoRelatorioMembresiaService::class)->exportarPdf($request->all());

            $pdf = PDF::loadView('regiao.pdf.membresia', $data)->setPaper('a4', 'landscape');
            return $pdf->stream('RELATORIO_MEMBRESIA_' . date('YmdHis') . '.pdf');
            //return Excel::download(new MembresiaExport($params), slugDoc($txt).".xlsx");
        } catch (\Exception $e) {
            dd($e);
            return redirect()->back()->with('error', __('Não foi possível abrir a página de relatórios de membresia, escolha um vínculo: Membro, Congregado ou Visitante'));
        }
    }

}
