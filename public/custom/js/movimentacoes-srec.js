(function () {
    'use strict';
    const inicio = document.getElementById('data_inicio'), fim = document.getElementById('data_fim');
    inicio.addEventListener('change', () => { fim.min = inicio.value; });
    fim.min = inicio.value;
    const table = document.getElementById('movimentacoes-srec');
    if (!table) return;
    const moeda = centavos => (centavos / 100).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const exportOptions = {
        escapeExcelFormula: true, modifier: { search: 'applied', page: 'all' },
        format: {
            body: (valor, linha, coluna, node) => coluna === 10 || coluna === 11
                ? (Number(node.dataset.centavos) / 100).toFixed(2) : node.textContent,
            footer: (valor, coluna, node) => coluna === 10 || coluna === 11
                ? (Number(node.dataset.centavos) / 100).toFixed(2) : node.textContent
        }
    };
    new DataTable(table, {
        autoWidth: false, deferRender: false, pageLength: 25, order: [[2, 'asc'], [0, 'asc']],
        search: { smart: false }, columnDefs: [{ targets: [10, 11], type: 'num-fmt' }],
        layout: {
            topStart: { buttons: ['pageLength',
                { extend: 'excelHtml5', text: 'Excel', title: table.dataset.titulo, messageTop: table.dataset.recorte, footer: true, exportOptions, className: 'btn btn-primary btn-rounded' },
                { extend: 'pdfHtml5', text: 'PDF', title: table.dataset.titulo, messageTop: table.dataset.recorte, footer: true, exportOptions, orientation: 'landscape', pageSize: 'A3', className: 'btn btn-primary btn-rounded',
                    customize: doc => { doc.defaultStyle.fontSize = 7; doc.styles.tableHeader.fontSize = 7; }
                }
            ] }, topEnd: 'search', bottomStart: 'info', bottomEnd: 'paging'
        },
        language: {
            decimal: ',', thousands: '.', search: 'Pesquisar:', emptyTable: 'Nenhuma movimentacao encontrada', zeroRecords: 'Nenhum registro encontrado',
            info: 'Mostrando _START_ a _END_ de _TOTAL_ registros', infoEmpty: 'Nenhum registro encontrado', infoFiltered: '(de _MAX_ registros)',
            buttons: { pageLength: { _: 'Mostrar %d registros', '-1': 'Mostrar todos' } },
            paginate: { first: 'Primeiro', last: 'Ultimo', next: 'Proximo', previous: 'Anterior' }
        },
        footerCallback: function () {
            const api = this.api(); let entradas = 0, saidas = 0;
            api.rows({ search: 'applied', page: 'all' }).nodes().toArray().forEach(row => {
                if (row.dataset.vigente !== '1') return;
                if (row.dataset.tipo === 'E') entradas += Number(row.dataset.centavos);
                if (row.dataset.tipo === 'S') saidas += Number(row.dataset.centavos);
            });
            [[10, entradas], [11, saidas]].forEach(([coluna, valor]) => {
                const cell = api.column(coluna).footer(); cell.dataset.centavos = String(valor); cell.textContent = moeda(valor);
            });
            document.getElementById('srec-entradas').textContent = 'R$ ' + moeda(entradas);
            document.getElementById('srec-saidas').textContent = 'R$ ' + moeda(saidas);
            document.getElementById('srec-resultado').textContent = 'R$ ' + moeda(entradas - saidas);
        }
    });
})();
