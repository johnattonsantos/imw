# Prompt de implementação | IMW Plus

Copie o texto abaixo para o agente de desenvolvimento. A especificação completa está em [Importação de Extrato Bancário](importacao-extrato-bancario.md).

---

Implemente em /var/www/html/projetos/imw o fluxo de docs/importacao-extrato-bancario.md. As regras revisadas abaixo prevalecem sobre as imagens antigas. Preserve alterações locais. Use banco isolado para testes. Não altere produção.

## 1. Levantamento e escopo

- Examine composer.json, composer.lock, rotas, menu, permissões, migrations, modelos, serviços, Blade, assets e testes. Procure /financeiro-importar-extrato e a prévia antes de criar telas. Reaproveite o que existir e complete o que faltar. Siga o padrão visual, de autorização e de navegação do Financeiro. Mantenha a interface em português do Brasil.
- Preserve dois passos principais, envio e pré-visualização com salvamento seletivo. Implemente OFX e QFX primeiro. Adicione CSV configurável como formato complementar após validar o mesmo fluxo. Não ofereça formatos ainda inoperantes. Deixe XLSX, PDF, CNAB, APIs bancárias e divisão entre vários planos para outra entrega.
- Priorize Itaú, Bradesco, Santander, Banco do Brasil e Caixa. Preveja Sicoob, Sicredi, Inter, Nubank, C6 e outros por compatibilidade do formato. Não prometa homologação sem verificar amostras anonimizadas. Não dependa de credenciais ou chamadas externas para classificar.

## 2. Construa as duas telas

1. Em Financeiro → Importação de Extrato Bancário, pedir somente Banco / Cooperativa e Arquivo do Extrato. Remover caixa, mês e ano do formulário e das validações de upload. **Importar e Classificar** cria a prévia sem alterar o caixa.
2. Na segunda tela, mantenha o título da página e o painel **Pré-visualização das Transações** com contagem dinâmica, instrução para selecionar e escolher plano e faixa verde explicando CPF de membro em depósito ou PIX, CNPJ de fornecedor em saída, rendimentos Santander e tarifas. Use texto corrido responsivo, sem separar palavras em blocos desalinhados.
3. Preserve as sete colunas de seleção, data, descrição original, classificação, valor, tipo e plano. Nos detalhes expansíveis, exigir o caixa de cada lançamento, com sugestão substituível se houver correspondência. Permitir escolhas distintas no mesmo lote. Editar apenas caixa, plano, pessoa, tipo de pagante ou favorecido, categoria, descrição do lançamento e referência de dízimo aplicável.
4. Marque itens elegíveis sem alerta. Desabilite apenas itens impedidos. Deixe suspeitas desmarcadas, com confirmação individual. Selecionar tudo não confirma duplicidades. Preserve escolhas ao paginar ou filtrar. Mostre totais por situação.
5. Centralize **Novo Upload** em roxo e **Salvar Transações Selecionadas** em verde. Novo Upload deve proteger alterações não salvas e permitir guardar rascunho ou descartar edições sem apagar lançamentos. Ao salvar, exiba resumo no mesmo fluxo com efeito em cada caixa, linhas novas, vínculos, transferências e pendências. Não imponha uma terceira página de classificação ou aprovação.
6. Revalide as linhas selecionadas individualmente. Salve as válidas, mantenha pendências e apresente o motivo por linha. Sem seleção válida, não grave. Mostre subtotais por mês e caixa. Permita retomar pendências.

## 3. Leitura e normalização

- Separe o controlador HTTP, Form Requests, leitores por formato, normalização, classificação, detecção de duplicidades, persistência e confirmação. Avalie bibliotecas compatíveis com as versões instaladas. Não interprete o arquivo apenas pela extensão. Limite tamanho, linhas e tempo, use armazenamento privado, descarte temporários e proteja a leitura XML contra DTD e entidades externas. Escape todo texto do extrato no Blade.
- Leia OFX 1.x SGML, OFX 2.x XML e QFX compatível. Trate codificações, acentos, datas com fuso e valores negativos. Mapeie BANKID, BRANCHID, ACCTID, CURDEF, DTSTART, DTEND e STMTTRN com DTPOSTED, TRNAMT, TRNTYPE, FITID, NAME, MEMO e CHECKNUM quando presentes. Preserve zeros, histórico original e data bancária local. Não transforme saldo em lançamento. Rejeite arquivos truncados ou moeda incompatível. Sinal conflitante, correção de transação, data ambígua ou valor zero exigem revisão.
- Para CSV, permita mapear separador, codificação, decimal, data, descrição, valor assinado ou crédito e débito e identificador opcional. Confirme prévia do mapeamento e permita salvá-lo por banco e instituição.
- Identifique a conta de cada linha. Aceite vários meses e anos. Use DTPOSTED ou data equivalente do arquivo em data_movimento e preserve o dia bancário. Derive a competência individual. Não substitua essa data pela data de inclusão ou pela referência do dízimo.
- Na prévia e ao salvar, impeça somente a linha sem data válida, posterior a hoje no fuso da aplicação ou pertencente a ano e mês consolidados da instituição. Hoje é permitido em mês aberto. Verifique o mês completo, não apenas o primeiro dia nem um corte geral até o último fechamento. Preserve os outros itens. Reavalie datas ao retomar.

## 4. Classificação e identificação

- Separe direção, pessoa, categoria sugerida, descrição editável e plano de conta. Resolva a instituição pelo perfil ativo no servidor. Use os mesmos critérios de elegibilidade de IdentificaDadosNovaMovimentacaoService e FinanceiroUtils. Confira MembresiaMembro.cpf e igreja_id, FinanceiroFornecedores.cpfcnpj e instituicao_id. Evite consultas repetidas por linha.
- Para depósito ou PIX de entrada, sugira Membro quando houver CPF completo válido da contraparte e um único membro elegível. Exija confirmação da finalidade, inclusive dízimo ou oferta. Para saída com CNPJ completo válido e fornecedor único, sugira Fornecedor. Não vincule por nome, CPF parcial, documento do titular ou correspondência ambígua. Permita pesquisa manual dentro do escopo autorizado.
- Para crédito Santander com histórico de rendimento reconhecido, sugira Rendimento Santander. Para débito de tarifa reconhecido, sugira Tarifa Bancária com nome do banco correto. Reproduza o exemplo de IOF do Itaú permitindo correção e plano específico. Não aplique essa regra indiscriminadamente a todo banco. Use Entrada Geral e Saída Geral como alternativas.
- Registre motivo e regra aplicada. Permita regras explícitas por instituição com prioridade, banco opcional, direção, padrão, categoria e plano opcional. Em conflito, solicite revisão. Preserve correções humanas. Filtre planos por direção e instituição no servidor e na tela. Deixe “Selecione” se não houver regra válida. Nunca invente IDs ou pessoas para completar campos.

## 5. Integração, integridade e reversão

- Reaproveite as estruturas locais ou crie migrations reversíveis para lotes, itens, vínculos e regras conforme a especificação. Guarde caixa escolhido e data bancária no item. A instituição vem da sessão. Mantenha hash e FITID sem restrição de unicidade.
- Proteja todas as rotas com autenticação, permissões, CSRF nas mutações e isolamento por instituição. Confira lote, versão, itens, pessoa, caixa, plano e vínculos. Mantenha data, valor, sinal, moeda, direção, histórico original, banco, conta de origem e FITID somente para leitura. Recarregue os originais no servidor e rejeite adulterações. Proteja dados pessoais.
- Compare arquivo, FITID, conta, direção, valor, datas, documentos e histórico dentro do lote e com importações e registros manuais. Toda coincidência gera aviso, inclusive arquivo idêntico. Nunca excluir, vincular, rejeitar ou criar automaticamente por duplicidade. Permita retomar ou iniciar nova análise.
- Mostre candidatos e impacto no saldo. Ofereça confirmar novo lançamento, vincular existente compatível ou voltar à revisão. Não exija justificativa para criar. Sem confirmação individual, deixe a suspeita pendente. Registre autor, data, candidatos e decisão. Renove o aviso se o caixa ou os candidatos mudarem. Para transferências, use StoreTransferenciaService e confirme a origem e o destino.
- Extraia regras compatíveis de FinanceiroStoreEntradaRequest e FinanceiroStoreSaidaRequest. Use TodaysDeadlineRule e valide mês e ano exatos por item. Reuse StoreLancamentoEntradaService e StoreLancamentoSaidaService. Preserve grade, cadastro manual e pagante ou favorecido. Converta centavos uma vez para o contrato monetário dos serviços e grave valor absoluto com tipo E ou S.
- Não altere conciliado ou data_conciliacao. Coordene a gravação com ConsolidacaoStoreService. Faça transação por item com revalidação e bloqueio concorrente, mantendo a transferência indivisível. Uma falha não desfaz outros itens. Use idempotência por operação e item contra duplo clique. Permita outra operação confirmada mesmo com FITID idêntico.
- Implemente histórico, retomada parcial e reversão auditada por permissão e justificativa. Desvincule registros manuais sem apagá-los. Estorne apenas lançamentos criados pelo lote quando permitido, verificando alterações posteriores, dependências, fechamento e pares de transferências. Exija revisão antes de reimportar itens revertidos.

## 6. Testes e entrega

Crie fixtures sintéticas para reproduzir a prévia com duas linhas inicialmente marcadas e planos em “Selecione”.

| Data | Histórico | Classificação | Descrição sugerida | Valor | Tipo |
|---|---|---|---|---:|---|
| 01/12/2026 | BO CASHBACK COMBINAQUI | Entrada Geral | BO CASHBACK COMBINAQUI | 12,27 | Entrada |
| 02/12/2026 | IOF | Tarifa Bancária | Pagamento de Tarifa Bancária - Itaú | 2,77 | Saída |

Fixe a data dos testes após 02/12/2026 e use competência aberta. Comprove ausência de lançamentos na prévia e na tentativa de salvar sem planos. Com dados completos, ambas criam efeito de +R$ 9,50. Somente a primeira cria +R$ 12,27 e mantém a segunda pendente. Apenas a segunda cria −R$ 2,77. Repetir a mesma requisição por duplo clique não altera o saldo. Se a primeira já existe e for vinculada, a única alteração nova é −R$ 2,77 pela segunda.

Teste arquivo com meses e anos diferentes, hoje, futuro, fechamento antes e depois da prévia, caixas distintos, campos adulterados, falha parcial e acesso cruzado. Reenvie o mesmo arquivo com mesmo FITID. Sem confirmação, não criar o item suspeito. Com confirmação, criar outra entrada de R$ 12,27 e auditar. Vincular deve manter o saldo. Teste duplo clique, classificação, transferência, retomada e reversão. Execute os casos da seção 8 da especificação.

Entregue resumo das mudanças, rotas, permissões, arquivos, comandos de migração e reversão, testes executados e resultados, matriz de bancos e formatos com evidências e limitações pendentes. Diferencie claramente testes sintéticos de homologação bancária.
