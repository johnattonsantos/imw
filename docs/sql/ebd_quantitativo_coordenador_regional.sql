-- MariaDB/MySQL. Apenas o Coordenador Regional da EBD; nao altera vinculos de usuarios.
START TRANSACTION;

UPDATE perfils SET nivel = 'R', updated_at = NOW()
WHERE nome IN ('Coordenador Regional EBD', 'Coordenador Regional da EBD')
    AND deleted_at IS NULL AND nivel <> 'R';

INSERT INTO regras (nome, created_at, updated_at, deleted_at)
SELECT 'regiao-menu-relatorio', NOW(), NOW(), NULL
WHERE NOT EXISTS (SELECT 1 FROM regras WHERE nome = 'regiao-menu-relatorio' AND deleted_at IS NULL);

INSERT INTO regras (nome, created_at, updated_at, deleted_at)
SELECT 'regiao-ebd-estatisticas', NOW(), NOW(), NULL
WHERE NOT EXISTS (SELECT 1 FROM regras WHERE nome = 'regiao-ebd-estatisticas' AND deleted_at IS NULL);

INSERT INTO perfil_regra (perfil_id, regra_id, created_at, updated_at)
SELECT p.id, r.id, NOW(), NOW()
FROM perfils p
JOIN regras r ON r.nome IN ('regiao-menu-relatorio', 'regiao-ebd-estatisticas') AND r.deleted_at IS NULL
WHERE p.nome IN ('Coordenador Regional EBD', 'Coordenador Regional da EBD')
    AND p.nivel = 'R' AND p.deleted_at IS NULL
    AND NOT EXISTS (SELECT 1 FROM perfil_regra pr WHERE pr.perfil_id = p.id AND pr.regra_id = r.id);

COMMIT;
