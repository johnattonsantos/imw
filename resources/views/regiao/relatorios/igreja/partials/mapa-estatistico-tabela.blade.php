@php
    $itens = collect($membresias);
    $completo = request('relatorio') === 'completo';
    $temSexoNaoInformado = $itens->contains(fn ($item) =>
        $item['membrosRecebidos']->sum('sexo_nao_informado') + $item['membrosExcluidos']->sum('sexo_nao_informado')
        + ($item['rolAnterior']->sexo_nao_informado ?? 0) + ($item['rolAtual']->sexo_nao_informado ?? 0) > 0);
    $camposSexo = ['sexo_masculino' => 'M', 'sexo_feminino' => 'F'];
    if ($temSexoNaoInformado) {
        $camposSexo['sexo_nao_informado'] = __('Não informado');
    }
    $grupos = [];
    foreach (['membrosRecebidos' => 'RECEBIDOS', 'membrosExcluidos' => 'EXCLUÍDOS'] as $origem => $titulo) {
        $modalidades = $itens->flatMap(fn ($item) => $item[$origem])->groupBy(fn ($linha) => $linha->situacao_id ?? 'nao-informado')
            ->filter(fn ($linhas, $id) => $id !== 'nao-informado' || $linhas->sum('total') > 0)
            ->map(fn ($linhas) => $linhas->first());
        foreach ($modalidades as $modalidade) {
            $grupos[] = ['titulo' => $titulo, 'rotulo' => $modalidade->descricao, 'origem' => $origem,
                'modalidade' => $modalidade->situacao_id, 'somar' => false,
                'campos' => $completo ? $camposSexo : ['total' => __('TOTAL')]];
        }
        $grupos[] = ['titulo' => $titulo, 'rotulo' => __('TOTAL'), 'origem' => $origem, 'somar' => true,
            'campos' => $completo ? array_merge($camposSexo, ['total' => __('TOTAL')]) : ['total' => __('TOTAL')]];
    }
    foreach (['rolAnterior' => 'ANTERIOR', 'rolAtual' => 'ATUAL'] as $origem => $rotulo) {
        $grupos[] = ['titulo' => 'ROL', 'rotulo' => __($rotulo), 'origem' => $origem,
            'campos' => $completo ? array_merge($camposSexo, ['total' => __('TOTAL')]) : ['total' => __('TOTAL')]];
    }
    $linhas = $itens->map(function ($item) use ($grupos) {
        $valores = [];
        foreach ($grupos as $grupo) {
            foreach ($grupo['campos'] as $campo => $rotulo) {
                if (isset($grupo['somar'])) {
                    $valor = $grupo['somar'] ? $item[$grupo['origem']]->sum($campo)
                        : ($item[$grupo['origem']]->firstWhere('situacao_id', $grupo['modalidade'])->{$campo} ?? 0);
                } else {
                    $valor = $item[$grupo['origem']]->{$campo} ?? 0;
                }
                $valores[] = (int) $valor;
            }
        }
        return ['item' => $item, 'valores' => $valores];
    });
    $totais = array_fill(0, array_sum(array_map(fn ($grupo) => count($grupo['campos']), $grupos)), 0);
    foreach ($linhas as $linha) {
        foreach ($linha['valores'] as $indice => $valor) {
            $totais[$indice] = ($totais[$indice] ?? 0) + $valor;
        }
    }
    $anteriorGeral = $itens->sum(fn ($item) => $item['rolAnterior']->total);
    $atualGeral = $itens->sum(fn ($item) => $item['rolAtual']->total);
@endphp
<table class="table table-bordered table-striped table-hover mb-4 display nowrap" id="{{ $completo ? 'ano-eclesiastico' : 'ano-eclesiastico-simplificado' }}">
    <thead>
        <tr>
            <th rowspan="3">{{ __('DISTRITO') }}</th>
            <th rowspan="3">{{ __('IGREJA') }}</th>
            @foreach (collect($grupos)->groupBy('titulo') as $titulo => $grupoTitulo)
                <th colspan="{{ $grupoTitulo->sum(fn ($grupo) => count($grupo['campos'])) }}" class="text-center">{{ __($titulo) }}</th>
            @endforeach
            <th rowspan="3" class="text-center">{{ __('%ROL') }}</th>
            <th rowspan="3" class="text-center">{{ __('VARIAÇÃO') }}</th>
        </tr>
        <tr>
            @foreach ($grupos as $grupo)
                <th colspan="{{ count($grupo['campos']) }}" class="text-center">{{ $grupo['rotulo'] }}</th>
            @endforeach
        </tr>
        <tr>
            @foreach ($grupos as $grupo)
                @foreach ($grupo['campos'] as $rotulo)
                    <th class="text-center">{{ $rotulo }}</th>
                @endforeach
            @endforeach
        </tr>
    </thead>
    <tbody>
        @foreach ($linhas as $linha)
            <tr>
                <td>{{ $linha['item']['igreja']->distrito }}</td>
                <td>{{ $linha['item']['igreja']->nome }}</td>
                @foreach ($linha['valores'] as $valor)
                    <td class="text-center">{{ $valor }}</td>
                @endforeach
                <td class="text-center">{{ \App\Support\VariacaoQuantidadeMembros::formatar($linha['item']['rolAnterior']->total, $linha['item']['rolAtual']->total) }}</td>
                <td class="text-center">{{ $linha['item']['rolAtual']->total - $linha['item']['rolAnterior']->total }}</td>
            </tr>
        @endforeach
    </tbody>
    <tfoot>
        <tr>
            <th>{{ __('TOTAL GERAL') }}</th>
            <th></th>
            @foreach ($totais as $valor)
                <th class="text-center">{{ $valor }}</th>
            @endforeach
            <th class="text-center">{{ \App\Support\VariacaoQuantidadeMembros::formatar($anteriorGeral, $atualGeral) }}</th>
            <th class="text-center">{{ $atualGeral - $anteriorGeral }}</th>
        </tr>
    </tfoot>
</table>
