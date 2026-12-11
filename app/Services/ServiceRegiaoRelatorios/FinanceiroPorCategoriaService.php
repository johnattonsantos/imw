<?php

namespace App\Services\ServiceRegiaoRelatorios;

use App\Models\InstituicoesInstituicao;
use App\Traits\Identifiable;
use App\Traits\FinanceiroPorCategoria;
use Illuminate\Support\Str;

class FinanceiroPorCategoriaService
{
    use FinanceiroPorCategoria;
    use Identifiable;

    public function execute($dataInicial, $dataFinal, $categoriaId, string $movimentacao = 'categoria')
    {
        $regiao = Identifiable::fetchtSessionRegiao();
        $dataInicialFormatada = formatDate($dataInicial);
        $dataFinalFormatada = formatDate($dataFinal);
        $categoria = FinanceiroPorCategoria::categoria($categoriaId);
        $exibirClerigo = Str::lower(Str::ascii(trim((string) ($categoria->nome ?? '')))) === 'clerigos';
        $filtros = ['categoria' => 'Conforme categoria (original)', 'dizimos' => 'Dízimos (entradas)', 'despesas' => 'Despesas com clérigos'];
        if(isset($dataFinal)) {
            abort_unless($categoria, 422, 'Categoria inválida.');
            $data =  [
                'dados' => FinanceiroPorCategoria::fetch($dataInicial, $dataFinal, $regiao, $categoriaId, $movimentacao),
                'titulo' => "Relatório Financeiro da Categoria $categoria->nome".
                    ($movimentacao !== 'categoria' ? ' - '.$filtros[$movimentacao] : '').
                    " no período $dataInicialFormatada à $dataFinalFormatada"
            ];
        }else{
            $data['titulo'] = "";
        }
        $data['categorias'] = FinanceiroPorCategoria::categorias();
        $data['exibirClerigo'] = $exibirClerigo;
        $data['filtrosMovimentacao'] = $filtros;
        $data['movimentacao'] = $movimentacao;
        return $data ;
    }        
}
