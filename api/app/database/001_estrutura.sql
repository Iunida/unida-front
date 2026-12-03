-- Estrutura do cadastro de visitantes e da programação.
-- Rodar uma única vez no banco novo (phpMyAdmin > aba SQL > colar > Executar).

SET NAMES utf8mb4;

CREATE TABLE pessoas (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nome VARCHAR(60) NOT NULL,
  telefone VARCHAR(16) NOT NULL,
  tipo ENUM('visitante', 'membro') NOT NULL DEFAULT 'visitante',
  primeira_resposta ENUM('primeira_vez', 'ja_veio', 'membro') NOT NULL,
  aniversario_dia TINYINT UNSIGNED NULL,
  aniversario_mes TINYINT UNSIGNED NULL,
  como_conheceu VARCHAR(20) NULL,
  como_conheceu_texto VARCHAR(150) NULL,
  quer_devocional TINYINT(1) NOT NULL DEFAULT 0,
  quer_programacao TINYINT(1) NOT NULL DEFAULT 0,
  consentimento_em DATETIME NOT NULL,
  consentimento_versao VARCHAR(10) NOT NULL,
  descadastrado_em DATETIME NULL,
  is_admin TINYINT(1) NOT NULL DEFAULT 0,
  senha_hash VARCHAR(255) NULL,
  token_dispositivo_hash CHAR(64) NULL,
  criado_em DATETIME NOT NULL,
  atualizado_em DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_pessoas_telefone (telefone),
  UNIQUE KEY uq_pessoas_token_dispositivo (token_dispositivo_hash)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Uma linha por pessoa por dia em que ela esteve na igreja.
CREATE TABLE visitas (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  pessoa_id INT UNSIGNED NOT NULL,
  data DATE NOT NULL,
  origem ENUM('qr', 'acolhimento') NOT NULL,
  registrado_por INT UNSIGNED NULL,
  criado_em DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_visitas_pessoa_dia (pessoa_id, data),
  CONSTRAINT fk_visitas_pessoa FOREIGN KEY (pessoa_id) REFERENCES pessoas (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE eventos (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  inicio DATETIME NOT NULL,
  dia_inteiro TINYINT(1) NOT NULL DEFAULT 0,
  titulo_pt VARCHAR(120) NOT NULL,
  titulo_en VARCHAR(120) NULL,
  icone VARCHAR(40) NOT NULL,
  link VARCHAR(100) NULL,
  lembrar_vespera TINYINT(1) NOT NULL DEFAULT 0,
  criado_em DATETIME NOT NULL,
  atualizado_em DATETIME NULL,
  PRIMARY KEY (id),
  KEY ix_eventos_inicio (inicio)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Links de uso único para um admin novo criar a própria senha. Guardamos só o hash do token.
CREATE TABLE tokens_senha (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  pessoa_id INT UNSIGNED NOT NULL,
  token_hash CHAR(64) NOT NULL,
  expira_em DATETIME NOT NULL,
  usado_em DATETIME NULL,
  criado_por INT UNSIGNED NULL,
  criado_em DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_tokens_senha_hash (token_hash),
  CONSTRAINT fk_tokens_senha_pessoa FOREIGN KEY (pessoa_id) REFERENCES pessoas (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Contador de tentativas (cadastro, login...) para barrar robôs e chute de senha.
CREATE TABLE limites (
  chave CHAR(64) NOT NULL,
  contador INT UNSIGNED NOT NULL,
  expira_em DATETIME NOT NULL,
  PRIMARY KEY (chave),
  KEY ix_limites_expira (expira_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Quem fez o quê na área logada. Sem chave estrangeira para o registro sobreviver à exclusão do cadastro.
CREATE TABLE auditoria (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  ator_id INT UNSIGNED NULL,
  acao VARCHAR(40) NOT NULL,
  alvo_id INT UNSIGNED NULL,
  detalhe VARCHAR(255) NULL,
  criado_em DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY ix_auditoria_criado (criado_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
