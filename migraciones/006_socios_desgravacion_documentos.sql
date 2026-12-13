-- =====================================================================
-- Migración 006: DNI opcional (desgravación) y repositorio de documentos
-- Ejecutar UNA vez sobre una base ya creada con el esquema anterior.
-- (Si importaste el esquema actual de este repositorio, NO hace falta.)
-- =====================================================================
SET NAMES utf8mb4;

-- Socios: el DNI/NIE solo es necesario si el socio pide justificante de desgravación.
-- El "Nº de orden" es la columna numero_socio (ya existía y es única): lo escribe el operador.
ALTER TABLE socios
  ADD COLUMN desgravacion BOOLEAN NOT NULL DEFAULT FALSE AFTER dni_nie;

-- Los socios que ya tenían DNI informado se marcan como "solicita desgravación"
-- para que la ficha siga siendo coherente (se puede desmarcar luego).
UPDATE socios SET desgravacion = TRUE WHERE dni_nie IS NOT NULL AND dni_nie <> '';

-- =====================================================================
-- REPOSITORIO DE DOCUMENTOS (PDF escaneados por año, con búsqueda)
-- =====================================================================

CREATE TABLE documentos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  anio SMALLINT NOT NULL,                   -- año del repositorio en el que se archiva
  referencia VARCHAR(60) NOT NULL,          -- ej: 2026-014 (propuesta automática, editable)
  titulo VARCHAR(200) NOT NULL,
  descripcion TEXT,                         -- texto explicativo para poder buscar después
  tipo VARCHAR(40) NOT NULL DEFAULT 'otro', -- acta, contrato, factura, subvencion, ...
  etiquetas VARCHAR(255),                   -- palabras clave separadas por comas
  fecha_documento DATE NULL,                -- fecha del documento original
  fecha_subida DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  usuario_id INT NOT NULL,                  -- quién lo subió
  confidencial BOOLEAN NOT NULL DEFAULT FALSE, -- oculto para el rol "consulta"
  archivo_path VARCHAR(255) NOT NULL,       -- relativo a storage/documentos/
  nombre_original VARCHAR(255),
  formato_origen VARCHAR(40),               -- pdf, jpeg, tiff, ... (o "3 × jpeg")
  tamano_bytes INT NOT NULL DEFAULT 0,
  paginas SMALLINT NULL,
  hash_sha256 CHAR(64) NULL,                -- avisa si se sube dos veces el mismo archivo
  eliminado_en DATETIME NULL,               -- borrado lógico (el archivo se conserva)
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  actualizado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_documentos_anio_ref (anio, referencia),
  KEY idx_documentos_fecha_doc (fecha_documento),
  KEY idx_documentos_hash (hash_sha256),
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB;

