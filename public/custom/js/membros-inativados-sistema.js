(function () {
    'use strict';
    const inicio = document.getElementById('data_inicio');
    const fim = document.getElementById('data_fim');
    inicio.addEventListener('change', () => { fim.min = inicio.value; });
    fim.min = inicio.value;
    document.querySelectorAll('.inativados-sistema-table').forEach(table => {
        new DataTable(table, {
            autoWidth: false, pageLength: 25, order: [[0, 'asc'], [1, 'asc'], [2, 'asc']],
            columnDefs: [{ targets: -1, type: 'num' }],
            layout: {
                topStart: { buttons: [
                    'pageLength',
                    { extend: 'excelHtml5', text: 'Excel', title: table.dataset.titulo, messageTop: table.dataset.periodo, footer: true,
                        exportOptions: { escapeExcelFormula: true }, className: 'btn btn-primary btn-rounded' },
                    { extend: 'pdfHtml5', text: 'PDF', title: table.dataset.titulo, messageTop: table.dataset.periodo, footer: true,
                        orientation: 'landscape', pageSize: 'A4', className: 'btn btn-primary btn-rounded',
                        customize: function (doc) {
                            doc.defaultStyle.fontSize = 9;
                            doc.styles.tableHeader.fontSize = 9;
                            doc.footer = (pagina, paginas) => ({ text: pagina + ' / ' + paginas, alignment: 'right', margin: [20, 10] });
                        }
                    }
                ] },
                topEnd: 'search', bottomStart: 'info', bottomEnd: 'paging'
            },
            language: {
                lengthMenu: 'Mostrar _MENU_ registros', search: 'Pesquisar:',
                emptyTable: 'Nenhum membro inativado no periodo', zeroRecords: 'Nenhum registro encontrado',
                info: 'Mostrando _START_ a _END_ de _TOTAL_ registros', infoEmpty: 'Nenhum registro encontrado',
                infoFiltered: '(de _MAX_ registros)',
                buttons: { pageLength: { _: 'Mostrar %d registros', '-1': 'Mostrar todos' } },
                paginate: { first: 'Primeiro', last: 'Ultimo', next: 'Proximo', previous: 'Anterior' }
            },
            footerCallback: function () {
                const api = this.api();
                const coluna = api.columns().count() - 1;
                const total = api.column(coluna, { search: 'applied' }).data().toArray()
                    .reduce((soma, valor) => soma + Number(valor || 0), 0);
                api.column(0).footer().textContent = api.search() || api.columns().search().toArray().some(Boolean) ? 'Total da pesquisa' : 'Total geral';
                api.column(coluna).footer().textContent = total.toLocaleString('pt-BR');
            }
        });
    });
})();
