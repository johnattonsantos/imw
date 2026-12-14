-- MariaDB/MySQL. Listas regionais de superintendentes e professores com contatos.
-- Perfis: Administrador Regiao, Coordenador Regional EBD e SREC.
START TRANSACTION;

INSERT INTO regras (nome, created_at, updated_at, deleted_at)
SELECT fonte.nome, NOW(), NOW(), NULL
FROM (
    SELECT 'regiao-menu-relatorio' AS nome
    UNION ALL SELECT 'regiao-ebd-lista-superintendentes'
    UNION ALL SELECT 'regiao-ebd-lista-professores'
) fonte
WHERE NOT EXISTS (SELECT 1 FROM regras r WHERE r.nome = fonte.nome AND r.deleted_at IS NULL);

INSERT INTO perfil_regra (perfil_id, regra_id, created_at, updated_at)
SELECT p.id, r.id, NOW(), NOW()
FROM perfils p
JOIN regras r ON r.nome IN ('regiao-menu-relatorio', 'regiao-ebd-lista-superintendentes', 'regiao-ebd-lista-professores')
    AND r.deleted_at IS NULL
WHERE p.nivel = 'R' AND p.deleted_at IS NULL
    AND p.nome IN ('Administrador Região', 'Administrador - Região', 'Administrador Regiao', 'Administrador - Regiao',
        'Coordenador Regional EBD', 'Coordenador Regional da EBD', 'SREC', 'SREC - Secretário Regional de Educação Cristã')
    AND NOT EXISTS (SELECT 1 FROM perfil_regra pr WHERE pr.perfil_id = p.id AND pr.regra_id = r.id);

COMMIT;
