@extends('template.layout')

@section('breadcrumb')
<x-breadcrumb :breadcrumbs="[
    ['text' => 'Principal', 'url' => '/', 'active' => false],
    ['text' => 'Financeiro', 'url' => '#', 'active' => false],
    ['text' => 'Movimentações SREC', 'url' => '#', 'active' => true],
]" />
@endsection

@section('extras-css')
<link href="https://cdn.datatables.net/2.3.2/css/dataTables.dataTables.css" rel="stylesheet">
<link href="https://cdn.datatables.net/buttons/3.2.3/css/buttons.dataTables.css" rel="stylesheet">
<style>
    .movimentacoes-srec .widget-content-area { padding: 24px; }
    .movimentacoes-srec .resumo-srec { padding: 16px; border: 1px solid #e0e6ed; border-radius: 6px; height: 100%; }
    .movimentacoes-srec table th { text-align: center !important; }
    .movimentacoes-srec table th, .movimentacoes-srec table td { padding: 10px; vertical-align: middle; }
    .movimentacoes-srec .texto-srec { min-width: 180px; max-width: 300px; overflow-wrap: anywhere; }
    .movimentacoes-srec .dt-container { min-width: 0; }
    @media(max-width:575px) { .movimentacoes-srec .widget-content-area { padding: 16px; } }
</style>
@endsection

@section('content')
<div class="col-12 layout-spacing movimentacoes-srec">
    <div class="statbox widget box box-shadow">
        <div class="widget-header"><div class="row"><div class="col-12"><h4>Movimentações SREC - {{ $contexto['regiao_nome'] }}</h4></div></div></div>
        <div class="widget-content widget-content-area">
            @if($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
            <form method="GET" class="mb-4">
                <div class="row">
                    <div class="col-md-6 col-xl-4 form-group">
                        <label for="srec_id">Instituição SREC</label>
                        <select class="form-control" id="srec_id" name="srec_id">
                            @if($contexto['srec_id'] === null)<option value="">Todas as SRECs da região</option>@endif
                            @foreach($instituicoes as $instituicao)
                                <option value="{{ $instituicao->id }}" @selected((string) $filtros['srec_id'] === (string) $instituicao->id)>{{ $instituicao->nome }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6 col-xl-4 form-group">
                        <label for="data_inicio">Data inicial do movimento</label>
                        <input class="form-control" type="date" id="data_inicio" name="data_inicio" value="{{ $filtros['data_inicio'] ?? '' }}">
                    </div>
                    <div class="col-md-6 col-xl-4 form-group">
                        <label for="data_fim">Data final do movimento</label>
                        <input class="form-control" type="date" id="data_fim" name="data_fim" value="{{ $filtros['data_fim'] ?? '' }}">
                    </div>
                    <div class="col-md-6 col-xl-4 form-group">
                        <label for="tipo">Tipo</label>
                        <select class="form-control" id="tipo" name="tipo">
                            <option value="">Entradas e saídas</option>
                            <option value="E" @selected(($filtros['tipo'] ?? '') === 'E')>Entradas</option>
                            <option value="S" @selected(($filtros['tipo'] ?? '') === 'S')>Saídas</option>
                        </select>
                    </div>
                    <div class="col-md-6 col-xl-4 form-group">
                        <label for="situacao">Situação</label>
                        <select class="form-control" id="situacao" name="situacao">
                            @foreach(['todos' => 'Todos os lançamentos', 'consolidado' => 'Consolidados', 'pendente' => 'Pendentes', 'estornado' => 'Estornados', 'excluido' => 'Excluídos'] as $valor => $rotulo)
                                <option value="{{ $valor }}" @selected($filtros['situacao'] === $valor)>{{ $rotulo }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6 col-xl-4 form-group d-flex align-items-end">
                        <button type="submit" name="buscar" value="1" class="btn btn-primary"><x-bx-search /> Buscar</button>
                    </div>
                </div>
                <small class="text-muted">Deixe as datas em branco para consultar todo o histórico financeiro da SREC.</small>
            </form>
            @if($resultado !== null)
                @php
                    $moeda = fn ($centavos) => number_format($centavos / 100, 2, ',', '.');
                    $data = fn ($valor) => $valor ? \Carbon\Carbon::parse($valor)->format('d/m/Y') : '-';
                    $recorte = 'De '.(!empty($filtros['data_inicio']) ? $data($filtros['data_inicio']) : 'todo o histórico').' até '.(!empty($filtros['data_fim']) ? $data($filtros['data_fim']) : 'a última movimentação');
                @endphp
                <div class="row mb-4">
                    @foreach(['entradas' => 'Entradas vigentes', 'saidas' => 'Saídas vigentes', 'resultado' => 'Resultado do recorte'] as $campo => $rotulo)
                        <div class="col-md-4 mb-3"><div class="resumo-srec"><div>{{ $rotulo }}</div><strong id="srec-{{ $campo }}">R$ {{ $moeda($resultado[$campo]) }}</strong></div></div>
                    @endforeach
                </div>
                <details class="text-muted small mb-3"><summary>Critério dos totais</summary>
                    <p class="mt-2">A consulta utiliza a data de movimento. Todos os lançamentos inclui consolidados, pendentes, estornados e excluídos.
                        As somas consideram somente entradas e saídas vigentes, sem estornos ou exclusões, incluindo pendentes.
                        O resultado do recorte é entradas menos saídas, não o saldo de abertura do caixa.
                        Pesquisa e exportações consideram todas as páginas encontradas.</p>
                </details>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped" id="movimentacoes-srec" style="width:100%"
                        data-titulo="Movimentações SREC - {{ $contexto['regiao_nome'] }}" data-recorte="{{ $recorte }}">
                        <thead><tr><th>ID</th><th>SREC</th><th>Data movimento</th><th>Data lançamento</th><th>Vencimento</th><th>Consolidação</th><th>Caixa</th><th>Conta</th><th>Pagante / Favorecido</th><th>Descrição</th><th>Entrada (R$)</th><th>Saída (R$)</th><th>Situação</th></tr></thead>
                        <tbody>
                            @foreach($resultado['linhas'] as $linha)
                                <tr data-vigente="{{ $linha->vigente ? '1' : '0' }}" data-tipo="{{ $linha->tipo_lancamento }}" data-centavos="{{ $linha->valor_centavos }}" @class(['text-muted' => !$linha->vigente])>
                                    <td>{{ $linha->id }}</td><td class="texto-srec">{{ $linha->instituicao }}</td>
                                    @foreach(['data_movimento', 'data_lancamento', 'data_vencimento', 'data_conciliacao'] as $campo)
                                        <td data-order="{{ $linha->$campo ?? '' }}">{{ $data($linha->$campo) }}</td>
                                    @endforeach
                                    <td>{{ $linha->caixa ?: '-' }}</td>
                                    <td class="texto-srec">{{ trim(($linha->numeracao ?? '').' - '.($linha->conta ?? ''), ' -') ?: '-' }}</td>
                                    <td class="texto-srec">{{ $linha->favorecido ?: '-' }}</td><td class="texto-srec">{{ $linha->descricao ?: '-' }}</td>
                                    <td class="text-right" data-centavos="{{ $linha->tipo_lancamento === 'E' ? $linha->valor_centavos : 0 }}">{{ $moeda($linha->tipo_lancamento === 'E' ? $linha->valor_centavos : 0) }}</td>
                                    <td class="text-right" data-centavos="{{ $linha->tipo_lancamento === 'S' ? $linha->valor_centavos : 0 }}">{{ $moeda($linha->tipo_lancamento === 'S' ? $linha->valor_centavos : 0) }}</td>
                                    <td>{{ $linha->situacao }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot><tr><th>Total vigente</th>@for($i = 1; $i <= 9; $i++)<th></th>@endfor<th class="text-right" data-centavos="{{ $resultado['entradas'] }}">{{ $moeda($resultado['entradas']) }}</th><th class="text-right" data-centavos="{{ $resultado['saidas'] }}">{{ $moeda($resultado['saidas']) }}</th><th></th></tr></tfoot>
                    </table>
                </div>
            @else
                <p class="text-muted">Escolha os filtros e clique em Buscar para consultar as movimentações.</p>
            @endif
        </div>
    </div>
</div>
@endsection

@section('extras-scripts')
<script src="https://cdn.datatables.net/2.3.2/js/dataTables.js"></script>
<script src="https://cdn.datatables.net/buttons/3.2.3/js/dataTables.buttons.js"></script>
<script src="https://cdn.datatables.net/buttons/3.2.3/js/buttons.dataTables.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>
<script src="https://cdn.datatables.net/buttons/3.2.3/js/buttons.html5.min.js"></script>
<script src="{{ asset('custom/js/movimentacoes-srec.js') }}?v={{ filemtime(public_path('custom/js/movimentacoes-srec.js')) }}"></script>
@endsection
