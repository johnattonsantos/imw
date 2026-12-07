<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EbdEscola extends Model
{
    protected $table = 'ebd_escolas';
    protected $fillable = ['igreja_id', 'congregacao_id', 'chave'];

    public function igreja()
    {
        return $this->belongsTo(InstituicoesInstituicao::class, 'igreja_id');
    }

    public function congregacao()
    {
        return $this->belongsTo(CongregacoesCongregacao::class, 'congregacao_id')->withTrashed();
    }

    public function classes()
    {
        return $this->hasMany(EbdClasse::class, 'escola_id');
    }

    public function turmas()
    {
        return $this->hasManyThrough(EbdTurma::class, EbdClasse::class, 'escola_id', 'classe_id');
    }

    public function getNomeAttribute(): string
    {
        return 'EBD - '.($this->congregacao_id ? ($this->congregacao->nome ?? 'Congregacao') : ($this->igreja->nome ?? 'Sede'));
    }

    public function scopeAtivas($query)
    {
        return $query->whereHas('igreja', fn ($q) => $q->where('ativo', 1)->whereNull('data_encerramento'))
            ->where(fn ($q) => $q->whereNull('congregacao_id')->orWhereHas('congregacao', fn ($c) => $c->where('ativo', 1)->whereNull('deleted_at')->whereNull('data_extincao')));
    }
}
