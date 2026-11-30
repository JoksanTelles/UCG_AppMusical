-- =============================================================================
-- SoundSync — Esquema Oficial de Base de Datos (UCG_AppMusical, 7 Tablas)
-- Estructura DDL completa con integridad referencial ON DELETE CASCADE
-- Solo definición de esquema, tablas, llaves foráneas e índices (sin datos precargados)
-- =============================================================================

SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0;
SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0;
SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION';

SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Schema UCG_AppMusical
-- -----------------------------------------------------
CREATE SCHEMA IF NOT EXISTS `UCG_AppMusical`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE `UCG_AppMusical`;

-- -----------------------------------------------------
-- Table `UCG_AppMusical`.`artistas`
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `UCG_AppMusical`.`artistas` (
  `id_artista` INT NOT NULL AUTO_INCREMENT,
  `nombre` VARCHAR(150) NOT NULL,
  `pais_origen` VARCHAR(100) NULL DEFAULT NULL,
  `fecha_nacimiento` DATE NOT NULL,
  PRIMARY KEY (`id_artista`),
  UNIQUE INDEX `uq_artistas_nombre` (`nombre` ASC),
  INDEX `idx_artistas_pais` (`pais_origen` ASC)
) ENGINE = InnoDB
  DEFAULT CHARACTER SET = utf8mb4
  COLLATE = utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table `UCG_AppMusical`.`albumes`
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `UCG_AppMusical`.`albumes` (
  `id_album` INT NOT NULL AUTO_INCREMENT,
  `nombre` VARCHAR(150) NOT NULL,
  `fecha_lanzamiento` DATE NOT NULL,
  `id_artista` INT NOT NULL,
  `portada` VARCHAR(255) NULL DEFAULT NULL COMMENT 'Ruta local (uploads/covers/...) o URL externa de portada',
  PRIMARY KEY (`id_album`),
  INDEX `fk_album_artista` (`id_artista` ASC),
  INDEX `idx_albumes_lanzamiento` (`fecha_lanzamiento` ASC),
  CONSTRAINT `fk_album_artista`
    FOREIGN KEY (`id_artista`)
    REFERENCES `UCG_AppMusical`.`artistas` (`id_artista`)
    ON DELETE CASCADE
    ON UPDATE CASCADE
) ENGINE = InnoDB
  DEFAULT CHARACTER SET = utf8mb4
  COLLATE = utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table `UCG_AppMusical`.`generos`
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `UCG_AppMusical`.`generos` (
  `id_genero` INT NOT NULL AUTO_INCREMENT,
  `nombre` VARCHAR(80) NOT NULL,
  `descripcion` VARCHAR(180) NOT NULL,
  `color_hex` CHAR(7) NOT NULL DEFAULT '#8B5CF6',
  PRIMARY KEY (`id_genero`),
  UNIQUE INDEX `nombre` (`nombre` ASC)
) ENGINE = InnoDB
  DEFAULT CHARACTER SET = utf8mb4
  COLLATE = utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table `UCG_AppMusical`.`canciones`
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `UCG_AppMusical`.`canciones` (
  `id_cancion` INT NOT NULL AUTO_INCREMENT,
  `titulo` VARCHAR(200) NOT NULL,
  `duracion` TIME NOT NULL COMMENT 'Duración total de la canción (HH:MM:SS)',
  `id_album` INT NOT NULL,
  `generos_id_genero` INT NOT NULL,
  `emoji` VARCHAR(16) NULL DEFAULT NULL COMMENT 'Emoji opcional si el álbum no tiene portada',
  `audio_url` VARCHAR(255) NULL DEFAULT NULL COMMENT 'Ruta local MP3 (uploads/audio/...) o URL externa / YouTube',
  PRIMARY KEY (`id_cancion`),
  INDEX `fk_cancion_album` (`id_album` ASC),
  INDEX `idx_canciones_titulo` (`titulo` ASC),
  INDEX `fk_canciones_generos1_idx` (`generos_id_genero` ASC),
  CONSTRAINT `fk_cancion_album`
    FOREIGN KEY (`id_album`)
    REFERENCES `UCG_AppMusical`.`albumes` (`id_album`)
    ON DELETE CASCADE
    ON UPDATE CASCADE,
  CONSTRAINT `fk_canciones_generos1`
    FOREIGN KEY (`generos_id_genero`)
    REFERENCES `UCG_AppMusical`.`generos` (`id_genero`)
    ON DELETE CASCADE
    ON UPDATE CASCADE
) ENGINE = InnoDB
  DEFAULT CHARACTER SET = utf8mb4
  COLLATE = utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table `UCG_AppMusical`.`usuarios`
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `UCG_AppMusical`.`usuarios` (
  `id_usuario` INT NOT NULL AUTO_INCREMENT,
  `nombre_usuario` VARCHAR(45) NOT NULL,
  PRIMARY KEY (`id_usuario`),
  UNIQUE INDEX `uq_usuarios_nombre` (`nombre_usuario` ASC)
) ENGINE = InnoDB
  DEFAULT CHARACTER SET = utf8mb4
  COLLATE = utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table `UCG_AppMusical`.`historial_reproducciones`
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `UCG_AppMusical`.`historial_reproducciones` (
  `id_reproduccion` BIGINT NOT NULL AUTO_INCREMENT,
  `id_cancion` INT NOT NULL,
  `fecha_reproduccion` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `duracion_escuchada` TIME NOT NULL COMMENT 'Tiempo reproducido antes de pausar o cambiar (HH:MM:SS)',
  `usuarios_id_usuario` INT NOT NULL,
  PRIMARY KEY (`id_reproduccion`),
  INDEX `fk_historial_cancion` (`id_cancion` ASC),
  INDEX `idx_historial_fecha` (`fecha_reproduccion` ASC),
  INDEX `fk_historial_reproducciones_usuarios1_idx` (`usuarios_id_usuario` ASC),
  INDEX `idx_historial_fecha_cancion` (`fecha_reproduccion` ASC, `id_cancion` ASC),
  INDEX `idx_historial_usuario_fecha` (`usuarios_id_usuario` ASC, `fecha_reproduccion` ASC),
  CONSTRAINT `fk_historial_cancion`
    FOREIGN KEY (`id_cancion`)
    REFERENCES `UCG_AppMusical`.`canciones` (`id_cancion`)
    ON DELETE CASCADE
    ON UPDATE CASCADE,
  CONSTRAINT `fk_historial_reproducciones_usuarios1`
    FOREIGN KEY (`usuarios_id_usuario`)
    REFERENCES `UCG_AppMusical`.`usuarios` (`id_usuario`)
    ON DELETE CASCADE
    ON UPDATE CASCADE
) ENGINE = InnoDB
  DEFAULT CHARACTER SET = utf8mb4
  COLLATE = utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table `UCG_AppMusical`.`artistas_has_generos`
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `UCG_AppMusical`.`artistas_has_generos` (
  `artistas_id_artista` INT NOT NULL,
  `generos_id_genero` INT NOT NULL,
  PRIMARY KEY (`artistas_id_artista`, `generos_id_genero`),
  INDEX `fk_artistas_has_generos_generos1_idx` (`generos_id_genero` ASC),
  INDEX `fk_artistas_has_generos_artistas1_idx` (`artistas_id_artista` ASC),
  CONSTRAINT `fk_artistas_has_generos_artistas1`
    FOREIGN KEY (`artistas_id_artista`)
    REFERENCES `UCG_AppMusical`.`artistas` (`id_artista`)
    ON DELETE CASCADE
    ON UPDATE CASCADE,
  CONSTRAINT `fk_artistas_has_generos_generos1`
    FOREIGN KEY (`generos_id_genero`)
    REFERENCES `UCG_AppMusical`.`generos` (`id_genero`)
    ON DELETE CASCADE
    ON UPDATE CASCADE
) ENGINE = InnoDB
  DEFAULT CHARACTER SET = utf8mb4
  COLLATE = utf8mb4_unicode_ci;

SET SQL_MODE=@OLD_SQL_MODE;
SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS;
SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS;
