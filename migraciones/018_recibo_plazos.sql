-- Forma de pago de un recibo: reparto del importe en plazos, cada uno con su vencimiento, forma de pago y caja/banco
CREATE TABLE IF NOT EXISTS recibo_plazos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  recibo_id INT NOT NULL,
  orden SMALLINT NOT NULL DEFAULT 1,
  vencimiento DATE NOT NULL,
  importe DECIMAL(12,2) NOT NULL,
  forma_pago VARCHAR(20) NOT NULL,              -- claves de ReciboPlazo::FORMAS
  caja_id INT NOT NULL,                         -- caja o banco donde se ingresa
  fecha_cobro DATE NULL,                        -- NULL = plazo pendiente
  movimiento_id INT NULL,                       -- entrada en Movimientos creada al cobrarlo
  creado_por INT NULL,
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_plazos_recibo (recibo_id, vencimiento),
  KEY idx_plazos_pendientes (fecha_cobro, vencimiento),
  CONSTRAINT fk_plazos_recibo FOREIGN KEY (recibo_id) REFERENCES recibos(id) ON DELETE CASCADE,
  CONSTRAINT fk_plazos_caja FOREIGN KEY (caja_id) REFERENCES cajas(id),
  CONSTRAINT fk_plazos_movimiento FOREIGN KEY (movimiento_id) REFERENCES movimientos(id) ON DELETE SET NULL
) ENGINE=InnoDB;
