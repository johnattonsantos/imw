-- SOMENTE CONSULTA. Executar na mesma base usada na atualizacao da EBD.
-- Cada linha abaixo informa uma condicao da validacao inicial.
SELECT 'Tabelas obrigatorias InnoDB' AS verificacao,
    COUNT(*) AS encontrado, 5 AS esperado
FROM information_schema.tables
WHERE table_schema = DATABASE()
  AND table_name IN ('ebd_classes', 'ebd_turmas', 'perfils', 'regras', 'perfil_regra')
  AND engine = 'InnoDB'
UNION ALL
SELECT 'Administrador ativo nivel I', COUNT(*), 1
FROM perfils WHERE nome = 'Administrador' AND nivel = 'I' AND deleted_at IS NULL
UNION ALL
SELECT 'Pastor ativo nivel I', COUNT(*), 1
FROM perfils WHERE nome = 'Pastor' AND nivel = 'I' AND deleted_at IS NULL
UNION ALL
SELECT 'Classes com igreja invalida', COUNT(*), 0
FROM ebd_classes cl
LEFT JOIN instituicoes_instituicoes i ON i.id = cl.igreja_id
WHERE (cl.igreja_id IS NOT NULL OR EXISTS (SELECT 1 FROM ebd_turmas t WHERE t.classe_id = cl.id))
  AND (i.id IS NULL OR i.tipo_instituicao_id IS NULL OR i.tipo_instituicao_id <> 1)
UNION ALL
SELECT 'Turmas com classe ou congregacao inconsistente', COUNT(*), 0
FROM ebd_turmas t
LEFT JOIN ebd_classes cl ON cl.id = t.classe_id
LEFT JOIN congregacoes_congregacoes c ON c.id = t.congregacao_id
WHERE cl.id IS NULL OR (t.congregacao_id IS NOT NULL
  AND (c.id IS NULL OR c.instituicao_id <> cl.igreja_id));

-- Detalhamento dos perfis encontrados, inclusive inativos ou de outro nivel.
SELECT id, nome, nivel, deleted_at FROM perfils
WHERE nome IN ('Administrador', 'Pastor') ORDER BY nome, nivel, id;

-- Se a falha ocorreu no bloco 4, executar tambem na MESMA conexao do erro.
-- NULL significa que essa variavel nao foi definida nesta conexao.
SELECT @inconsistencias_ebd AS inconsistencias_na_conferencia_final;
