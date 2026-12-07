<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EbdClasse extends Model
{
    use HasFactory;

    protected $table = 'ebd_classes';

    protected $fillable = [
        'igreja_id',
        'escola_id',
        'nome',
        'faixa_etaria',
        'descricao',
        'ativo',
    ];

    protected $casts = [
        'ativo' => 'boolean',
    ];

    public function turmas()
    {
        return $this->hasMany(EbdTurma::class, 'classe_id');
    }

    public function escola()
    {
        return $this->belongsTo(EbdEscola::class, 'escola_id');
    }

    public function igreja()
    {
        return $this->belongsTo(InstituicoesInstituicao::class, 'igreja_id');
    }
}
