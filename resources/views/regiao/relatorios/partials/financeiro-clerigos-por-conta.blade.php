<div class="col-12 layout-spacing">
    <div class="statbox widget box box-shadow">
        <div class="widget-content widget-content-area">
            <h4 class="mb-3">{{ $titulo }} - por clérigo e conta</h4>
            <p class="text-muted small">
                Uma linha por igreja e clérigo. Cada coluna identifica o número e o nome da conta aplicada no período.
                Lançamentos sem identificação são mantidos como “Clérigo não informado”.
                A pesquisa atualiza os totais e as exportações.
            </p>
            <div class="table-responsive">
                <table id="financeiro-clerigos-por-conta" class="table table-bordered table-striped table-hover nowrap" style="width:100%">
                    <thead>
                        <tr>
                            <th>Distrito</th>
                            <th>Igreja</th>
                            <th>Clérigo</th>
                            @foreach ($detalhamento['contas'] as $conta)
                                <th>{{ $conta['titulo'] }}</th>
                            @endforeach
                            <th>Total por clérigo</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($detalhamento['registros'] as $registro)
                            <tr>
                                <td>{{ $registro['distrito'] }}</td>
                                <td>{{ $registro['igreja'] }}</td>
                                <td>{{ $registro['clerigo'] }}</td>
                                @foreach ($detalhamento['contas'] as $conta)
                                    <td class="text-right">{{ number_format(($registro['contas'][$conta['id']] ?? 0) / 100, 2, ',', '.') }}</td>
                                @endforeach
                                <td class="text-right">{{ number_format($registro['total'] / 100, 2, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="font-weight-bold">
                            <th>Total geral</th><th>-</th><th>-</th>
                            @foreach ($detalhamento['contas'] as $conta)
                                <th class="text-right">{{ number_format(($detalhamento['total']['contas'][$conta['id']] ?? 0) / 100, 2, ',', '.') }}</th>
                            @endforeach
                            <th class="text-right">{{ number_format($detalhamento['total']['total'] / 100, 2, ',', '.') }}</th>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <h5 class="mt-4 mb-3">Subtotais por igreja e distrito</h5>
            <div class="table-responsive">
                <table class="table table-bordered table-striped" id="financeiro-clerigos-subtotais">
                    <thead>
                        <tr>
                            <th>Distrito</th><th>Igreja / subtotal</th>
                            @foreach ($detalhamento['contas'] as $conta)
                                <th>{{ $conta['titulo'] }}</th>
                            @endforeach
                            <th>Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($detalhamento['igrejas'] as $igreja)
                            <tr>
                                <td>{{ $igreja['distrito'] }}</td><td>{{ $igreja['igreja'] }}</td>
                                @foreach ($detalhamento['contas'] as $conta)
                                    <td class="text-right">{{ number_format(($igreja['contas'][$conta['id']] ?? 0) / 100, 2, ',', '.') }}</td>
                                @endforeach
                                <td class="text-right">{{ number_format($igreja['total'] / 100, 2, ',', '.') }}</td>
                            </tr>
                        @endforeach
                        @foreach ($detalhamento['distritos'] as $distrito)
                            <tr class="font-weight-bold table-light">
                                <td>{{ $distrito['distrito'] }}</td><td>Subtotal do distrito</td>
                                @foreach ($detalhamento['contas'] as $conta)
                                    <td class="text-right">{{ number_format(($distrito['contas'][$conta['id']] ?? 0) / 100, 2, ',', '.') }}</td>
                                @endforeach
                                <td class="text-right">{{ number_format($distrito['total'] / 100, 2, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<script type="application/json" id="financeiro-clerigos-config">@json(['titulo' => $titulo, 'contas' => $detalhamento['contas'], 'registros' => $detalhamento['registros']])</script>
