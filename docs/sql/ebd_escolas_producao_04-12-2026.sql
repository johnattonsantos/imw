
-- Antes: backup completo e aplicacao em manutencao (sem gravacoes concorrentes).
-- Requer CREATE ROUTINE, CREATE, ALTER, SELECT, INSERT, UPDATE e DROP de rotina.
-- Publicar tambem os arquivos PHP/Blade da nova hierarquia de EBD.
-- Equivale a 2026_12_04_120000_create_ebd_escolas_and_link_classes.
-- O script registra a migration para impedir que o Artisan recrie as estruturas.
-- Nunca apaga escolas, classes, turmas, alunos, professores ou diarios.
-- Classes sem igreja e sem turmas permanecem sem escola: nao se presume o dono.
-- DDL no MySQL/MariaDB pode fazer COMMIT implicito. Se houver erro depois do DDL,
-- as estruturas podem permanecer, mas a transacao dos vinculos sera revertida.
-- Corrija a causa e reexecute o script; nao remova tabelas para tentar novamente.

DELIMITER $$

DROP PROCEDURE IF EXISTS imw_migrar_ebd_escolas_20261204$$
CREATE PROCEDURE imw_migrar_ebd_escolas_20261204()
BEGIN
    DECLARE v_classe BIGINT UNSIGNED;
    DECLARE v_ultima_classe BIGINT UNSIGNED DEFAULT 0;
    DECLARE v_local BIGINT UNSIGNED;
    DECLARE v_escola BIGINT UNSIGNED;
    DECLARE v_classe_destino BIGINT UNSIGNED;
    DECLARE v_pendentes BIGINT DEFAULT 0;
    DECLARE v_batch INT;
    DECLARE v_lock INT DEFAULT 0;
    DECLARE v_lock_nome VARCHAR(64);

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        DROP TEMPORARY TABLE IF EXISTS imw_ebd_classes_origem_20261204;
        DROP TEMPORARY TABLE IF EXISTS imw_ebd_locais_20261204;
        IF v_lock = 1 THEN
            DO RELEASE_LOCK(v_lock_nome);
        END IF;
        RESIGNAL;
    END;

    IF DATABASE() IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Selecione o banco da aplicacao antes de executar.';
    END IF;
    SET v_lock_nome = CONCAT('imw_ebd_escolas_', LEFT(SHA2(DATABASE(), 256), 32));
    SELECT GET_LOCK(v_lock_nome, 10) INTO v_lock;
    IF COALESCE(v_lock, 0) <> 1 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Outra execucao desta atualizacao esta em andamento.';
    END IF;

    IF (SELECT COUNT(*) FROM information_schema.tables
        WHERE table_schema = DATABASE() AND table_name IN ('ebd_classes', 'ebd_turmas', 'migrations')
          AND engine = 'InnoDB') <> 3 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'ebd_classes, ebd_turmas e migrations devem existir e usar InnoDB.';
    END IF;

    IF EXISTS (
        SELECT 1 FROM ebd_classes cl
        LEFT JOIN instituicoes_instituicoes i ON i.id = cl.igreja_id
        WHERE (cl.igreja_id IS NOT NULL OR EXISTS (SELECT 1 FROM ebd_turmas t WHERE t.classe_id = cl.id))
          AND (i.id IS NULL OR i.tipo_instituicao_id IS NULL OR i.tipo_instituicao_id <> 1)
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Ha classe em uso sem igreja valida. Nenhuma escola foi presumida.';
    END IF;
    IF EXISTS (
        SELECT 1 FROM ebd_turmas t
        LEFT JOIN ebd_classes cl ON cl.id = t.classe_id
        LEFT JOIN congregacoes_congregacoes c ON c.id = t.congregacao_id
        WHERE cl.id IS NULL OR
              (t.congregacao_id IS NOT NULL AND
               (c.id IS NULL OR c.instituicao_id <> cl.igreja_id))
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Ha turma sem classe ou com congregacao de outra igreja. Corrija os vinculos antes.';
    END IF;

    CREATE TABLE IF NOT EXISTS ebd_escolas (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        chave VARCHAR(80) NOT NULL,
        igreja_id BIGINT UNSIGNED NOT NULL,
        congregacao_id BIGINT UNSIGNED NULL,
        created_at TIMESTAMP NULL DEFAULT NULL,
        updated_at TIMESTAMP NULL DEFAULT NULL,
        PRIMARY KEY (id),
        UNIQUE KEY ebd_escolas_chave_unique (chave),
        UNIQUE KEY ebd_escolas_congregacao_id_unique (congregacao_id),
        KEY ebd_escolas_igreja_id_foreign (igreja_id),
        CONSTRAINT ebd_escolas_igreja_id_foreign FOREIGN KEY (igreja_id)
            REFERENCES instituicoes_instituicoes (id) ON DELETE RESTRICT,
        CONSTRAINT ebd_escolas_congregacao_id_foreign FOREIGN KEY (congregacao_id)
            REFERENCES congregacoes_congregacoes (id) ON DELETE RESTRICT
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

    IF NOT EXISTS (SELECT 1 FROM information_schema.columns
        WHERE table_schema = DATABASE() AND table_name = 'ebd_classes' AND column_name = 'escola_id') THEN
        ALTER TABLE ebd_classes ADD COLUMN escola_id BIGINT UNSIGNED NULL;
    END IF;
    IF NOT EXISTS (SELECT 1 FROM information_schema.key_column_usage
        WHERE table_schema = DATABASE() AND table_name = 'ebd_classes' AND column_name = 'escola_id'
          AND referenced_table_name = 'ebd_escolas' AND referenced_column_name = 'id') THEN
        ALTER TABLE ebd_classes ADD CONSTRAINT ebd_classes_escola_id_foreign
            FOREIGN KEY (escola_id) REFERENCES ebd_escolas (id) ON DELETE RESTRICT;
    END IF;

    DROP TEMPORARY TABLE IF EXISTS imw_ebd_classes_origem_20261204;
    DROP TEMPORARY TABLE IF EXISTS imw_ebd_locais_20261204;
    CREATE TEMPORARY TABLE imw_ebd_classes_origem_20261204 LIKE ebd_classes;
    CREATE TEMPORARY TABLE imw_ebd_locais_20261204 (
        classe_id BIGINT UNSIGNED NOT NULL,
        local_id BIGINT UNSIGNED NOT NULL,
        escola_id BIGINT UNSIGNED NOT NULL,
        processado TINYINT NOT NULL DEFAULT 0,
        PRIMARY KEY (classe_id, local_id)
    ) ENGINE=InnoDB;

    START TRANSACTION;

    INSERT INTO ebd_escolas (chave, igreja_id, congregacao_id, created_at, updated_at)
    SELECT CONCAT('igreja:', i.id), i.id, NULL, NOW(), NOW()
    FROM instituicoes_instituicoes i
    WHERE i.tipo_instituicao_id = 1
      AND NOT EXISTS (SELECT 1 FROM ebd_escolas e WHERE e.chave = CONCAT('igreja:', i.id));

    INSERT INTO ebd_escolas (chave, igreja_id, congregacao_id, created_at, updated_at)
    SELECT CONCAT('congregacao:', c.id), c.instituicao_id, c.id, NOW(), NOW()
    FROM congregacoes_congregacoes c
    JOIN instituicoes_instituicoes i ON i.id = c.instituicao_id AND i.tipo_instituicao_id = 1
    WHERE NOT EXISTS (SELECT 1 FROM ebd_escolas e WHERE e.chave = CONCAT('congregacao:', c.id));

    IF EXISTS (
        SELECT 1 FROM ebd_escolas e
        LEFT JOIN congregacoes_congregacoes c ON c.id = e.congregacao_id
        WHERE (e.congregacao_id IS NULL AND e.chave <> CONCAT('igreja:', e.igreja_id))
           OR (e.congregacao_id IS NOT NULL AND
               (c.id IS NULL OR c.instituicao_id <> e.igreja_id OR e.chave <> CONCAT('congregacao:', e.congregacao_id)))
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Escola preexistente com chave ou igreja inconsistente. Vinculos revertidos.';
    END IF;

    INSERT INTO imw_ebd_classes_origem_20261204 SELECT * FROM ebd_classes;

    -- Snapshot anterior as copias. Sem turma, preserva uma escola ja atribuida.
    INSERT INTO imw_ebd_locais_20261204 (classe_id, local_id, escola_id)
    SELECT DISTINCT cl.id,
        CASE WHEN t.id IS NULL THEN COALESCE(atual.congregacao_id, 0) ELSE COALESCE(t.congregacao_id, 0) END,
        destino.id
    FROM ebd_classes cl
    LEFT JOIN ebd_turmas t ON t.classe_id = cl.id
    LEFT JOIN ebd_escolas atual ON atual.id = cl.escola_id AND atual.igreja_id = cl.igreja_id
    JOIN ebd_escolas destino ON destino.igreja_id = cl.igreja_id AND destino.chave =
        CASE WHEN (CASE WHEN t.id IS NULL THEN COALESCE(atual.congregacao_id, 0) ELSE COALESCE(t.congregacao_id, 0) END) = 0
            THEN CONCAT('igreja:', cl.igreja_id)
            ELSE CONCAT('congregacao:', CASE WHEN t.id IS NULL THEN atual.congregacao_id ELSE t.congregacao_id END)
        END
    WHERE cl.igreja_id IS NOT NULL;

    SELECT COUNT(*) INTO v_pendentes FROM imw_ebd_locais_20261204 WHERE processado = 0;
    WHILE v_pendentes > 0 DO
        SELECT classe_id, local_id, escola_id INTO v_classe, v_local, v_escola
        FROM imw_ebd_locais_20261204 WHERE processado = 0 ORDER BY classe_id, local_id LIMIT 1;

        IF v_classe <> v_ultima_classe THEN
            UPDATE ebd_classes SET escola_id = v_escola WHERE id = v_classe;
            SET v_ultima_classe = v_classe;
        ELSE
            INSERT INTO ebd_classes (igreja_id, escola_id, nome, faixa_etaria, descricao, ativo, created_at, updated_at)
            SELECT igreja_id, v_escola, nome, faixa_etaria, descricao, ativo, created_at, updated_at
            FROM imw_ebd_classes_origem_20261204 WHERE id = v_classe;
            SET v_classe_destino = LAST_INSERT_ID();
            UPDATE ebd_turmas SET classe_id = v_classe_destino
            WHERE classe_id = v_classe AND congregacao_id = v_local;
        END IF;
        UPDATE imw_ebd_locais_20261204 SET processado = 1 WHERE classe_id = v_classe AND local_id = v_local;
        SET v_pendentes = v_pendentes - 1;
    END WHILE;

    IF EXISTS (
        SELECT 1 FROM ebd_classes cl LEFT JOIN ebd_escolas e ON e.id = cl.escola_id
        WHERE cl.igreja_id IS NOT NULL AND (e.id IS NULL OR e.igreja_id <> cl.igreja_id)
    ) OR EXISTS (
        SELECT 1 FROM ebd_turmas t JOIN ebd_classes cl ON cl.id = t.classe_id
        JOIN ebd_escolas e ON e.id = cl.escola_id
        WHERE NOT (t.congregacao_id <=> e.congregacao_id)
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'A conferencia final falhou. Vinculos revertidos; nao houve exclusao de registros.';
    END IF;

    SELECT COALESCE(MAX(batch), 0) + 1 INTO v_batch FROM migrations;
    INSERT INTO migrations (migration, batch)
    SELECT '2026_12_04_120000_create_ebd_escolas_and_link_classes', v_batch
    WHERE NOT EXISTS (SELECT 1 FROM migrations WHERE migration = '2026_12_04_120000_create_ebd_escolas_and_link_classes');

    COMMIT;
    DROP TEMPORARY TABLE imw_ebd_classes_origem_20261204;
    DROP TEMPORARY TABLE imw_ebd_locais_20261204;
    DO RELEASE_LOCK(v_lock_nome);
    SET v_lock = 0;

    SELECT COUNT(*) AS escolas_cadastradas FROM ebd_escolas;
    SELECT COUNT(*) AS classes_vinculadas FROM ebd_classes WHERE escola_id IS NOT NULL;
    SELECT COUNT(*) AS classes_legadas_sem_igreja_preservadas FROM ebd_classes WHERE igreja_id IS NULL;
END$$

CALL imw_migrar_ebd_escolas_20261204()$$
DROP PROCEDURE imw_migrar_ebd_escolas_20261204$$

DELIMITER ;
