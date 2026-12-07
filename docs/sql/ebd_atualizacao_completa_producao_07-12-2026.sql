-- ATUALIZACAO COMPLETA DO MODULO EBD EXISTENTE - 07/12/2026.
-- Inclui escolas, classes/turmas legadas, permissao do Administrador e Pastor locais.
-- Nao concede permissoes ao Secretario nem a outros perfis. Nao cria usuarios.
-- Substitui os SQLs de atualizacao de escolas de 04/12/2026: execute somente este.
-- Nao instala o modulo do zero: as tabelas antigas da EBD devem existir.
-- MySQL 8+ / MariaDB 10.2+. Sem procedure e sem DELIMITER.
-- BACKUP antes. Aplicacao em manutencao, sem gravacoes concorrentes.
-- No DBeaver, execute os blocos em ordem na MESMA aba/conexao.
-- Em qualquer erro, PARE; nao ignore erros. Se o bloco 3 comecou, execute ROLLBACK.
-- CREATE/ALTER podem confirmar a estrutura mesmo se os vinculos forem revertidos.
-- Publicar os arquivos PHP/Blade tambem: menus e telas nao sao alterados pelo SQL.
-- 1. VALIDACAO. Erro "Duplicate entry '1'" nesta etapa significa PARE:
-- existem localidades inconsistentes, perfis ausentes/duplicados ou tabelas sem InnoDB.
DROP TEMPORARY TABLE IF EXISTS imw_ebd_validacao;
CREATE TEMPORARY TABLE imw_ebd_validacao (ok INT PRIMARY KEY) ENGINE=InnoDB;
INSERT INTO imw_ebd_validacao VALUES (1);
INSERT INTO imw_ebd_validacao
SELECT 1 WHERE
    (SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE()
     AND table_name IN ('ebd_classes', 'ebd_turmas', 'migrations', 'perfils', 'regras', 'perfil_regra') AND engine = 'InnoDB') <> 6
    OR EXISTS (
        SELECT 1 FROM ebd_classes cl LEFT JOIN instituicoes_instituicoes i ON i.id = cl.igreja_id
        WHERE (cl.igreja_id IS NOT NULL OR EXISTS (SELECT 1 FROM ebd_turmas t WHERE t.classe_id = cl.id))
          AND (i.id IS NULL OR i.tipo_instituicao_id IS NULL OR i.tipo_instituicao_id <> 1)
    ) OR (SELECT COUNT(*) FROM perfils WHERE nome = 'Administrador' AND nivel = 'I' AND deleted_at IS NULL) <> 1
      OR (SELECT COUNT(*) FROM perfils WHERE nome = 'Pastor' AND nivel = 'I' AND deleted_at IS NULL) <> 1
      OR EXISTS (
        SELECT 1 FROM ebd_turmas t LEFT JOIN ebd_classes cl ON cl.id = t.classe_id
        LEFT JOIN congregacoes_congregacoes c ON c.id = t.congregacao_id
        WHERE cl.id IS NULL OR (t.congregacao_id IS NOT NULL AND
            (c.id IS NULL OR c.instituicao_id <> cl.igreja_id))
    );

-- 2. ESTRUTURA. Pode ser reexecutado sem duplicar tabela, coluna ou chave.
CREATE TABLE IF NOT EXISTS ebd_escolas (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    chave VARCHAR(80) NOT NULL UNIQUE,
    igreja_id BIGINT UNSIGNED NOT NULL,
    congregacao_id BIGINT UNSIGNED NULL UNIQUE,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    CONSTRAINT ebd_escolas_igreja_id_foreign FOREIGN KEY (igreja_id)
        REFERENCES instituicoes_instituicoes(id) ON DELETE RESTRICT,
    CONSTRAINT ebd_escolas_congregacao_id_foreign FOREIGN KEY (congregacao_id)
        REFERENCES congregacoes_congregacoes(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @ddl_ebd = IF(EXISTS(SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE()
    AND table_name = 'ebd_classes' AND column_name = 'escola_id'),
    'SELECT ''Coluna escola_id ja existe''', 'ALTER TABLE ebd_classes ADD COLUMN escola_id BIGINT UNSIGNED NULL');
PREPARE ddl_ebd FROM @ddl_ebd;
EXECUTE ddl_ebd;
DEALLOCATE PREPARE ddl_ebd;

SET @ddl_ebd = IF(EXISTS(SELECT 1 FROM information_schema.key_column_usage WHERE table_schema = DATABASE()
    AND table_name = 'ebd_classes' AND column_name = 'escola_id' AND referenced_table_name = 'ebd_escolas'),
    'SELECT ''Chave da escola ja existe''',
    'ALTER TABLE ebd_classes ADD CONSTRAINT ebd_classes_escola_id_foreign FOREIGN KEY (escola_id) REFERENCES ebd_escolas(id) ON DELETE RESTRICT');
PREPARE ddl_ebd FROM @ddl_ebd;
EXECUTE ddl_ebd;
DEALLOCATE PREPARE ddl_ebd;

-- 3. DADOS. Nenhum aluno, professor, diario ou turma e excluido.
START TRANSACTION;

INSERT INTO ebd_escolas (chave, igreja_id, congregacao_id, created_at, updated_at)
SELECT CONCAT('igreja:', i.id), i.id, NULL, NOW(), NOW()
FROM instituicoes_instituicoes i WHERE i.tipo_instituicao_id = 1
AND NOT EXISTS (SELECT 1 FROM ebd_escolas e WHERE e.chave = CONCAT('igreja:', i.id));

INSERT INTO ebd_escolas (chave, igreja_id, congregacao_id, created_at, updated_at)
SELECT CONCAT('congregacao:', c.id), c.instituicao_id, c.id, NOW(), NOW()
FROM congregacoes_congregacoes c JOIN instituicoes_instituicoes i ON i.id = c.instituicao_id
WHERE i.tipo_instituicao_id = 1
AND NOT EXISTS (SELECT 1 FROM ebd_escolas e WHERE e.chave = CONCAT('congregacao:', c.id));

-- Mantem a classe original na primeira localidade; cria copias apenas nas demais.
-- A aplicacao deve permanecer em manutencao para reservar os novos IDs com seguranca.
DROP TEMPORARY TABLE IF EXISTS imw_ebd_locais;
CREATE TEMPORARY TABLE imw_ebd_locais ENGINE=InnoDB AS
SELECT DISTINCT cl.id AS classe_id, destino.id AS escola_id,
    CASE WHEN t.id IS NULL THEN COALESCE(atual.congregacao_id, 0) ELSE COALESCE(t.congregacao_id, 0) END AS local_id
FROM ebd_classes cl LEFT JOIN ebd_turmas t ON t.classe_id = cl.id
LEFT JOIN ebd_escolas atual ON atual.id = cl.escola_id AND atual.igreja_id = cl.igreja_id
JOIN ebd_escolas destino ON destino.igreja_id = cl.igreja_id AND destino.chave =
    CASE WHEN (CASE WHEN t.id IS NULL THEN COALESCE(atual.congregacao_id, 0) ELSE COALESCE(t.congregacao_id, 0) END) = 0
        THEN CONCAT('igreja:', cl.igreja_id)
        ELSE CONCAT('congregacao:', CASE WHEN t.id IS NULL THEN atual.congregacao_id ELSE t.congregacao_id END) END
WHERE cl.igreja_id IS NOT NULL;

SET @ultima_classe_ebd = (SELECT COALESCE(MAX(id), 0) FROM ebd_classes);
DROP TEMPORARY TABLE IF EXISTS imw_ebd_mapa;
CREATE TEMPORARY TABLE imw_ebd_mapa ENGINE=InnoDB AS
SELECT classe_id, escola_id, local_id,
    CASE WHEN ROW_NUMBER() OVER (PARTITION BY classe_id ORDER BY local_id) = 1 THEN classe_id
         ELSE @ultima_classe_ebd + ROW_NUMBER() OVER (ORDER BY classe_id, local_id) END AS classe_destino
FROM imw_ebd_locais;

INSERT INTO ebd_classes (id, igreja_id, escola_id, nome, faixa_etaria, descricao, ativo, created_at, updated_at)
SELECT m.classe_destino, cl.igreja_id, m.escola_id, cl.nome, cl.faixa_etaria, cl.descricao, cl.ativo, cl.created_at, cl.updated_at
FROM imw_ebd_mapa m JOIN ebd_classes cl ON cl.id = m.classe_id WHERE m.classe_destino <> m.classe_id;

UPDATE ebd_classes cl JOIN imw_ebd_mapa m ON m.classe_id = cl.id AND m.classe_destino = cl.id
SET cl.escola_id = m.escola_id;

UPDATE ebd_turmas t JOIN imw_ebd_mapa m ON m.classe_id = t.classe_id AND m.local_id = COALESCE(t.congregacao_id, 0)
SET t.classe_id = m.classe_destino;

-- PERMISSOES: somente Administrador e Pastor, nivel Igreja (I).
-- Nomes de perfil/regra sao usados em vez de IDs fixos. Vinculos ja existentes
-- sao preservados, mesmo quando o banco possui regras duplicadas com o mesmo nome.
DROP TEMPORARY TABLE IF EXISTS imw_ebd_regras;
CREATE TEMPORARY TABLE imw_ebd_regras (nome VARCHAR(80) PRIMARY KEY) ENGINE=InnoDB;
INSERT INTO imw_ebd_regras (nome) VALUES
('ebd-dashboard'), ('ebd-liderancas'), ('ebd-professores'), ('ebd-alunos'),
('ebd-classes'), ('ebd-turmas'), ('ebd-diarios'), ('ebd-agendas'),
('ebd-buscar-membro'), ('ebd-cadastrar-visitante');

INSERT INTO regras (nome, created_at, updated_at)
SELECT n.nome, NOW(), NOW() FROM imw_ebd_regras n
WHERE NOT EXISTS (SELECT 1 FROM regras r WHERE r.nome = n.nome AND r.deleted_at IS NULL);

INSERT INTO perfil_regra (perfil_id, regra_id, created_at, updated_at)
SELECT p.id, MIN(r.id), NOW(), NOW()
FROM perfils p CROSS JOIN imw_ebd_regras n
JOIN regras r ON r.nome = n.nome AND r.deleted_at IS NULL
WHERE p.nome IN ('Administrador', 'Pastor') AND p.nivel = 'I' AND p.deleted_at IS NULL
AND NOT EXISTS (
    SELECT 1 FROM perfil_regra pr JOIN regras existente ON existente.id = pr.regra_id
    WHERE pr.perfil_id = p.id AND existente.nome = n.nome AND existente.deleted_at IS NULL
)
GROUP BY p.id, n.nome;

-- 4. CONFERENCIA. O resultado deve ser ZERO antes de confirmar.
SET @inconsistencias_ebd = (
    SELECT COUNT(*) FROM ebd_classes cl LEFT JOIN ebd_escolas e ON e.id = cl.escola_id
    WHERE cl.igreja_id IS NOT NULL AND (e.id IS NULL OR e.igreja_id <> cl.igreja_id)
) + (
    SELECT COUNT(*) FROM ebd_turmas t LEFT JOIN ebd_classes cl ON cl.id = t.classe_id
    LEFT JOIN ebd_escolas e ON e.id = cl.escola_id
    WHERE cl.id IS NULL OR e.id IS NULL OR NOT (t.congregacao_id <=> e.congregacao_id)
) + (
    SELECT COUNT(*) FROM ebd_escolas e LEFT JOIN congregacoes_congregacoes c ON c.id = e.congregacao_id
    WHERE (e.congregacao_id IS NULL AND e.chave <> CONCAT('igreja:', e.igreja_id))
       OR (e.congregacao_id IS NOT NULL AND (c.id IS NULL OR c.instituicao_id <> e.igreja_id
           OR e.chave <> CONCAT('congregacao:', e.congregacao_id)))
);
SET @quantidade_regras_ebd = (SELECT COUNT(*) FROM imw_ebd_regras);
SET @inconsistencias_ebd = @inconsistencias_ebd + (
    SELECT COUNT(*) FROM perfils p
    WHERE p.nome IN ('Administrador', 'Pastor') AND p.nivel = 'I' AND p.deleted_at IS NULL
    AND (SELECT COUNT(DISTINCT r.nome) FROM perfil_regra pr
         JOIN regras r ON r.id = pr.regra_id AND r.deleted_at IS NULL
         JOIN imw_ebd_regras n ON n.nome = r.nome
         WHERE pr.perfil_id = p.id) <> @quantidade_regras_ebd
);
SELECT @inconsistencias_ebd AS inconsistencias_deve_ser_zero;

-- Se houver inconsistencias, esta instrucao falha: PARE e execute ROLLBACK.
INSERT INTO imw_ebd_validacao SELECT 1 WHERE @inconsistencias_ebd <> 0;

SET @batch_ebd = (SELECT COALESCE(MAX(batch), 0) + 1 FROM migrations);
INSERT INTO migrations (migration, batch)
SELECT '2026_12_04_120000_create_ebd_escolas_and_link_classes', @batch_ebd
WHERE @inconsistencias_ebd = 0
AND NOT EXISTS (SELECT 1 FROM migrations WHERE migration = '2026_12_04_120000_create_ebd_escolas_and_link_classes');

-- Confirma somente se a conferencia passou; em caso contrario desfaz os vinculos.
SET @confirmar_ebd = IF(@inconsistencias_ebd = 0, 'COMMIT', 'ROLLBACK');
PREPARE confirmar_ebd FROM @confirmar_ebd;
EXECUTE confirmar_ebd;
DEALLOCATE PREPARE confirmar_ebd;

DROP TEMPORARY TABLE imw_ebd_mapa;
DROP TEMPORARY TABLE imw_ebd_locais;
DROP TEMPORARY TABLE imw_ebd_validacao;
DROP TEMPORARY TABLE imw_ebd_regras;

SELECT COUNT(*) AS escolas_cadastradas FROM ebd_escolas;
SELECT COUNT(*) AS classes_vinculadas FROM ebd_classes WHERE escola_id IS NOT NULL;
SELECT COUNT(*) AS classes_legadas_sem_igreja_preservadas FROM ebd_classes WHERE igreja_id IS NULL;

-- Conferencia de permissao dos dois perfis locais (sem alterar os demais).
SELECT p.nome AS perfil, COUNT(DISTINCT r.nome) AS permissoes_ebd_ativas
FROM perfils p JOIN perfil_regra pr ON pr.perfil_id = p.id
JOIN regras r ON r.id = pr.regra_id AND r.deleted_at IS NULL
WHERE p.nome IN ('Administrador', 'Pastor') AND p.nivel = 'I' AND p.deleted_at IS NULL
AND r.nome LIKE 'ebd-%' GROUP BY p.id, p.nome;
