-- =====================================================================
--  VIPEDIA - Esquema de banco de dados (MySQL 5.7+ / MariaDB 10.3+)
--  Compatível com HostGator (cPanel > phpMyAdmin)
--
--  COMO USAR:
--   1. cPanel > "Bancos de Dados MySQL" > crie o banco e o usuário
--   2. cPanel > phpMyAdmin > selecione o banco > aba "SQL"
--   3. Cole este arquivo inteiro e execute
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '-03:00';

-- ---------------------------------------------------------------------
-- 1. BASE DE CONHECIMENTO
--    Cada linha é um "trecho" da proposta. Quanto mais granular
--    (1 assunto por documento), melhor a recuperação.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS kb_documentos (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    titulo        VARCHAR(200)  NOT NULL,
    conteudo      MEDIUMTEXT    NOT NULL,
    tags          VARCHAR(255)  NOT NULL DEFAULT '',
    prioridade    TINYINT       NOT NULL DEFAULT 0,   -- desempate na busca
    ativo         TINYINT(1)    NOT NULL DEFAULT 1,
    criado_em     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP
                                ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_ativo (ativo),
    FULLTEXT KEY ft_busca (titulo, conteudo, tags)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2. PERGUNTAS E RESPOSTAS (log completo)
--    É daqui que sai o relatório de "o que as pessoas querem saber".
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS perguntas (
    id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    pergunta       TEXT         NOT NULL,
    pergunta_hash  CHAR(64)     NOT NULL,           -- sha256 da pergunta normalizada
    resposta       MEDIUMTEXT   NULL,
    fontes_json    TEXT         NULL,               -- ids/títulos dos documentos usados
    modelo         VARCHAR(60)  NULL,
    tokens_entrada INT UNSIGNED NOT NULL DEFAULT 0,
    tokens_saida   INT UNSIGNED NOT NULL DEFAULT 0,
    tokens_cache   INT UNSIGNED NOT NULL DEFAULT 0,
    latencia_ms    INT UNSIGNED NOT NULL DEFAULT 0,
    origem         VARCHAR(20)  NOT NULL DEFAULT 'ia',  -- ia | cache | fallback
    status         VARCHAR(20)  NOT NULL DEFAULT 'ok',  -- ok | sem_contexto | erro | recusa
    erro           VARCHAR(255) NULL,
    ip_hash        CHAR(64)     NOT NULL,
    user_agent     VARCHAR(255) NULL,
    criado_em      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_hash (pergunta_hash),
    KEY idx_criado (criado_em),
    KEY idx_ip_janela (ip_hash, criado_em),
    KEY idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 3. CACHE DE RESPOSTAS
--    Mesma pergunta -> mesma resposta, sem gastar API.
--    Invalidado automaticamente quando a base de conhecimento muda
--    (comparação de kb_versao).
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS cache_respostas (
    pergunta_hash CHAR(64)     NOT NULL,
    resposta      MEDIUMTEXT   NOT NULL,
    fontes_json   TEXT         NULL,
    kb_versao     INT UNSIGNED NOT NULL DEFAULT 0,
    hits          INT UNSIGNED NOT NULL DEFAULT 0,
    criado_em     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (pergunta_hash),
    KEY idx_versao (kb_versao)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 4. FEEDBACK (a resposta ajudou?)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS feedback (
    id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    pergunta_id BIGINT UNSIGNED NOT NULL,
    util        TINYINT(1)   NOT NULL,      -- 1 = sim, 0 = nao
    comentario  VARCHAR(500) NULL,
    ip_hash     CHAR(64)     NOT NULL,
    criado_em   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_pergunta (pergunta_id),
    KEY idx_util (util)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 5. LEADS (contatos interessados - inclusive investidores)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS leads (
    id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    nome        VARCHAR(120) NOT NULL,
    email       VARCHAR(160) NOT NULL,
    telefone    VARCHAR(40)  NULL,
    organizacao VARCHAR(120) NULL,
    perfil      VARCHAR(40)  NOT NULL DEFAULT 'outro', -- investidor|escola|gestor|professor|outro
    mensagem    TEXT         NULL,
    pergunta_id BIGINT UNSIGNED NULL,
    ip_hash     CHAR(64)     NOT NULL,
    criado_em   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_email (email),
    KEY idx_perfil (perfil),
    KEY idx_criado (criado_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 6. USUÁRIOS DO PAINEL
--    A senha NUNCA é gravada em texto puro. Use ferramentas/gerar_hash.php
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS usuarios_admin (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    usuario       VARCHAR(60)  NOT NULL,
    senha_hash    VARCHAR(255) NOT NULL,
    nome          VARCHAR(120) NOT NULL,
    ativo         TINYINT(1)   NOT NULL DEFAULT 1,
    ultimo_acesso DATETIME     NULL,
    criado_em     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_usuario (usuario)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 7. CONFIGURAÇÕES / TEXTOS EDITÁVEIS DA PÁGINA
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS config (
    chave VARCHAR(60)  NOT NULL,
    valor TEXT         NOT NULL,
    PRIMARY KEY (chave)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO config (chave, valor) VALUES ('kb_versao', '1')
    ON DUPLICATE KEY UPDATE chave = chave;

-- ---------------------------------------------------------------------
-- 8. TENTATIVAS DE LOGIN (bloqueio por força bruta)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS login_tentativas (
    id        BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    ip_hash   CHAR(64)    NOT NULL,
    usuario   VARCHAR(60) NOT NULL,
    sucesso   TINYINT(1)  NOT NULL DEFAULT 0,
    criado_em DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_ip_tempo (ip_hash, criado_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 9. CONTEÚDO INICIAL DE EXEMPLO
--    APAGUE e substitua pelo conteúdo real da proposta.
--    Regra de ouro: 1 assunto por documento, 150 a 400 palavras.
-- ---------------------------------------------------------------------
INSERT INTO kb_documentos (titulo, conteudo, tags, prioridade) VALUES
('O que é o projeto',
 'SUBSTITUA ESTE TEXTO. Descreva em um parágrafo o que é a proposta: qual problema ela resolve, para quem, e qual é a entrega concreta. Evite adjetivos; use fatos verificáveis.',
 'visao geral, resumo, o que e', 10),
('Para quem se destina',
 'SUBSTITUA ESTE TEXTO. Descreva o público-alvo (rede pública, rede privada, professores, gestores, secretarias) e em que etapa de ensino a proposta se aplica.',
 'publico, para quem, escolas, professores', 5),
('Como funciona na prática',
 'SUBSTITUA ESTE TEXTO. Descreva as etapas de implantação, a carga horária, os materiais envolvidos e o que a escola precisa ter para começar.',
 'implantacao, etapas, como funciona, cronograma', 5),
('Investimento e modelo de contratação',
 'SUBSTITUA ESTE TEXTO. Descreva o modelo comercial. Se os valores ainda não estão definidos, diga isso explicitamente em vez de deixar em branco.',
 'preco, investimento, custo, contratacao', 3);
