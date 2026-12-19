# SREC como instituicao

SREC significa Secretaria Regional de Educacao Crista. E uma pasta/instituicao
vinculada a regiao, nao um cargo de usuario nem um perfil de acesso.

## Acesso

O usuario seleciona a instituicao SREC da sua regiao com o perfil generico
**Administrador**, ja existente. O sistema considera o tipo da instituicao e o
vinculo real do usuario para disponibilizar os menus **Financeiro** e
**Relatorios Gerais**. Em Relatorios Gerais ficam:

- Membros por Ministerio (incluindo PDF).
- EBD: somente Quantitativo EBD, Contato superintendentes e Contato professores.
- GCEU: estatisticas, lista de GCEUs, cartas pastorais, funcoes e aniversariantes.

O menu regional da SREC exibe somente essas tres areas. Os demais relatorios
regionais ficam ocultos e bloqueados tambem por URL, inclusive rotas que no
modelo antigo dependiam somente da permissao ampla do menu regional. Nenhuma
permissao de cadastro/edicao e acrescentada por esta liberacao de relatorios.
Os perfis regionais normais continuam com seus menus e permissoes anteriores.
Esta ampliacao do acesso institucional e feita no codigo e nao exige SQL novo.

Na barra lateral da instituicao SREC, os unicos menus funcionais sao Financeiro
(com as permissoes ja existentes) e Relatorios Gerais. Dashboard, Secretaria,
Eventos e Documentos nao sao exibidos nesse contexto. A secao Aplicacao mantem
Trocar Instituicao, Seguranca e Perfil, com as permissoes originais, alem de Sair.
A organizacao dos
menus das demais instituicoes nao muda. Trata-se de ajuste de exibicao: nao
acrescenta permissoes financeiras nem modifica as rotas dos relatorios.

O relatorio adicional **Financeiro > Movimentacoes SREC** e autorizado pelo
vinculo do Administrador da propria SREC ou do Administrador Regional, sem
conceder permissoes de alteracao. Ver `docs/financeiro_movimentacoes_srec.md`.

Filtros de distrito e cartas pastorais sao limitados a regiao da pasta. Eventos
de agenda EBD sem turma nao possuem instituicao identificavel e, para a SREC,
nao entram na consulta nem no contador do dashboard.

As regras especificas sao adicionais ao perfil comum. Nao sao gravadas no perfil
Administrador global: isso liberaria indevidamente os administradores de igrejas.
Administrador Regional e Coordenador Regional EBD continuam com os acessos
anteriormente concedidos. O acesso da pasta se limita aos dados da regiao pai.

Para delegar o trabalho, vincular o usuario delegado a **mesma instituicao SREC**,
com perfil **Administrador**. Isso nao cria um segundo secretario regional.

## Migracao

Aplicar somente a nova correcao quando as migracoes anteriores ja estiverem
executadas:

```bash
php artisan migrate --path=database/migrations/2026_12_15_120000_replace_srec_profile_with_institution.php --force
php artisan view:clear
```

Alternativamente, executar como **script completo** no DBeaver:
`docs/sql/srec_instituicao_correcao_producao.sql`. Nao e necessario executar a
migracao PHP para aplicar os mesmos ajustes de dados via SQL.
O script requer `CREATE ROUTINE`, `ALTER ROUTINE` e `EXECUTE`, alem das permissoes
de leitura/escrita, e tabelas InnoDB. Cria uma rotina de execucao temporaria e a
remove ao terminar; nao cria tabelas ou colunas. Se o cliente interromper apos
um erro, os dados ja foram revertidos pelo tratamento de excecoes. A rotina
pode permanecer cadastrada; a primeira instrucao permite reexecutar o script.
Publicar os arquivos PHP desta correcao junto com o SQL: apenas alterar o banco
nao habilita o novo tipo na sessao nem a autorizacao contextual dos menus.

A correcao:

1. Cadastra o tipo de instituicao SREC, reutilizando-o se ja existir.
2. Classifica as secretarias regionais de Educacao Crista ja existentes, sem
   excluir ou unir instituicoes e sem alterar a SGEC geral ou outras pastas.
3. Transfere cada vinculo do perfil antigo SREC para Administrador na instituicao
   SREC correspondente. Usa a propria instituicao se o vinculo ja estiver nela.
4. Se o vinculo estiver na regiao, prefere a pasta com nome exato
   `Secretaria Regional de Educação Cristã`, quando unica, ou a unica SREC ativa.
   Se houver varias candidatas sem essa identificacao, interrompe e reverte a
   transacao para exigir uma escolha explicita. Se nao existir SREC, cadastra uma
   apenas para a regiao que precisa receber o vinculo.
5. Preserva os demais perfis/vinculos do usuario e evita duplicar um vinculo de
   Administrador que ele ja possua na pasta.
6. Retira as permissoes do perfil antigo e o exclui logicamente, preservando seu
   registro para historico. Ele deixa de aparecer nas selecoes de perfil.

Sessoes que ainda estiverem no perfil antigo precisam selecionar o novo vinculo.
Nao ha alteracao de estrutura de tabelas: sao ajustes de cadastros e autorizacao.
O tipo novo e resolvido pela identidade do tipo, sem fixar IDs locais no codigo.

Os scripts de criacao do perfil SREC de 14/12/2026 sao historicos e nao devem ser
reexecutados depois desta correcao, pois representam o modelo antigo. A correcao
nao modifica esses scripts nem os demais ajustes de producao existentes.
