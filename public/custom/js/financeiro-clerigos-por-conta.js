(function (window, document) {
    'use strict';
    const elemento = document.getElementById('financeiro-clerigos-config');
    if (!elemento) return;
    const config = JSON.parse(elemento.textContent);
    const contas = config.contas;
    const moeda = valor => (Number(valor) / 100).toLocaleString('pt-BR', {
        minimumFractionDigits: 2, maximumFractionDigits: 2
    });

    function somar(destino, registro) {
        contas.forEach(conta => {
            destino.contas[conta.id] = (destino.contas[conta.id] || 0) + Number(registro.contas[conta.id] || 0);
        });
        destino.total += Number(registro.total);
    }

    function resumir(registros) {
        const distritos = new Map();
        const total = { contas: {}, total: 0 };
        registros.forEach(registro => {
            if (!distritos.has(registro.distrito_id)) {
                distritos.set(registro.distrito_id, {
                    distrito: registro.distrito, igrejas: new Map(), contas: {}, total: 0
                });
            }
            const distrito = distritos.get(registro.distrito_id);
            if (!distrito.igrejas.has(registro.igreja_id)) {
                distrito.igrejas.set(registro.igreja_id, {
                    igreja: registro.igreja, registros: [], contas: {}, total: 0
                });
            }
            const igreja = distrito.igrejas.get(registro.igreja_id);
            igreja.registros.push(registro);
            somar(igreja, registro);
            somar(distrito, registro);
            somar(total, registro);
        });
        return { distritos: distritos, total: total };
    }

    function valores(linha, excel) {
        const formatar = valor => excel ? Number(valor) / 100 : moeda(valor);
        return contas.map(conta => formatar(linha.contas[conta.id] || 0)).concat(formatar(linha.total));
    }

    function linhasExportacao(registros, excel) {
        const resumo = resumir(registros);
        const linhas = [];
        resumo.distritos.forEach(distrito => {
            distrito.igrejas.forEach(igreja => {
                igreja.registros.forEach(registro => {
                    linhas.push([registro.distrito, registro.igreja, registro.clerigo].concat(valores(registro, excel)));
                });
                linhas.push([distrito.distrito, igreja.igreja, 'Subtotal da igreja'].concat(valores(igreja, excel)));
            });
            linhas.push([distrito.distrito, 'Subtotal do distrito', '-'].concat(valores(distrito, excel)));
        });
        linhas.push(['Total geral', '-', '-'].concat(valores(resumo.total, excel)));
        // Nomes sao textos; nao permitir formulas em celulas do Excel.
        return excel ? linhas.map(linha => linha.map((valor, indice) =>
            indice < 3 && /^\s*[=+@-]/.test(valor) ? "'" + valor : valor
        )) : linhas;
    }

    function atualizar(api) {
        // Somente linhas de clerigos participam das somas, nunca os subtotais.
        const registros = api.rows({ search: 'applied', page: 'all' }).data().toArray();
        const resumo = resumir(registros);
        const footer = api.table().footer();
        const rodape = footer && footer.rows[0];
        if (rodape) {
            rodape.cells[0].textContent = registros.length === config.registros.length ? 'Total geral' : 'Total da pesquisa';
            valores(resumo.total, false).forEach((valor, index) => {
                rodape.cells[index + 3].textContent = valor;
            });
        }
        const tbody = document.querySelector('#financeiro-clerigos-subtotais tbody');
        tbody.innerHTML = '';
        function adicionar(nome, igreja, linha, subtotal) {
            const tr = document.createElement('tr');
            if (subtotal) tr.className = 'font-weight-bold table-light';
            [nome, igreja].concat(valores(linha, false)).forEach((valor, index) => {
                const td = document.createElement('td');
                td.textContent = valor;
                if (index >= 2) td.className = 'text-right';
                tr.appendChild(td);
            });
            tbody.appendChild(tr);
        }
        resumo.distritos.forEach(distrito => {
            distrito.igrejas.forEach(igreja => adicionar(distrito.distrito, igreja.igreja, igreja, false));
            adicionar(distrito.distrito, 'Subtotal do distrito', distrito, true);
        });
    }

    window.IMWFinanceiroClerigos = { resumir: resumir, linhasExportacao: linhasExportacao };
    if (typeof window.DataTable !== 'function') return;

    function exportar(excel) {
        return {
            modifier: { search: 'applied', page: 'all' },
            customizeData: function (data) {
                const registros = tabela.rows({ search: 'applied', order: 'applied', page: 'all' }).data().toArray();
                data.header = ['Distrito', 'Igreja', 'Cl\u00e9rigo'].concat(contas.map(conta => conta.titulo), ['Total']);
                data.body = linhasExportacao(registros, excel);
                data.footer = [];
            }
        };
    }

    const colunas = ['distrito', 'igreja', 'clerigo'].map(campo => ({
        data: campo, render: window.DataTable.render.text()
    }));
    const renderMoeda = (valor, tipo) => tipo === 'display' || tipo === 'filter' ? moeda(valor) : Number(valor);
    contas.forEach(conta => colunas.push({
        data: registro => Number(registro.contas[conta.id] || 0), render: renderMoeda, className: 'text-right'
    }));
    colunas.push({ data: 'total', render: renderMoeda, className: 'text-right' });

    const tabela = new window.DataTable('#financeiro-clerigos-por-conta', {
        data: config.registros,
        columns: colunas,
        scrollX: true,
        autoWidth: false,
        pageLength: 25,
        lengthMenu: [10, 25, 50, 100],
        order: [[0, 'asc'], [1, 'asc'], [2, 'asc']],
        language: {
            decimal: ',', thousands: '.', emptyTable: 'Nenhum registro encontrado',
            info: 'Mostrando _START_ a _END_ de _TOTAL_ registros', infoEmpty: 'Nenhum registro encontrado',
            infoFiltered: '(de _MAX_ registros)', lengthMenu: 'Mostrar _MENU_ registros', search: 'Pesquisar:',
            zeroRecords: 'Nenhum registro encontrado',
            paginate: { first: 'Primeiro', last: '\u00daltimo', next: 'Pr\u00f3ximo', previous: 'Anterior' }
        },
        layout: {
            topStart: { buttons: [
                'pageLength',
                { extend: 'excelHtml5', text: 'Excel', className: 'btn btn-primary btn-rounded',
                    title: config.titulo, footer: false, exportOptions: exportar(true) },
                { extend: 'pdfHtml5', text: 'PDF', className: 'btn btn-primary btn-rounded',
                    title: config.titulo, footer: false, orientation: 'landscape',
                    pageSize: contas.length > 5 ? 'A3' : 'A4', exportOptions: exportar(false),
                    customize: function (doc) {
                        doc.pageMargins = [20, 25, 20, 35];
                        doc.defaultStyle.fontSize = Math.max(4, 9 - Math.floor(contas.length / 3));
                        doc.styles.tableHeader.fontSize = doc.defaultStyle.fontSize;
                        const table = doc.content.find(item => item.table);
                        if (table) table.table.widths = Array(contas.length + 4).fill('*');
                        doc.footer = function (page, pages) {
                            return { text: 'P\u00e1gina ' + page + ' de ' + pages, alignment: 'right', margin: [20, 10] };
                        };
                    }
                }
            ] },
            topEnd: 'search', bottomStart: 'info', bottomEnd: 'paging'
        },
        drawCallback: function () { atualizar(this.api()); }
    });
})(window, document);
