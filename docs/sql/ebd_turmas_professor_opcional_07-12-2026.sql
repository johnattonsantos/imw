-- MARIADB / MYSQL: permite criar turma antes de vincular o professor.
-- Executar com backup e aplicacao em manutencao. DDL nao e desfeito por ROLLBACK.
-- Nao exclui turmas nem altera os professores ja vinculados.
-- Mantem a chave estrangeira e sua regra atual de exclusao.
ALTER TABLE ebd_turmas
    MODIFY COLUMN professor_id BIGINT UNSIGNED NULL DEFAULT NULL;

-- Conferencia: IS_NULLABLE deve retornar YES.
SELECT COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE
FROM information_schema.columns
WHERE table_schema = DATABASE()
    AND table_name = 'ebd_turmas' AND column_name = 'professor_id';
