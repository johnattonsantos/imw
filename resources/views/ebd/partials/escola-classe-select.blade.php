<div class="col-md-6">@include('ebd.partials.escola-select')</div>
<div class="form-group col-md-6">
    <label for="classe_id">Classe da EBD</label>
    <select id="classe_id" name="classe_id" class="form-control" required>
        <option value="">Selecione uma classe</option>
        @foreach ($classes as $opcaoClasse)
            <option value="{{ $opcaoClasse->id }}" data-escola="{{ $opcaoClasse->escola_id }}"
                {{ (string) old('classe_id', $turma->classe_id ?? '') === (string) $opcaoClasse->id ? 'selected' : '' }}>{{ $opcaoClasse->nome }}</option>
        @endforeach
    </select>
    @error('classe_id')<small class="text-danger">{{ $message }}</small>@enderror
</div>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const escola = document.getElementById('escola_id');
        const classe = document.getElementById('classe_id');
        const opcoes = Array.from(classe.options).slice(1).map(option => option.cloneNode(true));
        function filtrar() {
            const selecionado = classe.value;
            classe.replaceChildren(new Option('Selecione uma classe', ''));
            opcoes.filter(option => option.dataset.escola === escola.value).forEach(option => classe.appendChild(option.cloneNode(true)));
            classe.value = Array.from(classe.options).some(option => option.value === selecionado) ? selecionado : '';
        }
        escola.addEventListener('change', filtrar);
        filtrar();
    });
</script>
