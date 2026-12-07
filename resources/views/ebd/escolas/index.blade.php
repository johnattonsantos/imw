@extends('template.layout')
@section('content')
<div class="col-12 layout-spacing">
    <div class="statbox widget box box-shadow">
        <div class="widget-header p-3"><h5 class="mb-0">Escolas Bíblicas Dominicais</h5></div>
        <div class="widget-content widget-content-area p-3">
            <p>Cada igreja e congregação possui uma EBD. As classes e turmas são organizadas dentro dessa escola.</p>
            <div class="table-responsive">
                <table class="table table-bordered table-striped">
                    <thead><tr><th>EBD</th><th>Localidade</th><th>Classes ativas</th><th>Turmas ativas</th><th>Ações</th></tr></thead>
                    <tbody>
                        @foreach ($escolas as $escola)
                            <tr>
                                <td>{{ $escola->nome }}</td><td>{{ $escola->congregacao_id ? 'Congregação' : 'Igreja / Sede' }}</td>
                                <td>{{ $escola->total_classes }}</td><td>{{ $escola->total_turmas }}</td>
                                <td>
                                    @if(auth()->user()->hasPerfilRegra('ebd-classes'))<a class="btn btn-sm btn-primary" href="{{ route('ebd.classes.index', ['escola_id' => $escola->id]) }}">Classes</a>@endif
                                    @if(auth()->user()->hasPerfilRegra('ebd-turmas'))<a class="btn btn-sm btn-secondary" href="{{ route('ebd.turmas.index', ['escola_id' => $escola->id]) }}">Turmas</a>@endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
