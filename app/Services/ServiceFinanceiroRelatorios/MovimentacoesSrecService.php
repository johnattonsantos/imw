<?php

namespace App\Services\ServiceFinanceiroRelatorios;

use App\Models\InstituicoesTipoInstituicao;
use Illuminate\Support\Facades\DB;

class MovimentacoesSrecService
{
    public function instituicoes(array $contexto)
    {
        return DB::table('instituicoes_instituicoes as i')
            ->join('instituicoes_tiposinstituicao as t', 't.id', '=', 'i.tipo_instituicao_id')
            ->where('t.nome', InstituicoesTipoInstituicao::SREC_NOME)->whereNull('t.deleted_at')
            ->where('i.instituicao_pai_id', $contexto['regiao_id'])
            ->when($contexto['srec_id'] !== null, fn ($q) => $q->where('i.id', $contexto['srec_id']))
            ->orderBy('i.nome')->get(['i.id', 'i.nome']);
    }

    public function execute(array $ids, array $filtros): array
    {
        $linhas = DB::table('financeiro_lancamentos as fl')
            ->join('instituicoes_instituicoes as i', 'i.id', '=', 'fl.instituicao_id')
            ->leftJoin('financeiro_caixas as caixa', 'caixa.id', '=', 'fl.caixa_id')
            ->leftJoin('financeiro_plano_contas as conta', 'conta.id', '=', 'fl.plano_conta_id')
            ->leftJoin('membresia_membros as membro', 'membro.id', '=', 'fl.membro_id')
            ->leftJoin('pessoas_pessoas as clerigo', 'clerigo.id', '=', 'fl.clerigo_id')
            ->leftJoin('financeiro_fornecedores as fornecedor', 'fornecedor.id', '=', 'fl.fornecedores_id')
            ->whereIn('fl.instituicao_id', $ids)
            ->when(!empty($filtros['data_inicio']), fn ($q) => $q->where('fl.data_movimento', '>=', $filtros['data_inicio']))
            ->when(!empty($filtros['data_fim']), fn ($q) => $q->where('fl.data_movimento', '<=', $filtros['data_fim']))
            ->when(!empty($filtros['tipo']), fn ($q) => $q->where('fl.tipo_lancamento', $filtros['tipo']));
        $situacao = $filtros['situacao'];
        if (in_array($situacao, ['consolidado', 'pendente'], true)) {
            $linhas->whereNull('fl.deleted_at')->where(fn ($q) => $q->whereNull('fl.estornado')->orWhere('fl.estornado', 0));
            if ($situacao === 'consolidado') {
                $linhas->where('fl.conciliado', 1);
            } else {
                $linhas->where(fn ($q) => $q->whereNull('fl.conciliado')->orWhere('fl.conciliado', 0));
            }
        } elseif ($situacao === 'estornado') {
            $linhas->where('fl.estornado', 1)->whereNull('fl.deleted_at');
        } elseif ($situacao === 'excluido') {
            $linhas->whereNotNull('fl.deleted_at');
        }
        $linhas = $linhas->select([
            'fl.id', 'i.nome as instituicao', 'fl.data_movimento', 'fl.data_lancamento',
            'fl.data_vencimento', 'fl.data_conciliacao', 'caixa.descricao as caixa',
            'conta.numeracao', 'conta.nome as conta', 'fl.descricao', 'fl.tipo_lancamento',
            'fl.conciliado', 'fl.estornado', 'fl.deleted_at',
        ])->selectRaw("COALESCE(NULLIF(TRIM(fl.pagante_favorecido), ''), membro.nome, clerigo.nome, fornecedor.nome) as favorecido")
            ->selectRaw('CAST(ROUND(fl.valor * 100, 0) AS SIGNED) as valor_centavos')
            ->orderBy('fl.data_movimento')->orderBy('fl.id')->get()->map(function ($linha) {
                $linha->valor_centavos = (int) $linha->valor_centavos;
                $linha->vigente = !$linha->deleted_at && !$linha->estornado;
                $linha->situacao = $linha->deleted_at ? 'Excluído' : ($linha->estornado ? 'Estornado' : ($linha->conciliado ? 'Consolidado' : 'Pendente'));
                return $linha;
            });
        $vigentes = $linhas->where('vigente', true);
        $entradas = (int) $vigentes->where('tipo_lancamento', 'E')->sum('valor_centavos');
        $saidas = (int) $vigentes->where('tipo_lancamento', 'S')->sum('valor_centavos');
        return ['linhas' => $linhas, 'entradas' => $entradas, 'saidas' => $saidas, 'resultado' => $entradas - $saidas];
    }
}
