@extends('template.layout')

@section('extras-css')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-beta.1/dist/css/select2.min.css" rel="stylesheet" />
@endsection

@section('content')
    @include('extras.alerts')

    <div class="col-lg-12 col-12 layout-spacing">
        <div class="statbox widget box box-shadow">
            <div class="widget-header">
                <div class="row">
                    <div class="col-xl-12 col-md-12 col-sm-12 col-12">
                        <h4>EBD Alunos da igreja: <u>{{ $instituicao }}</u></h4>
                    </div>
                </div>
            </div>

            <div class="widget-content widget-content-area">
                <div class="alert alert-info">
                    <strong>Aluno selecionado:</strong> {{ $aluno->membro->nome ?? '-' }}
                </div>

                <form method="POST" action="{{ route('ebd.alunos.vinculos.store', $aluno->id) }}" class="mb-4">
                    @csrf
                    <div class="form-group row mb-4">
                        <div class="col-lg-2 text-right">
                            <label class="control-label">Turma:</label>
                        </div>
                        <div class="col-lg-6">
                            <select id="turma_id" name="turma_id" class="form-control" required>
                                <option value="">Selecione</option>
                                @foreach ($turmas as $turma)
                                    <option value="{{ $turma->id }}">
                                        {{ $turma->classe->escola->nome ?? 'EBD' }} / {{ $turma->nome }} - {{ $turma->classe->nome ?? '-' }} ({{ $turma->ano }}{{ $turma->semestre ? '/'.$turma->semestre : '' }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-lg-4">
                            <button class="btn btn-primary" type="submit">
                                <x-bx-plus /> Adicionar Aluno na turma
                            </button>
                            <a href="{{ route('ebd.alunos.index') }}" class="btn btn-secondary">Voltar</a>
                        </div>
                    </div>
                </form>

                <blockquote class="blockquote">
                    <h5>Turmas em que o aluno está ativo</h5>
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Turma</th>
                                    <th>Classe</th>
                                    <th>Professor</th>
                                    <th>Entrada</th>
                                    <th>Ação</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($vinculosAtivos as $vinculo)
                                    <tr>
                                        <td>{{ $vinculo->turma->nome ?? '-' }}</td>
                                        <td>{{ $vinculo->turma->classe->nome ?? '-' }}</td>
                                        <td>{{ $vinculo->turma->professor->membro->nome ?? '-' }}</td>
                                        <td>{{ optional($vinculo->data_entrada)->format('d/m/Y') ?? '-' }}</td>
                                        <td>
                                            <form method="POST" action="{{ route('ebd.alunos.vinculos.destroy', [$aluno->id, $vinculo->turma_id]) }}" onsubmit="return confirm('Remover aluno desta turma?')">
                                                @csrf
                                                @method('DELETE')
                                                <button class="btn btn-sm btn-danger">Remover</button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center">Aluno ainda não está vinculado em nenhuma turma.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </blockquote>
            </div>
        </div>
    </div>
@endsection

@section('extras-scripts')
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-beta.1/dist/js/select2.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-beta.1/dist/js/i18n/pt-BR.js"></script>
    <script>
        $.fn.select2.defaults.set('language', 'pt-BR');
        $('#turma_id').select2({
            width: '100%',
            placeholder: 'Selecione',
            allowClear: true
        });
    </script>
@endsection
