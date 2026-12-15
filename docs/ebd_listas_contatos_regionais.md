# Listas Regionais de EBD com Contatos

> Atualizacao de 15/12/2026: o acesso da SREC passa a ser do Administrador da
> instituicao SREC, nao de um perfil chamado SREC. Consultar a correcao em
> `docs/srec_instituicao_acesso_ebd.md` apos as etapas historicas abaixo.

Menu: Relatorios Regionais > EBD.

| Relatorio | URL | Permissao |
| --- | --- | --- |
| Contato superintendentes | `/regiao/relatorio/ebd/lista-superintendentes` | `regiao-ebd-lista-superintendentes` |
| Contato professores | `/regiao/relatorio/ebd/lista-professores` | `regiao-ebd-lista-professores` |

## Acesso

Administrador Regiao, Coordenador Regional EBD e SREC, todos de nivel regional.
Aplicar `2026_12_14_123000_grant_ebd_contact_reports_to_regional_profiles` ou
`docs/sql/ebd_listas_contatos_regionais.sql`. Nenhuma tabela ou coluna e criada.
O script pode ser executado novamente e nao atribui perfis a usuarios.
As permissoes dos outros relatorios nao sao modificadas.

## Uso e Dados

1. Selecionar distrito, igreja e situacao do cadastro EBD (padrao: ativos).
2. Clicar em Buscar. Antes disso, apenas os filtros sao carregados.
3. Pesquisar ou ordenar a lista no DataTable e exportar para Excel/PDF.

Cada pessoa aparece uma vez, mesmo com varios cadastros ou turmas de EBD.
Superintendentes sao identificados por `ebd_liderancas.cargo = superintendente`;
professores, pela existencia do cadastro em `ebd_professores`.
A situacao e a do cadastro EBD, nao a do membro.

Os dados de contato vem de `membresia_contatos` do membro: telefone preferencial,
WhatsApp, telefone alternativo, e-mail preferencial e e-mail alternativo.
Campos sem informacao aparecem como `-`, sem excluir a pessoa da lista.
Membros e contatos excluidos logicamente nao sao utilizados.

Distrito e igreja correspondem a igreja atual do membro e ao distrito pai dessa
igreja. Apenas igrejas locais ativas, nao encerradas e nao excluidas da regiao
logada entram na consulta. IDs de instituicoes de outra regiao sao rejeitados.
Nao ha filtro de datas: sao listas dos cadastros atuais.
