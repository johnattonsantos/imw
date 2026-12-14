<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class EbdQuantitativoRegionalService
{
    public const COLUNAS = [
        'ebds' => 'EBDs',
        'alunos' => 'Alunos',
        'superintendentes' => 'Superintendentes',
        'secretarias' => 'Secretárias',
        'professores' => 'Professores',
        'presencas' => 'Presenças',
        'ausencias' => 'Ausências',
        'agendas' => 'Agenda',
    ];

    public function gerar(Collection $igrejas, string $inicio, string $fim): array
    {
        $ids = $igrejas->pluck('id')->all();
        $contagens = [];
        if ($ids !== []) {
            $contagens['congregacoes'] = DB::table('congregacoes_congregacoes')
                ->whereIn('instituicao_id', $ids)->where('ativo', 1)
                ->whereNull('deleted_at')->whereNull('data_extincao')
                ->selectRaw('instituicao_id as igreja_id, COUNT(*) as total')
                ->groupBy('instituicao_id')->get()->keyBy('igreja_id');

            foreach (['alunos' => 'ebd_alunos', 'professores' => 'ebd_professores',
                'superintendentes' => 'ebd_liderancas', 'secretarias' => 'ebd_liderancas'] as $campo => $tabela) {
                $query = DB::table($tabela.' as cadastro')
                    ->join('membresia_membros as membro', 'membro.id', '=', 'cadastro.membro_id')
                    ->whereIn('membro.igreja_id', $ids)->whereNull('membro.deleted_at')
                    ->where('cadastro.ativo', 1);
                if ($tabela === 'ebd_liderancas') {
                    $query->where('cadastro.cargo', $campo === 'superintendentes' ? 'superintendente' : 'secretario');
                }
                // Uma pessoa com mais de um cadastro ou turma conta uma vez por igreja.
                $contagens[$campo] = $query->selectRaw('membro.igreja_id, COUNT(DISTINCT membro.id) as total')
                    ->groupBy('membro.igreja_id')->get()->keyBy('igreja_id');
            }

            $contagens['frequencia'] = DB::table('ebd_diario_presencas as presenca')
                ->join('ebd_diarios as diario', 'diario.id', '=', 'presenca.diario_id')
                ->join('ebd_turmas as turma', 'turma.id', '=', 'diario.turma_id')
                ->join('ebd_classes as classe', 'classe.id', '=', 'turma.classe_id')
                ->whereIn('classe.igreja_id', $ids)
                ->where('diario.data_aula', '>=', $inicio)
                ->where('diario.data_aula', '<', Carbon::parse($fim)->addDay()->toDateString())
                ->selectRaw('classe.igreja_id, SUM(CASE WHEN presenca.presente = 1 THEN 1 ELSE 0 END) as presencas,
                    SUM(CASE WHEN presenca.presente = 0 THEN 1 ELSE 0 END) as ausencias')
                ->groupBy('classe.igreja_id')->get()->keyBy('igreja_id');

            // Sem turma, a agenda nao possui uma instituicao identificavel no modelo atual.
            $contagens['agendas'] = DB::table('ebd_agendas as agenda')
                ->join('ebd_turmas as turma', 'turma.id', '=', 'agenda.turma_id')
                ->join('ebd_classes as classe', 'classe.id', '=', 'turma.classe_id')
                ->whereIn('classe.igreja_id', $ids)
                ->where('agenda.data_inicio', '>=', $inicio)
                ->where('agenda.data_inicio', '<', Carbon::parse($fim)->addDay()->toDateString())
                ->selectRaw('classe.igreja_id, COUNT(DISTINCT agenda.id) as total')
                ->groupBy('classe.igreja_id')->get()->keyBy('igreja_id');
        }

        $dados = $igrejas->map(function ($igreja) use ($contagens) {
            $linha = [
                'distrito_id' => $igreja->instituicao_pai_id,
                'distrito' => $igreja->distrito_nome,
                'igreja' => $igreja->nome,
            ];
            foreach (self::COLUNAS as $campo => $titulo) {
                if ($campo === 'ebds') {
                    // Cada igreja e congregacao ativa representa uma EBD, nao cada turma.
                    $linha[$campo] = 1 + (int) ($contagens['congregacoes'][$igreja->id]->total ?? 0);
                } elseif (in_array($campo, ['presencas', 'ausencias'], true)) {
                    $linha[$campo] = (int) ($contagens['frequencia'][$igreja->id]->{$campo} ?? 0);
                } else {
                    $linha[$campo] = (int) ($contagens[$campo][$igreja->id]->total ?? 0);
                }
            }
            return $linha;
        });

        $porDistrito = $dados->groupBy('distrito_id')->map(fn ($linhas) => array_merge(
            ['distrito' => $linhas->first()['distrito']], $this->totalizar($linhas)
        ))->values();

        return ['dados' => $dados, 'porDistrito' => $porDistrito, 'totais' => $this->totalizar($dados)];
    }

    private function totalizar(Collection $linhas): array
    {
        $totais = [];
        foreach (self::COLUNAS as $campo => $titulo) {
            $totais[$campo] = (int) $linhas->sum($campo);
        }
        return $totais;
    }
}
