<?php

namespace App\Services\ServiceRegiaoRelatorios;

use App\Traits\Identifiable;
use App\Traits\FinanceiroPorCategoria;

class FinanceiroPorCategoriaService
{
    use FinanceiroPorCategoria;
    use Identifiable;

    public function execute($dataInicial, $dataFinal, $categoriaId)
    {
        $data = ['titulo' => '', 'categorias' => FinanceiroPorCategoria::categorias()];
        if (!$dataInicial || !$dataFinal || !$categoriaId) {
            return $data;
        }
        $regiao = Identifiable::fetchtSessionRegiao();
        $categoria = FinanceiroPorCategoria::categoria($categoriaId);
        abort_unless($categoria, 422, 'Categoria inválida.');
        $dataInicialFormatada = formatDate($dataInicial);
        $dataFinalFormatada = formatDate($dataFinal);
        $data['titulo'] = "Relatório Financeiro da Categoria $categoria->nome no período $dataInicialFormatada à $dataFinalFormatada";
        $data['dados'] = FinanceiroPorCategoria::fetch($dataInicial, $dataFinal, $regiao, $categoriaId);
        return $data;
    }
}
