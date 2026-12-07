<?php

namespace App\Http\Controllers;

use App\Services\EbdEscolasService;
use App\Traits\Identifiable;

class EbdEscolaController extends Controller
{
    public function index(EbdEscolasService $service)
    {
        $igrejaId = Identifiable::fetchSessionIgrejaLocal()->id;
        $escolas = $service->daIgreja($igrejaId)->loadCount([
            'classes as total_classes' => fn ($q) => $q->where('ativo', true),
            'turmas as total_turmas' => fn ($q) => $q->where('ebd_turmas.ativo', true)->where('ebd_classes.ativo', true),
        ]);

        return view('ebd.escolas.index', compact('escolas'));
    }
}
