-- Justificación de subvenciones: un repositorio de gastos con su PDF por año
CREATE TABLE IF NOT EXISTS subvencion_gastos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  anio SMALLINT NOT NULL,                       -- repositorio (ejercicio) al que pertenece
  partida VARCHAR(200) NOT NULL,                -- título de la partida
  explicacion TEXT NULL,
  fecha_gasto DATE NOT NULL,
  importe_gasto DECIMAL(12,2) NOT NULL,
  importe_subvencionable DECIMAL(12,2) NOT NULL,
  archivo_path VARCHAR(255) NOT NULL,           -- AAAA/nombre.pdf dentro de storage/subvenciones
  nombre_original VARCHAR(255) NULL,
  paginas INT NULL,
  tamano_bytes INT NULL,
  subido_por INT NULL,
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  eliminado_en DATETIME NULL,
  KEY idx_subv_anio (anio, eliminado_en)
) ENGINE=InnoDB;
