-- INSTALACAO NOVA DO MODULO EBD - MARIADB 10.2.3+.
-- Todas as 10 tabelas de cadastro ficam VAZIAS. Nenhum dado e copiado.
-- Nao cria usuarios, perfis, instituicoes ou membros. Nao concede permissoes.
-- Executar no banco do IMW, com backup e aplicacao em manutencao.
-- DBeaver: executar como SCRIPT (Alt+X), na mesma aba/conexao, PARANDO em erros.
-- Nao continuar se a validacao falhar. DDL nao e desfeito com ROLLBACK.
-- NAO usar para atualizar modulo existente: nessa situacao usar o SQL de atualizacao.
-- Dependencias existentes: membresia_membros, instituicoes_instituicoes,
-- congregacoes_congregacoes; InnoDB e tipos/collation compativeis com os abaixo.
-- Publicar tambem os arquivos atualizados do modulo (PHP, Blade, JS e rotas).
-- As escolas sao sincronizadas pela aplicacao ao acessar as telas da EBD.

-- 1. Validacao. O nome da restricao indica a condicao que precisa ser corrigida.
DROP TEMPORARY TABLE IF EXISTS imw_ebd_instalacao_validacao;
CREATE TEMPORARY TABLE imw_ebd_instalacao_validacao (
    tabelas_ebd_existentes INT NOT NULL,
    dependencias_innodb INT NOT NULL,
    tipos_compativeis INT NOT NULL,
    CONSTRAINT ebd_instalacao_exige_modulo_ausente CHECK (tabelas_ebd_existentes = 0),
    CONSTRAINT ebd_instalacao_exige_dependencias CHECK (dependencias_innodb = 3),
    CONSTRAINT ebd_instalacao_exige_tipos_compativeis CHECK (tipos_compativeis = 3)
) ENGINE=InnoDB;

INSERT INTO imw_ebd_instalacao_validacao
SELECT
    (SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE()
     AND table_name IN ('ebd_escolas', 'ebd_liderancas', 'ebd_professores', 'ebd_alunos',
         'ebd_classes', 'ebd_turmas', 'ebd_turma_alunos', 'ebd_diarios',
         'ebd_diario_presencas', 'ebd_agendas')),
    (SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE()
     AND table_name IN ('membresia_membros', 'instituicoes_instituicoes', 'congregacoes_congregacoes')
     AND engine = 'InnoDB'),
    (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE()
     AND column_name = 'id' AND (
         (table_name IN ('instituicoes_instituicoes', 'congregacoes_congregacoes')
             AND data_type = 'bigint' AND column_type LIKE '%unsigned%')
         OR (table_name = 'membresia_membros' AND data_type = 'char'
             AND character_maximum_length = 36 AND collation_name = 'utf8mb4_unicode_ci')
     ));

-- 2. Estrutura atual completa, em ordem de dependencia.
CREATE TABLE ebd_escolas (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    chave VARCHAR(80) NOT NULL,
    igreja_id BIGINT UNSIGNED NOT NULL,
    congregacao_id BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    UNIQUE KEY ebd_escolas_chave_unique (chave),
    UNIQUE KEY ebd_escolas_congregacao_id_unique (congregacao_id),
    CONSTRAINT ebd_escolas_igreja_id_foreign FOREIGN KEY (igreja_id)
        REFERENCES instituicoes_instituicoes(id) ON DELETE RESTRICT,
    CONSTRAINT ebd_escolas_congregacao_id_foreign FOREIGN KEY (congregacao_id)
        REFERENCES congregacoes_congregacoes(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ebd_liderancas (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    membro_id CHAR(36) NOT NULL,
    cargo ENUM('superintendente', 'secretario', 'tesoureiro') NOT NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    data_inicio DATE NOT NULL,
    data_fim DATE NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    CONSTRAINT ebd_liderancas_membro_id_foreign FOREIGN KEY (membro_id)
        REFERENCES membresia_membros(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ebd_professores (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    membro_id CHAR(36) NOT NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    observacoes TEXT NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    CONSTRAINT ebd_professores_membro_id_foreign FOREIGN KEY (membro_id)
        REFERENCES membresia_membros(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ebd_alunos (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    membro_id CHAR(36) NOT NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    observacoes TEXT NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    CONSTRAINT ebd_alunos_membro_id_foreign FOREIGN KEY (membro_id)
        REFERENCES membresia_membros(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ebd_classes (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    igreja_id BIGINT UNSIGNED NULL,
    escola_id BIGINT UNSIGNED NULL,
    nome VARCHAR(120) NOT NULL,
    faixa_etaria VARCHAR(120) NULL,
    descricao TEXT NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    CONSTRAINT ebd_classes_igreja_id_foreign FOREIGN KEY (igreja_id)
        REFERENCES instituicoes_instituicoes(id),
    CONSTRAINT ebd_classes_escola_id_foreign FOREIGN KEY (escola_id)
        REFERENCES ebd_escolas(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ebd_turmas (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    classe_id BIGINT UNSIGNED NOT NULL,
    professor_id BIGINT UNSIGNED NULL DEFAULT NULL,
    congregacao_id BIGINT UNSIGNED NULL,
    nome VARCHAR(120) NOT NULL,
    ano SMALLINT UNSIGNED NOT NULL,
    semestre TINYINT UNSIGNED NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    CONSTRAINT ebd_turmas_classe_id_foreign FOREIGN KEY (classe_id)
        REFERENCES ebd_classes(id),
    CONSTRAINT ebd_turmas_professor_id_foreign FOREIGN KEY (professor_id)
        REFERENCES ebd_professores(id) ON DELETE SET NULL,
    CONSTRAINT ebd_turmas_congregacao_id_foreign FOREIGN KEY (congregacao_id)
        REFERENCES congregacoes_congregacoes(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ebd_turma_alunos (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    turma_id BIGINT UNSIGNED NOT NULL,
    aluno_id BIGINT UNSIGNED NOT NULL,
    data_entrada DATE NOT NULL,
    data_saida DATE NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    KEY ebd_turma_alunos_turma_id_aluno_id_ativo_index (turma_id, aluno_id, ativo),
    CONSTRAINT ebd_turma_alunos_turma_id_foreign FOREIGN KEY (turma_id)
        REFERENCES ebd_turmas(id),
    CONSTRAINT ebd_turma_alunos_aluno_id_foreign FOREIGN KEY (aluno_id)
        REFERENCES ebd_alunos(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ebd_diarios (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    turma_id BIGINT UNSIGNED NOT NULL,
    data_aula DATE NOT NULL,
    hora_inicio TIME NULL,
    hora_fim TIME NULL,
    periodo_aula ENUM('manha', 'noite') NULL,
    tema_aula VARCHAR(160) NOT NULL,
    conteudo TEXT NOT NULL,
    observacoes TEXT NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    CONSTRAINT ebd_diarios_turma_id_foreign FOREIGN KEY (turma_id)
        REFERENCES ebd_turmas(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ebd_diario_presencas (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    diario_id BIGINT UNSIGNED NOT NULL,
    aluno_id BIGINT UNSIGNED NOT NULL,
    presente TINYINT(1) NOT NULL DEFAULT 0,
    justificativa TEXT NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    UNIQUE KEY ebd_diario_presencas_diario_id_aluno_id_unique (diario_id, aluno_id),
    CONSTRAINT ebd_diario_presencas_diario_id_foreign FOREIGN KEY (diario_id)
        REFERENCES ebd_diarios(id),
    CONSTRAINT ebd_diario_presencas_aluno_id_foreign FOREIGN KEY (aluno_id)
        REFERENCES ebd_alunos(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ebd_agendas (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    titulo VARCHAR(160) NOT NULL,
    descricao TEXT NULL,
    data_inicio DATETIME NOT NULL,
    data_fim DATETIME NULL,
    turma_id BIGINT UNSIGNED NULL,
    local VARCHAR(200) NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    CONSTRAINT ebd_agendas_turma_id_foreign FOREIGN KEY (turma_id)
        REFERENCES ebd_turmas(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TEMPORARY TABLE imw_ebd_instalacao_validacao;

-- 3. Conferencia: todas as quantidades devem ser ZERO.
SELECT 'ebd_escolas' AS tabela, COUNT(*) AS registros FROM ebd_escolas
UNION ALL SELECT 'ebd_liderancas', COUNT(*) FROM ebd_liderancas
UNION ALL SELECT 'ebd_professores', COUNT(*) FROM ebd_professores
UNION ALL SELECT 'ebd_alunos', COUNT(*) FROM ebd_alunos
UNION ALL SELECT 'ebd_classes', COUNT(*) FROM ebd_classes
UNION ALL SELECT 'ebd_turmas', COUNT(*) FROM ebd_turmas
UNION ALL SELECT 'ebd_turma_alunos', COUNT(*) FROM ebd_turma_alunos
UNION ALL SELECT 'ebd_diarios', COUNT(*) FROM ebd_diarios
UNION ALL SELECT 'ebd_diario_presencas', COUNT(*) FROM ebd_diario_presencas
UNION ALL SELECT 'ebd_agendas', COUNT(*) FROM ebd_agendas;
