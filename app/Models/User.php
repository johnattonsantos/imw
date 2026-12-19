<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Contracts\Auditable;
use OwenIt\Auditing\Auditable as AuditableTrait;

class User extends Authenticatable implements Auditable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes, AuditableTrait;

    const GERAL = 'G';
    const LOCAL = 'L';
    const ADMSISTEMA = 'S';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'cpf',
        'telefone',
        'pessoa_id',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $auditExclude = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'comunicacao_last_seen_at' => 'datetime',
    ];

    public function perfilUser()
    {
        return $this->hasMany(PerfilUser::class, 'user_id');
    }

    public function perfilUserInstituicao()
    {
        return $this->hasMany(PerfilUser::class, 'user_id')->where('instituicao_id', session()->get('session_perfil')->instituicao_id);
    }

    public function instituicoes()
    {
        return $this->belongsToMany(InstituicoesInstituicao::class, 'user_instituicoes', 'user_id', 'instituicao_id', 'users.id', 'instituicoes_instituicoes.id');
    }

    public function pessoa(): HasOne
    {
        return $this->hasOne(PessoasPessoa::class, 'id', 'pessoa_id');
    }

    public function perfis()
    {
        return $this->belongsToMany(Perfil::class, 'perfil_user');
    }

    /* public function hasPerfilRegra($regraNome)
    {
        return $this->perfis->flatMap->regras->contains('nome', $regraNome);
    } */


    public function podeVerGestaoAcessos(): bool
    {
        $session = session('session_perfil');
        $regiaoId = data_get($session, 'instituicoes.regiao.id');
        if (!$regiaoId || (int) data_get($session, 'instituicao_id') !== (int) $regiaoId) {
            return false;
        }

        return $this->hasPerfilRegra('regiao-gestao-acessos') && $this->perfis()
            ->where('perfil_user.instituicao_id', $regiaoId)
            ->where('perfil_user.perfil_id', data_get($session, 'perfil_id'))
            ->where('perfils.nivel', 'R')
            ->whereIn('perfils.nome', ['Administrador Região', 'Administrador - Região', 'Administrador Regiao', 'Administrador - Regiao'])
            ->exists();
    }

    public function podeVerMovimentacoesSrec(): bool
    {
        return \App\Support\AcessoMovimentacoesSrec::contexto($this) !== null;
    }

    public function podeVerMembrosInativados(): bool
    {
        $perfil = session('session_perfil');
        return $perfil && $this->perfis()
            ->where('perfil_user.perfil_id', data_get($perfil, 'perfil_id'))
            ->where('perfil_user.instituicao_id', data_get($perfil, 'instituicao_id'))
            ->where('perfils.nome', 'Administrador do Sistema')
            ->where('perfils.nivel', 'S')->exists();
    }

    public function hasPerfilRegra($regraNome)
    {
        $acessoSrec = \App\Support\AcessoSrec::permite($this, $regraNome);
        if ($acessoSrec !== null) {
            return $acessoSrec;
        }
        $sessionId = session()->get('session_perfil')->instituicao_id;
        $perfilId = session()->get('session_perfil')->perfil_id;

        return $this->perfis()
                    ->where('instituicao_id', $sessionId)
                    ->where('perfil_id', $perfilId)
                    ->whereHas('regras', function ($query) use ($regraNome) {
                        $query->where('nome', $regraNome);
                    })
                    ->exists();
    }

}
