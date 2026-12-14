@extends('template.layout')

@section('breadcrumb')
<x-breadcrumb :breadcrumbs="[
    ['text' => 'Principal', 'url' => '/', 'active' => false],
    ['text' => 'Relatórios Regionais', 'url' => '#', 'active' => false],
    ['text' => $titulo, 'url' => '#', 'active' => true],
]"></x-breadcrumb>
@endsection

@section('extras-css')
<link href="https://cdn.datatables.net/2.3.2/css/dataTables.dataTables.css" rel="stylesheet">
<link href="https://cdn.datatables.net/buttons/3.2.3/css/buttons.dataTables.css" rel="stylesheet">
<style>
    .ebd-lista-contatos .widget-content-area { padding: 24px; }
    .ebd-lista-contatos table th { text-align: center !important; white-space: normal; }
    .ebd-lista-contatos table th, .ebd-lista-contatos table td { padding: 12px; vertical-align: middle; }
    .ebd-lista-contatos .dt-container { min-width: 0; }
    @media(max-width: 575px) { .ebd-lista-contatos .widget-content-area { padding: 16px; } }
</style>
@endsection

@section('content')
<div class="col-12 layout-spacing ebd-lista-contatos">
    <div class="statbox widget box box-shadow">
        <div class="widget-header"><div class="row"><div class="col-12">
            <h4>EBD - {{ $titulo }} - {{ $regiao->nome }}</h4>
        </div></div></div>
        <div class="widget-content widget-content-area">
            @if($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
            <form method="GET" class="mb-4">
                <div class="row">
                    <div class="col-md-6 col-xl-4 form-group">
                        <label for="distrito_id">Distrito</label>
                        <select class="form-control" id="distrito_id" name="distrito_id">
                            <option value="">Todos</option>
                            @foreach($distritos as $distrito)
                                <option value="{{ $distrito->id }}" @selected((string) ($filters['distrito_id'] ?? '') === (string) $distrito->id)>{{ $distrito->nome }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6 col-xl-4 form-group">
                        <label for="igreja_id">Igreja</label>
                        <select class="form-control" id="igreja_id" name="igreja_id">
                            <option value="">Todas</option>
                            @foreach($igrejas as $igreja)
                                <option value="{{ $igreja->id }}" data-distrito="{{ $igreja->instituicao_pai_id }}" @selected((string) ($filters['igreja_id'] ?? '') === (string) $igreja->id)>{{ $igreja->nome }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6 col-xl-4 form-group">
                        <label for="ativo">Situação do cadastro EBD</label>
                        <select class="form-control" id="ativo" name="ativo">
                            <option value="1" @selected($filters['ativo'] === '1')>Ativos</option>
                            <option value="0" @selected($filters['ativo'] === '0')>Inativos</option>
                            <option value="" @selected($filters['ativo'] === '')>Todos</option>
                        </select>
                    </div>
                </div>
                <button type="submit" name="buscar" value="1" class="btn btn-primary"><x-bx-search /> Buscar</button>
                <a href="{{ url()->current() }}" class="btn btn-secondary">Limpar</a>
            </form>
            @if($pessoas !== null)
                <h5 class="mt-4 mb-3">{{ $titulo }}</h5>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped" id="ebd-lista-contatos" data-titulo="EBD - {{ $titulo }} - {{ $regiao->nome }}" style="width:100%">
                        <thead><tr>
                            <th>Distrito</th><th>Igreja</th><th>Nome</th><th>Telefone</th>
                            <th>WhatsApp</th><th>Telefone alternativo</th><th>E-mail</th><th>E-mail alternativo</th>
                        </tr></thead>
                        <tbody>
                            @foreach($pessoas as $pessoa)
                                <tr>
                                    <td>{{ $pessoa->igreja->instituicaoPai->nome ?? '-' }}</td>
                                    <td>{{ $pessoa->igreja->nome ?? '-' }}</td>
                                    <td>{{ $pessoa->nome }}</td>
                                    <td>{{ formatarTelefone(preg_replace('/\D/', '', $pessoa->contato->telefone_preferencial ?? '')) ?: '-' }}</td>
                                    <td>{{ formatarTelefone(preg_replace('/\D/', '', $pessoa->contato->telefone_whatsapp ?? '')) ?: '-' }}</td>
                                    <td>{{ formatarTelefone(preg_replace('/\D/', '', $pessoa->contato->telefone_alternativo ?? '')) ?: '-' }}</td>
                                    <td>{{ ($pessoa->contato->email_preferencial ?? '') ?: '-' }}</td>
                                    <td>{{ ($pessoa->contato->email_alternativo ?? '') ?: '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="text-muted">Selecione os filtros e clique em Buscar para apresentar a lista.</p>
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
<script src="{{ asset('custom/js/ebd-lista-contatos.js') }}?v={{ filemtime(public_path('custom/js/ebd-lista-contatos.js')) }}"></script>
@endsection
