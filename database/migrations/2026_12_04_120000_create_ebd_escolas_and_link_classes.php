<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        $classesInvalidas = DB::table('ebd_classes as c')->leftJoin('instituicoes_instituicoes as i', 'i.id', '=', 'c.igreja_id')
            ->where(fn ($q) => $q->whereNotNull('c.igreja_id')->orWhereExists(fn ($t) => $t->selectRaw('1')->from('ebd_turmas as t')->whereColumn('t.classe_id', 'c.id')))
            ->where(fn ($q) => $q->whereNull('i.id')->orWhere('i.tipo_instituicao_id', '!=', 1))->exists();
        $turmasInvalidas = DB::table('ebd_turmas as t')->join('ebd_classes as cl', 'cl.id', '=', 't.classe_id')
            ->leftJoin('congregacoes_congregacoes as c', 'c.id', '=', 't.congregacao_id')->whereNotNull('t.congregacao_id')
            ->where(fn ($q) => $q->whereNull('c.id')->orWhereColumn('c.instituicao_id', '!=', 'cl.igreja_id'))->exists();
        if ($classesInvalidas || $turmasInvalidas) {
            throw new RuntimeException('Existem classes ou turmas com localidade inconsistente. Nenhuma estrutura foi alterada.');
        }
        Schema::create('ebd_escolas', function (Blueprint $table) {
            $table->id();
            $table->string('chave', 80)->unique();
            $table->foreignId('igreja_id')->constrained('instituicoes_instituicoes')->restrictOnDelete();
            $table->foreignId('congregacao_id')->nullable()->unique()->constrained('congregacoes_congregacoes')->restrictOnDelete();
            $table->timestamps();
        });
        Schema::table('ebd_classes', function (Blueprint $table) {
            $table->foreignId('escola_id')->nullable()->constrained('ebd_escolas')->restrictOnDelete();
        });
        app(\App\Services\EbdEscolasService::class)->vincularClassesExistentes();
    }

    public function down(): void
    {
        // Split classes are retained on rollback to preserve all turma/diario/student links.
        Schema::table('ebd_classes', fn (Blueprint $table) => $table->dropConstrainedForeignId('escola_id'));
        Schema::dropIfExists('ebd_escolas');
    }
};
