(function (window, document) {
    'use strict';
    const configElement = document.getElementById('despesas-clerigos-config');
    if (!configElement || typeof window.DataTable !== 'function') return;
    const config = JSON.parse(configElement.textContent);
    const meses = config.dados.meses;
    const contas = config.dados.contas;
    const indiceTotal = 3 + contas.length;
    const moeda = centavos => (Number(centavos) / 100).toLocaleString('pt-BR', {
        minimumFractionDigits: 2, maximumFractionDigits: 2
    });
    const media = centavos => Math.sign(centavos) * Math.round(Math.abs(centavos) / meses);
    const renderMoeda = (valor, tipo) => tipo === 'display' || tipo === 'filter' ? moeda(valor) : Number(valor);

    function registros(api) {
        return api.rows({ search: 'applied', order: 'applied', page: 'all' }).data().toArray();
    }

    function totalizar(linhas) {
        const totais = { valor: 0, contas: {} };
        contas.forEach(conta => { totais.contas[conta.id] = 0; });
        linhas.forEach(linha => {
            totais.valor += Number(linha.valor_centavos);
            contas.forEach(conta => { totais.contas[conta.id] += Number(linha.contas[conta.id] || 0); });
        });
        return totais;
    }

    function exportacao(excel) {
        const formatar = centavos => excel ? Number(centavos) / 100 : moeda(centavos);
        return {
            modifier: { search: 'applied', page: 'all' },
            customizeData: function (data) {
                const linhas = registros(tabela);
                const total = totalizar(linhas);
                data.header = ['Distrito', 'Igreja', 'Nome'].concat(contas.map(conta => conta.titulo), ['Total', 'M\u00e9dia']);
                data.body = linhas.map(linha => {
                    const textos = [linha.distrito, linha.igreja, linha.nome].map(valor =>
                        excel && /^\s*[=+@-]/.test(valor) ? "'" + valor : valor
                    );
                    return textos.concat(contas.map(conta => formatar(linha.contas[conta.id] || 0)),
                        [formatar(linha.valor_centavos), formatar(linha.media_centavos)]);
                });
                data.body.push(['Total geral', '-', '-'].concat(contas.map(conta => formatar(total.contas[conta.id])),
                    [formatar(total.valor), formatar(media(total.valor))]));
                data.footer = [];
            }
        };
    }

    function quebrarCabecalhoExcel(xlsx) {
        const sheet = xlsx.xl.worksheets['sheet1.xml'];
        const header = Array.from(sheet.getElementsByTagName('row')).find(row => {
            const cells = row.getElementsByTagName('c');
            return cells.length >= 3 && cells[0].textContent === 'Distrito'
                && cells[1].textContent === 'Igreja' && cells[2].textContent === 'Nome';
        });
        if (!header) return;
        const cells = Array.from(header.getElementsByTagName('c'));
        const styles = xlsx.xl['styles.xml'];
        const xfs = styles.getElementsByTagName('cellXfs')[0];
        const formatos = xfs.getElementsByTagName('xf');
        const formato = formatos[Number(cells[0].getAttribute('s') || 0)].cloneNode(true);
        let alinhamento = formato.getElementsByTagName('alignment')[0];
        if (!alinhamento) {
            alinhamento = styles.createElementNS(formato.namespaceURI, 'alignment');
            formato.appendChild(alinhamento);
        }
        alinhamento.setAttribute('wrapText', '1');
        alinhamento.setAttribute('vertical', 'center');
        formato.setAttribute('applyAlignment', '1');
        const styleId = formatos.length;
        xfs.appendChild(formato);
        xfs.setAttribute('count', String(styleId + 1));
        cells.forEach(cell => cell.setAttribute('s', String(styleId)));
        header.setAttribute('ht', '80');
        header.setAttribute('customHeight', '1');
        Array.from(sheet.getElementsByTagName('col')).forEach(col => {
            if (Number(col.getAttribute('min')) >= 4 && Number(col.getAttribute('max')) <= indiceTotal) {
                col.setAttribute('width', '26');
                col.setAttribute('customWidth', '1');
            }
        });
    }

    const colunas = ['distrito', 'igreja', 'nome'].map(campo => ({
        data: campo, render: window.DataTable.render.text()
    }));
    contas.forEach(conta => colunas.push({
        data: linha => Number(linha.contas[conta.id] || 0), render: renderMoeda, className: 'col-conta text-right'
    }));
    ['valor_centavos', 'media_centavos'].forEach(campo => colunas.push({
        data: campo, render: renderMoeda, className: 'text-right'
    }));

    const tabela = new window.DataTable('#despesas-clerigos-categoria', {
        data: config.dados.registros,
        columns: colunas,
        autoWidth: false,
        scrollX: true,
        order: [[0, 'asc'], [1, 'asc'], [2, 'asc']],
        pageLength: 25,
        lengthMenu: [10, 25, 50, 100],
        language: {
            decimal: ',', thousands: '.', emptyTable: 'Nenhuma despesa encontrada no per\u00edodo para esta categoria e regi\u00e3o.',
            info: 'Mostrando _START_ a _END_ de _TOTAL_ registros', infoEmpty: 'Nenhum registro encontrado',
            infoFiltered: '(de _MAX_ registros)', lengthMenu: 'Mostrar _MENU_ registros', search: 'Pesquisar:',
            zeroRecords: 'Nenhum registro encontrado',
            paginate: { first: 'Primeiro', last: '\u00daltimo', next: 'Pr\u00f3ximo', previous: 'Anterior' }
        },
        layout: {
            topStart: { buttons: [
                'pageLength',
                { extend: 'excelHtml5', text: 'Excel', className: 'btn btn-primary btn-rounded',
                    title: config.titulo, footer: false, exportOptions: exportacao(true), customize: quebrarCabecalhoExcel },
                { extend: 'pdfHtml5', text: 'PDF', className: 'btn btn-primary btn-rounded',
                    title: config.titulo, footer: false, orientation: 'landscape', pageSize: 'A3',
                    exportOptions: exportacao(false),
                    customize: function (doc) {
                        doc.pageMargins = [20, 25, 20, 35];
                        doc.defaultStyle.fontSize = 8;
                        doc.styles.tableHeader.fontSize = 8;
                        doc.styles.title.fontSize = 12;
                        const tabelaPdf = doc.content.find(item => item.table);
                        if (tabelaPdf) tabelaPdf.table.widths = [90, 100, 100].concat(contas.map(() => '*'), [70, 70]);
                        doc.footer = function (page, pages) {
                            return { text: 'P\u00e1gina ' + page + ' de ' + pages, alignment: 'right', margin: [20, 10] };
                        };
                    }
                }
            ] },
            topEnd: 'search', bottomStart: 'info', bottomEnd: 'paging'
        },
        drawCallback: function () {
            const api = this.api();
            const linhas = registros(api);
            const total = totalizar(linhas);
            const footer = api.table().footer();
            if (!footer) return;
            footer.rows[0].cells[0].textContent = linhas.length === config.dados.registros.length ? 'Total geral' : 'Total da pesquisa';
            contas.forEach((conta, index) => { footer.rows[0].cells[3 + index].textContent = moeda(total.contas[conta.id]); });
            footer.rows[0].cells[indiceTotal].textContent = moeda(total.valor);
            footer.rows[0].cells[indiceTotal + 1].textContent = moeda(media(total.valor));
        }
    });
})(window, document);
