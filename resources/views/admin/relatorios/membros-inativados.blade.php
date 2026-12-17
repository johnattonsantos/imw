@extends('template.layout')

@section('breadcrumb')
<x-breadcrumb :breadcrumbs="[
    ['text' => 'Principal', 'url' => '/', 'active' => false],
    ['text' => 'Administrador do Sistema', 'url' => '#', 'active' => false],
    ['text' => 'Membros inativados por região', 'url' => '#', 'active' => true],
]" />
@endsection

@section('extras-css')
<link href="https://cdn.datatables.net/2.3.2/css/dataTables.dataTables.css" rel="stylesheet">
<link href="https://cdn.datatables.net/buttons/3.2.3/css/buttons.dataTables.css" rel="stylesheet">
<style>
    .inativados-sistema .widget-content-area { padding: 24px; }
    .inativados-sistema table th { text-align: center !important; }
    .inativados-sistema table th, .inativados-sistema table td { padding: 12px; vertical-align: middle; }
    .inativados-sistema .table-responsive { margin-bottom: 28px; }
    .inativados-sistema .dt-container { min-width: 0; }
    @media(max-width: 575px) { .inativados-sistema .widget-content-area { padding: 16px; } }
</style>
@endsection

@section('content')
<div class="col-12 layout-spacing inativados-sistema">
    <div class="statbox widget box box-shadow">
        <div class="widget-header"><div class="row"><div class="col-12">
            <h4>Membros inativados das igrejas por região</h4>
        </div></div></div>
        <div class="widget-content widget-content-area">
            @if($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
            <form method="GET" class="mb-4">
                <div class="row">
                    <div class="col-md-6 col-xl-3 form-group">
                        <label for="regiao_id">Região</label>
                        <select class="form-control" id="regiao_id" name="regiao_id">
                            <option value="">Todas as regiões</option>
                            @foreach($regioes as $regiao)
                                <option value="{{ $regiao->id }}" @selected((string) $regiaoId === (string) $regiao->id)>{{ $regiao->nome }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6 col-xl-3 form-group">
                        <label for="data_inicio">Data inicial</label>
                        <input class="form-control" type="date" id="data_inicio" name="data_inicio" value="{{ $inicio }}" required>
                    </div>
                    <div class="col-md-6 col-xl-3 form-group">
                        <label for="data_fim">Data final</label>
                        <input class="form-control" type="date" id="data_fim" name="data_fim" value="{{ $fim }}" required>
                    </div>
                    <div class="col-md-6 col-xl-3 form-group d-flex align-items-end">
                        <button type="submit" name="buscar" value="1" class="btn btn-primary"><x-bx-search /> Buscar</button>
                    </div>
                </div>
            </form>
            @if($resultado !== null)
                @php
                    $periodo = \Carbon\Carbon::parse($inicio)->format('d/m/Y').' a '.\Carbon\Carbon::parse($fim)->format('d/m/Y');
                @endphp
                <p><strong>Período:</strong> {{ $periodo }} &nbsp; <strong>Região:</strong> {{ $regiaoNome }} &nbsp;
                    <strong>Total exibido:</strong> <span id="inativados-total-exibido">{{ number_format($resultado['total'], 0, ',', '.') }}</span>
                </p>
                <p id="inativados-pesquisa-aviso" class="text-muted small" hidden>Pesquisa adicional na tabela aplicada. O total exibido e o Excel consideram somente as linhas encontradas.</p>
                <details class="text-muted small mb-4">
                    <summary>Critério da contagem</summary>
                    <p class="mt-2">Considera as baixas com data de exclusão no período, inclusive falecimento e transferência para outra igreja.
                        Não inclui mudanças internas entre sede e congregação nem registros de rol excluídos.
                        Cada membro é contado uma vez por igreja e região no período; o total geral soma as igrejas.
                        Uma baixa permanece na contagem mesmo que o membro tenha sido reintegrado depois.
                        São exibidas somente igrejas com baixas no período, incluindo igrejas hoje encerradas ou inativas.
                        A região e o distrito são os registrados no histórico da baixa, não os atuais do cadastro.
                        Se a igreja mudou de distrito no período, os distritos aparecem separados por barra, sem duplicar a contagem.</p>
                </details>
                    <div class="d-flex flex-wrap align-items-center justify-content-between mb-3" style="gap: 12px;">
                        <h5 class="mb-0">Detalhamento por igreja</h5>
                        <a id="inativados-exportar-excel" class="btn btn-primary"
                            href="{{ route('admin.relatorios.membros-inativados', ['data_inicio' => $inicio, 'data_fim' => $fim, 'regiao_id' => $regiaoId, 'formato' => 'excel']) }}">Exportar Excel (.xlsx)</a>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped inativados-sistema-table" style="width:100%"
                            data-titulo="Membros inativados - Detalhamento por igreja" data-periodo="{{ $periodo }}" data-regiao="{{ $regiaoNome }}">
                            <thead><tr><th>Região</th><th>Distrito</th><th>Igreja</th><th>Membros inativados</th></tr></thead>
                            <tbody>
                                @foreach($resultado['igrejas'] as $linha)
                                    <tr><td>{{ $linha->regiao }}</td><td>{{ $linha->distrito }}</td><td>{{ $linha->igreja }}</td><td class="text-right">{{ $linha->quantidade }}</td></tr>
                                @endforeach
                            </tbody>
                            <tfoot><tr><th>Total geral</th><th></th><th></th><th class="text-right">{{ $resultado['total'] }}</th></tr></tfoot>
                        </table>
                    </div>
            @else
                <p class="text-muted">Informe o período e clique em Buscar. Este relatório é exclusivo do Administrador do Sistema.</p>
            @endif
        </div>
    </div>
</div>
@endsection

@section('extras-scripts')
<script src="https://cdn.datatables.net/2.3.2/js/dataTables.js"></script>
<script src="https://cdn.datatables.net/buttons/3.2.3/js/dataTables.buttons.js"></script>
<script src="https://cdn.datatables.net/buttons/3.2.3/js/buttons.dataTables.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>
<script src="https://cdn.datatables.net/buttons/3.2.3/js/buttons.html5.min.js"></script>
<script src="{{ asset('custom/js/membros-inativados-sistema.js') }}?v={{ filemtime(public_path('custom/js/membros-inativados-sistema.js')) }}"></script>
@endsection
