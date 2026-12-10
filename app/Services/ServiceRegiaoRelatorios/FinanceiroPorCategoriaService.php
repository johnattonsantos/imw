<?php

namespace App\Services\ServiceRegiaoRelatorios;

use App\Models\InstituicoesInstituicao;
use App\Traits\Identifiable;
use App\Traits\FinanceiroPorCategoria;
use Carbon\Carbon;
use Illuminate\Support\Str;

class FinanceiroPorCategoriaService
{
    use FinanceiroPorCategoria;
    use Identifiable;

    public function execute($dataInicial, $dataFinal, $categoriaId)
    {
        $data = ['titulo' => '', 'detalhadoClerigos' => false,
            'categorias' => FinanceiroPorCategoria::categorias()];
        if (!$dataInicial || !$dataFinal || !$categoriaId) {
            return $data;
        }

        $regiao = Identifiable::fetchtSessionRegiao();
        $dataInicialFormatada = formatDate($dataInicial);
        $dataFinalFormatada = formatDate($dataFinal);
        $categoria = FinanceiroPorCategoria::categoria($categoriaId);
        abort_unless($categoria, 422, 'Categoria inválida.');
        $data['titulo'] = "Relatório Financeiro da Categoria $categoria->nome no período $dataInicialFormatada à $dataFinalFormatada";
        $data['detalhadoClerigos'] = Str::lower(Str::ascii(trim($categoria->nome))) === 'clerigos';
        if ($data['detalhadoClerigos']) {
            $data['detalhamento'] = app(FinanceiroClerigosPorContaService::class)
                ->execute($dataInicial, $dataFinal, (int) $regiao->id, (int) $categoriaId);
        } else {
            $data['dados'] = FinanceiroPorCategoria::fetch($dataInicial, $dataFinal, $regiao, $categoriaId);
        }
        return $data ;
    }        
}
