@extends('template.layout')

@section('breadcrumb')
<x-breadcrumb :breadcrumbs="[
    ['text' => 'Home', 'url' => '/', 'active' => false],
    ['text' => 'Relatórios Regionais', 'url' => '#', 'active' => false],
    ['text' => 'Investimentos em clérigos', 'url' => '#', 'active' => true],
]"></x-breadcrumb>
@endsection

@section('extras-css')
<link href="https://cdn.datatables.net/2.3.2/css/dataTables.dataTables.css" rel="stylesheet" type="text/css">
<link href="https://cdn.datatables.net/buttons/3.2.3/css/buttons.dataTables.css" rel="stylesheet" type="text/css">
<style>
    .investimento-mes-picker .ui-datepicker-calendar { display: none; }
</style>
@endsection

@section('content')
@php
    $formatarMes = static function ($valor) {
        if (is_string($valor) && preg_match('/^([0-9]{4})-([0-9]{2})$/', $valor, $partes)) {
            return $partes[2].'/'.$partes[1];
        }
        return is_string($valor) ? $valor : '';
    };
@endphp
<div class="col-12 layout-spacing">
    <div class="statbox widget box box-shadow">
        <div class="widget-header p-3"><h4 class="mb-0">Investimentos em clérigos</h4></div>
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
                        <input type="text" id="mes_inicial" name="mes_inicial" class="form-control investimento-mes-ano" value="{{ $formatarMes(old('mes_inicial', request('mes_inicial'))) }}" placeholder="mm/yyyy" maxlength="7" autocomplete="off" required>
                    </div>
                    <div class="form-group col-md-4">
                        <label for="mes_final">* Mês/Ano Final</label>
                        <input type="text" id="mes_final" name="mes_final" class="form-control investimento-mes-ano" value="{{ $formatarMes(old('mes_final', request('mes_final'))) }}" placeholder="mm/yyyy" maxlength="7" autocomplete="off" required>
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
<script src="{{ asset('custom/js/investimento-clerigo-periodo.js') }}?v={{ filemtime(public_path('custom/js/investimento-clerigo-periodo.js')) }}"></script>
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
