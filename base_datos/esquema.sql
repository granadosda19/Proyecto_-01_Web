-- =============================================================================
-- ESQUEMA COMPLETO DE BASE DE DATOS: db_pina_produccion
-- Sistema de Administración y Control Agrícola de Fincas de Piña
-- Base de Datos compatible con MySQL 8.0+ / MariaDB 10.5+
-- =============================================================================

CREATE DATABASE IF NOT EXISTS `db_pina_produccion`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `db_pina_produccion`;

SET FOREIGN_KEY_CHECKS = 0;

-- -----------------------------------------------------------------------------
-- 1. Tabla: roles
-- -----------------------------------------------------------------------------
DROP TABLE IF EXISTS `roles`;
CREATE TABLE `roles` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nombre` VARCHAR(255) NOT NULL,
    `descripcion` VARCHAR(255) NULL DEFAULT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `roles_nombre_unique` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 2. Tabla: users
-- -----------------------------------------------------------------------------
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(255) NOT NULL,
    `email` VARCHAR(255) NOT NULL,
    `email_verified_at` TIMESTAMP NULL DEFAULT NULL,
    `password` VARCHAR(255) NOT NULL,
    `rol_id` BIGINT UNSIGNED NULL DEFAULT NULL,
    `remember_token` VARCHAR(100) NULL DEFAULT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `users_email_unique` (`email`),
    KEY `users_rol_id_foreign` (`rol_id`),
    CONSTRAINT `users_rol_id_foreign` FOREIGN KEY (`rol_id`) REFERENCES `roles` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 3. Tabla: fincas
-- -----------------------------------------------------------------------------
DROP TABLE IF EXISTS `fincas`;
CREATE TABLE `fincas` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `codigo` VARCHAR(255) NOT NULL,
    `nombre` VARCHAR(255) NOT NULL,
    `ubicacion` TEXT NULL DEFAULT NULL,
    `area_total_hectareas` DECIMAL(10,2) NOT NULL,
    `estado` ENUM('activa', 'inactiva') NOT NULL DEFAULT 'activa',
    `fecha_registro` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `deleted_at` TIMESTAMP NULL DEFAULT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `fincas_codigo_unique` (`codigo`),
    KEY `fincas_deleted_at_index` (`deleted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 4. Tabla: lotes
-- -----------------------------------------------------------------------------
DROP TABLE IF EXISTS `lotes`;
CREATE TABLE `lotes` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `finca_id` BIGINT UNSIGNED NOT NULL,
    `codigo` VARCHAR(255) NOT NULL,
    `nombre` VARCHAR(255) NOT NULL,
    `area_total_hectareas` DECIMAL(10,2) NOT NULL,
    `estado` ENUM('activo', 'inactivo') NOT NULL DEFAULT 'activo',
    `deleted_at` TIMESTAMP NULL DEFAULT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `lotes_codigo_unique` (`codigo`),
    KEY `lotes_finca_id_foreign` (`finca_id`),
    KEY `lotes_deleted_at_index` (`deleted_at`),
    CONSTRAINT `lotes_finca_id_foreign` FOREIGN KEY (`finca_id`) REFERENCES `fincas` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 5. Tabla: secciones
-- -----------------------------------------------------------------------------
DROP TABLE IF EXISTS `secciones`;
CREATE TABLE `secciones` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `lote_id` BIGINT UNSIGNED NOT NULL,
    `codigo` VARCHAR(255) NOT NULL,
    `nombre` VARCHAR(255) NOT NULL,
    `area_total_hectareas` DECIMAL(10,2) NOT NULL,
    `estado_utilizacion` VARCHAR(255) NOT NULL DEFAULT 'disponible',
    `fecha_registro` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `deleted_at` TIMESTAMP NULL DEFAULT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `secciones_codigo_unique` (`codigo`),
    KEY `secciones_lote_id_foreign` (`lote_id`),
    KEY `secciones_deleted_at_index` (`deleted_at`),
    CONSTRAINT `secciones_lote_id_foreign` FOREIGN KEY (`lote_id`) REFERENCES `lotes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 6. Tabla: distribucion_areas
-- -----------------------------------------------------------------------------
DROP TABLE IF EXISTS `distribucion_areas`;
CREATE TABLE `distribucion_areas` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `seccion_id` BIGINT UNSIGNED NOT NULL,
    `area_sin_preparar` DECIMAL(10,2) NOT NULL DEFAULT '0.00',
    `area_preparada` DECIMAL(10,2) NOT NULL DEFAULT '0.00',
    `area_sembrada` DECIMAL(10,2) NOT NULL DEFAULT '0.00',
    `area_disponible` DECIMAL(10,2) NOT NULL DEFAULT '0.00',
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `distribucion_areas_seccion_id_unique` (`seccion_id`),
    CONSTRAINT `distribucion_areas_seccion_id_foreign` FOREIGN KEY (`seccion_id`) REFERENCES `secciones` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 7. Tabla: etapas_productivas
-- -----------------------------------------------------------------------------
DROP TABLE IF EXISTS `etapas_productivas`;
CREATE TABLE `etapas_productivas` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nombre` VARCHAR(255) NOT NULL,
    `descripcion` TEXT NULL DEFAULT NULL,
    `orden_secuencial` INT NOT NULL DEFAULT '1',
    `activo` TINYINT(1) NOT NULL DEFAULT '1',
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `etapas_productivas_nombre_unique` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 8. Tabla: unidades_productivas
-- -----------------------------------------------------------------------------
DROP TABLE IF EXISTS `unidades_productivas`;
CREATE TABLE `unidades_productivas` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `seccion_id` BIGINT UNSIGNED NOT NULL,
    `codigo` VARCHAR(255) NOT NULL,
    `area_hectareas` DECIMAL(10,2) NOT NULL,
    `fecha_siembra` DATE NOT NULL,
    `estado` VARCHAR(255) NOT NULL DEFAULT 'activa',
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `unidades_productivas_codigo_unique` (`codigo`),
    KEY `unidades_productivas_seccion_id_foreign` (`seccion_id`),
    CONSTRAINT `unidades_productivas_seccion_id_foreign` FOREIGN KEY (`seccion_id`) REFERENCES `secciones` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 9. Tabla: historial_etapas
-- -----------------------------------------------------------------------------
DROP TABLE IF EXISTS `historial_etapas`;
CREATE TABLE `historial_etapas` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `unidad_productiva_id` BIGINT UNSIGNED NOT NULL,
    `etapa_productiva_id` BIGINT UNSIGNED NOT NULL,
    `fecha_inicio` DATE NOT NULL,
    `fecha_fin` DATE NULL DEFAULT NULL,
    `observaciones` TEXT NULL DEFAULT NULL,
    `estado_registro` VARCHAR(255) NOT NULL DEFAULT 'vigente',
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `historial_etapas_unidad_productiva_id_foreign` (`unidad_productiva_id`),
    KEY `historial_etapas_etapa_productiva_id_foreign` (`etapa_productiva_id`),
    CONSTRAINT `historial_etapas_unidad_productiva_id_foreign` FOREIGN KEY (`unidad_productiva_id`) REFERENCES `unidades_productivas` (`id`) ON DELETE CASCADE,
    CONSTRAINT `historial_etapas_etapa_productiva_id_foreign` FOREIGN KEY (`etapa_productiva_id`) REFERENCES `etapas_productivas` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 10. Tabla: personal_access_tokens (Sanctum)
-- -----------------------------------------------------------------------------
DROP TABLE IF EXISTS `personal_access_tokens`;
CREATE TABLE `personal_access_tokens` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `tokenable_type` VARCHAR(255) NOT NULL,
    `tokenable_id` BIGINT UNSIGNED NOT NULL,
    `name` VARCHAR(255) NOT NULL,
    `token` VARCHAR(64) NOT NULL,
    `abilities` TEXT NULL DEFAULT NULL,
    `last_used_at` TIMESTAMP NULL DEFAULT NULL,
    `expires_at` TIMESTAMP NULL DEFAULT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
    KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`, `tokenable_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- =============================================================================
-- INSERCIÓN DE DATOS INICIALES OBLIGATORIOS (CATÁLOGOS Y ROLES)
-- =============================================================================

INSERT INTO `roles` (`id`, `nombre`, `descripcion`, `created_at`, `updated_at`) VALUES
(1, 'admin', 'Acceso total a todas las operaciones y configuraciones del sistema.', NOW(), NOW()),
(2, 'operador', 'Permite registrar y editar datos de la estructura y producción sin permisos de eliminación.', NOW(), NOW()),
(3, 'consultor', 'Acceso únicamente de lectura para consultas y reportes.', NOW(), NOW());

INSERT INTO `etapas_productivas` (`id`, `nombre`, `descripcion`, `orden_secuencial`, `activo`, `created_at`, `updated_at`) VALUES
(1, 'Preparación del terreno', 'Acondicionamiento físico y químico del suelo para preparar la plantación.', 1, 1, NOW(), NOW()),
(2, 'Siembra', 'Colocación y establecimiento de los hijos o hijuelos de piña en el terreno preparado.', 2, 1, NOW(), NOW()),
(3, 'Desarrollo vegetativo', 'Crecimiento de hojas, raíces y fortalecimiento de la biomasa de la planta.', 3, 1, NOW(), NOW()),
(4, 'Inducción floral', 'Aplicación de reguladores para inducir la floración uniforme de la plantación.', 4, 1, NOW(), NOW()),
(5, 'Floración', 'Aparición y apertura de las flores en la inflorescencia cónica.', 5, 1, NOW(), NOW()),
(6, 'Desarrollo del fruto', 'Crecimiento y engrosamiento del fruto de piña tras el cuajado.', 6, 1, NOW(), NOW()),
(7, 'Maduración', 'Cambio de coloración, incremento de azúcares y consistencia óptima del fruto.', 7, 1, NOW(), NOW()),
(8, 'Cosecha', 'Corte, recolección y transporte de la fruta hacia la planta empacadora.', 8, 1, NOW(), NOW()),
(9, 'Renovación o preparación para un nuevo ciclo', 'Eliminación de residuos de cosecha, triturado y labores para el siguiente ciclo productivo.', 9, 1, NOW(), NOW());
