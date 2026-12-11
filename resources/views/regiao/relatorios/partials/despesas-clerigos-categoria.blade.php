<style>
    .despesas-clerigos-relatorio th.col-conta {
        min-width: 140px;
        width: 160px;
        max-width: 190px;
        white-space: normal !important;
        overflow-wrap: anywhere;
        line-height: 1.35;
        vertical-align: middle;
        text-align: center !important;
    }
    .despesas-clerigos-relatorio td.col-conta { white-space: nowrap; }
</style>
<div class="col-12 layout-spacing despesas-clerigos-relatorio">
    <div class="statbox widget box box-shadow">
        <div class="widget-content widget-content-area">
            <h4>{{ $titulo }}</h4>
            <p class="small text-muted">
                Somente saídas consolidadas (conciliado = 1) das contas 53, 54, 65, 66 e 121,
                pela data de movimento, considerando os meses completos selecionados.
                Média mensal = Total / {{ $despesasClerigos['meses'] }} mês(es), incluindo meses sem pagamento.
                Sem clérigo vinculado ao lançamento, o nome será “Não especificado”.
            </p>
            @if ($despesasClerigos['contas_nao_cadastradas'])
                <div class="alert alert-warning" role="alert">
                    IDs não encontrados no plano de contas: {{ implode(', ', $despesasClerigos['contas_nao_cadastradas']) }}.
                    As colunas foram mantidas, sem presumir contas substitutas.
                </div>
            @endif
            <div class="table-responsive">
                <table id="despesas-clerigos-categoria" class="table table-bordered table-striped table-hover" style="width:100%">
                    <thead><tr>
                        <th>Distrito</th><th>Igreja</th><th>Nome</th>
                        @foreach ($despesasClerigos['contas'] as $conta)
                            <th class="col-conta" title="{{ $conta['titulo'] }}">{{ $conta['titulo'] }}</th>
                        @endforeach
                        <th>Total</th><th>Média</th>
                    </tr></thead>
                    <tbody>
                        @foreach ($despesasClerigos['registros'] as $registro)
                            <tr>
                                <td>{{ $registro['distrito'] }}</td><td>{{ $registro['igreja'] }}</td>
                                <td>{{ $registro['nome'] }}</td>
                                @foreach ($despesasClerigos['contas'] as $conta)
                                    <td class="col-conta text-right">{{ number_format($registro['contas'][$conta['id']] / 100, 2, ',', '.') }}</td>
                                @endforeach
                                <td class="text-right">{{ number_format($registro['valor_centavos'] / 100, 2, ',', '.') }}</td>
                                <td class="text-right">{{ number_format($registro['media_centavos'] / 100, 2, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot><tr class="font-weight-bold">
                        <th>Total geral</th><th>-</th><th>-</th>
                        @foreach ($despesasClerigos['contas'] as $conta)
                            <th class="col-conta text-right">{{ number_format($despesasClerigos['totais_contas'][$conta['id']] / 100, 2, ',', '.') }}</th>
                        @endforeach
                        <th class="text-right">{{ number_format($despesasClerigos['total_centavos'] / 100, 2, ',', '.') }}</th>
                        <th class="text-right">{{ number_format($despesasClerigos['media_total_centavos'] / 100, 2, ',', '.') }}</th>
                    </tr></tfoot>
                </table>
            </div>
        </div>
    </div>
</div>
<script id="despesas-clerigos-config" type="application/json">@json(['titulo' => $titulo, 'dados' => $despesasClerigos])</script>
