# IMW Plus | Importação de Extrato Bancário

Especificação funcional e técnica revisada a partir das duas telas fornecidas. [Abrir o prompt de implementação](prompt-importacao-extrato-bancario.md).

## 1. O que o tesoureiro faz

O tesoureiro envia o arquivo, escolhe o caixa no detalhe de cada lançamento e confere o plano de conta. Cada movimento segue a data do extrato. Linhas de meses consolidados ou com data futura ficam bloqueadas individualmente. Uma possível duplicidade gera um aviso e o usuário decide se deseja lançar novamente.

**Revisão de 23/12/2026.** As regras desta edição prevalecem sobre os campos das imagens de referência. A prévia não altera saldos. Somente **Salvar Transações Selecionadas** efetiva as decisões. A consolidação mensal continua separada.

## 2. Tela 1 • Enviar arquivo de extrato bancário

Em **Financeiro → Importação de Extrato Bancário**, manter o título, o caminho de navegação, o painel de formatos e o formulário **Dados do Extrato**.

| Campo obrigatório | Comportamento |
|---|---|
| Banco / Cooperativa | Selecionar a instituição financeira. Permitir outros bancos com formato compatível. |
| Arquivo do Extrato | Aceitar um arquivo por envio. Anunciar apenas os formatos habilitados. |

Ao clicar em **Importar e Classificar**, validar acesso, formato, integridade e moeda. Não solicitar caixa, mês ou ano no envio. A conta de origem identificada no arquivo é informação bancária. O caixa de destino será escolhido no detalhe de cada item. Em arquivos com várias contas, identificar a origem de cada linha e agrupar a visualização por conta.

Arquivo vazio, ilegível ou estruturalmente incompatível gera uma mensagem de correção. Se a estrutura permitir ler movimentos, apresentar todos na prévia, inclusive de meses e anos diferentes. Um erro isolado não invalida as demais linhas. Se nenhuma estiver liberada, mostrar os motivos. Um arquivo reenviado também pode ser analisado.

### Formatos e bancos

| Formato | Comportamento proposto |
|---|---|
| OFX e QFX | Primeira entrega, como na tela. Ler extratos bancários OFX 1.x SGML e 2.x XML e variantes QFX compatíveis. |
| CSV | Extensão do fluxo. Antes da prévia, confirmar separador, codificação, data, decimal e colunas de histórico, valor com sinal ou crédito/débito e identificador opcional. Permitir salvar o modelo por banco e instituição. |
| XLSX, PDF, CNAB e conexão direta | Fora da primeira entrega. Avaliar separadamente. |

Priorizar amostras de Itaú, Bradesco, Santander, Banco do Brasil e Caixa. Incluir Sicoob, Sicredi, Inter, Nubank, C6 e outros conforme os arquivos disponíveis. Usar o formato como base e criar exceções por banco somente quando reproduzíveis. A lista orienta testes e não representa homologação. Registrar por banco, formato e versão do layout se a validação é sintética, com amostra anonimizada ou pendente.

## 3. Tela 2 • Pré-visualização das Transações

Exibir quantas transações foram lidas, quantas estão bloqueadas, quantas têm alerta e quantas foram selecionadas. Orientar o usuário a abrir os detalhes para escolher o caixa e conferir o plano de conta.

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

- **Seleção** começa marcada para linhas novas elegíveis. Datas bloqueadas ficam desabilitadas. Possíveis duplicidades começam desmarcadas e requerem confirmação individual. Selecionar tudo atua na página visível e não confirma alertas. Preservar edições ao filtrar ou paginar.
- **Data e Descrição Original** vêm do banco e ficam somente para leitura. A descrição sugerida para o lançamento pode ser ajustada nos detalhes sem sobrescrever a original.
- **Classificação** é uma sugestão explicável. Exibir o motivo e permitir correção. A pessoa identificada, o tipo de movimentação e o plano contábil são decisões distintas.
- **Valor e Tipo** mostram o valor absoluto em reais com duas casas e a direção por texto e cor. Usar entrada verde e saída vermelha. Não inverter o sinal duas vezes.
- **Plano de Conta** começa em “Selecione” quando não há mapeamento autorizado. Listar planos válidos para a instituição e a direção da linha. Uma etiqueta de tarifa não basta para gravar. Sugerir plano apenas por regra explícita e permitir correção.
- **Detalhes da linha** devem abrir sob Classificação, com caixa obrigatório por lançamento, tipo de pagante ou favorecido, pessoa e descrição. Uma sugestão de caixa pode vir da conta bancária. O usuário pode alterá-la entre opções autorizadas. Ao vincular, conferir o caixa do registro existente. Na transferência, conferir origem e destino.

### Campos e datas de cada lançamento

| Campo | Regra na prévia |
|---|---|
| Data do movimento | Somente leitura. Usar a data registrada no banco, inclusive quando o arquivo atravessar meses ou anos. |
| Valor, sinal, moeda e direção | Somente leitura. Entrada ou saída decorre dos dados bancários. Não permitir inversão nem alteração dos centavos. |
| Histórico original, banco, conta de origem e identificador bancário | Somente leitura. Preservar a origem e mascarar os dados sensíveis. Corrigir erro de leitura por novo processamento do arquivo. |
| Caixa, plano, pessoa, tipo de pagante ou favorecido, categoria e descrição do lançamento | Editáveis durante a revisão, conforme o perfil e as regras de cadastro. A descrição editada não substitui o histórico original. |
| Referência do dízimo | Preencher somente quando aplicável. Não muda a data bancária nem libera mês consolidado. |
| Situação, autoria, registro da confirmação e data de inclusão | Controlados pelo servidor. A data de inclusão identifica quando o sistema gravou o lançamento. |

**Validação por item.** Na prévia e imediatamente antes de gravar, comparar a data bancária com o dia atual no fuso da aplicação. Hoje é permitido se o mês estiver aberto. Consultar a consolidação da instituição pelo ano e mês da própria linha. Verificar o mês inteiro, inclusive primeiro e último dia. Reavaliar itens futuros ao retomar. Data ausente ou inválida impede somente a linha afetada.

**Exemplo com datas de teste.** Em 23/12/2026, novembro está consolidado e os demais meses abaixo estão abertos.

| Data no extrato | Valor | Decisão |
|---|---:|---|
| 31/10/2026 | +R$ 40,00 | Permitido em outubro, se o mês estiver aberto. |
| 30/11/2026 | −R$ 10,00 | Bloqueado por mês consolidado. |
| 23/12/2026 | +R$ 20,00 | Permitido na data atual. |
| 24/12/2026 | −R$ 5,00 | Bloqueado por data futura. |

Ao selecionar as duas linhas permitidas com os detalhes válidos, o efeito total é +R$ 60,00. As outras duas permanecem visíveis com seus motivos, sem exigir novo envio.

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

**Aviso por linha.** Comparar transações do mesmo arquivo, de outros lotes e do Movimento de Caixa. Exibir o motivo, a data, o valor, a direção, a conta, o caixa e o histórico do possível correspondente. Mesmo arquivo ou mesmo FITID também geram apenas aviso. O sistema não decide automaticamente se há duplicidade.

> **Possível duplicidade**<br>
> Já existe uma entrada semelhante. Deseja criar outro lançamento? Ao confirmar, o valor será somado novamente ao caixa.

Oferecer **Confirmar novo lançamento**, **Vincular existente** quando compatível e **Voltar à revisão**. Não pré-confirmar. Registrar usuário, momento, item, candidatos exibidos e decisão. Se o caixa ou os candidatos mudarem, apresentar o aviso novamente. A confirmação não libera data futura, mês fechado ou campos obrigatórios ausentes.

| Situação | Ação e efeito |
|---|---|
| Nova transação | Criar um lançamento após preencher os dados obrigatórios. |
| Possível lançamento manual | Comparar os registros. Vincular sem alterar saldo ou confirmar a criação de outro lançamento. |
| Mesmo arquivo ou identificador | Permitir retomar o lote ou iniciar nova análise. Se o usuário confirmar a nova inclusão, registrar o lançamento mesmo com identificador repetido. |
| Transferência entre caixas | Confirmar origem e destino. Reutilizar o par existente ou registrar uma única transferência. Na segunda conta, vincular a outra ponta sem criar receita ou despesa adicional. |
| Desmarcada | Não gravar no caixa. Manter pendente para retomada. |
| Ignorada explicitamente | Exigir motivo, manter trilha de auditoria e não movimentar o caixa. |

**Novo Upload** retorna ao formulário. Se houver alterações, oferecer guardar rascunho, descartar alterações ainda não efetivadas ou permanecer na prévia. O botão nunca apaga lançamentos anteriores.

**Salvar Transações Selecionadas** revalida cada linha marcada. Se uma falhar, explicar o motivo e continuar com as demais válidas. Se nenhuma for válida, não movimentar o caixa. Preservar as escolhas. O resultado identifica linhas criadas, vinculadas, bloqueadas, ignoradas, com erro ou pendentes. Não exigir outra página de aprovação.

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

Repetir a mesma requisição por duplo clique acrescenta R$ 0,00. Em uma nova importação deliberada, confirmar novamente o cashback cria outra entrada de R$ 12,27. Sem essa confirmação, a linha com alerta fica pendente e os outros itens válidos seguem normalmente.

## 6. Histórico e reversão

Consultar lotes por instituição, banco, usuário e intervalo de datas. Filtrar os itens por mês do movimento e caixa. Mostrar os resultados por linha e os subtotais por caixa e mês. O lote fica parcial enquanto houver pendências. Distinguir cancelamento, conclusão e reversão. Permitir retomar linhas não efetivadas sem reenviar o arquivo.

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
| financeiro_extrato_importacoes | Instituição, banco, usuário, formato, hash informativo, intervalo lido, situação e datas. Sem caixa ou competência obrigatórios no lote. |
| financeiro_extrato_movimentacoes | Lote, posição, conta de origem, caixa escolhido, data bancária, valor, direção, histórico, FITID, pessoa, plano, alerta, decisão e versão. |
| financeiro_extrato_vinculos | Item, lançamento, origem criado ou preexistente, identificador efetivado por conta, autor, data e reversão. |
| financeiro_extrato_regras | Escopo, prioridade, critérios, classificação, plano opcional, estado e auditoria. |

Usar índices de consulta sem unicidade em hash e FITID. A chave de idempotência identifica a operação de salvamento por item. A mesma requisição retorna o resultado anterior. Uma nova decisão confirmada cria outra operação válida. [Especificação OFX Banking](https://financialdataexchange.org/wp-content/uploads/2025/12/OFX-Banking-Specification-v2.3.pdf).

Usar armazenamento privado e expirar temporários. Proteger documentos e logs. Recarregar o original no servidor e rejeitar adulterações. Usar transação por item, coordenada com o fechamento. Revalidar autorização, caixa, data, plano e alertas. Falha reverte só o item afetado. Manter juntas as duas pontas de cada transferência.

## 8. Homologação

1. Conferir envio sem caixa, mês ou ano. Escolher dois caixas distintos nos detalhes. Validar saldos e relatório por caixa e mês.
2. Conferir as sete categorias da seção 4, documentos incompletos ou repetidos e correção manual preservada. Testar plano de direção errada e cadastro de outra instituição.
3. Testar mês aberto, consolidado, data atual, futura, virada de ano e fechamento após a prévia no mesmo arquivo. Comprovar que só as linhas inválidas ficam impedidas.
4. Validar formatos, conta divergente, vários meses, acentos, datas, centavos e arquivos inválidos. Registrar separadamente resultados por banco e layout.
5. Forjar alterações em valor, sinal, data, histórico e identificador. Verificar a proteção no servidor. Testar transferência, vínculo e reversão.
6. Reenviar arquivo com FITID repetido. Testar desistência, vínculo e criação confirmada. Verificar auditoria, seleção geral, duplo clique e falha isolada de uma linha.

A divisão de uma transação entre vários planos, como um PIX com dízimo e oferta, fica para evolução posterior. Na primeira entrega, cada nova entrada ou saída da prévia recebe um plano.
