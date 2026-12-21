# IMW Plus | Importação de Extrato Bancário

Especificação funcional e técnica revisada a partir das duas telas fornecidas. [Abrir o prompt de implementação](prompt-importacao-extrato-bancario.md).

## 1. O que o tesoureiro faz

O tesoureiro envia o arquivo do banco, confere as sugestões, escolhe quais transações importar e informa o plano de conta de cada novo lançamento. **Importar e Classificar** abre a prévia. **Salvar Transações Selecionadas** é a única ação das duas telas que pode gerar lançamentos. A consolidação mensal continua em seu fluxo próprio.

As imagens mostram o envio e a prévia. As regras de persistência, conferência de duplicidades, tratamento de pendências, histórico e reversão abaixo são propostas para completar o fluxo. A rota da captura não foi localizada na cópia local inspecionada. A aparência das imagens não comprova o comportamento do servidor.

## 2. Tela 1 • Enviar arquivo de extrato bancário

Em **Financeiro → Importação de Extrato Bancário**, manter o título, o caminho de navegação, o painel de formatos e o formulário **Dados do Extrato**.

| Campo obrigatório | Comportamento |
|---|---|
| Banco / Cooperativa | Selecionar a instituição financeira. Permitir outros bancos com formato compatível. |
| Caixa (Conta Corrente) | Oferecer somente caixas bancários acessíveis na instituição ativa. Conferir o vínculo com o banco e mostrar conta mascarada quando disponível. |
| Mês Referência e Ano Referência | Definir quais datas de movimento podem ser importadas. Não atribuir essa referência automaticamente ao dízimo. |
| Arquivo do Extrato | Aceitar um arquivo por envio. Anunciar apenas os formatos habilitados. |

Ao clicar em **Importar e Classificar**, validar permissão, arquivo, conta, moeda e competência. Se o arquivo contiver várias contas, exigir escolha de uma por lote. Bloquear divergência comprovada entre conta e caixa. Quando faltarem identificadores, mostrar a limitação e pedir confirmação da conta. Separar linhas de outros meses, informar quantas ficaram de fora e permitir novo envio para a competência correspondente. Nunca alterar datas para enquadrar uma linha no mês.

Arquivo vazio, ilegível, truncado ou incompatível deve gerar mensagem com orientação para correção. Se nenhuma linha for elegível, explicar o motivo e oferecer **Novo Upload**. Ler ou cancelar o envio não altera o saldo.

### Formatos e bancos

| Formato | Comportamento proposto |
|---|---|
| OFX e QFX | Primeira entrega, como na tela. Ler extratos bancários OFX 1.x SGML e 2.x XML e variantes QFX compatíveis. |
| CSV | Extensão do fluxo. Antes da prévia, confirmar separador, codificação, data, decimal e colunas de histórico, valor com sinal ou crédito/débito e identificador opcional. Permitir salvar o modelo por banco e instituição. |
| XLSX, PDF, CNAB e conexão direta | Fora da primeira entrega. Avaliar separadamente. |

Priorizar amostras de Itaú, Bradesco, Santander, Banco do Brasil e Caixa. Incluir Sicoob, Sicredi, Inter, Nubank, C6 e outros conforme os arquivos disponíveis. Usar o formato como base e criar exceções por banco somente quando reproduzíveis. A lista orienta testes e não representa homologação. Registrar por banco, formato e versão do layout se a validação é sintética, com amostra anonimizada ou pendente.

## 3. Tela 2 • Pré-visualização das Transações

Exibir a contagem real com singular e plural. Para o exemplo da imagem, usar “2 transações encontradas. Selecione as que deseja importar e escolha o plano de conta para cada movimento.”

Manter a faixa verde de orientação com texto legível, inclusive em telas estreitas. Texto sugerido para evitar confusão entre o reconhecimento da pessoa e a finalidade do pagamento.

> **Classificação automática**  
> Em depósitos e PIX recebidos, o CPF pode identificar um membro. Nas saídas, o CNPJ pode identificar um fornecedor. O sistema também sugere classificações para rendimentos Santander e tarifas bancárias. Confira as sugestões e escolha o plano de conta. Para membros, confirme se é dízimo, oferta ou outra entrada.

### Exemplo e referência visual

| Seleção | Data | Descrição Original | Classificação e descrição sugerida | Valor | Tipo | Plano de Conta |
|---|---|---|---|---:|---|---|
| ☑ | 01/12/2026 | BO CASHBACK COMBINAQUI | **Entrada Geral** · BO CASHBACK COMBINAQUI | 12,27 | Entrada | Selecione |
| ☑ | 02/12/2026 | IOF | **Tarifa Bancária** · Pagamento de Tarifa Bancária - Itaú | 2,77 | Saída | Selecione |

**Novo Upload** · **Salvar Transações Selecionadas**

Reproduzir as sete colunas, etiquetas com texto, descrição secundária e seletores alinhados. Manter os botões roxo e verde. Permitir navegação por teclado e rolagem horizontal em telas pequenas. Evitar truncar históricos, nomes de planos ou mensagens. Mascarar documentos na exibição sem perder o histórico de origem protegido.

### Como revisar cada linha

- **Seleção** controla a inclusão no envio. Iniciar linhas novas elegíveis marcadas, como na imagem, mesmo com plano em aberto. Bloqueadas ou suspeitas começam desmarcadas. A caixa do cabeçalho reflete nenhuma, algumas ou todas as linhas habilitadas da página visível. Manter escolhas ao filtrar ou paginar e exibir o total selecionado no lote inteiro.
- **Data e Descrição Original** vêm do banco e ficam somente para leitura. A descrição sugerida para o lançamento pode ser ajustada nos detalhes sem sobrescrever a original.
- **Classificação** é uma sugestão explicável. Exibir o motivo e permitir correção. A pessoa identificada, o tipo de movimentação e o plano contábil são decisões distintas.
- **Valor e Tipo** mostram o valor absoluto em reais com duas casas e a direção por texto e cor. Usar entrada verde e saída vermelha. Não inverter o sinal duas vezes.
- **Plano de Conta** começa em “Selecione” quando não há mapeamento autorizado. Listar planos válidos para a instituição e a direção da linha. Uma etiqueta de tarifa não basta para gravar. Sugerir plano apenas por regra explícita e permitir correção.
- **Detalhes da linha** podem ser expandidos sob Classificação para preencher tipo de pagante ou favorecido, pessoa, descrição, competência de dízimo e outros campos exigidos pelo cadastro manual. Preservar as sete colunas. Oferecer aplicação em lote apenas a linhas compatíveis, mostrando o alcance antes de substituir escolhas.

## 4. Como o sistema sugere classificações

Primeiro identificar o sentido da transação e eventuais vínculos ou conflitos. Aplicar as regras abaixo apenas às linhas pertinentes. Se houver sinais incompatíveis, mostrar os motivos e exigir revisão. Uma escolha manual prevalece sobre a sugestão na retomada do lote.

| Condição | Sugestão | Conferência obrigatória |
|---|---|---|
| PIX recebido ou depósito com CPF completo válido e um único membro elegível da igreja | Membro · nome identificado | Confirmar pessoa, plano e eventual competência. CPF sozinho não distingue dízimo de oferta. |
| Saída com CNPJ completo válido e um único fornecedor elegível da instituição | Fornecedor · nome identificado | Confirmar favorecido e plano de saída. |
| Crédito em conta Santander com histórico de rendimento reconhecido | Rendimento Santander | Validar banco, direção e padrão conhecido. Não aplicar a qualquer crédito. |
| Débito com histórico de tarifa reconhecido | Tarifa Bancária | Usar o nome do banco selecionado e plano permitido. |
| IOF do exemplo do Itaú | Tarifa Bancária, conforme a referência visual | Manter IOF visível. Permitir regra específica e plano próprio para IOF. A etiqueta não determina o tratamento contábil. |
| Cashback sem regra específica ou outro crédito | Entrada Geral | Preservar histórico e escolher plano de entrada. |
| Outro débito | Saída Geral | Preservar histórico e escolher plano de saída. |

Normalizar documentos para comparação e distinguir o documento da contraparte do documento do titular. Documento ausente, mascarado, ambíguo ou com vários candidatos não autoriza vínculo automático. Permitir pesquisa manual conforme permissões. Nunca criar pessoa fictícia nem aceitar correspondência por nome como prova de identidade.

Regras locais opcionais devem ter instituição, banco opcional, direção, padrão de histórico, prioridade, classificação, plano opcional e estado ativo. Uma regra específica pode refinar a categoria genérica. Tratar empate contraditório como pendência. Registrar a regra aplicada e as alterações manuais. Não aprender regras sem ação explícita do tesoureiro.

## 5. Decisões, duplicidades e confirmação

| Situação | Ação e efeito |
|---|---|
| Nova transação | Criar um lançamento após preencher os dados obrigatórios. |
| Possível lançamento manual | Comparar caixa, direção, valor, datas e históricos lado a lado. Vincular após confirmação, preservando plano e valor existentes. Para criar outro, resolver a suspeita e justificar. |
| Já importada | Mostrar o vínculo e bloquear nova criação. Mesmo identificador com conteúdo divergente exige investigação. |
| Transferência entre caixas | Confirmar origem e destino. Reutilizar o par existente ou registrar uma única transferência. Na segunda conta, vincular a outra ponta sem criar receita ou despesa adicional. |
| Desmarcada | Não gravar no caixa. Manter pendente para retomada. |
| Ignorada explicitamente | Exigir motivo, manter trilha de auditoria e não movimentar o caixa. |

**Novo Upload** retorna ao formulário. Se houver alterações, oferecer guardar rascunho, descartar alterações ainda não efetivadas ou permanecer na prévia. O botão nunca apaga lançamentos anteriores.

**Salvar Transações Selecionadas** valida somente as linhas marcadas. Sem seleção, orientar a marcar ao menos uma linha. Se faltar um plano ou outro campo exigido para criação, destacar a linha, preservar as escolhas e não efetivar nenhuma linha da seleção. Vínculos usam o plano existente. Transferências seguem a validação própria. Exibir o resumo na própria prévia, sem impor uma terceira tela antes de salvar.

Na confirmação, informar quantidades e somas de entradas, saídas, vínculos, transferências e pendências. Distinguir a variação do extrato do efeito novo em cada caixa. Se houver saldos inicial e final comparáveis, conferir o período integral e explicar diferenças sem criar ajustes automáticos.

### Resultado esperado com as duas linhas da imagem

Considerar um lote novo, sem duplicidades, com os demais dados obrigatórios válidos. Cada cenário parte do mesmo estado inicial.

| Ação | Resultado no Movimento de Caixa | Efeito no saldo |
|---|---|---:|
| Abrir a prévia | Nenhum lançamento | R$ 0,00 |
| Salvar as duas com “Selecione” | Indicar os dois planos faltantes, manter o formulário | R$ 0,00 |
| Preencher os planos e salvar ambas | Uma entrada de R$ 12,27 e uma saída de R$ 2,77 | +R$ 9,50 |
| Salvar apenas o cashback com plano | Uma entrada, IOF pendente | +R$ 12,27 |
| Salvar apenas o IOF com plano | Uma saída, cashback pendente | −R$ 2,77 |
| Vincular cashback já registrado e criar apenas IOF | Um vínculo e uma nova saída | −R$ 2,77 |

Ao retomar um lote parcial, permitir somente decisões ainda pendentes. Após efetivar ambas, repetir o envio deve acrescentar R$ 0,00.

## 6. Histórico e reversão

Disponibilizar histórico por instituição, banco, caixa mascarado, competência, usuário, data e situação. Um lote inicia em revisão, fica parcial se houver decisões efetivadas e itens em aberto, e é concluído quando não restam pendências. Distinguir lote cancelado antes de gravar e lote com reversões. Mostrar por linha o motivo, a decisão e o acesso ao lançamento autorizado.

Restringir reversão por permissão. Mostrar o impacto antes de confirmar, exigir justificativa e bloquear períodos fechados ou registros dependentes que impeçam estorno. Desvincular movimentos manuais sem apagá-los. Estornar somente o que foi criado pelo lote, respeitando alterações posteriores e ambas as pontas de transferências. Registrar autor, data, estado anterior e resultado. Reimportação após reversão exige decisão explícita e conserva o histórico.

## 7. Integração com o projeto Laravel

| Referência local | Uso e cuidado |
|---|---|
| [Rotas](../routes/web.php) e [menu](../resources/views/template/partials/menu-financeiro.blade.php) | Conferir a rota /financeiro-importar-extrato e permissões antes de criar entradas novas. |
| [Dados de nova movimentação](../app/Services/ServiceFinanceiro/IdentificaDadosNovaMovimentacaoService.php) | Reutilizar os filtros de planos, caixas, tipos de pagante, membros, fornecedores e clérigos por perfil e instituição. |
| [Membros](../app/Models/MembresiaMembro.php) e [fornecedores](../app/Models/FinanceiroFornecedores.php) | Conferir cpf e igreja_id para membros, cpfcnpj e instituicao_id para fornecedores, além da elegibilidade atual. |
| [Entrada](../app/Http/Requests/FinanceiroStoreEntradaRequest.php) e [saída](../app/Http/Requests/FinanceiroStoreSaidaRequest.php) | Validar plano, caixa, valor, data e tipo de pagante ou favorecido. Respeitar TodaysDeadlineRule e fechamento. Os dois validadores verificam consolidação de formas diferentes. Testar o mês inteiro. |
| [Gravar entrada](../app/Services/ServiceFinanceiro/StoreLancamentoEntradaService.php) e [gravar saída](../app/Services/ServiceFinanceiro/StoreLancamentoSaidaService.php) | Ambos leem pagante_favorecido e convertem texto monetário brasileiro. Adaptar os valores uma única vez e preservar a lógica de grade e competência. |
| [Transferências](../app/Services/ServiceFinanceiro/StoreTransferenciaService.php) e [consolidação](../app/Services/ServiceFinanceiro/ConsolidacaoStoreService.php) | Preservar pares e saldos. O vínculo bancário deve ser independente de conciliado e data_conciliacao, usados pelo fechamento. |

### Dados e integridade

Proposta sujeita ao esquema existente. Usar migrações reversíveis e chaves estrangeiras compatíveis.

| Estrutura proposta | Conteúdo mínimo |
|---|---|
| financeiro_extrato_importacoes | Instituição, caixa, conta, banco, competência, usuário, formato, hash, intervalo, situação e datas. |
| financeiro_extrato_movimentacoes | Lote, posição original, identificador bancário, data, centavos, direção, histórico protegido, sugestão, decisão, pessoa, plano, situação e versão de edição. |
| financeiro_extrato_vinculos | Item, lançamento, origem criado ou preexistente, identificador efetivado por conta, autor, data e reversão. |
| financeiro_extrato_regras | Escopo, prioridade, critérios, classificação, plano opcional, estado e auditoria. |

Não confundir a posição da linha no arquivo com a identidade bancária. Detectar reenvio por hash, instituição, conta e competência. Garantir no banco unicidade de identificador confiável efetivado por instituição e conta, inclusive em períodos sobrepostos. Sem FITID confiável, comparar valor, direção, data, documento e histórico para revisão. Dois PIX legítimos iguais devem continuar possíveis. [Especificação OFX Banking](https://financialdataexchange.org/wp-content/uploads/2025/12/OFX-Banking-Specification-v2.3.pdf).

Usar armazenamento privado, limites de processamento e expiração de temporários. Proteger dados pessoais em relatórios de erro, auditoria e logs. Revalidar sessão, permissões, estado do lote, pessoa, plano, competência, duplicidades e fechamento dentro da confirmação. Bloquear concorrência com outra gravação e com a consolidação. Se uma linha falhar, desfazer toda a seleção atual e manter gravações anteriores.

## 8. Homologação

1. Reproduzir as duas telas e executar todos os cenários da tabela de resultados com dados fictícios. Conferir valores no Movimento de Caixa, saldos, grade aplicável e relatórios após consolidação.
2. Conferir as sete categorias da seção 4, documentos incompletos ou repetidos e correção manual preservada. Testar plano de direção errada e cadastro de outra instituição.
3. Verificar seleção parcial, paginação, filtros, novo envio, retomada, duplo clique, fechamento entre prévia e gravação, falha na segunda linha e envio simultâneo.
4. Validar formatos, conta divergente, vários meses, acentos, datas, centavos e arquivos inválidos. Registrar separadamente resultados por banco e layout.
5. Testar vínculo manual, transferência importada pelas duas contas e reversão autorizada. Confirmar ausência de alteração no cadastro manual e no fechamento mensal.

A divisão de uma transação entre vários planos, como um PIX com dízimo e oferta, fica para evolução posterior. Na primeira entrega, cada nova entrada ou saída da prévia recebe um plano.
