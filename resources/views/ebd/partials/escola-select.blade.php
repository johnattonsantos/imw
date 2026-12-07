@php($escolaSelecionada = old('escola_id', $classe->escola_id ?? $turma->classe->escola_id ?? request('escola_id')))
<div class="form-group">
    <label for="escola_id">EBD da igreja ou congregação</label>
    <select id="escola_id" name="escola_id" class="form-control" required>
        <option value="">Selecione a escola</option>
        @foreach ($escolas as $escola)
            <option value="{{ $escola->id }}" {{ (string) $escolaSelecionada === (string) $escola->id ? 'selected' : '' }}>{{ $escola->nome }}</option>
        @endforeach
    </select>
    @error('escola_id')<small class="text-danger">{{ $message }}</small>@enderror
</div>
