-- =====================================================================
-- Migración 007: gestión de usuarios (cambio obligatorio de contraseña y
-- bloqueo temporal tras intentos fallidos).
-- Ejecutar UNA vez sobre una base creada con el esquema anterior.
-- (Si importaste el esquema actual de este repositorio, NO hace falta.)
-- =====================================================================
SET NAMES utf8mb4;

ALTER TABLE usuarios
  ADD COLUMN debe_cambiar_password BOOLEAN NOT NULL DEFAULT FALSE AFTER ultimo_acceso,
  ADD COLUMN intentos_fallidos TINYINT NOT NULL DEFAULT 0 AFTER debe_cambiar_password,
  ADD COLUMN bloqueado_hasta DATETIME NULL AFTER intentos_fallidos;
