-- =====================================================================
-- Migración 010: historial de cambios (auditoría) y certificados de cuotas.
-- Ejecutar UNA vez, después de 009. Si importaste el esquema actual del repositorio, NO hace falta.
-- =====================================================================
SET NAMES utf8mb4;

CREATE TABLE auditoria (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  usuario_id INT NULL,                       -- NULL = proceso automático o intento de acceso sin identificar
  usuario_nombre VARCHAR(150) NULL,          -- copia del nombre/email en ese momento
  accion VARCHAR(30) NOT NULL,               -- crear, modificar, eliminar, baja, cobrar, acceso...
  entidad VARCHAR(40) NOT NULL,              -- socio, recibo, movimiento, remesa, usuario, banco...
  entidad_id INT NULL,
  resumen VARCHAR(500) NOT NULL,
  detalle TEXT NULL,                         -- JSON con los valores antes/después
  ip VARCHAR(45) NULL,
  KEY idx_aud_fecha (fecha),
  KEY idx_aud_usuario (usuario_id),
  KEY idx_aud_entidad (entidad, entidad_id)
) ENGINE=InnoDB;

CREATE TABLE certificados (
  id INT AUTO_INCREMENT PRIMARY KEY,
  numero VARCHAR(20) NOT NULL,               -- C-AAAA-NNN
  socio_id INT NOT NULL,
  anio SMALLINT NOT NULL,
  importe DECIMAL(12,2) NOT NULL,            -- importe certificado en la última emisión
  emitido_por INT NULL,
  emitido_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_cert_numero (numero),
  UNIQUE KEY uq_cert_socio_anio (socio_id, anio),
  FOREIGN KEY (socio_id) REFERENCES socios(id)
) ENGINE=InnoDB;

ALTER TABLE config_comunidad
  ADD COLUMN certificado_firmante VARCHAR(100) NULL,
  ADD COLUMN certificado_cargo VARCHAR(100) NULL,
  ADD COLUMN certificado_texto_legal TEXT NULL;
