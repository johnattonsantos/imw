-- MariaDB/MySQL: relatorios regionais de EBD.
-- Quantitativo EBD, Contato superintendentes e Contato professores.
-- Execute como script completo no DBeaver, na base de producao correta.
-- Nao cria tabelas, nao apaga cadastros e nao vincula usuarios automaticamente.
-- Pode ser executado novamente; cada etapa possui sua propria transacao.


-- ETAPA: ebd_quantitativo_administrador_regiao.sql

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


-- ETAPA: ebd_quantitativo_coordenador_regional.sql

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


-- ETAPA: ebd_quantitativo_perfil_srec.sql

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


-- ETAPA: ebd_listas_contatos_regionais.sql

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

