<?php

use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        app(\App\Services\MigrarSrecParaInstituicaoService::class)->executar();
    }

    public function down(): void
    {
        // Nao desfazer vinculos validos nem recriar o perfil retirado automaticamente.
    }
};
