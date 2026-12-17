<?php

namespace App\Http\Controllers;

use App\Models\EbdAluno;
use App\Models\EbdAgenda;
use App\Models\EbdClasse;
use App\Models\EbdDiario;
use App\Models\EbdLideranca;
use App\Models\EbdProfessor;
use App\Models\EbdTurma;
use App\Models\InstituicoesInstituicao;
use App\Models\InstituicoesTipoInstituicao;
use App\Traits\Identifiable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RegiaoEbdRelatorioController extends Controller
{
    use Identifiable;

    public function listaSuperintendentes(Request $request)
    {
        return $this->listaContatos($request, 'superintendentes');
    }

    public function listaProfessores(Request $request)
    {
        return $this->listaContatos($request, 'professores');
    }

    private function listaContatos(Request $request, string $tipo)
    {
        $request->validate([
            'distrito_id' => ['nullable', 'integer', 'min:1'],
            'igreja_id' => ['nullable', 'integer', 'min:1'],
            'ativo' => ['nullable', 'in:0,1'],
            'buscar' => ['nullable', 'in:1'],
        ]);
        $filters = $request->only(['distrito_id', 'igreja_id', 'ativo']);
        $filters['ativo'] = $request->has('ativo') ? (string) $request->query('ativo') : '1';
        $data = $this->resolveRegionalFilters($filters);
        abort_if(!empty($filters['distrito_id']) && $data['selectedDistritoId'] === null, 403);
        abort_if(!empty($filters['igreja_id']) && $data['selectedIgrejaId'] === null, 403);
        $data['igrejas'] = InstituicoesInstituicao::query()
            ->whereIn('instituicao_pai_id', $data['distritosIds'])
            ->where('tipo_instituicao_id', InstituicoesTipoInstituicao::IGREJA_LOCAL)
            ->where('ativo', 1)->whereNull('data_encerramento')->orderBy('nome')
            ->get(['id', 'nome', 'instituicao_pai_id']);
        $pessoas = null;
        if ($request->query('buscar') === '1') {
            $ids = $data['igrejas']->whereIn('id', $data['allowedIgrejasIds'])->pluck('id');
            $tabela = $tipo === 'superintendentes' ? 'ebd_liderancas' : 'ebd_professores';
            $pessoas = \App\Models\MembresiaMembro::query()
                ->with(['contato', 'igreja.instituicaoPai'])
                ->whereIn('igreja_id', $ids)
                // EXISTS evita repetir uma pessoa com mais de um cadastro de EBD.
                ->whereExists(function ($query) use ($tabela, $tipo, $filters) {
                    $query->selectRaw('1')->from($tabela.' as cadastro')
                        ->whereColumn('cadastro.membro_id', 'membresia_membros.id');
                    if ($tipo === 'superintendentes') {
                        $query->where('cadastro.cargo', 'superintendente');
                    }
                    if ($filters['ativo'] !== '') {
                        $query->where('cadastro.ativo', (int) $filters['ativo']);
                    }
                })
                ->orderBy('nome')->get(['id', 'nome', 'igreja_id']);
        }
        return view('regiao.relatorios.ebd.lista-contatos', array_merge($data, [
            'filters' => $filters, 'pessoas' => $pessoas,
            'titulo' => $tipo === 'superintendentes' ? 'Contato superintendentes' : 'Contato professores',
            'regiao' => Identifiable::fetchtSessionRegiao(),
        ]));
    }

    public function quantitativo(Request $request, \App\Services\EbdQuantitativoRegionalService $service)
    {
        $request->validate([
            'distrito_id' => ['nullable', 'integer', 'min:1'],
            'igreja_id' => ['nullable', 'integer', 'min:1'],
            'data_inicio' => ['nullable', 'required_with:buscar', 'date_format:Y-m-d'],
            'data_fim' => ['nullable', 'required_with:buscar', 'date_format:Y-m-d', 'after_or_equal:data_inicio'],
            'buscar' => ['nullable', 'in:1'],
        ]);
        $filters = $request->only(['distrito_id', 'igreja_id', 'data_inicio', 'data_fim']);
        $filters['data_inicio'] = $filters['data_inicio'] ?? now()->startOfMonth()->toDateString();
        $filters['data_fim'] = $filters['data_fim'] ?? now()->toDateString();
        $data = $this->resolveRegionalFilters($filters);
        // Nunca ampliar silenciosamente a busca ao receber uma instituicao de outra regiao.
        abort_if(!empty($filters['distrito_id']) && $data['selectedDistritoId'] === null, 403);
        abort_if(!empty($filters['igreja_id']) && $data['selectedIgrejaId'] === null, 403);
        $data['igrejas'] = InstituicoesInstituicao::query()
            ->whereIn('instituicao_pai_id', $data['distritosIds'])
            ->where('tipo_instituicao_id', InstituicoesTipoInstituicao::IGREJA_LOCAL)
            ->where('ativo', 1)->whereNull('data_encerramento')->orderBy('nome')
            ->get(['id', 'nome', 'instituicao_pai_id']);
        $resultado = null;
        if ($request->query('buscar') === '1') {
            $igrejas = InstituicoesInstituicao::query()
                ->join('instituicoes_instituicoes as distrito', 'distrito.id', '=', 'instituicoes_instituicoes.instituicao_pai_id')
                ->whereIn('instituicoes_instituicoes.id', $data['allowedIgrejasIds'])
                ->where('instituicoes_instituicoes.ativo', 1)
                ->orderBy('distrito.nome')->orderBy('instituicoes_instituicoes.nome')
                ->get(['instituicoes_instituicoes.id', 'instituicoes_instituicoes.nome',
                    'instituicoes_instituicoes.instituicao_pai_id', 'distrito.nome as distrito_nome']);
            $resultado = $service->gerar($igrejas, $filters['data_inicio'], $filters['data_fim']);
        }
        return view('regiao.relatorios.ebd.quantitativo', array_merge($data, [
            'filters' => $filters, 'resultado' => $resultado,
            'colunas' => $service::COLUNAS,
            'regiao' => Identifiable::fetchtSessionRegiao(),
        ]));
    }

    public function dashboard(Request $request)
    {
        $filters = [
            'distrito_id' => (int) $request->query('distrito_id', 0),
            'igreja_id' => (int) $request->query('igreja_id', 0),
        ];

        [
            'distritos' => $distritos,
            'igrejas' => $igrejas,
            'selectedDistritoId' => $selectedDistritoId,
            'selectedIgrejaId' => $selectedIgrejaId,
            'allowedIgrejasIds' => $allowedIgrejasIds,
        ] = $this->resolveRegionalFilters($filters);

        $scopeMembro = fn ($query) => $query->whereIn('igreja_id', $allowedIgrejasIds);

        $filters['distrito_id'] = $selectedDistritoId ?? '';
        $filters['igreja_id'] = $selectedIgrejaId ?? '';

        if ($allowedIgrejasIds !== []) { app(\App\Services\EbdEscolasService::class)->sincronizar($allowedIgrejasIds); }

        return view('regiao.relatorios.ebd.dashboard', [
            'distritos' => $distritos,
            'igrejas' => $igrejas,
            'filters' => $filters,
            'totalLiderancas' => EbdLideranca::whereHas('membro', $scopeMembro)->count(),
            'totalProfessores' => EbdProfessor::whereHas('membro', $scopeMembro)->count(),
            'totalAlunos' => EbdAluno::whereHas('membro', $scopeMembro)->count(),
            'totalEscolas' => \App\Models\EbdEscola::whereIn('igreja_id', $allowedIgrejasIds)->ativas()->count(),
            'totalClasses' => EbdClasse::whereIn('igreja_id', $allowedIgrejasIds)->count(),
            'totalTurmas' => EbdTurma::whereHas('classe', fn ($q) => $q->whereIn('igreja_id', $allowedIgrejasIds))->count(),
            'totalDiarios' => EbdDiario::whereHas('turma.professor.membro', $scopeMembro)->count(),
            'totalAgendas' => EbdAgenda::where(function ($query) use ($scopeMembro, $allowedIgrejasIds) {
                $query->whereNull('turma_id')
                    ->orWhereHas('turma.classe', fn ($q) => $q->whereIn('igreja_id', $allowedIgrejasIds));
            })->when(\App\Support\AcessoSrec::ativo(), fn ($query) => $query->whereNotNull('turma_id'))->count(),
        ]);
    }

    public function escolas(Request $request)
    {
        $filters = $request->only(['distrito_id', 'igreja_id']);
        $data = $this->resolveRegionalFilters($filters);
        $ids = $data['allowedIgrejasIds'];
        if ($ids !== []) { app(\App\Services\EbdEscolasService::class)->sincronizar($ids); }
        $escolas = \App\Models\EbdEscola::with(['igreja', 'congregacao'])->whereIn('igreja_id', $ids)->ativas()
            ->withCount(['classes as total_classes' => fn ($q) => $q->where('ativo', 1),
                'turmas as total_turmas' => fn ($q) => $q->where('ebd_turmas.ativo', 1)->where('ebd_classes.ativo', 1)])
            ->orderBy('igreja_id')->orderBy('id')->get();
        return view('ebd.relatorios.escolas', array_merge($data, compact('escolas', 'filters')));
    }
    public function estatisticas(Request $request)
    {
        $filters = [
            'distrito_id' => (int) $request->query('distrito_id', 0),
            'igreja_id' => (int) $request->query('igreja_id', 0),
        ];

        [
            'distritos' => $distritos,
            'igrejas' => $igrejas,
            'selectedDistritoId' => $selectedDistritoId,
            'selectedIgrejaId' => $selectedIgrejaId,
            'allowedIgrejasIds' => $allowedIgrejasIds,
        ] = $this->resolveRegionalFilters($filters);

        if ($allowedIgrejasIds !== []) {
            app(\App\Services\EbdEscolasService::class)->sincronizar($allowedIgrejasIds);
        }
        $subEbds = \App\Models\EbdEscola::query()->ativas()->whereIn('igreja_id', $allowedIgrejasIds)
            ->select('igreja_id')->selectRaw('COUNT(*) as qtd_ebds')->groupBy('igreja_id');
        $subClasses = EbdClasse::whereIn('igreja_id', $allowedIgrejasIds)->where('ativo', true)->whereHas('escola', fn ($q) => $q->ativas())
            ->select('igreja_id')->selectRaw('COUNT(*) as qtd_classes')->groupBy('igreja_id');
        $subTurmas = EbdTurma::join('ebd_classes as cl', 'cl.id', '=', 'ebd_turmas.classe_id')
            ->whereIn('cl.igreja_id', $allowedIgrejasIds)->where('ebd_turmas.ativo', 1)->where('cl.ativo', 1)->whereHas('classe.escola', fn ($q) => $q->ativas())
            ->select('cl.igreja_id')->selectRaw('COUNT(*) as qtd_turmas')->groupBy('cl.igreja_id');
        $subAlunos = DB::table('ebd_turma_alunos as ta')
            ->join('ebd_turmas as t', 't.id', '=', 'ta.turma_id')
            ->join('ebd_classes as cl', 'cl.id', '=', 't.classe_id')
            ->join('ebd_alunos as a', 'a.id', '=', 'ta.aluno_id')
            ->select('cl.igreja_id', DB::raw('COUNT(DISTINCT a.id) as qtd_alunos_ebd'))
            ->where('ta.ativo', 1)
            ->where('t.ativo', 1)
            ->where('cl.ativo', 1)
            ->where('a.ativo', 1)
            ->whereIn('cl.escola_id', \App\Models\EbdEscola::ativas()->select('id'))
            ->groupBy('cl.igreja_id');

        $dados = DB::table('instituicoes_instituicoes as distrito')
            ->join('instituicoes_instituicoes as igreja', function ($join) {
                $join->on('igreja.instituicao_pai_id', '=', 'distrito.id')
                    ->where('igreja.tipo_instituicao_id', InstituicoesTipoInstituicao::IGREJA_LOCAL)
                    ->whereNull('igreja.data_encerramento');
            })
            ->leftJoinSub($subEbds, 'se', fn ($join) => $join->on('se.igreja_id', '=', 'igreja.id'))
            ->leftJoinSub($subClasses, 'sc', fn ($join) => $join->on('sc.igreja_id', '=', 'igreja.id'))
            ->leftJoinSub($subTurmas, 'st', fn ($join) => $join->on('st.igreja_id', '=', 'igreja.id'))
            ->leftJoinSub($subAlunos, 'sa', fn ($join) => $join->on('sa.igreja_id', '=', 'igreja.id'))
            ->whereIn('igreja.id', $allowedIgrejasIds)
            ->where('distrito.tipo_instituicao_id', InstituicoesTipoInstituicao::DISTRITO)
            ->select(
                'distrito.nome as distrito',
                'igreja.nome as igreja',
                DB::raw('COALESCE(se.qtd_ebds, 0) as qtd_ebds'),
                DB::raw('COALESCE(sc.qtd_classes, 0) as qtd_classes'),
                DB::raw('COALESCE(st.qtd_turmas, 0) as qtd_turmas'),
                DB::raw('COALESCE(sa.qtd_alunos_ebd, 0) as qtd_alunos_ebd')
            )
            ->orderBy('distrito.nome')
            ->orderBy('igreja.nome')
            ->get();

        $filters['distrito_id'] = $selectedDistritoId ?? '';
        $filters['igreja_id'] = $selectedIgrejaId ?? '';

        return view('regiao.relatorios.ebd.estatisticas', [
            'dados' => $dados,
            'distritos' => $distritos,
            'igrejas' => $igrejas,
            'filters' => $filters,
            'totais' => [
                'qtd_ebds' => (int) $dados->sum('qtd_ebds'),
                'qtd_classes' => (int) $dados->sum('qtd_classes'),
                'qtd_turmas' => (int) $dados->sum('qtd_turmas'),
                'qtd_alunos_ebd' => (int) $dados->sum('qtd_alunos_ebd'),
            ],
        ]);
    }

    public function lista(Request $request)
    {
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'ativo' => (string) $request->query('ativo', ''),
            'distrito_id' => (int) $request->query('distrito_id', 0),
            'igreja_id' => (int) $request->query('igreja_id', 0),
        ];

        [
            'distritos' => $distritos,
            'igrejas' => $igrejas,
            'selectedDistritoId' => $selectedDistritoId,
            'selectedIgrejaId' => $selectedIgrejaId,
            'allowedIgrejasIds' => $allowedIgrejasIds,
        ] = $this->resolveRegionalFilters($filters);

        $classes = EbdClasse::query()
            ->join('instituicoes_instituicoes as igreja', 'igreja.id', '=', 'ebd_classes.igreja_id')
            ->leftJoin('instituicoes_instituicoes as distrito', 'distrito.id', '=', 'igreja.instituicao_pai_id')
            ->where('igreja.tipo_instituicao_id', InstituicoesTipoInstituicao::IGREJA_LOCAL)
            ->whereNull('igreja.data_encerramento')
            ->whereIn('ebd_classes.igreja_id', $allowedIgrejasIds)
            ->when($filters['q'] !== '', function ($query) use ($filters) {
                $query->where(function ($inner) use ($filters) {
                    $inner->where('ebd_classes.nome', 'like', "%{$filters['q']}%")
                        ->orWhere('ebd_classes.faixa_etaria', 'like', "%{$filters['q']}%")
                        ->orWhere('ebd_classes.descricao', 'like', "%{$filters['q']}%")
                        ->orWhere('igreja.nome', 'like', "%{$filters['q']}%")
                        ->orWhere('distrito.nome', 'like', "%{$filters['q']}%");
                });
            })
            ->when($filters['ativo'] === '1', fn ($query) => $query->where('ebd_classes.ativo', true))
            ->when($filters['ativo'] === '0', fn ($query) => $query->where('ebd_classes.ativo', false))
            ->select([
                'ebd_classes.id',
                'ebd_classes.nome',
                'ebd_classes.faixa_etaria',
                'ebd_classes.descricao',
                'ebd_classes.ativo',
                'igreja.nome as igreja_nome',
                'distrito.nome as distrito_nome',
            ])
            ->orderBy('distrito.nome')
            ->orderBy('igreja.nome')
            ->orderBy('ebd_classes.nome')
            ->get();

        $filters['distrito_id'] = $selectedDistritoId ?? '';
        $filters['igreja_id'] = $selectedIgrejaId ?? '';

        return view('regiao.relatorios.ebd.lista', compact(
            'classes',
            'distritos',
            'igrejas',
            'filters'
        ));
    }

    public function alunos(Request $request)
    {
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'ativo' => (string) $request->query('ativo', ''),
            'status_membro' => (string) $request->query('status_membro', ''),
            'vinculo' => (string) $request->query('vinculo', ''),
            'turma_id' => (string) $request->query('turma_id', ''),
            'distrito_id' => (int) $request->query('distrito_id', 0),
            'igreja_id' => (int) $request->query('igreja_id', 0),
        ];

        [
            'distritos' => $distritos,
            'igrejas' => $igrejas,
            'selectedDistritoId' => $selectedDistritoId,
            'selectedIgrejaId' => $selectedIgrejaId,
            'allowedIgrejasIds' => $allowedIgrejasIds,
        ] = $this->resolveRegionalFilters($filters);

        $scopeMembro = fn ($query) => $query->whereIn('igreja_id', $allowedIgrejasIds);

        $turmasFiltro = EbdTurma::with('classe')
            ->whereHas('classe', fn ($q) => $q->whereIn('igreja_id', $allowedIgrejasIds))
            ->orderByDesc('ano')
            ->orderBy('nome')
            ->get(['id', 'nome', 'ano', 'classe_id']);

        $alunos = EbdAluno::with(['membro.contato', 'membro.distrito', 'membro.igreja'])
            ->withCount(['turmaVinculos as total_turmas_ativas' => fn ($q) => $q->where('ativo', true)])
            ->whereHas('membro', $scopeMembro)
            ->when($filters['q'] !== '', function ($query) use ($filters) {
                $query->where(function ($inner) use ($filters) {
                    $inner
                        ->whereHas('membro', function ($m) use ($filters) {
                            $m->where('nome', 'like', "%{$filters['q']}%")
                                ->orWhere('cpf', 'like', "%{$filters['q']}%");
                        })
                        ->orWhereHas('membro.contato', function ($c) use ($filters) {
                            $c->where('telefone_preferencial', 'like', "%{$filters['q']}%")
                                ->orWhere('telefone_alternativo', 'like', "%{$filters['q']}%")
                                ->orWhere('telefone_whatsapp', 'like', "%{$filters['q']}%")
                                ->orWhere('email_preferencial', 'like', "%{$filters['q']}%")
                                ->orWhere('email_alternativo', 'like', "%{$filters['q']}%");
                        });
                });
            })
            ->when($filters['ativo'] === '1', fn ($query) => $query->where('ativo', true))
            ->when($filters['ativo'] === '0', fn ($query) => $query->where('ativo', false))
            ->when($filters['status_membro'] !== '', fn ($query) => $query->whereHas('membro', fn ($m) => $m->where('status', $filters['status_membro'])))
            ->when($filters['vinculo'] !== '', fn ($query) => $query->whereHas('membro', fn ($m) => $m->where('vinculo', $filters['vinculo'])))
            ->when($filters['turma_id'] !== '', fn ($query) => $query->whereHas('turmaVinculos', fn ($tv) => $tv->where('turma_id', $filters['turma_id'])))
            ->orderByDesc('ativo')
            ->orderByDesc('id')
            ->get();

        $filters['distrito_id'] = $selectedDistritoId ?? '';
        $filters['igreja_id'] = $selectedIgrejaId ?? '';

        return view('regiao.relatorios.ebd.alunos', compact(
            'alunos',
            'distritos',
            'igrejas',
            'turmasFiltro',
            'filters'
        ));
    }

    public function professores(Request $request)
    {
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'ativo' => (string) $request->query('ativo', ''),
            'status_membro' => (string) $request->query('status_membro', ''),
            'distrito_id' => (int) $request->query('distrito_id', 0),
            'igreja_id' => (int) $request->query('igreja_id', 0),
        ];

        [
            'distritos' => $distritos,
            'igrejas' => $igrejas,
            'selectedDistritoId' => $selectedDistritoId,
            'selectedIgrejaId' => $selectedIgrejaId,
            'allowedIgrejasIds' => $allowedIgrejasIds,
        ] = $this->resolveRegionalFilters($filters);

        $scopeMembro = fn ($query) => $query->whereIn('igreja_id', $allowedIgrejasIds);

        $professores = EbdProfessor::with(['membro.contato', 'membro.distrito', 'membro.igreja'])
            ->withCount(['turmas as total_turmas_ativas' => fn ($q) => $q->where('ativo', true)])
            ->whereHas('membro', $scopeMembro)
            ->when($filters['q'] !== '', function ($query) use ($filters) {
                $query->where(function ($inner) use ($filters) {
                    $inner
                        ->whereHas('membro', function ($m) use ($filters) {
                            $m->where('nome', 'like', "%{$filters['q']}%")
                                ->orWhere('cpf', 'like', "%{$filters['q']}%");
                        })
                        ->orWhereHas('membro.contato', function ($c) use ($filters) {
                            $c->where('telefone_preferencial', 'like', "%{$filters['q']}%")
                                ->orWhere('telefone_alternativo', 'like', "%{$filters['q']}%")
                                ->orWhere('telefone_whatsapp', 'like', "%{$filters['q']}%")
                                ->orWhere('email_preferencial', 'like', "%{$filters['q']}%")
                                ->orWhere('email_alternativo', 'like', "%{$filters['q']}%");
                        });
                });
            })
            ->when($filters['ativo'] === '1', fn ($query) => $query->where('ativo', true))
            ->when($filters['ativo'] === '0', fn ($query) => $query->where('ativo', false))
            ->when($filters['status_membro'] !== '', fn ($query) => $query->whereHas('membro', fn ($m) => $m->where('status', $filters['status_membro'])))
            ->orderByDesc('ativo')
            ->orderByDesc('id')
            ->get();

        $filters['distrito_id'] = $selectedDistritoId ?? '';
        $filters['igreja_id'] = $selectedIgrejaId ?? '';

        return view('regiao.relatorios.ebd.professores', compact(
            'professores',
            'distritos',
            'igrejas',
            'filters'
        ));
    }

    public function liderancas(Request $request)
    {
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'ativo' => (string) $request->query('ativo', ''),
            'cargo' => trim((string) $request->query('cargo', '')),
            'status_membro' => (string) $request->query('status_membro', ''),
            'distrito_id' => (int) $request->query('distrito_id', 0),
            'igreja_id' => (int) $request->query('igreja_id', 0),
        ];

        [
            'distritos' => $distritos,
            'igrejas' => $igrejas,
            'selectedDistritoId' => $selectedDistritoId,
            'selectedIgrejaId' => $selectedIgrejaId,
            'allowedIgrejasIds' => $allowedIgrejasIds,
        ] = $this->resolveRegionalFilters($filters);

        $scopeMembro = fn ($query) => $query->whereIn('igreja_id', $allowedIgrejasIds);

        $liderancas = EbdLideranca::with(['membro.contato', 'membro.distrito', 'membro.igreja'])
            ->whereHas('membro', $scopeMembro)
            ->when($filters['q'] !== '', function ($query) use ($filters) {
                $query->where(function ($inner) use ($filters) {
                    $inner
                        ->whereHas('membro', function ($m) use ($filters) {
                            $m->where('nome', 'like', "%{$filters['q']}%")
                                ->orWhere('cpf', 'like', "%{$filters['q']}%");
                        })
                        ->orWhere('cargo', 'like', "%{$filters['q']}%")
                        ->orWhereHas('membro.contato', function ($c) use ($filters) {
                            $c->where('telefone_preferencial', 'like', "%{$filters['q']}%")
                                ->orWhere('telefone_alternativo', 'like', "%{$filters['q']}%")
                                ->orWhere('telefone_whatsapp', 'like', "%{$filters['q']}%")
                                ->orWhere('email_preferencial', 'like', "%{$filters['q']}%")
                                ->orWhere('email_alternativo', 'like', "%{$filters['q']}%");
                        });
                });
            })
            ->when($filters['ativo'] === '1', fn ($query) => $query->where('ativo', true))
            ->when($filters['ativo'] === '0', fn ($query) => $query->where('ativo', false))
            ->when($filters['cargo'] !== '', fn ($query) => $query->where('cargo', 'like', "%{$filters['cargo']}%"))
            ->when($filters['status_membro'] !== '', fn ($query) => $query->whereHas('membro', fn ($m) => $m->where('status', $filters['status_membro'])))
            ->orderByDesc('ativo')
            ->orderBy('cargo')
            ->get();

        $filters['distrito_id'] = $selectedDistritoId ?? '';
        $filters['igreja_id'] = $selectedIgrejaId ?? '';

        return view('regiao.relatorios.ebd.liderancas', compact(
            'liderancas',
            'distritos',
            'igrejas',
            'filters'
        ));
    }

    public function classes(Request $request)
    {
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'ativo' => (string) $request->query('ativo', ''),
            'distrito_id' => (int) $request->query('distrito_id', 0),
            'igreja_id' => (int) $request->query('igreja_id', 0),
        ];

        [
            'distritos' => $distritos,
            'igrejas' => $igrejas,
            'selectedDistritoId' => $selectedDistritoId,
            'selectedIgrejaId' => $selectedIgrejaId,
            'allowedIgrejasIds' => $allowedIgrejasIds,
        ] = $this->resolveRegionalFilters($filters);

        $classes = EbdClasse::query()
            ->join('instituicoes_instituicoes as igreja', 'igreja.id', '=', 'ebd_classes.igreja_id')
            ->leftJoin('instituicoes_instituicoes as distrito', 'distrito.id', '=', 'igreja.instituicao_pai_id')
            ->withCount(['turmas as total_turmas_ativas' => fn ($q) => $q->where('ativo', true)])
            ->whereIn('igreja_id', $allowedIgrejasIds)
            ->when($filters['q'] !== '', function ($query) use ($filters) {
                $query->where(function ($inner) use ($filters) {
                    $inner->where('ebd_classes.nome', 'like', "%{$filters['q']}%")
                        ->orWhere('ebd_classes.faixa_etaria', 'like', "%{$filters['q']}%")
                        ->orWhere('ebd_classes.descricao', 'like', "%{$filters['q']}%")
                        ->orWhere('igreja.nome', 'like', "%{$filters['q']}%")
                        ->orWhere('distrito.nome', 'like', "%{$filters['q']}%");
                });
            })
            ->when($filters['ativo'] === '1', fn ($query) => $query->where('ebd_classes.ativo', true))
            ->when($filters['ativo'] === '0', fn ($query) => $query->where('ebd_classes.ativo', false))
            ->select([
                'ebd_classes.*',
                'igreja.nome as igreja_nome',
                'distrito.nome as distrito_nome',
            ])
            ->orderByDesc('ativo')
            ->orderBy('ebd_classes.nome')
            ->get();

        $filters['distrito_id'] = $selectedDistritoId ?? '';
        $filters['igreja_id'] = $selectedIgrejaId ?? '';

        return view('regiao.relatorios.ebd.classes', compact(
            'classes',
            'distritos',
            'igrejas',
            'filters'
        ));
    }

    public function turmas(Request $request)
    {
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'ativo' => (string) $request->query('ativo', ''),
            'ano' => trim((string) $request->query('ano', '')),
            'semestre' => trim((string) $request->query('semestre', '')),
            'classe_id' => (string) $request->query('classe_id', ''),
            'professor_id' => (string) $request->query('professor_id', ''),
            'distrito_id' => (int) $request->query('distrito_id', 0),
            'igreja_id' => (int) $request->query('igreja_id', 0),
        ];

        [
            'distritos' => $distritos,
            'igrejas' => $igrejas,
            'selectedDistritoId' => $selectedDistritoId,
            'selectedIgrejaId' => $selectedIgrejaId,
            'allowedIgrejasIds' => $allowedIgrejasIds,
        ] = $this->resolveRegionalFilters($filters);

        $scopeMembro = fn ($query) => $query->whereIn('igreja_id', $allowedIgrejasIds);

        $classesFiltro = EbdClasse::whereIn('igreja_id', $allowedIgrejasIds)
            ->orderBy('nome')
            ->get(['id', 'nome']);
        $professoresFiltro = EbdProfessor::query()
            ->with('membro')
            ->where('ativo', true)
            ->whereHas('membro', $scopeMembro)
            ->orderByDesc('id')
            ->get();
        $anosFiltro = EbdTurma::query()
            ->whereHas('classe', fn ($q) => $q->whereIn('igreja_id', $allowedIgrejasIds))
            ->select('ano')
            ->distinct()
            ->orderByDesc('ano')
            ->pluck('ano');

        $turmas = EbdTurma::query()
            ->with(['classe.igreja.instituicaoPai', 'classe.escola.congregacao', 'professor.membro.distrito', 'professor.membro.igreja'])
            ->withCount(['alunosVinculos as total_alunos_ativos' => fn ($q) => $q->where('ativo', true)])
            ->whereHas('classe', fn ($q) => $q->whereIn('igreja_id', $allowedIgrejasIds))
            ->when($filters['q'] !== '', function ($query) use ($filters) {
                $query->where('nome', 'like', "%{$filters['q']}%");
            })
            ->when($filters['classe_id'] !== '', fn ($query) => $query->where('classe_id', $filters['classe_id']))
            ->when($filters['professor_id'] !== '', fn ($query) => $query->where('professor_id', $filters['professor_id']))
            ->when($filters['ano'] !== '', fn ($query) => $query->where('ano', $filters['ano']))
            ->when($filters['semestre'] !== '', fn ($query) => $query->where('semestre', $filters['semestre']))
            ->when($filters['ativo'] === '1', fn ($query) => $query->where('ativo', true))
            ->when($filters['ativo'] === '0', fn ($query) => $query->where('ativo', false))
            ->orderByDesc('ativo')
            ->orderByDesc('ano')
            ->orderBy('nome')
            ->get();

        $filters['distrito_id'] = $selectedDistritoId ?? '';
        $filters['igreja_id'] = $selectedIgrejaId ?? '';

        return view('regiao.relatorios.ebd.turmas', compact(
            'turmas',
            'classesFiltro',
            'professoresFiltro',
            'anosFiltro',
            'distritos',
            'igrejas',
            'filters'
        ));
    }

    public function diarios(Request $request)
    {
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'turma_id' => (string) $request->query('turma_id', ''),
            'periodo_aula' => trim((string) $request->query('periodo_aula', '')),
            'data_inicio' => trim((string) $request->query('data_inicio', '')),
            'data_fim' => trim((string) $request->query('data_fim', '')),
            'distrito_id' => (int) $request->query('distrito_id', 0),
            'igreja_id' => (int) $request->query('igreja_id', 0),
        ];

        [
            'distritos' => $distritos,
            'igrejas' => $igrejas,
            'selectedDistritoId' => $selectedDistritoId,
            'selectedIgrejaId' => $selectedIgrejaId,
            'allowedIgrejasIds' => $allowedIgrejasIds,
        ] = $this->resolveRegionalFilters($filters);

        $scopeMembro = fn ($query) => $query->whereIn('igreja_id', $allowedIgrejasIds);

        $turmasFiltro = EbdTurma::whereHas('classe', fn ($q) => $q->whereIn('igreja_id', $allowedIgrejasIds))
            ->orderByDesc('ano')
            ->orderBy('nome')
            ->get(['id', 'nome', 'ano']);

        $diarios = EbdDiario::query()
            ->with(['turma.classe', 'turma.professor.membro.distrito', 'turma.professor.membro.igreja'])
            ->withCount('presencas')
            ->withCount(['presencas as total_presentes' => fn ($q) => $q->where('presente', true)])
            ->whereHas('turma.classe', fn ($q) => $q->whereIn('igreja_id', $allowedIgrejasIds))
            ->when($filters['q'] !== '', function ($query) use ($filters) {
                $query->where(function ($inner) use ($filters) {
                    $inner->where('tema_aula', 'like', "%{$filters['q']}%")
                        ->orWhere('conteudo', 'like', "%{$filters['q']}%")
                        ->orWhere('observacoes', 'like', "%{$filters['q']}%")
                        ->orWhereHas('turma', fn ($t) => $t->where('nome', 'like', "%{$filters['q']}%"))
                        ->orWhereHas('turma.classe', fn ($c) => $c->where('nome', 'like', "%{$filters['q']}%"))
                        ->orWhereHas('turma.professor.membro', fn ($m) => $m->where('nome', 'like', "%{$filters['q']}%"));
                });
            })
            ->when($filters['turma_id'] !== '', fn ($query) => $query->where('turma_id', $filters['turma_id']))
            ->when($filters['periodo_aula'] !== '', fn ($query) => $query->where('periodo_aula', $filters['periodo_aula']))
            ->when($filters['data_inicio'] !== '', fn ($query) => $query->whereDate('data_aula', '>=', $filters['data_inicio']))
            ->when($filters['data_fim'] !== '', fn ($query) => $query->whereDate('data_aula', '<=', $filters['data_fim']))
            ->orderByDesc('data_aula')
            ->orderByDesc('id')
            ->get();

        $filters['distrito_id'] = $selectedDistritoId ?? '';
        $filters['igreja_id'] = $selectedIgrejaId ?? '';

        return view('regiao.relatorios.ebd.diarios', compact(
            'diarios',
            'turmasFiltro',
            'distritos',
            'igrejas',
            'filters'
        ));
    }

    public function agendas(Request $request)
    {
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'turma_id' => (string) $request->query('turma_id', ''),
            'data_inicio' => trim((string) $request->query('data_inicio', '')),
            'data_fim' => trim((string) $request->query('data_fim', '')),
            'distrito_id' => (int) $request->query('distrito_id', 0),
            'igreja_id' => (int) $request->query('igreja_id', 0),
        ];

        [
            'distritos' => $distritos,
            'igrejas' => $igrejas,
            'selectedDistritoId' => $selectedDistritoId,
            'selectedIgrejaId' => $selectedIgrejaId,
            'allowedIgrejasIds' => $allowedIgrejasIds,
        ] = $this->resolveRegionalFilters($filters);

        $scopeMembro = fn ($query) => $query->whereIn('igreja_id', $allowedIgrejasIds);

        $turmasFiltro = EbdTurma::whereHas('classe', fn ($q) => $q->whereIn('igreja_id', $allowedIgrejasIds))
            ->orderByDesc('ano')
            ->orderBy('nome')
            ->get(['id', 'nome', 'ano']);

        $agendas = EbdAgenda::query()
            ->with(['turma.classe', 'turma.professor.membro.distrito', 'turma.professor.membro.igreja'])
            ->when(\App\Support\AcessoSrec::ativo(), fn ($query) => $query->whereNotNull('turma_id'))
            ->where(function ($query) use ($scopeMembro, $allowedIgrejasIds) {
                $query->whereNull('turma_id')
                    ->orWhereHas('turma.classe', fn ($q) => $q->whereIn('igreja_id', $allowedIgrejasIds));
            })
            ->when($filters['q'] !== '', function ($query) use ($filters) {
                $query->where(function ($inner) use ($filters) {
                    $inner->where('titulo', 'like', "%{$filters['q']}%")
                        ->orWhere('descricao', 'like', "%{$filters['q']}%")
                        ->orWhere('local', 'like', "%{$filters['q']}%")
                        ->orWhereHas('turma', fn ($t) => $t->where('nome', 'like', "%{$filters['q']}%"))
                        ->orWhereHas('turma.classe', fn ($c) => $c->where('nome', 'like', "%{$filters['q']}%"))
                        ->orWhereHas('turma.professor.membro', fn ($m) => $m->where('nome', 'like', "%{$filters['q']}%"));
                });
            })
            ->when($filters['turma_id'] !== '', fn ($query) => $query->where('turma_id', $filters['turma_id']))
            ->when($filters['data_inicio'] !== '', fn ($query) => $query->whereDate('data_inicio', '>=', $filters['data_inicio']))
            ->when($filters['data_fim'] !== '', fn ($query) => $query->whereDate('data_inicio', '<=', $filters['data_fim']))
            ->orderByDesc('data_inicio')
            ->orderByDesc('id')
            ->get();

        $filters['distrito_id'] = $selectedDistritoId ?? '';
        $filters['igreja_id'] = $selectedIgrejaId ?? '';

        return view('regiao.relatorios.ebd.agendas', compact(
            'agendas',
            'turmasFiltro',
            'distritos',
            'igrejas',
            'filters'
        ));
    }

    public function geral(Request $request)
    {
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'turma_id' => (string) $request->query('turma_id', ''),
            'classe_id' => (string) $request->query('classe_id', ''),
            'tipo_unidade' => trim((string) $request->query('tipo_unidade', '')),
            'presenca_status' => trim((string) $request->query('presenca_status', '')),
            'data_inicio' => trim((string) $request->query('data_inicio', '')),
            'data_fim' => trim((string) $request->query('data_fim', '')),
            'distrito_id' => (int) $request->query('distrito_id', 0),
            'igreja_id' => (int) $request->query('igreja_id', 0),
        ];

        [
            'distritos' => $distritos,
            'igrejas' => $igrejas,
            'selectedDistritoId' => $selectedDistritoId,
            'selectedIgrejaId' => $selectedIgrejaId,
            'allowedIgrejasIds' => $allowedIgrejasIds,
        ] = $this->resolveRegionalFilters($filters);

        $turmasFiltro = EbdTurma::query()
            ->whereHas('classe', fn ($q) => $q->whereIn('igreja_id', $allowedIgrejasIds))
            ->orderByDesc('ano')
            ->orderBy('nome')
            ->get(['id', 'nome', 'ano']);

        $classesFiltro = EbdClasse::query()
            ->whereIn('igreja_id', $allowedIgrejasIds)
            ->orderBy('nome')
            ->get(['id', 'nome']);

        $registros = DB::table('ebd_turma_alunos as ta')
            ->join('ebd_turmas as t', 't.id', '=', 'ta.turma_id')
            ->join('ebd_classes as cl', 'cl.id', '=', 't.classe_id')
            ->join('instituicoes_instituicoes as i', 'i.id', '=', 'cl.igreja_id')
            ->leftJoin('instituicoes_instituicoes as d', 'd.id', '=', 'i.instituicao_pai_id')
            ->leftJoin('congregacoes_congregacoes as c', 'c.id', '=', 't.congregacao_id')
            ->join('ebd_professores as p', 'p.id', '=', 't.professor_id')
            ->join('membresia_membros as mp', 'mp.id', '=', 'p.membro_id')
            ->join('ebd_alunos as a', 'a.id', '=', 'ta.aluno_id')
            ->join('membresia_membros as ma', 'ma.id', '=', 'a.membro_id')
            ->leftJoin('ebd_diarios as di', 'di.turma_id', '=', 't.id')
            ->leftJoin('ebd_diario_presencas as dp', function ($join) {
                $join->on('dp.diario_id', '=', 'di.id')
                    ->on('dp.aluno_id', '=', 'a.id');
            })
            ->whereIn('cl.igreja_id', $allowedIgrejasIds)
            ->whereNull('i.deleted_at')
            ->where(function ($q) {
                $q->whereNull('d.id')
                    ->orWhereNull('d.deleted_at');
            })
            ->where(function ($q) {
                $q->whereNull('c.id')
                    ->orWhereNull('c.deleted_at');
            })
            ->whereNull('ma.deleted_at')
            ->whereNull('mp.deleted_at')
            ->when($filters['q'] !== '', function ($query) use ($filters) {
                $query->where(function ($inner) use ($filters) {
                    $inner->where('cl.nome', 'like', "%{$filters['q']}%")
                        ->orWhere('t.nome', 'like', "%{$filters['q']}%")
                        ->orWhere('mp.nome', 'like', "%{$filters['q']}%")
                        ->orWhere('ma.nome', 'like', "%{$filters['q']}%")
                        ->orWhere('di.tema_aula', 'like', "%{$filters['q']}%");
                });
            })
            ->when($filters['turma_id'] !== '', fn ($query) => $query->where('t.id', $filters['turma_id']))
            ->when($filters['classe_id'] !== '', fn ($query) => $query->where('cl.id', $filters['classe_id']))
            ->when($filters['tipo_unidade'] === 'SEDE', fn ($query) => $query->whereNull('t.congregacao_id'))
            ->when($filters['tipo_unidade'] === 'CONGREGACAO', fn ($query) => $query->whereNotNull('t.congregacao_id'))
            ->when($filters['presenca_status'] === 'PRESENTE', fn ($query) => $query->where('dp.presente', 1))
            ->when($filters['presenca_status'] === 'AUSENTE', fn ($query) => $query->where('dp.presente', 0))
            ->when($filters['presenca_status'] === 'NAO_LANCADA', fn ($query) => $query->whereNull('dp.id'))
            ->when($filters['data_inicio'] !== '', fn ($query) => $query->whereDate('di.data_aula', '>=', $filters['data_inicio']))
            ->when($filters['data_fim'] !== '', fn ($query) => $query->whereDate('di.data_aula', '<=', $filters['data_fim']))
            ->select([
                'd.nome as distrito_nome',
                'i.nome as igreja_nome',
                'c.nome as congregacao_nome',
                'cl.nome as sala_nome',
                'cl.faixa_etaria as sala_faixa_etaria',
                't.nome as turma_nome',
                't.ano as turma_ano',
                't.semestre as turma_semestre',
                'mp.nome as professor_nome',
                'ma.nome as aluno_nome',
                'ma.cpf as aluno_cpf',
                'di.data_aula',
                'di.periodo_aula',
                'di.tema_aula',
                'dp.justificativa as presenca_justificativa',
                DB::raw("CASE WHEN t.congregacao_id IS NULL THEN 'SEDE' ELSE 'CONGREGACAO' END as tipo_unidade"),
                DB::raw("CASE WHEN dp.id IS NULL THEN 'NAO LANCADA' WHEN dp.presente = 1 THEN 'PRESENTE' ELSE 'AUSENTE' END as presenca_status"),
            ])
            ->orderBy('d.nome')
            ->orderBy('i.nome')
            ->orderBy('cl.nome')
            ->orderByDesc('t.ano')
            ->orderBy('t.nome')
            ->orderBy('ma.nome')
            ->orderByDesc('di.data_aula')
            ->get();

        $filters['distrito_id'] = $selectedDistritoId ?? '';
        $filters['igreja_id'] = $selectedIgrejaId ?? '';

        return view('regiao.relatorios.ebd.geral', compact(
            'registros',
            'distritos',
            'igrejas',
            'filters',
            'turmasFiltro',
            'classesFiltro'
        ));
    }

    private function resolveRegionalFilters(array $filters): array
    {
        $regiaoId = Identifiable::fetchtSessionRegiao()->id;
        $distritos = Identifiable::fetchDistritosByRegiao($regiaoId);
        $distritosIds = $distritos->pluck('id')->map(fn ($id) => (int) $id)->all();

        $selectedDistritoId = in_array((int) ($filters['distrito_id'] ?? 0), $distritosIds, true)
            ? (int) $filters['distrito_id']
            : null;

        $igrejasQuery = InstituicoesInstituicao::query()
            ->where('tipo_instituicao_id', InstituicoesTipoInstituicao::IGREJA_LOCAL)
            ->whereIn('instituicao_pai_id', $distritosIds)
            ->whereNull('data_encerramento')
            ->orderBy('nome');

        if ($selectedDistritoId !== null) {
            $igrejasQuery->where('instituicao_pai_id', $selectedDistritoId);
        }

        $igrejas = $igrejasQuery->get(['id', 'nome', 'instituicao_pai_id']);
        $igrejasIds = $igrejas->pluck('id')->map(fn ($id) => (int) $id)->all();

        $selectedIgrejaId = in_array((int) ($filters['igreja_id'] ?? 0), $igrejasIds, true)
            ? (int) $filters['igreja_id']
            : null;

        $allowedIgrejasIds = $selectedIgrejaId !== null ? [$selectedIgrejaId] : $igrejasIds;

        return compact(
            'distritos',
            'distritosIds',
            'selectedDistritoId',
            'igrejas',
            'igrejasIds',
            'selectedIgrejaId',
            'allowedIgrejasIds'
        );
    }
}
