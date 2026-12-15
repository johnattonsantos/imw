# Quantitativo Regional de EBD

> Atualizacao de 15/12/2026: SREC passa a ser uma instituicao com perfil generico
> Administrador. As referencias abaixo ao perfil antigo sao historicas.
> Aplicar a correcao descrita em `docs/srec_instituicao_acesso_ebd.md`.

- Menu: Relatorios Regionais > EBD > Quantitativo EBD.
- URL: `/regiao/relatorio/ebd/quantitativo`.
- Permissao especifica do relatorio: `regiao-ebd-quantitativo`.
- Nao cria tabelas ou colunas. O relatorio apenas consulta os cadastros existentes.
- Para Administrador Regiao, aplicar a migracao `2026_12_14_120000_grant_ebd_quantitativo_to_regional_admin`
  ou o SQL equivalente `docs/sql/ebd_quantitativo_administrador_regiao.sql`.
  A correcao vincula a permissao existente ao perfil regional sem liberar outros perfis.
- Para Coordenador Regional EBD / Coordenador Regional da EBD, aplicar
  `2026_12_14_121000_grant_ebd_quantitativo_to_regional_coordinator` ou
  `docs/sql/ebd_quantitativo_coordenador_regional.sql`. Corrige o nivel do perfil
  para regional e concede apenas acesso ao menu regional e estatisticas de EBD.
- Aplicar tambem `2026_12_14_122000_create_srec_profile_for_ebd_quantitativo` ou
  `docs/sql/ebd_quantitativo_perfil_srec.sql`. Cria o perfil regional
  **SREC - Secretario Regional de Educacao Crista**, com apenas o menu de
  relatorios regionais e o Quantitativo EBD. Preserva o acesso ao quantitativo
  dos perfis regionais que ja tinham a permissao de estatisticas de EBD.
  Nao atribui o perfil automaticamente a usuarios: vincular o responsavel a sua
  regiao na gestao de usuarios/perfis. Nao cria tabelas nem colunas.

## Consulta

Selecione distrito, igreja e datas e clique em Buscar. Sem a confirmacao, nenhuma
consulta de totalizacao e executada. Apenas igrejas locais ativas, nao excluidas e
nao encerradas dos distritos da regiao logada entram no resultado. Instituicoes de
outra regiao sao rejeitadas, inclusive quando o ID e informado diretamente na URL.

As tres tabelas apresentam os quantitativos por igreja, por distrito e no total
regional. Quando ha filtros de distrito ou igreja, o total regional corresponde
somente ao recorte selecionado. Cada tabela oferece pesquisa, ordenacao, paginacao
e exportacao Excel/PDF. A pesquisa de uma tabela nao altera as outras duas.

## Criterios

| Coluna | Origem e regra |
| --- | --- |
| EBDs | Uma para a igreja sede e uma para cada congregacao ativa, nao excluida e nao extinta em `congregacoes_congregacoes`. As EBDs das congregacoes sao agrupadas na igreja responsavel. A quantidade de classes/turmas nao multiplica EBDs. |
| Alunos | Pessoas distintas em `ebd_alunos` com cadastro ativo e membro nao excluido em `membresia_membros`, pela igreja atual do membro. Inclui cadastrados ainda sem turma. |
| Superintendentes | Pessoas distintas em `ebd_liderancas`, com `ativo = 1` e `cargo = superintendente`, pela igreja do membro nao excluido. |
| Secretarias | Mesmo criterio de lideranca, com `cargo = secretario`. |
| Professores | Pessoas distintas em `ebd_professores` com cadastro ativo e membro nao excluido, pela igreja atual do membro. Inclui professores ainda sem turma. |
| Presencas | Marcacoes `presente = 1` em `ebd_diario_presencas`, pela `data_aula` de `ebd_diarios` no periodo e pela igreja da classe da turma. |
| Ausencias | Marcacoes `presente = 0`, pelo mesmo criterio de diario. Chamadas nao lancadas ou com valor nulo nao sao ausencias. |
| Agenda | Eventos distintos em `ebd_agendas` com `data_inicio` no periodo, pela igreja da classe da turma vinculada. |

Os cadastros sao o retrato **ativo atual**, nao uma reconstituicao historica. As
datas filtram somente a frequencia e a agenda. Inicio e fim sao inclusivos; eventos
ate o ultimo segundo da data final entram na contagem. Presencas/ausencias contam
participacoes em aulas: um aluno presente em duas aulas soma duas presencas.

**Limitacao da agenda:** eventos sem `turma_id` nao possuem igreja identificavel
no modelo atual. Nao sao atribuidos a nenhuma igreja, distrito ou regiao para
evitar vazamento de informacoes e contagens duplicadas entre regioes.

## Implementacao

- Controller: `app/Http/Controllers/RegiaoEbdRelatorioController.php`, metodo `quantitativo`.
- Totalizacao: `app/Services/EbdQuantitativoRegionalService.php`.
- Tela: `resources/views/regiao/relatorios/ebd/quantitativo.blade.php`.
- DataTables e filtros: `public/custom/js/ebd-quantitativo-regional.js`.

As fontes sao agregadas separadamente antes de compor as linhas, para que os
relacionamentos entre alunos, liderancas e diarios nao multipliquem as contagens.
O numero de consultas de totalizacao nao cresce com a quantidade de igrejas.
