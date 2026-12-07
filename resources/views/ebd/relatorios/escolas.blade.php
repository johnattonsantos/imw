@extends('template.layout')
@include('relatorios.partials.datatable-assets')
@section('content')
<div class="col-12 layout-spacing">
    <div class="statbox widget box box-shadow">
        <div class="widget-header p-3"><h5 class="mb-0">Relatório de EBDs por igreja e congregação</h5></div>
        <div class="widget-content widget-content-area p-3">
            <form method="GET" class="form-row mb-3">
                <div class="form-group col-md-5">
                    <label>Distrito</label><select class="form-control" name="distrito_id">
                        <option value="">Todos</option>
                        @foreach ($distritos as $distrito)<option value="{{ $distrito->id }}" {{ (int) $selectedDistritoId === (int) $distrito->id ? 'selected' : '' }}>{{ $distrito->nome }}</option>@endforeach
                    </select>
                </div>
                <div class="form-group col-md-5">
                    <label>Igreja</label><select class="form-control" name="igreja_id">
                        <option value="">Todas</option>
                        @foreach ($igrejas as $igreja)<option value="{{ $igreja->id }}" {{ (int) $selectedIgrejaId === (int) $igreja->id ? 'selected' : '' }}>{{ $igreja->nome }}</option>@endforeach
                    </select>
                </div>
                <div class="form-group col-md-2"><label class="d-block">&nbsp;</label><button class="btn btn-primary" type="submit">Buscar</button></div>
            </form>
            <p>Uma igreja ou congregação corresponde a uma EBD, independentemente da quantidade de classes e turmas.</p>
            <div class="table-responsive">
                <table class="table table-bordered table-striped" data-report-table>
                    <thead><tr><th>Igreja</th><th>EBD</th><th>Localidade</th><th>Classes ativas</th><th>Turmas ativas</th></tr></thead>
                    <tbody>@foreach ($escolas as $escola)<tr>
                        <td>{{ $escola->igreja->nome }}</td><td>{{ $escola->nome }}</td><td>{{ $escola->congregacao_id ? 'Congregação' : 'Igreja / Sede' }}</td>
                        <td>{{ $escola->total_classes }}</td><td>{{ $escola->total_turmas }}</td>
                    </tr>@endforeach</tbody>
                    <tfoot><tr><th>Total de EBDs: {{ $escolas->count() }}</th><th></th><th></th><th>{{ $escolas->sum('total_classes') }}</th><th>{{ $escolas->sum('total_turmas') }}</th></tr></tfoot>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
