<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreEbdClasseRequest;
use App\Http\Requests\UpdateEbdClasseRequest;
use App\Models\EbdClasse;
use App\Traits\Identifiable;

class EbdClasseController extends Controller
{
    use Identifiable;

    public function index(\Illuminate\Http\Request $request)
    {
        $igrejaId = Identifiable::fetchSessionIgrejaLocal()->id;

        $classes = EbdClasse::with('escola.igreja', 'escola.congregacao')->where('igreja_id', $igrejaId)
            ->when($request->filled('escola_id'), fn ($q) => $q->where('escola_id', $request->integer('escola_id')))
            ->orderByDesc('ativo')
            ->orderBy('nome')
            ->paginate(20)->withQueryString();

        return view('ebd.classes.index', compact('classes'));
    }

    public function create()
    {
        $escolas = app(\App\Services\EbdEscolasService::class)->daIgreja(Identifiable::fetchSessionIgrejaLocal()->id);
        return view('ebd.classes.create', compact('escolas'));
    }

    public function store(StoreEbdClasseRequest $request)
    {
        $igrejaId = Identifiable::fetchSessionIgrejaLocal()->id;

        EbdClasse::create([
            ...$request->validated(),
            'igreja_id' => $igrejaId,
        ]);

        return redirect()->route('ebd.classes.index')->with('success', 'Classe cadastrada com sucesso.');
    }

    public function edit(EbdClasse $class)
    {
        $this->authorizeByIgreja($class);

        $escolas = app(\App\Services\EbdEscolasService::class)->daIgreja(Identifiable::fetchSessionIgrejaLocal()->id);
        return view('ebd.classes.edit', ['classe' => $class, 'escolas' => $escolas]);
    }

    public function update(UpdateEbdClasseRequest $request, EbdClasse $class)
    {
        $this->authorizeByIgreja($class);

        if ((int) $class->escola_id !== (int) $request->validated('escola_id') && $class->turmas()->exists()) {
            return back()->withErrors(['escola_id' => 'A classe possui turmas. Crie outra classe na EBD de destino para preservar o historico.'])->withInput();
        }
        $class->update($request->validated());

        return redirect()->route('ebd.classes.index')->with('success', 'Classe atualizada com sucesso.');
    }

    public function destroy(EbdClasse $class)
    {
        $this->authorizeByIgreja($class);

        if ($class->turmas()->exists()) {
            return redirect()
                ->route('ebd.classes.index')
                ->with('error', 'Não é possível remover a classe, pois existem turmas vinculadas.');
        }

        $class->delete();

        return redirect()->route('ebd.classes.index')->with('success', 'Classe removida com sucesso.');
    }

    private function authorizeByIgreja(EbdClasse $class): void
    {
        $igrejaId = Identifiable::fetchSessionIgrejaLocal()->id;

        if ((int) $class->igreja_id !== (int) $igrejaId) {
            abort(403);
        }
    }
}
