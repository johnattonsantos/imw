<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreEbdClasseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nome' => ['required', 'string', 'max:120'],
            'escola_id' => ['required', 'integer', \Illuminate\Validation\Rule::exists('ebd_escolas', 'id')->where('igreja_id', \App\Traits\Identifiable::fetchSessionIgrejaLocal()->id)],
            'faixa_etaria' => ['nullable', 'string', 'max:120'],
            'descricao' => ['nullable', 'string'],
            'ativo' => ['required', 'boolean'],
        ];
    }
}
