-- MariaDB/MySQL. Perfil regional SREC: somente menu de relatorios e Quantitativo EBD.
-- Preserva o acesso de quem ja tinha estatisticas regionais de EBD.
START TRANSACTION;

INSERT INTO perfils (nome, nivel, created_at, updated_at, deleted_at)
SELECT 'SREC - Secretário Regional de Educação Cristã', 'R', NOW(), NOW(), NULL
WHERE NOT EXISTS (
    SELECT 1 FROM perfils WHERE nome IN ('SREC', 'SREC - Secretário Regional de Educação Cristã') AND deleted_at IS NULL
);

UPDATE perfils SET nivel = 'R', updated_at = NOW()
WHERE nome IN ('SREC', 'SREC - Secretário Regional de Educação Cristã') AND deleted_at IS NULL AND nivel <> 'R';

INSERT INTO regras (nome, created_at, updated_at, deleted_at)
SELECT 'regiao-menu-relatorio', NOW(), NOW(), NULL
WHERE NOT EXISTS (SELECT 1 FROM regras WHERE nome = 'regiao-menu-relatorio' AND deleted_at IS NULL);

INSERT INTO regras (nome, created_at, updated_at, deleted_at)
SELECT 'regiao-ebd-quantitativo', NOW(), NOW(), NULL
WHERE NOT EXISTS (SELECT 1 FROM regras WHERE nome = 'regiao-ebd-quantitativo' AND deleted_at IS NULL);

INSERT INTO perfil_regra (perfil_id, regra_id, created_at, updated_at)
SELECT p.id, r.id, NOW(), NOW()
FROM perfils p
JOIN regras r ON r.nome IN ('regiao-menu-relatorio', 'regiao-ebd-quantitativo') AND r.deleted_at IS NULL
WHERE p.nome IN ('SREC', 'SREC - Secretário Regional de Educação Cristã')
    AND p.nivel = 'R' AND p.deleted_at IS NULL
    AND NOT EXISTS (SELECT 1 FROM perfil_regra pr WHERE pr.perfil_id = p.id AND pr.regra_id = r.id);

INSERT INTO perfil_regra (perfil_id, regra_id, created_at, updated_at)
SELECT DISTINCT p.id, nova.id, NOW(), NOW()
FROM perfils p
JOIN perfil_regra anterior ON anterior.perfil_id = p.id
JOIN regras antiga ON antiga.id = anterior.regra_id AND antiga.nome = 'regiao-ebd-estatisticas' AND antiga.deleted_at IS NULL
JOIN regras nova ON nova.nome = 'regiao-ebd-quantitativo' AND nova.deleted_at IS NULL
WHERE p.nivel = 'R' AND p.deleted_at IS NULL
    AND NOT EXISTS (SELECT 1 FROM perfil_regra pr WHERE pr.perfil_id = p.id AND pr.regra_id = nova.id);

COMMIT;
