<?php

namespace App\Services;

use App\Models\EbdEscola;
use Illuminate\Support\Facades\DB;

class EbdEscolasService
{
    public function sincronizar(array $igrejaIds = []): void
    {
        $igrejas = DB::table('instituicoes_instituicoes')->where('tipo_instituicao_id', 1)
            ->when($igrejaIds !== [], fn ($q) => $q->whereIn('id', $igrejaIds));
        $agora = now();
        $registros = (clone $igrejas)->get(['id'])->map(fn ($i) => [
            'chave' => 'igreja:'.$i->id, 'igreja_id' => $i->id, 'congregacao_id' => null,
            'created_at' => $agora, 'updated_at' => $agora,
        ]);
        $congregacoes = DB::table('congregacoes_congregacoes as c')->whereIn('c.instituicao_id', $igrejas->select('id'))
            ->get(['c.id', 'c.instituicao_id'])->map(fn ($c) => [
                'chave' => 'congregacao:'.$c->id, 'igreja_id' => $c->instituicao_id, 'congregacao_id' => $c->id,
                'created_at' => $agora, 'updated_at' => $agora,
            ]);
        foreach ($registros->merge($congregacoes)->chunk(300) as $lote) {
            DB::table('ebd_escolas')->insertOrIgnore($lote->all());
        }
    }

    public function vincularClassesExistentes(): void
    {
        DB::transaction(function () {
            $this->sincronizar();
            foreach (DB::table('ebd_classes')->orderBy('id')->get() as $classe) {
                // Legacy unowned templates with no turmas remain unassigned, never guessed or deleted.
                if ($classe->igreja_id === null) {
                    continue;
                }
                $locais = DB::table('ebd_turmas')->where('classe_id', $classe->id)->distinct()->pluck('congregacao_id')->all();
                if ($locais === []) {
                    $locais = [null];
                }
                usort($locais, fn ($a, $b) => ($a ?? 0) <=> ($b ?? 0));
                foreach ($locais as $indice => $congregacaoId) {
                    $chave = $congregacaoId ? 'congregacao:'.$congregacaoId : 'igreja:'.$classe->igreja_id;
                    $escola = DB::table('ebd_escolas')->where('chave', $chave)->where('igreja_id', $classe->igreja_id)->first();
                    if (!$escola) {
                        throw new \RuntimeException('Classe '.$classe->id.' possui localidade invalida; corrija antes de migrar.');
                    }
                    if ($indice === 0) {
                        $classeId = $classe->id;
                        DB::table('ebd_classes')->where('id', $classeId)->update(['escola_id' => $escola->id]);
                    } else {
                        $copia = (array) $classe;
                        unset($copia['id']);
                        $copia['escola_id'] = $escola->id;
                        $classeId = DB::table('ebd_classes')->insertGetId($copia);
                        DB::table('ebd_turmas')->where('classe_id', $classe->id)->where('congregacao_id', $congregacaoId)->update(['classe_id' => $classeId]);
                    }
                }
            }
        });
    }

    public function daIgreja(int $igrejaId)
    {
        $this->sincronizar([$igrejaId]);

        return EbdEscola::with(['igreja', 'congregacao'])->where('igreja_id', $igrejaId)->ativas()->orderBy('id')->get();
    }
}
