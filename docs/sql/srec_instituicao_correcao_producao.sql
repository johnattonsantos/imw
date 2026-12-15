-- MariaDB/MySQL: SREC e uma instituicao; o perfil de acesso e Administrador.
-- Executar como SCRIPT COMPLETO no DBeaver, na base correta, com a aplicacao
-- em manutencao e backup atualizado. Publicar tambem o codigo de 15/12/2026.
-- Requer CREATE ROUTINE, ALTER ROUTINE e EXECUTE; a rotina e removida ao final.
-- Todas as alteracoes de dados ficam em uma transacao (tabelas InnoDB).
-- Nao cria tabelas/colunas nem atribui regras regionais ao Administrador global.
-- Nao reexecutar depois os scripts antigos de criacao do perfil SREC.

DELIMITER $$

DROP PROCEDURE IF EXISTS imw_corrigir_srec_instituicao_20261215$$

CREATE PROCEDURE imw_corrigir_srec_instituicao_20261215()
SQL SECURITY INVOKER
BEGIN
    DECLARE v_tipo BIGINT UNSIGNED;
    DECLARE v_admin BIGINT UNSIGNED;
    DECLARE v_vinculo BIGINT UNSIGNED;
    DECLARE v_usuario BIGINT UNSIGNED;
    DECLARE v_origem BIGINT UNSIGNED;
    DECLARE v_origem_tipo BIGINT UNSIGNED;
    DECLARE v_origem_nome VARCHAR(100);
    DECLARE v_destino BIGINT UNSIGNED;
    DECLARE v_unica BIGINT UNSIGNED;
    DECLARE v_canonica BIGINT UNSIGNED;
    DECLARE v_existente BIGINT UNSIGNED;
    DECLARE v_quantidade INT;
    DECLARE v_canonicas INT;
    DECLARE v_valido INT;
    DECLARE v_fim INT DEFAULT 0;
    DECLARE v_erro VARCHAR(128);
    DECLARE v_agora DATETIME;

    DECLARE vinculos CURSOR FOR
        SELECT pu.id, pu.user_id, pu.instituicao_id
        FROM perfil_user pu
        JOIN perfils p ON p.id = pu.perfil_id
        WHERE p.nome IN ('SREC', 'SREC - Secretário Regional de Educação Cristã')
        ORDER BY pu.id;
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_fim = 1;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;
    SET v_agora = NOW();

    IF EXISTS (
        SELECT 1 FROM information_schema.tables
        WHERE table_schema = DATABASE()
            AND table_name IN ('instituicoes_tiposinstituicao', 'instituicoes_instituicoes', 'perfils', 'perfil_user', 'perfil_regra')
            AND engine <> 'InnoDB'
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'As tabelas precisam ser InnoDB para garantir rollback. Nenhum dado foi alterado.';
    END IF;

    SELECT MIN(id) INTO v_tipo
    FROM instituicoes_tiposinstituicao
    WHERE nome = 'SREC - Secretaria Regional de Educação Cristã' AND deleted_at IS NULL;

    IF v_tipo IS NULL THEN
        INSERT INTO instituicoes_tiposinstituicao
            (nome, sigla, cor, hierarquia, created_at, updated_at, deleted_at)
        VALUES ('SREC - Secretaria Regional de Educação Cristã', 'S', '03A9F4', 4, v_agora, v_agora, NULL);
        SET v_tipo = LAST_INSERT_ID();
    END IF;

    SELECT MIN(id) INTO v_admin FROM perfils
    WHERE nome = 'Administrador' AND deleted_at IS NULL;
    IF v_admin IS NULL THEN
        INSERT INTO perfils (nome, nivel, created_at, updated_at, deleted_at)
        VALUES ('Administrador', 'I', v_agora, v_agora, NULL);
        SET v_admin = LAST_INSERT_ID();
    END IF;

    -- Reclassificar as pastas existentes, sem duplicar ou unir instituicoes.
    -- 3 = Regiao, 9 = Secretaria, 5 = Secretaria Regional legada.
    UPDATE instituicoes_instituicoes pasta
    JOIN instituicoes_instituicoes regiao ON regiao.id = pasta.instituicao_pai_id
    SET pasta.tipo_instituicao_id = v_tipo, pasta.updated_at = v_agora
    WHERE regiao.tipo_instituicao_id = 3 AND regiao.ativo = 1
        AND regiao.deleted_at IS NULL AND regiao.data_encerramento IS NULL
        AND pasta.tipo_instituicao_id IN (5, 9) AND pasta.deleted_at IS NULL
        AND (pasta.nome LIKE 'SREC%' OR pasta.nome = 'Secretaria Regional de Educação Cristã');

    OPEN vinculos;
    transferir: LOOP
        FETCH vinculos INTO v_vinculo, v_usuario, v_origem;
        IF v_fim = 1 THEN
            LEAVE transferir;
        END IF;
        SET v_destino = NULL;

        -- As consultas agregadas sempre retornam uma linha, preservando o cursor.
        SELECT COUNT(*), MAX(tipo_instituicao_id), MAX(nome)
        INTO v_quantidade, v_origem_tipo, v_origem_nome
        FROM instituicoes_instituicoes WHERE id = v_origem;
        IF v_quantidade = 0 THEN
            SET v_erro = CONCAT('Vinculo SREC ', v_vinculo, ' sem instituicao. Operacao revertida.');
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_erro;
        END IF;

        IF v_origem_tipo = v_tipo THEN
            SET v_destino = v_origem;
        ELSE
            SELECT COUNT(*) INTO v_valido FROM instituicoes_instituicoes
            WHERE id = v_origem AND tipo_instituicao_id = 3 AND ativo = 1
                AND deleted_at IS NULL AND data_encerramento IS NULL;
            IF v_valido = 0 THEN
                SET v_erro = CONCAT('Vinculo SREC ', v_vinculo, ' fora de uma regiao valida. Operacao revertida.');
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_erro;
            END IF;

            SELECT COUNT(*),
                COALESCE(SUM(CASE WHEN LOWER(TRIM(nome)) = LOWER('Secretaria Regional de Educação Cristã') THEN 1 ELSE 0 END), 0),
                MIN(id), MIN(CASE WHEN LOWER(TRIM(nome)) = LOWER('Secretaria Regional de Educação Cristã') THEN id END)
            INTO v_quantidade, v_canonicas, v_unica, v_canonica
            FROM instituicoes_instituicoes
            WHERE tipo_instituicao_id = v_tipo AND instituicao_pai_id = v_origem
                AND ativo = 1 AND deleted_at IS NULL AND data_encerramento IS NULL;

            IF v_canonicas = 1 THEN
                SET v_destino = v_canonica;
            ELSEIF v_quantidade = 1 THEN
                SET v_destino = v_unica;
            ELSEIF v_quantidade = 0 THEN
                INSERT INTO instituicoes_instituicoes
                    (nome, tipo_instituicao_id, instituicao_pai_id, regiao_id, ativo, inss, created_at, updated_at)
                VALUES (CONCAT('SREC - ', v_origem_nome), v_tipo, v_origem, v_origem, 1, 0, v_agora, v_agora);
                SET v_destino = LAST_INSERT_ID();
            ELSE
                SET v_erro = CONCAT('Mais de uma SREC na regiao ', v_origem, '. Defina a pasta correta. Operacao revertida.');
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_erro;
            END IF;
        END IF;

        SELECT COUNT(*) INTO v_valido
        FROM instituicoes_instituicoes pasta
        JOIN instituicoes_instituicoes regiao ON regiao.id = pasta.instituicao_pai_id
        WHERE pasta.id = v_destino AND pasta.ativo = 1
            AND pasta.deleted_at IS NULL AND pasta.data_encerramento IS NULL
            AND regiao.tipo_instituicao_id = 3 AND regiao.ativo = 1
            AND regiao.deleted_at IS NULL AND regiao.data_encerramento IS NULL;
        IF v_valido = 0 THEN
            SET v_erro = CONCAT('SREC inativa ou sem regiao valida no vinculo ', v_vinculo, '. Operacao revertida.');
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_erro;
        END IF;

        SELECT MIN(id) INTO v_existente FROM perfil_user
        WHERE user_id = v_usuario AND instituicao_id = v_destino AND perfil_id = v_admin;
        IF v_existente IS NOT NULL THEN
            -- Remover apenas o vinculo antigo redundante, mantendo o Administrador existente.
            DELETE FROM perfil_user WHERE id = v_vinculo;
        ELSE
            UPDATE perfil_user SET instituicao_id = v_destino, perfil_id = v_admin, updated_at = v_agora
            WHERE id = v_vinculo;
        END IF;
    END LOOP;
    CLOSE vinculos;

    DELETE pr FROM perfil_regra pr
    JOIN perfils p ON p.id = pr.perfil_id
    WHERE p.nome IN ('SREC', 'SREC - Secretário Regional de Educação Cristã');

    UPDATE perfils SET deleted_at = v_agora, updated_at = v_agora
    WHERE nome IN ('SREC', 'SREC - Secretário Regional de Educação Cristã') AND deleted_at IS NULL;

    COMMIT;
END$$

CALL imw_corrigir_srec_instituicao_20261215()$$

DROP PROCEDURE imw_corrigir_srec_instituicao_20261215$$

DELIMITER ;

-- Conferencia: apos sucesso, as duas quantidades devem ser zero.
SELECT
    (SELECT COUNT(*) FROM perfils
        WHERE nome IN ('SREC', 'SREC - Secretário Regional de Educação Cristã') AND deleted_at IS NULL) AS perfis_srec_ativos,
    (SELECT COUNT(*) FROM perfil_user pu JOIN perfils p ON p.id = pu.perfil_id
        WHERE p.nome IN ('SREC', 'SREC - Secretário Regional de Educação Cristã')) AS vinculos_perfil_antigo;
