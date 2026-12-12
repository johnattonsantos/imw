-- CONFERENCIA DO RELATORIO INVESTIMENTO DE CLERIGO.
-- Somente leitura. Ajustar regiao e meses abaixo.
-- DBeaver: executar como script (Alt+X), na mesma conexao.
SET @regiao_id = 23; -- 6 REGIAO na base consultada; conferir na producao.
SET @mes_inicial = '2025-01';
SET @mes_final = '2026-12';
SET @inicio = STR_TO_DATE(CONCAT(@mes_inicial, '-01'), '%Y-%m-%d');
SET @fim = LAST_DAY(STR_TO_DATE(CONCAT(@mes_final, '-01'), '%Y-%m-%d'));
SET @meses = TIMESTAMPDIFF(MONTH, @inicio, @fim) + 1;

-- Descricoes reais dos cinco IDs usados no cabecalho do relatorio.
SELECT id, numeracao, nome
FROM financeiro_plano_contas
WHERE id IN (53, 54, 65, 66, 121)
ORDER BY FIELD(id, 53, 54, 65, 66, 121);

-- Uma linha por igreja e clerigo. Agrupar por IDs evita mesclar homonimos.
SELECT
    distrito.nome AS distrito,
    igreja.nome AS igreja,
    COALESCE(NULLIF(pessoa.nome, ''), 'Não especificado') AS nome,
    ROUND(SUM(CASE WHEN pc.id = 53 THEN fl.valor ELSE 0 END), 2) AS conta_53,
    ROUND(SUM(CASE WHEN pc.id = 54 THEN fl.valor ELSE 0 END), 2) AS conta_54,
    ROUND(SUM(CASE WHEN pc.id = 65 THEN fl.valor ELSE 0 END), 2) AS conta_65,
    ROUND(SUM(CASE WHEN pc.id = 66 THEN fl.valor ELSE 0 END), 2) AS conta_66,
    ROUND(SUM(CASE WHEN pc.id = 121 THEN fl.valor ELSE 0 END), 2) AS conta_121,
    ROUND(SUM(fl.valor), 2) AS total,
    ROUND(SUM(fl.valor) / NULLIF(@meses, 0), 2) AS media_mensal
FROM financeiro_lancamentos fl
JOIN financeiro_plano_contas pc ON pc.id = fl.plano_conta_id
JOIN instituicoes_instituicoes igreja ON igreja.id = fl.instituicao_id
JOIN instituicoes_instituicoes distrito ON distrito.id = igreja.instituicao_pai_id
LEFT JOIN pessoas_pessoas pessoa ON pessoa.id = fl.clerigo_id
WHERE pc.id IN (53, 54, 65, 66, 121)
  AND pc.tipo = 'S'
  AND fl.tipo_lancamento = 'S'
  AND fl.conciliado = 1
  AND fl.deleted_at IS NULL
  AND (fl.estornado = 0 OR fl.estornado IS NULL)
  AND igreja.tipo_instituicao_id = 1
  AND distrito.instituicao_pai_id = @regiao_id
  AND @meses > 0
  AND fl.data_movimento BETWEEN @inicio AND @fim
GROUP BY
    distrito.id, distrito.nome,
    igreja.id, igreja.nome,
    fl.clerigo_id, pessoa.nome
ORDER BY distrito.nome, distrito.id, igreja.nome, igreja.id, pessoa.nome;
