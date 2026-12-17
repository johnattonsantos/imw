# Membros inativados por regiao - Administrador do Sistema

URL: `/admin/relatorios/membros-inativados`.
Menu: **Membros inativados por regiao**, abaixo de Pesquisar Membro, visivel
somente ao Administrador do Sistema. A rota exige login e o perfil atual Administrador do Sistema,
de nivel S, realmente vinculado ao usuario e a instituicao selecionada. Ter outro
perfil administrador, ou apenas possuir o perfil sistema sem seleciona-lo, nao
libera a consulta. Nao depende da permissao generica `admin-index`.

## Uso

1. Selecionar o perfil Administrador do Sistema.
2. Acessar a URL diretamente.
3. Selecionar Todas as regioes ou uma regiao especifica.
4. Informar data inicial e final e clicar em Buscar.

O periodo inicial sugerido e 01/11/2025 a 31/10/2026. As duas datas sao inclusivas.
Nao ha totalizacao antes de clicar em Buscar. Periodos invertidos sao rejeitados.
O resultado apresenta somente detalhamento por igreja, com colunas Regiao,
Distrito, Igreja e Membros inativados, total geral no rodape, pesquisa,
ordenacao, paginacao e exportacao Excel/PDF. O filtro de regiao usa o ID historico
no servidor, nao uma pesquisa textual pelo nome ou pelo numero da regiao.
O total exibido acima da tabela e o rodape sempre mostram a mesma soma, de todas
as paginas do recorte e da pesquisa adicional aplicada. Um aviso identifica quando
ha pesquisa adicional. A pesquisa e literal, sem separar palavras, para evitar
que `6 Regiao` encontre outra regiao apenas porque alguma coluna contem `6`.

O botao **Exportar Excel (.xlsx)** gera o arquivo no servidor (Maatwebsite Excel),
sem depender de JSZip ou de extensao Excel do DataTables no navegador. Inclui o
periodo, regiao, pesquisa adicional, todas as linhas correspondentes e total final
numerico. A mesma URL recebe `formato=excel` e passa pela mesma autorizacao de
Administrador do Sistema. O PDF continua disponivel na tabela.
Nao e necessario SQL nem alterar permissoes para estes ajustes.

## Totais e Conferencia

Nas versoes anteriores, o topo mostrava o total do periodo sem pesquisa e o
rodape mostrava o total da pesquisa livre. Portanto, numeros diferentes nesses
dois locais nao representavam necessariamente erro de soma.

O criterio historico abaixo nao foi alterado ao adicionar o filtro regional.
Uma diferenca entre totais de dias/versoes diferentes exige comparar os periodos,
filtros, consultas e dados da base no momento de cada execucao. Nao e possivel
reconstruir um total anterior apenas a partir de uma captura de tela atual.

## Criterio

- Fonte: `membresia_rolpermanente.dt_exclusao` dentro do periodo pesquisado.
- Somente instituicoes do tipo igreja local (`tipo_instituicao_id = 1`).
- Uma pessoa e contada uma vez por igreja e regiao no periodo, mesmo com varios
  registros de baixa na mesma igreja. Se houve baixa em duas igrejas, aparece na
  quantidade de cada uma. O total geral soma as igrejas.
- Inclui baixas por exclusao, falecimento e transferencia para outra igreja.
- Exclui movimentacao interna sede/congregacao, identificada pela modalidade de
  tipo T em `membresia_situacoes`, e registros de rol excluidos logicamente.
- A ausencia de modalidade nao oculta uma baixa com data registrada.
- Nao utiliza `lastrec` nem o status atual do cadastro ou do rol: reintegracoes,
  novas recepcoes e transferencias posteriores nao apagam baixas historicas.
- Igrejas hoje inativas, encerradas ou excluidas continuam identificando seus
  registros historicos. Nao sao listadas igrejas sem baixas no periodo.
- A regiao vem de `regiao_id` do proprio rol, nao da igreja atual do membro.
  Regioes sem identificacao aparecem separadamente, sem atribuir dados a outra.
- O distrito vem de `distrito_id` do rol, antes da coluna Igreja, para distinguir
  igrejas com o mesmo nome. Se houve mudanca de distrito no periodo, os nomes
  historicos sao reunidos com ` / ` na mesma linha da igreja, sem duplicar membros
  ou o total geral. Distrito ausente e indicado como nao informado no historico.

Este e um relatorio de baixas ocorridas no periodo, nao o estoque de pessoas
atualmente inativas. Nao modifica o relatorio existente de Ativos e Inativos.
Nao exige SQL, migracao, novos perfis ou permissoes gravadas no banco.
