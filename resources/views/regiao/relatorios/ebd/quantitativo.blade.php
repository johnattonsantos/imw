@extends('template.layout')

@section('breadcrumb')
<x-breadcrumb :breadcrumbs="[
    ['text' => 'Principal', 'url' => '/', 'active' => false],
    ['text' => 'Relatórios Regionais', 'url' => '#', 'active' => false],
    ['text' => 'Quantitativo EBD', 'url' => '#', 'active' => true],
]"></x-breadcrumb>
@endsection

@section('extras-css')
<link href="https://cdn.datatables.net/2.3.2/css/dataTables.dataTables.css" rel="stylesheet">
<link href="https://cdn.datatables.net/buttons/3.2.3/css/buttons.dataTables.css" rel="stylesheet">
<style>
    .ebd-quantitativo .widget-content-area { padding: 24px; }
    .ebd-quantitativo .table-responsive { margin-bottom: 28px; }
    .ebd-quantitativo table th { text-align: center !important; white-space: normal; }
    .ebd-quantitativo table td { vertical-align: middle; }
    .ebd-quantitativo table th, .ebd-quantitativo table td { padding: 12px; }
    .ebd-quantitativo .dt-container { min-width: 0; }
    @media(max-width: 575px) { .ebd-quantitativo .widget-content-area { padding: 16px; } }
</style>
@endsection

@section('content')
<div class="col-12 layout-spacing ebd-quantitativo">
    <div class="statbox widget box box-shadow">
        <div class="widget-header"><div class="row"><div class="col-12">
            <h4>Quantitativo EBD - {{ $regiao->nome }}</h4>
        </div></div></div>
        <div class="widget-content widget-content-area">
            @if($errors->any())
                <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
            @endif
            <form method="GET" class="mb-4">
                <div class="row">
                    <div class="col-md-6 col-xl-3 form-group">
                        <label for="distrito_id">Distrito</label>
                        <select class="form-control" id="distrito_id" name="distrito_id">
                            <option value="">Todos</option>
                            @foreach($distritos as $distrito)
                                <option value="{{ $distrito->id }}" @selected((string) ($filters['distrito_id'] ?? '') === (string) $distrito->id)>{{ $distrito->nome }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6 col-xl-3 form-group">
                        <label for="igreja_id">Igreja</label>
                        <select class="form-control" id="igreja_id" name="igreja_id">
                            <option value="">Todas</option>
                            @foreach($igrejas as $igreja)
                                <option value="{{ $igreja->id }}" data-distrito="{{ $igreja->instituicao_pai_id }}" @selected((string) ($filters['igreja_id'] ?? '') === (string) $igreja->id)>{{ $igreja->nome }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6 col-xl-3 form-group">
                        <label for="data_inicio">Data inicial</label>
                        <input class="form-control" type="date" id="data_inicio" name="data_inicio" value="{{ $filters['data_inicio'] }}" aria-describedby="data_inicio-ajuda" required>
                        <small id="data_inicio-ajuda" class="form-text text-muted">Frequência e agenda.</small>
                    </div>
                    <div class="col-md-6 col-xl-3 form-group">
                        <label for="data_fim">Data final</label>
                        <input class="form-control" type="date" id="data_fim" name="data_fim" value="{{ $filters['data_fim'] }}" aria-describedby="data_fim-ajuda" required>
                        <small id="data_fim-ajuda" class="form-text text-muted">Frequência e agenda.</small>
                    </div>
                </div>
                <button type="submit" name="buscar" value="1" class="btn btn-primary"><x-bx-search /> Buscar</button>
            </form>

            @if($resultado !== null)
                <details class="text-muted small mb-3">
                    <summary>Como os totais são calculados</summary>
                    <p class="mt-2">
                    Cadastros ativos atuais. EBDs: uma por igreja e por congregação ativa, agrupadas na igreja responsável.
                    Alunos, professores e lideranças contam pessoas distintas cadastradas na igreja, independentemente da quantidade de turmas.
                    Presenças e ausências são marcações dos diários, não pessoas únicas; chamadas não lançadas não são ausências.
                    Agenda conta eventos com início no período e turma vinculada. Eventos sem turma não identificam a igreja e não entram na contagem.
                    </p>
                </details>
                <p><strong>Frequência e agenda:</strong> {{ \Carbon\Carbon::parse($filters['data_inicio'])->format('d/m/Y') }} a {{ \Carbon\Carbon::parse($filters['data_fim'])->format('d/m/Y') }}</p>
                @foreach(['dados' => 'Por igreja', 'porDistrito' => 'Por distrito'] as $grupo => $titulo)
                    <h5 class="mt-4 mb-3">{{ $titulo }}</h5>
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped ebd-quantitativo-table" data-titulo="Quantitativo EBD - {{ $regiao->nome }} - {{ $titulo }}" style="width:100%">
                            <thead><tr>
                                <th>Distrito</th>
                                @if($grupo === 'dados')<th>Igreja</th>@endif
                                @foreach($colunas as $campo => $nome)<th>{{ $nome }}</th>@endforeach
                            </tr></thead>
                            <tbody>
                                @foreach($resultado[$grupo] as $linha)
                                    <tr>
                                        <td>{{ $linha['distrito'] }}</td>
                                        @if($grupo === 'dados')<td>{{ $linha['igreja'] }}</td>@endif
                                        @foreach($colunas as $campo => $nome)<td class="text-right">{{ $linha[$campo] }}</td>@endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endforeach
                <h5 class="mt-4 mb-3">Total regional (filtros selecionados)</h5>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped ebd-quantitativo-table" data-titulo="Quantitativo EBD - {{ $regiao->nome }} - Total regional" style="width:100%">
                        <thead><tr><th>Região</th>@foreach($colunas as $nome)<th>{{ $nome }}</th>@endforeach</tr></thead>
                        <tbody><tr><td>{{ $regiao->nome }}</td>@foreach($colunas as $campo => $nome)<td class="text-right">{{ $resultado['totais'][$campo] }}</td>@endforeach</tr></tbody>
                    </table>
                </div>
            @else
                <p class="text-muted">Selecione os filtros e clique em Buscar para apresentar o relatório.</p>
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
<script src="{{ asset('custom/js/ebd-quantitativo-regional.js') }}?v={{ filemtime(public_path('custom/js/ebd-quantitativo-regional.js')) }}"></script>
@endsection
