# Movimentacoes SREC

- Menu: Financeiro > Movimentacoes SREC.
- URL: `/financeiro/relatorio/movimentacoes-srec`.
- Na instituicao SREC, este e o unico submenu exibido em Financeiro. Os demais
  submenus financeiros ficam ocultos apenas nesse contexto; Relatorios Gerais
  e os menus das outras instituicoes permanecem inalterados.
- Acesso: Administrador na instituicao SREC ou Administrador Regional com seu
  perfil regional selecionado. O vinculo real e conferido no banco; o nome do
  usuario ou os dados da sessao, isoladamente, nao concedem acesso.

O Administrador da SREC consulta somente sua propria instituicao. O Administrador
Regional consulta as instituicoes de tipo SREC diretamente vinculadas a sua
regiao, podendo escolher uma delas ou todas. Administradores de igrejas, outras
pastas, coordenadores de EBD e usuarios de outras regioes nao recebem acesso.
Nao exige novo perfil, tabela, coluna ou SQL de permissao.

## Uso

1. Selecionar a SREC (quando houver mais de uma disponivel ao perfil regional).
2. Opcionalmente informar datas inicial/final de movimento, tipo e situacao.
3. Clicar em Buscar. Datas em branco consultam todo o historico.
4. Usar pesquisa, ordenacao e paginacao ou exportar Excel/PDF.

A fonte e `financeiro_lancamentos.instituicao_id`, nunca o lancamento regional
apenas por mencionar a SREC como destino. Somente IDs do escopo autorizado podem
ser consultados. As datas filtram `data_movimento`, nao `data_lancamento`.

Cada linha exibe identificador, SREC, datas de movimento/lancamento/vencimento/
consolidacao, caixa, plano de contas, pagante/favorecido, descricao, entrada,
saida e situacao. Contas ou caixas ausentes nao ocultam o lancamento. O nome do
pagante/favorecido utiliza o texto registrado ou o cadastro vinculado de membro,
clerigo ou fornecedor.

## Totais

Todos os lancamentos inclui pendentes, consolidados, estornados e excluidos.
Estornos e exclusoes sao identificados, mas nao entram em entradas/saidas vigentes.
Entradas e saidas vigentes incluem consolidados e pendentes do recorte.
Resultado do recorte = entradas vigentes - saidas vigentes. Nao representa saldo
de abertura de caixa nem substitui o Livro Caixa.

As somas usam centavos inteiros. A pesquisa recalcula os indicadores e o rodape
em todas as paginas encontradas. Excel/PDF incluem as linhas filtradas, com as
situacoes registradas e o total vigente no final. Os numeros em registros
estornados/excluidos sao exibidos para conferencia, nao como valores vigentes.

O relatorio e somente de consulta: nao permite editar, excluir, consolidar ou
estornar. As permissoes dos outros menus financeiros permanecem inalteradas.
