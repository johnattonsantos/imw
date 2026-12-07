-- Correcao autorizada na homologacao: classe 1 / turma 1, IMW Cabo Frio.
-- Os IDs sao especificos desta base. Nao executar em producao sem conferir.
-- Fazer backup antes. Este arquivo corrige somente o vinculo da classe.
START TRANSACTION;

UPDATE ebd_classes cl
JOIN instituicoes_instituicoes i ON i.id = 2215
    AND i.nome = 'IMW Cabo Frio' AND i.tipo_instituicao_id = 1
SET cl.igreja_id = i.id, cl.updated_at = NOW()
WHERE cl.id = 1 AND cl.nome = 'classe A' AND cl.igreja_id = 0;

SELECT ROW_COUNT() AS classes_corrigidas;

COMMIT;

SELECT cl.id, cl.nome, cl.igreja_id, i.nome AS igreja
FROM ebd_classes cl
LEFT JOIN instituicoes_instituicoes i ON i.id = cl.igreja_id
WHERE cl.id = 1;

-- Depois, executar ebd_atualizacao_completa_mariadb_07-12-2026.sql.
