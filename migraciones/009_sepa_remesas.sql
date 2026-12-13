-- =====================================================================
-- Migración 009: domiciliación SEPA (cuentas de socios, datos del acreedor y remesas).
-- Ejecutar UNA vez, después de 008. Si importaste el esquema actual del repositorio, NO hace falta.
-- =====================================================================
SET NAMES utf8mb4;

ALTER TABLE config_comunidad
  ADD COLUMN sepa_nombre_acreedor VARCHAR(70) NULL,
  ADD COLUMN sepa_cif VARCHAR(20) NULL,
  ADD COLUMN sepa_identificador_acreedor VARCHAR(35) NULL;

ALTER TABLE cuentas_bancarias_socio
  ADD COLUMN fecha_firma_mandato DATE NULL AFTER mandato_sepa;

CREATE TABLE remesas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  referencia VARCHAR(35) NOT NULL,            -- REM-AAAA-NNN (también es el MsgId del fichero)
  banco_id INT NOT NULL,                      -- banco de la comunidad donde se abonan los cobros
  fecha_cobro DATE NOT NULL,                  -- fecha de adeudo solicitada
  num_recibos INT NOT NULL DEFAULT 0,
  total DECIMAL(12,2) NOT NULL DEFAULT 0,
  estado ENUM('generada','cerrada','anulada') NOT NULL DEFAULT 'generada',
  creado_por INT NULL,
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  cerrada_en DATETIME NULL,
  UNIQUE KEY uq_remesas_referencia (referencia),
  FOREIGN KEY (banco_id) REFERENCES bancos(id)
) ENGINE=InnoDB;

ALTER TABLE recibos
  ADD COLUMN remesa_id INT NULL AFTER movimiento_id,
  ADD KEY idx_recibos_remesa (remesa_id),
  ADD CONSTRAINT fk_recibos_remesa FOREIGN KEY (remesa_id) REFERENCES remesas(id);
