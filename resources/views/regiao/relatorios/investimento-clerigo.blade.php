@extends('template.layout')

@section('breadcrumb')
<x-breadcrumb :breadcrumbs="[
    ['text' => 'Home', 'url' => '/', 'active' => false],
    ['text' => 'Relatórios Regionais', 'url' => '#', 'active' => false],
    ['text' => 'Investimento de Clérigo', 'url' => '#', 'active' => true],
]"></x-breadcrumb>
@endsection

@section('extras-css')
<link href="https://cdn.datatables.net/2.3.2/css/dataTables.dataTables.css" rel="stylesheet" type="text/css">
<link href="https://cdn.datatables.net/buttons/3.2.3/css/buttons.dataTables.css" rel="stylesheet" type="text/css">
@endsection

@section('content')
<div class="col-12 layout-spacing">
    <div class="statbox widget box box-shadow">
        <div class="widget-header p-3"><h4 class="mb-0">Investimento de Clérigo</h4></div>
        <div class="widget-content widget-content-area p-4">
            @if ($errors->any())
                <div class="alert alert-danger" role="alert">
                    @foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach
                </div>
            @endif
            <form method="GET" action="{{ route('regiao.relatorio.investimentoClerigo') }}">
                <div class="form-row align-items-end">
                    <div class="form-group col-md-4">
                        <label for="mes_inicial">* Mês/Ano Inicial</label>
                        <input type="month" id="mes_inicial" name="mes_inicial" class="form-control" value="{{ request('mes_inicial') }}" required>
                    </div>
                    <div class="form-group col-md-4">
                        <label for="mes_final">* Mês/Ano Final</label>
                        <input type="month" id="mes_final" name="mes_final" class="form-control" value="{{ request('mes_final') }}" required>
                    </div>
                    <div class="form-group col-md-4">
                        <button type="submit" class="btn btn-primary"><x-bx-search /> Buscar</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@if ($despesasClerigos !== null)
    @include('regiao.relatorios.partials.despesas-clerigos-categoria')
@endif
@endsection

@section('extras-scripts')
@if ($despesasClerigos !== null)
    <script src="https://cdn.datatables.net/2.3.2/js/dataTables.js"></script>
    <script src="https://cdn.datatables.net/buttons/3.2.3/js/dataTables.buttons.js"></script>
    <script src="https://cdn.datatables.net/buttons/3.2.3/js/buttons.dataTables.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>
    <script src="https://cdn.datatables.net/buttons/3.2.3/js/buttons.html5.min.js"></script>
    <script src="{{ asset('custom/js/despesas-clerigos-categoria.js') }}?v={{ filemtime(public_path('custom/js/despesas-clerigos-categoria.js')) }}"></script>
@endif
@endsection
