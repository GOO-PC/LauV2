CREATE TABLE IF NOT EXISTS `alcaldias` (
  `ID_Alcaldia` int unsigned NOT NULL AUTO_INCREMENT,
  `Alcaldia` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci NOT NULL,
  `FechaCreate` timestamp NOT NULL DEFAULT (now()),
  `FechaUpdate` timestamp NOT NULL DEFAULT (now()) ON UPDATE CURRENT_TIMESTAMP,
  `Estatus` int unsigned NOT NULL DEFAULT '1',
  PRIMARY KEY (`ID_Alcaldia`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;

CREATE TABLE IF NOT EXISTS `areasresponsables` (
  `ID_AreaResponsable` int unsigned NOT NULL AUTO_INCREMENT,
  `AreaResponsable` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci NOT NULL,
  `FechaCreate` timestamp NOT NULL DEFAULT (now()),
  `FechaUpdate` timestamp NOT NULL DEFAULT (now()) ON UPDATE CURRENT_TIMESTAMP,
  `Activo` int unsigned NOT NULL DEFAULT '1',
  `Estatus` int unsigned NOT NULL DEFAULT '1',
  PRIMARY KEY (`ID_AreaResponsable`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;

CREATE TABLE IF NOT EXISTS `circunscripciones` (
  `ID_Circunscripcion` int NOT NULL AUTO_INCREMENT,
  `ID_Usuario` int NOT NULL DEFAULT (0),
  `ID_Coordinador` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`ID_Circunscripcion`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;

CREATE TABLE IF NOT EXISTS `coordinadores` (
  `ID_Coordinador` int NOT NULL AUTO_INCREMENT,
  `ID_Usuario` int NOT NULL,
  PRIMARY KEY (`ID_Coordinador`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;

CREATE TABLE IF NOT EXISTS `origen` (
  `ID_Origen` int unsigned NOT NULL AUTO_INCREMENT,
  `Origen` varchar(2550) CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci NOT NULL,
  `FechaCreate` timestamp NOT NULL DEFAULT (now()),
  `FechaUpdate` timestamp NOT NULL DEFAULT (now()) ON UPDATE CURRENT_TIMESTAMP,
  `Activo` int unsigned NOT NULL DEFAULT '1',
  `Estatus` int unsigned NOT NULL DEFAULT '1',
  PRIMARY KEY (`ID_Origen`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;

CREATE TABLE IF NOT EXISTS `subdirecciones` (
  `ID_Subdireccion` int unsigned NOT NULL AUTO_INCREMENT,
  `Subdireccion` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci NOT NULL,
  `ID_AreaResponsable` int unsigned DEFAULT '4',
  `FechaCreate` timestamp NOT NULL DEFAULT (now()),
  `FechaUpdate` timestamp NOT NULL DEFAULT (now()) ON UPDATE CURRENT_TIMESTAMP,
  `Activo` int unsigned NOT NULL DEFAULT '1',
  `Estatus` int unsigned NOT NULL DEFAULT '1',
  FOREIGN KEY (`ID_AreaResponsable`) REFERENCES areasresponsables(ID_AreaResponsable),
  PRIMARY KEY (`ID_Subdireccion`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;

CREATE TABLE IF NOT EXISTS `tiposgestion` (
  `ID_TipoGestion` int unsigned NOT NULL AUTO_INCREMENT,
  `TipoGestion` varchar(2550) CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci NOT NULL,
  `ID_AreaResponsable` int unsigned DEFAULT NULL,
  `FechaCreate` timestamp NOT NULL DEFAULT (now()),
  `FechaUpdate` timestamp NOT NULL DEFAULT (now()) ON UPDATE CURRENT_TIMESTAMP,
  `Activo` int unsigned NOT NULL DEFAULT '1',
  `Estatus` int unsigned NOT NULL DEFAULT '1',
  FOREIGN KEY (`ID_AreaResponsable`) REFERENCES areasresponsables(ID_AreaResponsable),
  PRIMARY KEY (`ID_TipoGestion`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;

CREATE TABLE IF NOT EXISTS `zonasusos` (
  `ID_ZonaUso` int unsigned NOT NULL AUTO_INCREMENT,
  `ZonaUso` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci NOT NULL,
  `Activo` int unsigned NOT NULL DEFAULT '1',
  `Estatus` int unsigned NOT NULL DEFAULT '1',
  `FechaCreate` timestamp NOT NULL DEFAULT (now()),
  `FechaUpdate` timestamp NOT NULL DEFAULT (now()) ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`ID_ZonaUso`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;

CREATE TABLE IF NOT EXISTS `secciones` (
 ID_Seccion INT UNSIGNED NOT NULL PRIMARY KEY, Seccion INT UNSIGNED NOT NULL,
 Estatus INT UNSIGNED NOT NULL, Activo INT UNSIGNED NOT NULL, FechaCreate TIMESTAMP NOT NULL, FechaUpdate TIMESTAMP NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `colonias` (
 id_colonia INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 nombre VARCHAR(255) NOT NULL, id_alcaldia INT UNSIGNED NULL, activo TINYINT NOT NULL DEFAULT 1,
 clave_normalizada CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
 INDEX (nombre), FOREIGN KEY (id_alcaldia) REFERENCES alcaldias(ID_Alcaldia)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `calles` (
 id_calle INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 nombre VARCHAR(255) NOT NULL, id_alcaldia INT UNSIGNED NULL, activo TINYINT NOT NULL DEFAULT 1,
 clave_normalizada CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
 INDEX (nombre), FOREIGN KEY (id_alcaldia) REFERENCES alcaldias(ID_Alcaldia)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `codigos_postales` (
 codigo_postal CHAR(5) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
 CHECK (CHAR_LENGTH(codigo_postal)=5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `colonias_codigos_postales` (
 id_colonia INT UNSIGNED NOT NULL, codigo_postal CHAR(5) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 PRIMARY KEY (id_colonia,codigo_postal), FOREIGN KEY (id_colonia) REFERENCES colonias(id_colonia),
 FOREIGN KEY (codigo_postal) REFERENCES codigos_postales(codigo_postal)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `colonias_circunscripciones` (
 id_colonia INT UNSIGNED NOT NULL, id_circunscripcion INT NOT NULL,
 PRIMARY KEY (id_colonia,id_circunscripcion), FOREIGN KEY (id_colonia) REFERENCES colonias(id_colonia),
 FOREIGN KEY (id_circunscripcion) REFERENCES circunscripciones(ID_Circunscripcion)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `calles_colonias` (
 id_calle INT UNSIGNED NOT NULL, id_colonia INT UNSIGNED NOT NULL,
 PRIMARY KEY (id_calle,id_colonia), INDEX (id_colonia,id_calle),
 FOREIGN KEY (id_calle) REFERENCES calles(id_calle), FOREIGN KEY (id_colonia) REFERENCES colonias(id_colonia)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `equivalencias_calles` (
 fuente VARCHAR(32) NOT NULL, id_original INT NOT NULL, id_calle INT UNSIGNED NULL,
 datos_originales JSON NOT NULL, PRIMARY KEY (fuente,id_original), FOREIGN KEY (id_calle) REFERENCES calles(id_calle)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `equivalencias_colonias` (
 fuente VARCHAR(32) NOT NULL, id_original INT NOT NULL, id_colonia INT UNSIGNED NULL,
 datos_originales JSON NOT NULL, PRIMARY KEY (fuente,id_original), FOREIGN KEY (id_colonia) REFERENCES colonias(id_colonia)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `equivalencias_codigos_postales` (
 id_original INT UNSIGNED PRIMARY KEY, codigo_postal CHAR(5) CHARACTER SET ascii COLLATE ascii_bin NULL,
 datos_originales JSON NOT NULL, FOREIGN KEY (codigo_postal) REFERENCES codigos_postales(codigo_postal)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `domicilios` (
 id_domicilio BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 id_calle INT UNSIGNED NULL, id_colonia INT UNSIGNED NULL, codigo_postal CHAR(5) CHARACTER SET ascii COLLATE ascii_bin NULL,
 numero_exterior VARCHAR(100) NULL, numero_interior VARCHAR(100) NULL, calle_texto VARCHAR(255) NULL,
 huella CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
 FOREIGN KEY (id_calle) REFERENCES calles(id_calle), FOREIGN KEY (id_colonia) REFERENCES colonias(id_colonia),
 FOREIGN KEY (codigo_postal) REFERENCES codigos_postales(codigo_postal)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `predios` (
 id_predio INT UNSIGNED PRIMARY KEY, id_domicilio BIGINT UNSIGNED NOT NULL,
 id_zona_uso INT UNSIGNED NULL, area_construida INT UNSIGNED NOT NULL, id_seccion INT UNSIGNED NULL,
 oid INT UNSIGNED NOT NULL, fecha_creacion TIMESTAMP NOT NULL, fecha_actualizacion TIMESTAMP NOT NULL,
 activo INT NOT NULL, estatus INT NOT NULL, referencias_originales JSON NOT NULL,
 FOREIGN KEY (id_domicilio) REFERENCES domicilios(id_domicilio), FOREIGN KEY (id_zona_uso) REFERENCES zonasusos(ID_ZonaUso),
 FOREIGN KEY (id_seccion) REFERENCES secciones(ID_Seccion)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `registros_lugar` (
 id_lugar INT PRIMARY KEY, id_domicilio BIGINT UNSIGNED NOT NULL,
 tipo_persona CHAR(6) NULL, giro CHAR(6) NULL, uso_suelo CHAR(6) NULL, uso_real VARCHAR(50) NULL,
 municipio_original INT NULL, estado_original INT NULL, telefono1 VARCHAR(15) NULL, telefono2 VARCHAR(15) NULL,
 id_esquina1 INT UNSIGNED NULL, id_esquina2 INT UNSIGNED NULL, activo CHAR(1) NULL,
 fecha_creacion DATETIME NULL, fecha_actualizacion DATETIME NULL, id_externo INT NULL,
 estado_relacion ENUM('confirmada','parcial','pendiente') NOT NULL,
 referencias_originales JSON NOT NULL,
 FOREIGN KEY (id_domicilio) REFERENCES domicilios(id_domicilio), FOREIGN KEY (id_esquina1) REFERENCES calles(id_calle), FOREIGN KEY (id_esquina2) REFERENCES calles(id_calle)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `registro_identificadores_gestion` (
            `ID_Gestion` bigint unsigned NOT NULL PRIMARY KEY,
            `fuente_original` varchar(40) NOT NULL,
            `id_original` bigint unsigned NOT NULL,
            `anio_archivo` smallint unsigned DEFAULT NULL,
            UNIQUE KEY `origen_original` (`fuente_original`,`id_original`),
            KEY `id_original` (`id_original`), KEY `anio_archivo` (`anio_archivo`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;

CREATE TABLE IF NOT EXISTS `control_gestiones` (
            `id` tinyint unsigned NOT NULL PRIMARY KEY,
            `ultimo_id` bigint unsigned NOT NULL DEFAULT 0,
            `importacion_completa` tinyint(1) NOT NULL DEFAULT 0
        ) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `archivos_anuales_gestiones` (
            `anio` smallint unsigned NOT NULL PRIMARY KEY,
            `cantidad` bigint unsigned NOT NULL,
            `id_usuario` bigint unsigned DEFAULT NULL,
            `fecha_archivado` datetime NOT NULL
        ) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `gestiones` (
  `ID_Gestion` bigint unsigned NOT NULL,
  `Nombre` varchar(75) CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci NOT NULL,
  `ApellidoP` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci DEFAULT NULL,
  `ApellidoM` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci DEFAULT NULL,
  `Coordenadas` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci DEFAULT NULL,
  `Direccion` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci DEFAULT NULL,
  `DireccionForanea` varchar(2000) CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci DEFAULT NULL,
  `Celular` bigint unsigned DEFAULT '0',
  `Correo` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci DEFAULT NULL,
  `ID_TipoGestion` int unsigned NOT NULL,
  `Urgencia` int NOT NULL DEFAULT '1',
  `ID_AreaResponsable` int unsigned DEFAULT NULL,
  `ID_Origen` int unsigned DEFAULT NULL,
  `ID_Subdireccion` int unsigned DEFAULT NULL,
  `HabilitarFolios` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci DEFAULT NULL,
  `FCESAC` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci DEFAULT NULL,
  `FSUAC` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci DEFAULT NULL,
  `Descripcion` text CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci,
  `ID_Usuario` int DEFAULT NULL,
  `Carpeta` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci DEFAULT NULL,
  `FechaUpdate` timestamp NOT NULL DEFAULT (now()) ON UPDATE CURRENT_TIMESTAMP,
  `FechaCreate` timestamp NOT NULL DEFAULT (now()),
  `Activo` int unsigned NOT NULL DEFAULT '1',
  `Estatus` int unsigned NOT NULL DEFAULT '1',
  `FechaGestion` date DEFAULT NULL,
  `Latitud` decimal(10,7) DEFAULT NULL,
  `Longitud` decimal(10,7) DEFAULT NULL,
  `fuente_original` varchar(40) NOT NULL,
  `id_original` bigint unsigned NOT NULL,
  `fecha_referencia` date DEFAULT NULL,
  `id_domicilio_solicitante` BIGINT UNSIGNED NULL,
  `id_domicilio_gestion` BIGINT UNSIGNED NULL,
  `datos_geograficos_originales` JSON NULL,
  PRIMARY KEY (`ID_Gestion`),
  FOREIGN KEY (`id_domicilio_solicitante`) REFERENCES domicilios(id_domicilio),
  FOREIGN KEY (`id_domicilio_gestion`) REFERENCES domicilios(id_domicilio),
  FOREIGN KEY (`ID_Gestion`) REFERENCES registro_identificadores_gestion(ID_Gestion),
  FOREIGN KEY (`ID_TipoGestion`) REFERENCES tiposgestion(ID_TipoGestion),
  FOREIGN KEY (`ID_AreaResponsable`) REFERENCES areasresponsables(ID_AreaResponsable),
  FOREIGN KEY (`ID_Subdireccion`) REFERENCES subdirecciones(ID_Subdireccion),
  FOREIGN KEY (`ID_Origen`) REFERENCES origen(ID_Origen),
  UNIQUE KEY `origen_gestion` (`fuente_original`,`id_original`),
  KEY `fecha_referencia` (`fecha_referencia`,`ID_Gestion`),
  KEY `estatus_gestion` (`Estatus`,`ID_Gestion`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;

CREATE TABLE IF NOT EXISTS `seguimientos_gestion` (
 id_seguimiento BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, ID_Gestion BIGINT UNSIGNED NOT NULL,
 texto LONGTEXT NOT NULL, fecha DATETIME NULL, id_usuario INT NULL, heredado TINYINT NOT NULL DEFAULT 0,
 INDEX (ID_Gestion,id_seguimiento), FOREIGN KEY (ID_Gestion) REFERENCES registro_identificadores_gestion(ID_Gestion)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `archivos_gestion` (
  `ID_ArchivoG` int NOT NULL AUTO_INCREMENT,
  `Archivo` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci NOT NULL,
  `id_gestion_original` int NOT NULL,
  `ID_Gestion` bigint unsigned NULL,
  `estado_relacion` ENUM('confirmada','ambigua','sin_origen') NOT NULL,
  `Fecha` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `Estatus` int NOT NULL DEFAULT '1',
  FOREIGN KEY (`ID_Gestion`) REFERENCES registro_identificadores_gestion(ID_Gestion),
  KEY `adjunto_origen` (`id_gestion_original`,`estado_relacion`),
  PRIMARY KEY (`ID_ArchivoG`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;

CREATE TABLE IF NOT EXISTS `incidencias_migracion` (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, fuente VARCHAR(32) NOT NULL, id_original BIGINT NOT NULL,
 campo VARCHAR(80) NOT NULL, motivo VARCHAR(180) NOT NULL, valor JSON NULL,
 INDEX (fuente,campo), INDEX (fuente,id_original)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
