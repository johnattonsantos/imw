(function () {
    'use strict';
    const distrito = document.getElementById('distrito_id');
    const igreja = document.getElementById('igreja_id');
    const opcoes = Array.from(igreja.options).map(opcao => opcao.cloneNode(true));
    function filtrarIgrejas() {
        const selecionada = igreja.value;
        igreja.replaceChildren(...opcoes.filter(opcao => !opcao.value || !distrito.value || opcao.dataset.distrito === distrito.value)
            .map(opcao => opcao.cloneNode(true)));
        igreja.value = Array.from(igreja.options).some(opcao => opcao.value === selecionada) ? selecionada : '';
    }
    distrito.addEventListener('change', filtrarIgrejas);
    filtrarIgrejas();
    const table = document.getElementById('ebd-lista-contatos');
    if (!table) return;
    new DataTable(table, {
        autoWidth: false, pageLength: 25, order: [[0, 'asc'], [1, 'asc'], [2, 'asc']],
        layout: {
            topStart: { buttons: [
                'pageLength',
                { extend: 'excelHtml5', text: 'Excel', title: table.dataset.titulo, className: 'btn btn-primary btn-rounded',
                    exportOptions: { escapeExcelFormula: true } },
                { extend: 'pdfHtml5', text: 'PDF', title: table.dataset.titulo, orientation: 'landscape', pageSize: 'A3', className: 'btn btn-primary btn-rounded',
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
            emptyTable: 'Nenhum registro encontrado', zeroRecords: 'Nenhum registro encontrado',
            info: 'Mostrando _START_ a _END_ de _TOTAL_ registros', infoEmpty: 'Nenhum registro encontrado',
            infoFiltered: '(de _MAX_ registros)',
            buttons: { pageLength: { _: 'Mostrar %d registros', '-1': 'Mostrar todos' } },
            paginate: { first: 'Primeiro', last: 'Ultimo', next: 'Proximo', previous: 'Anterior' }
        }
    });
})();
