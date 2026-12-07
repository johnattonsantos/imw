-- OPCIONAL: permissoes EBD para Administrador e Pastor, nivel Igreja (I).
-- Executar depois da estrutura, com backup, na mesma conexao, parando em erros.
-- Nao insere dados nas tabelas ebd_*. Nao cria usuarios ou perfis.
-- Nao concede acesso a Secretario, outros perfis locais, distrito ou regiao.
-- Perfis existentes sao localizados por nome/nivel, nunca por IDs fixos.
DROP TEMPORARY TABLE IF EXISTS imw_ebd_permissoes_validacao;
CREATE TEMPORARY TABLE imw_ebd_permissoes_validacao (
    administradores INT NOT NULL,
    pastores INT NOT NULL,
    CONSTRAINT ebd_exige_um_administrador_local CHECK (administradores = 1),
    CONSTRAINT ebd_exige_um_pastor_local CHECK (pastores = 1)
) ENGINE=InnoDB;
INSERT INTO imw_ebd_permissoes_validacao
SELECT (SELECT COUNT(*) FROM perfils WHERE nome = 'Administrador' AND nivel = 'I' AND deleted_at IS NULL),
       (SELECT COUNT(*) FROM perfils WHERE nome = 'Pastor' AND nivel = 'I' AND deleted_at IS NULL);

START TRANSACTION;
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

COMMIT;
DROP TEMPORARY TABLE imw_ebd_regras;
DROP TEMPORARY TABLE imw_ebd_permissoes_validacao;

-- Cada perfil deve apresentar 10 permissoes EBD locais.
SELECT p.id, p.nome, COUNT(DISTINCT r.nome) AS permissoes_ebd_locais
FROM perfils p
JOIN perfil_regra pr ON pr.perfil_id = p.id
JOIN regras r ON r.id = pr.regra_id AND r.deleted_at IS NULL
WHERE p.nome IN ('Administrador', 'Pastor') AND p.nivel = 'I' AND p.deleted_at IS NULL
  AND r.nome IN ('ebd-dashboard', 'ebd-liderancas', 'ebd-professores', 'ebd-alunos',
      'ebd-classes', 'ebd-turmas', 'ebd-diarios', 'ebd-agendas', 'ebd-buscar-membro', 'ebd-cadastrar-visitante')
GROUP BY p.id, p.nome;
