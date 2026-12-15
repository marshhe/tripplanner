-- =====================================================================
-- TripPlanner · Esquema de la base de dades (MySQL 8 / MariaDB 10.4+)
-- Projecte 2 · Fase II · 104740 Programació d'Aplicacions en Tecnologia Web
-- =====================================================================
-- Taules pròpies relacionades:
--   usuaris 1 ──< viatges 1 ──< llocs >── 1 categories
--   intents_login (registre d'intents fallits per limitar atacs de força bruta)
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS llocs;
DROP TABLE IF EXISTS viatges;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS intents_login;
DROP TABLE IF EXISTS usuaris;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- USUARIS
-- ---------------------------------------------------------------------
CREATE TABLE usuaris (
    id_usuari      INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    nom            VARCHAR(60)   NOT NULL,
    email          VARCHAR(120)  NOT NULL,
    contrasenya    VARCHAR(255)  NULL,                -- hash bcrypt (NULL si només entra amb OAuth)
    github_id      VARCHAR(40)   NULL,                -- identificador OAuth de GitHub
    rol            ENUM('usuari','admin') NOT NULL DEFAULT 'usuari',
    data_registre  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT pk_usuaris PRIMARY KEY (id_usuari),
    CONSTRAINT uq_usuaris_email UNIQUE (email),
    CONSTRAINT uq_usuaris_github UNIQUE (github_id),
    CONSTRAINT ck_usuaris_email CHECK (email LIKE '%_@_%._%'),
    CONSTRAINT ck_usuaris_nom CHECK (CHAR_LENGTH(nom) >= 2),
    CONSTRAINT ck_usuaris_credencial CHECK (contrasenya IS NOT NULL OR github_id IS NOT NULL)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- CATEGORIES (catàleg de tipus de lloc)
-- ---------------------------------------------------------------------
CREATE TABLE categories (
    id_categoria   TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
    nom            VARCHAR(40)   NOT NULL,
    icona          VARCHAR(30)   NOT NULL DEFAULT 'pin',
    CONSTRAINT pk_categories PRIMARY KEY (id_categoria),
    CONSTRAINT uq_categories_nom UNIQUE (nom)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- VIATGES
-- ---------------------------------------------------------------------
CREATE TABLE viatges (
    id_viatge      INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    id_usuari      INT UNSIGNED  NOT NULL,
    titol          VARCHAR(80)   NOT NULL,
    desti          VARCHAR(80)   NOT NULL,
    data_inici     DATE          NOT NULL,
    data_fi        DATE          NOT NULL,
    pressupost     DECIMAL(9,2)  NOT NULL DEFAULT 0.00,
    descripcio     VARCHAR(500)  NULL,
    data_creacio   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT pk_viatges PRIMARY KEY (id_viatge),
    CONSTRAINT fk_viatges_usuari FOREIGN KEY (id_usuari)
        REFERENCES usuaris (id_usuari) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT ck_viatges_dates CHECK (data_fi >= data_inici),
    CONSTRAINT ck_viatges_pressupost CHECK (pressupost >= 0 AND pressupost <= 1000000),
    INDEX ix_viatges_usuari (id_usuari, data_inici)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- LLOCS A VISITAR
-- ---------------------------------------------------------------------
CREATE TABLE llocs (
    id_lloc        INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    id_viatge      INT UNSIGNED  NOT NULL,
    id_categoria   TINYINT UNSIGNED NOT NULL,
    nom_lloc       VARCHAR(80)   NOT NULL,
    adreca         VARCHAR(160)  NULL,
    ordre_visita   SMALLINT UNSIGNED NOT NULL,
    data_visita    DATE          NULL,
    cost_estimat   DECIMAL(8,2)  NOT NULL DEFAULT 0.00,
    notes          VARCHAR(300)  NULL,
    CONSTRAINT pk_llocs PRIMARY KEY (id_lloc),
    CONSTRAINT fk_llocs_viatge FOREIGN KEY (id_viatge)
        REFERENCES viatges (id_viatge) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_llocs_categoria FOREIGN KEY (id_categoria)
        REFERENCES categories (id_categoria) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT uq_llocs_ordre UNIQUE (id_viatge, ordre_visita),
    CONSTRAINT ck_llocs_ordre CHECK (ordre_visita >= 1),
    CONSTRAINT ck_llocs_cost CHECK (cost_estimat >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- INTENTS DE LOGIN FALLITS (seguretat: limitació de força bruta)
-- ---------------------------------------------------------------------
CREATE TABLE intents_login (
    id_intent      INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    email          VARCHAR(120)  NOT NULL,
    ip_hash        CHAR(64)      NOT NULL,
    data_intent    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT pk_intents PRIMARY KEY (id_intent),
    INDEX ix_intents_email (email, data_intent),
    INDEX ix_intents_ip (ip_hash, data_intent)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- DADES MESTRES
-- ---------------------------------------------------------------------
INSERT INTO categories (nom, icona) VALUES
  ('Monument', 'landmark'),
  ('Museu', 'museum'),
  ('Natura', 'leaf'),
  ('Gastronomia', 'food'),
  ('Allotjament', 'bed'),
  ('Transport', 'train'),
  ('Oci', 'star'),
  ('Altres', 'pin');
