DROP TEMPORARY TABLE IF EXISTS imw_juridico_regras;
CREATE TEMPORARY TABLE imw_juridico_regras (nome VARCHAR(100) PRIMARY KEY) ENGINE=InnoDB;
INSERT INTO imw_juridico_regras VALUES
('juridico-regiao'), ('juridico-regiao-acoes'), ('juridico-regiao-acoes-novo'),
('juridico-regiao-acoes-editar'), ('juridico-regiao-acoes-excluir'),
('juridico-regiao-advogados'), ('juridico-regiao-advogados-novo'),
('juridico-regiao-advogados-editar'), ('juridico-regiao-advogados-excluir'),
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
SELECT @perfil_juridico, MIN(r.id), NOW(), NOW()
FROM imw_juridico_regras n JOIN regras r ON r.nome = n.nome AND r.deleted_at IS NULL
WHERE NOT EXISTS (
    SELECT 1 FROM perfil_regra pr JOIN regras existente ON existente.id = pr.regra_id
    WHERE pr.perfil_id = @perfil_juridico AND existente.nome = n.nome AND existente.deleted_at IS NULL
)
GROUP BY n.nome;

DELETE FROM perfil_regra
WHERE perfil_id = @perfil_juridico AND regra_id NOT IN (
    SELECT r.id FROM regras r JOIN imw_juridico_regras n ON n.nome = r.nome WHERE r.deleted_at IS NULL
);
COMMIT;

SELECT p.id, p.nome, p.nivel, COUNT(DISTINCT r.nome) AS regras_deve_ser_10
FROM perfils p JOIN perfil_regra pr ON pr.perfil_id = p.id JOIN regras r ON r.id = pr.regra_id
WHERE p.id = @perfil_juridico GROUP BY p.id, p.nome, p.nivel;

DROP TEMPORARY TABLE imw_juridico_validacao;
DROP TEMPORARY TABLE imw_juridico_regras;
