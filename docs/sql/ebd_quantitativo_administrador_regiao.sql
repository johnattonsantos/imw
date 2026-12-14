-- MariaDB/MySQL: acesso aos relatorios de estatisticas e quantitativo de EBD.
-- Somente Administrador Regiao de nivel regional. Pode executar novamente.
START TRANSACTION;

INSERT INTO regras (nome, created_at, updated_at, deleted_at)
SELECT 'regiao-menu-relatorio', NOW(), NOW(), NULL
WHERE NOT EXISTS (
    SELECT 1 FROM regras WHERE nome = 'regiao-menu-relatorio' AND deleted_at IS NULL
);

INSERT INTO regras (nome, created_at, updated_at, deleted_at)
SELECT 'regiao-ebd-estatisticas', NOW(), NOW(), NULL
WHERE NOT EXISTS (
    SELECT 1 FROM regras WHERE nome = 'regiao-ebd-estatisticas' AND deleted_at IS NULL
);

INSERT INTO perfil_regra (perfil_id, regra_id, created_at, updated_at)
SELECT p.id, r.id, NOW(), NOW()
FROM perfils p
JOIN regras r ON r.nome IN ('regiao-menu-relatorio', 'regiao-ebd-estatisticas')
    AND r.deleted_at IS NULL
WHERE p.nivel = 'R' AND p.deleted_at IS NULL
    AND p.nome IN ('Administrador Região', 'Administrador - Região', 'Administrador Regiao', 'Administrador - Regiao')
    AND NOT EXISTS (
        SELECT 1 FROM perfil_regra pr WHERE pr.perfil_id = p.id AND pr.regra_id = r.id
    );

COMMIT;
