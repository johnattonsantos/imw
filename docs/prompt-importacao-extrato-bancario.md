# Prompt de implementação | IMW Plus

Copie o texto abaixo para o agente de desenvolvimento. A especificação completa está em [Importação de Extrato Bancário](importacao-extrato-bancario.md).

---

Implemente no projeto Laravel IMW Plus, em /var/www/html/projetos/imw, o fluxo de importação de extrato bancário descrito em docs/importacao-extrato-bancario.md. Leia o documento inteiro, confira o código local e use as duas capturas fornecidas como referência visual quando disponíveis. Entregue a funcionalidade integrada, testes e instruções de implantação. Trabalhe na versão atual, preserve modificações existentes e use banco isolado para testes. Não altere produção.

## 1. Levantamento e escopo

- Examine composer.json, composer.lock, rotas, menu, permissões, migrations, modelos, serviços, Blade, assets e testes. Procure /financeiro-importar-extrato e a prévia antes de criar telas. Reaproveite o que existir e complete o que faltar. Siga o padrão visual, de autorização e de navegação do Financeiro. Mantenha a interface em português do Brasil.
- Preserve dois passos principais, envio e pré-visualização com salvamento seletivo. Implemente OFX e QFX primeiro. Adicione CSV configurável como formato complementar após validar o mesmo fluxo. Não ofereça formatos ainda inoperantes. Deixe XLSX, PDF, CNAB, APIs bancárias e divisão entre vários planos para outra entrega.
- Priorize Itaú, Bradesco, Santander, Banco do Brasil e Caixa. Preveja Sicoob, Sicredi, Inter, Nubank, C6 e outros por compatibilidade do formato. Não prometa homologação sem verificar amostras anonimizadas. Não dependa de credenciais ou chamadas externas para classificar.

## 2. Construa as duas telas

1. No menu Financeiro, disponibilize Importação de Extrato Bancário. Na primeira tela, mostre os formatos aceitos e os campos obrigatórios Banco / Cooperativa, Caixa (Conta Corrente), Mês Referência, Ano Referência e Arquivo do Extrato. O botão **Importar e Classificar** valida e cria ou recupera um lote em revisão, sem gerar lançamento, grade, alteração de saldo ou fechamento.
2. Na segunda tela, mantenha o título da página e o painel **Pré-visualização das Transações** com contagem dinâmica, instrução para selecionar e escolher plano e faixa verde explicando CPF de membro em depósito ou PIX, CNPJ de fornecedor em saída, rendimentos Santander e tarifas. Use texto corrido responsivo, sem separar palavras em blocos desalinhados.
3. Reproduza a tabela nesta ordem exata. Caixa de seleção, Data, Descrição Original, Classificação, Valor, Tipo, Plano de Conta. Exiba data dd/mm/aaaa, histórico de origem protegido, etiqueta de classificação e descrição sugerida abaixo, valor absoluto brasileiro à direita, Entrada em verde ou Saída em vermelho e seletor de plano por linha. Permita corrigir sugestão e completar pagante, favorecido, referência e descrição em detalhes expansíveis. Mantenha texto nas etiquetas, rótulos acessíveis e navegação por teclado.
4. Marque inicialmente linhas novas elegíveis. Bloqueie linhas já efetivadas. Deixe suspeitas desmarcadas para revisão. Implemente seleção geral das linhas habilitadas da página, estado parcial do cabeçalho e contador global. Preserve seleção e edições ao paginar, filtrar e corrigir erros. Ofereça classificação em lote somente para linhas compatíveis, com confirmação do alcance.
5. Centralize **Novo Upload** em roxo e **Salvar Transações Selecionadas** em verde. Novo Upload deve proteger alterações não salvas e permitir guardar rascunho ou descartar edições sem apagar lançamentos. Ao salvar, exiba resumo no mesmo fluxo com efeito em cada caixa, linhas novas, vínculos, transferências e pendências. Não imponha uma terceira página de classificação ou aprovação.
6. Sem seleção, oriente o usuário. Valide apenas as linhas selecionadas na efetivação. Para criação, exija plano permitido e dados obrigatórios do movimento manual. Uma linha inválida impede a gravação de toda a seleção atual. Indique cada erro na linha correspondente e preserve as escolhas. Desmarcadas permanecem pendentes. Ao concluir, informe o resultado e ofereça retomada e acesso aos lançamentos.

## 3. Leitura e normalização

- Separe o controlador HTTP, Form Requests, leitores por formato, normalização, classificação, detecção de duplicidades, persistência e confirmação. Avalie bibliotecas compatíveis com as versões instaladas. Não interprete o arquivo apenas pela extensão. Limite tamanho, linhas e tempo, use armazenamento privado, descarte temporários e proteja a leitura XML contra DTD e entidades externas. Escape todo texto do extrato no Blade.
- Leia OFX 1.x SGML, OFX 2.x XML e QFX compatível. Trate codificações, acentos, datas com fuso e valores negativos. Mapeie BANKID, BRANCHID, ACCTID, CURDEF, DTSTART, DTEND e STMTTRN com DTPOSTED, TRNAMT, TRNTYPE, FITID, NAME, MEMO e CHECKNUM quando presentes. Preserve zeros, histórico original e data bancária local. Não transforme saldo em lançamento. Rejeite arquivos truncados ou moeda incompatível. Sinal conflitante, correção de transação, data ambígua ou valor zero exigem revisão.
- Para CSV, permita mapear separador, codificação, decimal, data, descrição, valor assinado ou crédito e débito e identificador opcional. Confirme prévia do mapeamento e permita salvá-lo por banco e instituição.
- Valide uma conta por lote e a associação ao caixa. Bloqueie divergências comprovadas, solicite confirmação se faltarem identificadores e separe itens de outra competência com contagem e orientação. Verifique datas futuras e mês consolidado. Mostre diferenças de saldos somente quando comparáveis. Nunca gere lançamentos de ajuste automáticos.

## 4. Classificação e identificação

- Separe direção, pessoa, categoria sugerida, descrição editável e plano de conta. Resolva a instituição pelo perfil ativo no servidor. Use os mesmos critérios de elegibilidade de IdentificaDadosNovaMovimentacaoService e FinanceiroUtils. Confira MembresiaMembro.cpf e igreja_id, FinanceiroFornecedores.cpfcnpj e instituicao_id. Evite consultas repetidas por linha.
- Para depósito ou PIX de entrada, sugira Membro quando houver CPF completo válido da contraparte e um único membro elegível. Exija confirmação da finalidade, inclusive dízimo ou oferta. Para saída com CNPJ completo válido e fornecedor único, sugira Fornecedor. Não vincule por nome, CPF parcial, documento do titular ou correspondência ambígua. Permita pesquisa manual dentro do escopo autorizado.
- Para crédito Santander com histórico de rendimento reconhecido, sugira Rendimento Santander. Para débito de tarifa reconhecido, sugira Tarifa Bancária com nome do banco correto. Reproduza o exemplo de IOF do Itaú permitindo correção e plano específico. Não aplique essa regra indiscriminadamente a todo banco. Use Entrada Geral e Saída Geral como alternativas.
- Registre motivo e regra aplicada. Permita regras explícitas por instituição com prioridade, banco opcional, direção, padrão, categoria e plano opcional. Em conflito, solicite revisão. Preserve correções humanas. Filtre planos por direção e instituição no servidor e na tela. Deixe “Selecione” se não houver regra válida. Nunca invente IDs ou pessoas para completar campos.

## 5. Integração, integridade e reversão

- Reaproveite as estruturas locais ou crie migrations reversíveis para financeiro_extrato_importacoes, financeiro_extrato_movimentacoes, financeiro_extrato_vinculos e financeiro_extrato_regras conforme a especificação. Se necessário, permita associar conta bancária ao caixa. Registre estados, decisões, versão do lote, usuário, datas e alterações. Mantenha o histórico de origem restrito e mascare documentos em tela e logs.
- Proteja rotas de envio, revisão, gravação, histórico, regras e reversão com autenticação, middleware seguranca, permissões adequadas e proteção CSRF nas mutações. Em cada operação, valide pertencimento de lote, itens, caixa, plano, pessoa e lançamentos. Recarregue valores, tipo, conta e datas do lote no servidor. Rejeite IDs adulterados, repetidos, de outro lote ou de outra instituição.
- Detecte reenvio por hash, instituição, conta e competência. Garanta unicidade no banco para FITID confiável efetivado por instituição e conta. Dados divergentes com o mesmo FITID exigem resolução. Sem ID confiável, sinalize coincidências por data, valor, direção, documento e histórico sem eliminar dois PIX legítimos iguais.
- Busque candidatos manuais por caixa, instituição, direção, valor e proximidade de data. Mostre comparação, permita vincular sem duplicar, justificar criação distinta ou ignorar com motivo. Ao vincular, mantenha o plano original. Para transferências, confirme as duas contas e use StoreTransferenciaService, reconhecendo o par ao importar a segunda ponta.
- Reuse FinanceiroStoreEntradaRequest, FinanceiroStoreSaidaRequest, TodaysDeadlineRule e a lógica de StoreLancamentoEntradaService e StoreLancamentoSaidaService. Extraia regras e gravação compartilhadas se necessário, com retorno dos registros criados. Preserve cadastros manuais, grade, competências e histórico institucional. Verifique tipo_pagante_favorecido_id e pagante_favorecido inclusive nas categorias gerais. Trabalhe com centavos ou decimal exato, converta uma vez para o formato esperado pelos serviços e salve valor absoluto com tipo E ou S.
- Não marque conciliado nem data_conciliacao ao importar. ConsolidacaoStoreService usa esses campos. Valide o mês completo e respeite as demais restrições financeiras. Coordene bloqueios com o fechamento. Dentro de uma transação de banco, revalide autorização, versão, duplicidades e competência. Impeça duplo clique e gravações concorrentes. Em falha, reverta a seleção inteira sem perder o rascunho ou gravações anteriores.
- Implemente histórico, retomada parcial e reversão auditada por permissão e justificativa. Desvincule registros manuais sem apagá-los. Estorne apenas lançamentos criados pelo lote quando permitido, verificando alterações posteriores, dependências, fechamento e pares de transferências. Exija revisão antes de reimportar itens revertidos.

## 6. Testes e entrega

Crie fixtures sintéticas para reproduzir a prévia com duas linhas inicialmente marcadas e planos em “Selecione”.

| Data | Histórico | Classificação | Descrição sugerida | Valor | Tipo |
|---|---|---|---|---:|---|
| 01/12/2026 | BO CASHBACK COMBINAQUI | Entrada Geral | BO CASHBACK COMBINAQUI | 12,27 | Entrada |
| 02/12/2026 | IOF | Tarifa Bancária | Pagamento de Tarifa Bancária - Itaú | 2,77 | Saída |

Fixe a data dos testes após 02/12/2026 e use competência aberta. Comprove ausência de lançamentos na prévia e na tentativa de salvar sem planos. Com dados completos, ambas criam efeito de +R$ 9,50. Somente a primeira cria +R$ 12,27 e mantém a segunda pendente. Apenas a segunda cria −R$ 2,77. Repetir uma confirmação não altera o saldo. Se a primeira já existe e for vinculada, a única alteração nova é −R$ 2,77 pela segunda.

Teste também todos os casos da seção de homologação da especificação, incluindo isolamento entre instituições, permissões, classificação por documento, regras conflitantes, formatos, seleção entre páginas, reenvios, concorrência, rollback e consolidação. Execute testes automatizados e valide a interface em desktop e tela estreita quando o ambiente permitir.

Entregue resumo das mudanças, rotas, permissões, arquivos, comandos de migração e reversão, testes executados e resultados, matriz de bancos e formatos com evidências e limitações pendentes. Diferencie claramente testes sintéticos de homologação bancária.
