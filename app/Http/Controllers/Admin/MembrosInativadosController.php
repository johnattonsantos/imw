<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ServiceEstatisticas\MembrosInativadosSistemaService;
use Illuminate\Http\Request;

class MembrosInativadosController extends Controller
{
    public function index(Request $request, MembrosInativadosSistemaService $service)
    {
        $request->validate([
            'data_inicio' => ['nullable', 'required_with:buscar', 'date_format:Y-m-d'],
            'data_fim' => ['nullable', 'required_with:buscar', 'date_format:Y-m-d', 'after_or_equal:data_inicio'],
            'buscar' => ['nullable', 'in:1'],
        ], ['data_fim.after_or_equal' => 'A data final deve ser igual ou posterior à data inicial.']);

        $inicio = $request->query('data_inicio') ?: '2025-11-01';
        $fim = $request->query('data_fim') ?: '2026-10-31';
        $resultado = $request->query('buscar') === '1' ? $service->execute($inicio, $fim) : null;

        return view('admin.relatorios.membros-inativados', compact('inicio', 'fim', 'resultado'));
    }
}
