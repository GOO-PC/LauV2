<?php
return [
    'alcaldias' => <<<'SQL'
CREATE TABLE IF NOT EXISTS `alcaldias` (
  `ID_Alcaldia` int unsigned NOT NULL AUTO_INCREMENT,
  `Alcaldia` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci NOT NULL,
  `FechaCreate` timestamp NOT NULL DEFAULT (now()),
  `FechaUpdate` timestamp NOT NULL DEFAULT (now()) ON UPDATE CURRENT_TIMESTAMP,
  `Estatus` int unsigned NOT NULL DEFAULT '1',
  PRIMARY KEY (`ID_Alcaldia`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;
SQL,
    'archivos_gestion' => <<<'SQL'
CREATE TABLE IF NOT EXISTS `archivos_gestion` (
  `ID_ArchivoG` int NOT NULL AUTO_INCREMENT,
  `Archivo` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci NOT NULL,
  `ID_Gestion` int NOT NULL,
  `Fecha` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `Estatus` int NOT NULL DEFAULT '1',
  PRIMARY KEY (`ID_ArchivoG`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;
SQL,
    'areasresponsables' => <<<'SQL'
CREATE TABLE IF NOT EXISTS `areasresponsables` (
  `ID_AreaResponsable` int unsigned NOT NULL AUTO_INCREMENT,
  `AreaResponsable` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci NOT NULL,
  `FechaCreate` timestamp NOT NULL DEFAULT (now()),
  `FechaUpdate` timestamp NOT NULL DEFAULT (now()) ON UPDATE CURRENT_TIMESTAMP,
  `Activo` int unsigned NOT NULL DEFAULT '1',
  `Estatus` int unsigned NOT NULL DEFAULT '1',
  PRIMARY KEY (`ID_AreaResponsable`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;
SQL,
    'calles' => <<<'SQL'
CREATE TABLE IF NOT EXISTS `calles` (
  `ID_Calle` int NOT NULL AUTO_INCREMENT,
  `Calle` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci NOT NULL,
  `Estatus` int NOT NULL DEFAULT '1',
  `Activo` int NOT NULL DEFAULT '1',
  `FechaCreate` timestamp NOT NULL DEFAULT (now()),
  `FechaUpdate` timestamp NOT NULL DEFAULT (now()) ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`ID_Calle`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;
SQL,
    'cat_calle' => <<<'SQL'
CREATE TABLE IF NOT EXISTS `cat_calle` (
  `idcalle` int NOT NULL AUTO_INCREMENT,
  `clave` varchar(10) CHARACTER SET utf8mb3 COLLATE utf8mb3_spanish2_ci DEFAULT NULL,
  `tipo` char(10) CHARACTER SET utf8mb3 COLLATE utf8mb3_spanish2_ci DEFAULT NULL,
  `nombre` varchar(150) CHARACTER SET utf8mb3 COLLATE utf8mb3_spanish2_ci DEFAULT NULL,
  `pertenece_alcaldia` int DEFAULT '1',
  `activo` char(1) CHARACTER SET utf8mb3 COLLATE utf8mb3_spanish2_ci DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `NO_COLONIA` int NOT NULL,
  PRIMARY KEY (`idcalle`),
  KEY `NO_COLONIA` (`NO_COLONIA`),
  KEY `clave` (`clave`),
  KEY `clave_2` (`clave`),
  KEY `clave_3` (`clave`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_spanish2_ci;
SQL,
    'cat_colonia' => <<<'SQL'
CREATE TABLE IF NOT EXISTS `cat_colonia` (
  `idcolonia` int NOT NULL AUTO_INCREMENT,
  `clave` varchar(10) CHARACTER SET utf8mb3 COLLATE utf8mb3_spanish2_ci DEFAULT NULL,
  `nombre` varchar(150) CHARACTER SET utf8mb3 COLLATE utf8mb3_spanish2_ci DEFAULT NULL,
  `codigo_postal` int DEFAULT NULL,
  `pertenece_alcaldia` int DEFAULT '1',
  `id_suac` int NOT NULL DEFAULT '0',
  `from_suac` int NOT NULL DEFAULT '0',
  `activo` char(1) CHARACTER SET utf8mb3 COLLATE utf8mb3_spanish2_ci NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT (now()),
  `updated_at` datetime NOT NULL DEFAULT (now()) ON UPDATE CURRENT_TIMESTAMP,
  `Circunscripcion` int unsigned DEFAULT NULL,
  PRIMARY KEY (`idcolonia`),
  KEY `clave` (`clave`),
  KEY `clave_2` (`clave`),
  KEY `clave_3` (`clave`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_spanish2_ci;
SQL,
    'circunscripciones' => <<<'SQL'
CREATE TABLE IF NOT EXISTS `circunscripciones` (
  `ID_Circunscripcion` int NOT NULL AUTO_INCREMENT,
  `ID_Usuario` int NOT NULL DEFAULT (0),
  `ID_Coordinador` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`ID_Circunscripcion`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;
SQL,
    'codigospostales' => <<<'SQL'
CREATE TABLE IF NOT EXISTS `codigospostales` (
  `ID_CodigoPostal` int unsigned NOT NULL AUTO_INCREMENT,
  `CodigoPostal` int unsigned NOT NULL,
  `Activo` int unsigned NOT NULL DEFAULT '1',
  `Estatus` int unsigned NOT NULL DEFAULT '1',
  `FechaCreate` timestamp NOT NULL DEFAULT (now()),
  `FechaUpdate` timestamp NOT NULL DEFAULT (now()) ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`ID_CodigoPostal`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;
SQL,
    'colonias' => <<<'SQL'
CREATE TABLE IF NOT EXISTS `colonias` (
  `ID_Colonia` int NOT NULL AUTO_INCREMENT,
  `Colonia` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci NOT NULL,
  `ID_Circunscripcion` int unsigned DEFAULT NULL,
  `Estatus` int NOT NULL DEFAULT '1',
  `Activo` int NOT NULL DEFAULT '1',
  `FechaCreate` timestamp NOT NULL DEFAULT (now()),
  `FechaUpdate` timestamp NOT NULL DEFAULT (now()) ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`ID_Colonia`),
  UNIQUE KEY `Colonia` (`Colonia`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;
SQL,
    'coordinadores' => <<<'SQL'
CREATE TABLE IF NOT EXISTS `coordinadores` (
  `ID_Coordinador` int NOT NULL AUTO_INCREMENT,
  `ID_Usuario` int NOT NULL,
  PRIMARY KEY (`ID_Coordinador`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;
SQL,
    'origen' => <<<'SQL'
CREATE TABLE IF NOT EXISTS `origen` (
  `ID_Origen` int unsigned NOT NULL AUTO_INCREMENT,
  `Origen` varchar(2550) CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci NOT NULL,
  `FechaCreate` timestamp NOT NULL DEFAULT (now()),
  `FechaUpdate` timestamp NOT NULL DEFAULT (now()) ON UPDATE CURRENT_TIMESTAMP,
  `Activo` int unsigned NOT NULL DEFAULT '1',
  `Estatus` int unsigned NOT NULL DEFAULT '1',
  PRIMARY KEY (`ID_Origen`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;
SQL,
    'subdirecciones' => <<<'SQL'
CREATE TABLE IF NOT EXISTS `subdirecciones` (
  `ID_Subdireccion` int unsigned NOT NULL AUTO_INCREMENT,
  `Subdireccion` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci NOT NULL,
  `ID_AreaResponsable` int unsigned DEFAULT '4',
  `FechaCreate` timestamp NOT NULL DEFAULT (now()),
  `FechaUpdate` timestamp NOT NULL DEFAULT (now()) ON UPDATE CURRENT_TIMESTAMP,
  `Activo` int unsigned NOT NULL DEFAULT '1',
  `Estatus` int unsigned NOT NULL DEFAULT '1',
  PRIMARY KEY (`ID_Subdireccion`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;
SQL,
    'tiposgestion' => <<<'SQL'
CREATE TABLE IF NOT EXISTS `tiposgestion` (
  `ID_TipoGestion` int unsigned NOT NULL AUTO_INCREMENT,
  `TipoGestion` varchar(2550) CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci NOT NULL,
  `ID_AreaResponsable` int unsigned DEFAULT NULL,
  `ID_Direccion` int unsigned DEFAULT NULL,
  `FechaCreate` timestamp NOT NULL DEFAULT (now()),
  `FechaUpdate` timestamp NOT NULL DEFAULT (now()) ON UPDATE CURRENT_TIMESTAMP,
  `Activo` int unsigned NOT NULL DEFAULT '1',
  `Estatus` int unsigned NOT NULL DEFAULT '1',
  PRIMARY KEY (`ID_TipoGestion`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;
SQL,
    'predios' => <<<'SQL'
CREATE TABLE IF NOT EXISTS `predios` (
  `ID_Predio` int unsigned NOT NULL AUTO_INCREMENT,
  `ID_Calle` int unsigned NOT NULL,
  `Numero` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci NOT NULL,
  `ID_Colonia` int unsigned NOT NULL,
  `ID_CodigoPostal` int unsigned NOT NULL,
  `ID_ZonaUso` int unsigned NOT NULL,
  `AreaConst` int unsigned NOT NULL,
  `ID_Seccion` int unsigned NOT NULL,
  `OID` int unsigned NOT NULL,
  `FechaCreate` timestamp NOT NULL DEFAULT (now()),
  `FechaUpdate` timestamp NOT NULL DEFAULT (now()) ON UPDATE CURRENT_TIMESTAMP,
  `Activo` int NOT NULL DEFAULT '1',
  `Estatus` int NOT NULL DEFAULT '1',
  PRIMARY KEY (`ID_Predio`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;
SQL,
    'lugar' => <<<'SQL'
CREATE TABLE IF NOT EXISTS `lugar` (
  `idlugar` int NOT NULL AUTO_INCREMENT,
  `tip_per` char(6) CHARACTER SET utf8mb3 COLLATE utf8mb3_spanish2_ci DEFAULT NULL,
  `giro` char(6) CHARACTER SET utf8mb3 COLLATE utf8mb3_spanish2_ci DEFAULT NULL,
  `usosue` char(6) CHARACTER SET utf8mb3 COLLATE utf8mb3_spanish2_ci DEFAULT NULL,
  `usoreal` varchar(50) CHARACTER SET utf8mb3 COLLATE utf8mb3_spanish2_ci DEFAULT NULL,
  `calle` int DEFAULT NULL,
  `noext` varchar(100) DEFAULT NULL,
  `noint` char(100) CHARACTER SET utf8mb3 COLLATE utf8mb3_spanish2_ci DEFAULT NULL,
  `colonia` int DEFAULT NULL,
  `municipio` int DEFAULT NULL,
  `estado` int DEFAULT NULL,
  `codpos` int DEFAULT NULL,
  `tel1` varchar(15) CHARACTER SET utf8mb3 COLLATE utf8mb3_spanish2_ci DEFAULT NULL,
  `tel2` varchar(15) CHARACTER SET utf8mb3 COLLATE utf8mb3_spanish2_ci DEFAULT NULL,
  `esq1` int DEFAULT NULL,
  `esq2` int DEFAULT NULL,
  `activo` char(1) CHARACTER SET utf8mb3 COLLATE utf8mb3_spanish2_ci DEFAULT '1',
  `created_at` datetime DEFAULT (now()),
  `updated_at` datetime DEFAULT (now()) ON UPDATE CURRENT_TIMESTAMP,
  `ID` int DEFAULT NULL,
  PRIMARY KEY (`idlugar`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
SQL,
    'zonasusos' => <<<'SQL'
CREATE TABLE IF NOT EXISTS `zonasusos` (
  `ID_ZonaUso` int unsigned NOT NULL AUTO_INCREMENT,
  `ZonaUso` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci NOT NULL,
  `Activo` int unsigned NOT NULL DEFAULT '1',
  `Estatus` int unsigned NOT NULL DEFAULT '1',
  `FechaCreate` timestamp NOT NULL DEFAULT (now()),
  `FechaUpdate` timestamp NOT NULL DEFAULT (now()) ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`ID_ZonaUso`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;
SQL,
];
