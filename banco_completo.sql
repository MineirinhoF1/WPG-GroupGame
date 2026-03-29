-- ================================================================
-- RPG SISTEMA — SQL COMPLETO
-- Execute no phpMyAdmin: selecione o banco rpg_db e rode tudo
-- Apaga e recria tudo do zero com segurança
-- ================================================================

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS efeitos;
DROP TABLE IF EXISTS itens;
DROP TABLE IF EXISTS mensagens;
DROP TABLE IF EXISTS personagens;
DROP TABLE IF EXISTS sessao;
SET FOREIGN_KEY_CHECKS = 1;

-- ── PERSONAGENS ──────────────────────────────────────────────────
CREATE TABLE personagens (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  nome         VARCHAR(100)  NOT NULL,
  tipo         VARCHAR(20)   NOT NULL DEFAULT 'jogador',
  hp_atual     INT           NOT NULL DEFAULT 100,
  hp_max       INT           NOT NULL DEFAULT 100,
  mana_atual   INT           NOT NULL DEFAULT 50,
  mana_max     INT           NOT NULL DEFAULT 50,
  forca        INT           NOT NULL DEFAULT 10,
  destreza     INT           NOT NULL DEFAULT 10,
  inteligencia INT           NOT NULL DEFAULT 10,
  iniciativa   INT           NOT NULL DEFAULT 0,
  raca         VARCHAR(50)   NOT NULL DEFAULT 'Humano',
  classe       VARCHAR(50)   NOT NULL DEFAULT 'Guerreiro',
  nivel        VARCHAR(30)   NOT NULL DEFAULT 'Normal', -- Fraco, Forte, Elite, etc.
  subtipo      VARCHAR(20)   NOT NULL DEFAULT 'monstro', -- monstro ou npc
  background   TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── ITENS ────────────────────────────────────────────────────────
CREATE TABLE itens (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  personagem_id  INT          NOT NULL,
  nome           VARCHAR(100) NOT NULL,
  tipo           VARCHAR(50)  NOT NULL DEFAULT 'item',
  efeito         VARCHAR(255) NOT NULL DEFAULT '',
  bonus_dano     INT          NOT NULL DEFAULT 0,
  equipado       TINYINT(1)   NOT NULL DEFAULT 1,
  FOREIGN KEY (personagem_id) REFERENCES personagens(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── EFEITOS ──────────────────────────────────────────────────────
CREATE TABLE efeitos (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  personagem_id INT NOT NULL,
  nome          VARCHAR(100) NOT NULL,
  descricao     VARCHAR(255),
  duracao       INT DEFAULT 1,
  FOREIGN KEY (personagem_id) REFERENCES personagens(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── MENSAGENS ────────────────────────────────────────────────────
CREATE TABLE mensagens (
  id               INT AUTO_INCREMENT PRIMARY KEY,
  rodada           INT          NOT NULL DEFAULT 1,
  remetente        VARCHAR(100) NOT NULL,
  tipo             VARCHAR(20)  NOT NULL DEFAULT 'jogador',
  texto            TEXT         NOT NULL,
  criado_em        TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── SESSÃO (controle de turnos) ──────────────────────────────────
CREATE TABLE sessao (
  id               INT     PRIMARY KEY DEFAULT 1,
  turno_jogador_id INT     NULL,
  rodada           INT     NOT NULL DEFAULT 1,
  tema             VARCHAR(255) NOT NULL DEFAULT 'Fantasia Medieval',
  cena             TEXT,
  historia         TEXT,
  fase             VARCHAR(20)  NOT NULL DEFAULT 'lobby',
  FOREIGN KEY (turno_jogador_id) REFERENCES personagens(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO sessao (id, turno_jogador_id, rodada, tema)
VALUES (1, NULL, 1, 'Fantasia Medieval');
