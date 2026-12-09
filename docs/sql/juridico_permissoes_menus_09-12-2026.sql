-- Atualizado em 09/12/2026: regras somente nos menus (4 regras).
-- Backup antes. DBeaver: Alt+X na mesma conexao, PARAR em erros.
-- Em erro apos START TRANSACTION: ROLLBACK na mesma conexao.
-- Concede os menus ao Juridico e aos Administradores Regionais existentes.
-- Nao vincula usuarios. Publicar tambem os arquivos PHP/Blade atualizados.
-- Remove permissoes fora dos menus SOMENTE do perfil dedicado Juridico.
-- As regras antigas de botoes nao sao excluidas globalmente.
DROP TEMPORARY TABLE IF EXISTS imw_juridico_regras;
CREATE TEMPORARY TABLE imw_juridico_regras (nome VARCHAR(100) PRIMARY KEY) ENGINE=InnoDB;
INSERT INTO imw_juridico_regras VALUES
('juridico-regiao'), ('juridico-regiao-acoes'), ('juridico-regiao-advogados'),
('juridico-regiao-relatorios');

DROP TEMPORARY TABLE IF EXISTS imw_juridico_validacao;
CREATE TEMPORARY TABLE imw_juridico_validacao (
    quantidade INT NOT NULL,
    CONSTRAINT juridico_exige_perfil_regional_unico CHECK (quantidade <= 1)
) ENGINE=InnoDB;

START TRANSACTION;
INSERT INTO imw_juridico_validacao
SELECT COUNT(*) FROM perfils WHERE nome = 'Jurídico' AND nivel = 'R' AND deleted_at IS NULL;

INSERT INTO perfils (nome, nivel, created_at, updated_at)
SELECT 'Jurídico', 'R', NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM perfils WHERE nome = 'Jurídico' AND nivel = 'R' AND deleted_at IS NULL);

SET @perfil_juridico = (SELECT id FROM perfils WHERE nome = 'Jurídico' AND nivel = 'R' AND deleted_at IS NULL);

INSERT INTO regras (nome, created_at, updated_at)
SELECT n.nome, NOW(), NOW() FROM imw_juridico_regras n
WHERE NOT EXISTS (SELECT 1 FROM regras r WHERE r.nome = n.nome AND r.deleted_at IS NULL);

INSERT INTO perfil_regra (perfil_id, regra_id, created_at, updated_at)
SELECT p.id, MIN(r.id), NOW(), NOW()
FROM perfils p CROSS JOIN imw_juridico_regras n
JOIN regras r ON r.nome = n.nome AND r.deleted_at IS NULL
WHERE p.nivel = 'R' AND p.deleted_at IS NULL
AND p.nome IN ('Jurídico', 'Administrador Região', 'Administrador Regiao', 'Administrador - Região', 'Administrador - Regiao')
AND NOT EXISTS (
    SELECT 1 FROM perfil_regra pr JOIN regras existente ON existente.id = pr.regra_id
    WHERE pr.perfil_id = p.id AND existente.nome = n.nome AND existente.deleted_at IS NULL
)
GROUP BY p.id, n.nome;

DELETE FROM perfil_regra
WHERE perfil_id = @perfil_juridico AND regra_id NOT IN (
    SELECT r.id FROM regras r JOIN imw_juridico_regras n ON n.nome = r.nome WHERE r.deleted_at IS NULL
);
COMMIT;

SELECT p.id, p.nome, p.nivel, COUNT(DISTINCT r.nome) AS menus_juridicos_deve_ser_4
FROM perfils p JOIN perfil_regra pr ON pr.perfil_id = p.id JOIN regras r ON r.id = pr.regra_id
WHERE p.nivel = 'R' AND p.deleted_at IS NULL
AND p.nome IN ('Jurídico', 'Administrador Região', 'Administrador Regiao', 'Administrador - Região', 'Administrador - Regiao')
AND r.nome IN ('juridico-regiao', 'juridico-regiao-acoes', 'juridico-regiao-advogados', 'juridico-regiao-relatorios')
AND r.deleted_at IS NULL
GROUP BY p.id, p.nome, p.nivel;

DROP TEMPORARY TABLE imw_juridico_validacao;
DROP TEMPORARY TABLE imw_juridico_regras;
