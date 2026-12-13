-- =====================================================================
-- Migración 008: módulo de recibos (número correlativo, concepto, anulación,
-- fecha de cobro y cuota habitual del socio).
-- Ejecutar UNA vez sobre una base creada con el esquema anterior.
-- (Si importaste el esquema actual de este repositorio, NO hace falta.)
-- =====================================================================
SET NAMES utf8mb4;

ALTER TABLE socios
  ADD COLUMN cuota DECIMAL(10,2) NULL AFTER desgravacion;

ALTER TABLE recibos
  ADD COLUMN numero VARCHAR(20) NULL AFTER id,
  ADD COLUMN concepto VARCHAR(255) NULL AFTER periodo,
  ADD COLUMN fecha_cobro DATE NULL AFTER fecha_envio,
  ADD COLUMN observaciones VARCHAR(255) NULL AFTER pdf_path,
  MODIFY COLUMN estado ENUM('pendiente','enviado','cobrado','impagado','anulado') NOT NULL DEFAULT 'pendiente',
  ADD KEY idx_recibos_estado (estado),
  ADD KEY idx_recibos_periodo (periodo);

-- Recibos que ya existieran: se les da número, concepto y fecha de cobro
UPDATE recibos SET numero = CONCAT('R-', YEAR(fecha_emision), '-', LPAD(id, 4, '0')) WHERE numero IS NULL;
UPDATE recibos SET concepto = CONCAT('Cuota ', periodo) WHERE concepto IS NULL;
UPDATE recibos r JOIN movimientos m ON m.id = r.movimiento_id
   SET r.fecha_cobro = m.fecha WHERE r.estado = 'cobrado' AND r.fecha_cobro IS NULL;

ALTER TABLE recibos ADD UNIQUE KEY uq_recibos_numero (numero);
