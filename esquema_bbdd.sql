-- =====================================================================
-- Esquema inicial de base de datos
-- Comunidad Israelita de Ceuta - App de gestión
-- MySQL 8 / MariaDB 10.4+
-- =====================================================================

SET NAMES utf8mb4;

-- (La base de datos ya debe existir y estar seleccionada: en hosting compartido no se puede crear desde SQL.)

-- =====================================================================
-- USUARIOS DE LA APLICACIÓN Y ROLES
-- =====================================================================

CREATE TABLE roles (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(50) NOT NULL UNIQUE,      -- ej: 'administrador', 'tesorero', 'consulta'
  descripcion VARCHAR(255)
) ENGINE=InnoDB;

CREATE TABLE usuarios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  rol_id INT NOT NULL,
  activo BOOLEAN NOT NULL DEFAULT TRUE,
  ultimo_acceso DATETIME NULL,
  debe_cambiar_password BOOLEAN NOT NULL DEFAULT FALSE, -- obliga a elegir contraseña propia en el siguiente acceso
  intentos_fallidos TINYINT NOT NULL DEFAULT 0,          -- contraseñas erróneas seguidas
  bloqueado_hasta DATETIME NULL,                         -- bloqueo temporal tras demasiados intentos
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (rol_id) REFERENCES roles(id)
) ENGINE=InnoDB;

-- =====================================================================
-- SOCIOS / MIEMBROS DE LA COMUNIDAD
-- =====================================================================

CREATE TABLE socios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  numero_socio VARCHAR(20) UNIQUE,          -- Nº de orden: lo asigna el operador a mano (no es secuencial)
  nombre VARCHAR(100) NOT NULL,
  apellidos VARCHAR(150) NOT NULL,
  dni_nie VARCHAR(20),                      -- opcional; solo obligatorio si el socio pide justificante de desgravación
  desgravacion BOOLEAN NOT NULL DEFAULT FALSE, -- el socio solicita certificado para desgravación fiscal
  cuota DECIMAL(10,2) NULL,                 -- cuota habitual (se propone al generar recibos)
  direccion VARCHAR(255),
  telefono_movil VARCHAR(20) NOT NULL,      -- imprescindible para WhatsApp
  email VARCHAR(150),
  tratamiento ENUM('Sr.','Sra.') NULL,       -- para generar saludos personalizados ("Estimado Sr./Sra.")
  fecha_nacimiento DATE,
  fecha_alta DATE NOT NULL,
  fecha_baja DATE NULL,
  estado ENUM('alta','baja') NOT NULL DEFAULT 'alta',
  observaciones TEXT,
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  actualizado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE INDEX idx_socios_estado ON socios(estado);
CREATE INDEX idx_socios_telefono ON socios(telefono_movil);

-- Cuentas bancarias del socio (para domiciliación de recibos)
CREATE TABLE cuentas_bancarias_socio (
  id INT AUTO_INCREMENT PRIMARY KEY,
  socio_id INT NOT NULL,
  iban VARCHAR(34) NOT NULL,
  titular VARCHAR(150),                     -- si es distinto al socio
  activa BOOLEAN NOT NULL DEFAULT TRUE,
  mandato_sepa VARCHAR(50),                 -- referencia de mandato SEPA si aplica
  fecha_firma_mandato DATE NULL,            -- fecha en que el socio firmó la orden de domiciliación
  fecha_alta DATE NOT NULL DEFAULT (CURRENT_DATE),
  FOREIGN KEY (socio_id) REFERENCES socios(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================================
-- BANCOS Y CAJAS (banco1, banco2, efectivo1, efectivo2, ...)
-- =====================================================================

CREATE TABLE bancos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(100) NOT NULL,             -- ej: 'CaixaBank', 'Santander'
  iban_comunidad VARCHAR(34),                -- cuenta de la comunidad en ese banco
  observaciones VARCHAR(255)
) ENGINE=InnoDB;

CREATE TABLE cajas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(100) NOT NULL,             -- ej: 'Banco 1', 'Caja efectivo 1'
  tipo ENUM('banco','efectivo') NOT NULL,
  banco_id INT NULL,                        -- solo si tipo='banco'
  saldo_actual DECIMAL(12,2) NOT NULL DEFAULT 0,
  activa BOOLEAN NOT NULL DEFAULT TRUE,
  FOREIGN KEY (banco_id) REFERENCES bancos(id)
) ENGINE=InnoDB;

-- =====================================================================
-- MOVIMIENTOS (entradas/salidas por caja)
-- =====================================================================

CREATE TABLE categorias_movimiento (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(100) NOT NULL,             -- ej: 'Cuota socio', 'Donativo', 'Suministros', 'Mantenimiento'
  tipo ENUM('entrada','salida') NOT NULL,
  plantilla_concepto VARCHAR(255) NULL      -- texto inicial sugerido para el concepto, ej: 'Donativo de '
) ENGINE=InnoDB;

CREATE TABLE movimientos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  caja_id INT NOT NULL,
  tipo ENUM('entrada','salida') NOT NULL,
  categoria_id INT NULL,
  socio_id INT NULL,                        -- si el movimiento está ligado a un socio (ej. cuota)
  concepto VARCHAR(255) NOT NULL,
  importe DECIMAL(12,2) NOT NULL,
  fecha DATE NOT NULL,
  justificante_path VARCHAR(255),           -- ruta a archivo adjunto si existe
  usuario_id INT NOT NULL,                  -- quién registró el movimiento
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (caja_id) REFERENCES cajas(id),
  FOREIGN KEY (categoria_id) REFERENCES categorias_movimiento(id),
  FOREIGN KEY (socio_id) REFERENCES socios(id),
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB;

CREATE INDEX idx_movimientos_fecha ON movimientos(fecha);
CREATE INDEX idx_movimientos_caja ON movimientos(caja_id);

-- =====================================================================
-- RECIBOS / CUOTAS (para el envío por WhatsApp/email)
-- =====================================================================

-- Remesas de domiciliación SEPA (fichero pain.008 que se sube a la banca electrónica)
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

CREATE TABLE recibos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  numero VARCHAR(20) NULL,                  -- R-AAAA-NNNN, correlativo por año de emisión
  socio_id INT NOT NULL,
  periodo VARCHAR(20) NOT NULL,             -- ej: '2026-08' o 'Anual 2026'
  concepto VARCHAR(255) NULL,               -- ej: 'Cuota anual 2026'
  importe DECIMAL(12,2) NOT NULL,
  estado ENUM('pendiente','enviado','cobrado','impagado','anulado') NOT NULL DEFAULT 'pendiente',
  fecha_emision DATE NOT NULL,
  fecha_envio DATETIME NULL,
  fecha_cobro DATE NULL,
  canal_envio ENUM('whatsapp','email','ambos') NULL,
  movimiento_id INT NULL,                   -- se vincula cuando se cobra
  remesa_id INT NULL,                       -- remesa de domiciliación en la que viaja
  pdf_path VARCHAR(255),
  observaciones VARCHAR(255) NULL,
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_recibos_numero (numero),
  KEY idx_recibos_estado (estado),
  KEY idx_recibos_periodo (periodo),
  FOREIGN KEY (socio_id) REFERENCES socios(id),
  KEY idx_recibos_remesa (remesa_id),
  FOREIGN KEY (movimiento_id) REFERENCES movimientos(id),
  FOREIGN KEY (remesa_id) REFERENCES remesas(id)
) ENGINE=InnoDB;

-- =====================================================================
-- INFORMES PERIÓDICOS A RESPONSABLES
-- =====================================================================

CREATE TABLE informes_config (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(150) NOT NULL,             -- ej: 'Informe mensual de tesorería'
  tipo ENUM('tesoreria','socios','personalizado') NOT NULL,
  periodicidad ENUM('semanal','mensual','trimestral','anual') NOT NULL,
  activo BOOLEAN NOT NULL DEFAULT TRUE,
  ultima_generacion DATETIME NULL,
  proxima_generacion DATE NULL
) ENGINE=InnoDB;

CREATE TABLE informes_destinatarios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  informe_id INT NOT NULL,
  nombre VARCHAR(100) NOT NULL,
  email VARCHAR(150),
  telefono_movil VARCHAR(20),
  FOREIGN KEY (informe_id) REFERENCES informes_config(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================================
-- CALENDARIO HEBREO: SHABAT, ANIVERSARIOS (NAJALOT/HILULOT) Y FESTIVIDADES
-- Los cálculos de fechas hebreas (conversión a gregoriano, horarios de
-- Shabat, festividades) se obtienen de la API pública de Hebcal
-- (https://www.hebcal.com/home/195/hebcal-rest-api). Estas tablas
-- guardan la configuración y el resultado ya calculado para cada año,
-- de modo que el cron diario solo consulta lo que falta y no duplica envíos.
-- =====================================================================

-- Historial de cambios y certificados de cuotas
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

CREATE TABLE shabat_semana (
  fecha_sabado DATE NOT NULL PRIMARY KEY,
  minja_viernes VARCHAR(60) NULL,
  shajrit_sabado VARCHAR(60) NULL,
  seuda_ofrecida_por VARCHAR(150) NULL,
  motivo VARCHAR(255) NULL,
  actualizado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE subvencion_gastos (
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


-- Configuración general de la comunidad (fila única, id=1)
CREATE TABLE config_comunidad (
  id INT PRIMARY KEY DEFAULT 1,
  latitud DECIMAL(9,6) NOT NULL,            -- coordenadas de Ceuta
  longitud DECIMAL(9,6) NOT NULL,
  minutos_antelacion_velas INT NOT NULL DEFAULT 30,  -- minutos antes de puesta de sol
  hora_envio_recordatorio_shabat TIME NOT NULL DEFAULT '10:00:00',
  dia_envio_recordatorio_shabat ENUM('domingo','lunes','martes','miercoles','jueves','viernes') NOT NULL DEFAULT 'jueves',
  sepa_nombre_acreedor VARCHAR(70) NULL,        -- datos del acreedor para las remesas de domiciliación
  sepa_cif VARCHAR(20) NULL,
  sepa_identificador_acreedor VARCHAR(35) NULL, -- ES + 2 dígitos de control + 3 letras/dígitos + CIF
  certificado_firmante VARCHAR(100) NULL,       -- quien firma los certificados de cuotas
  certificado_cargo VARCHAR(100) NULL,
  certificado_domicilio VARCHAR(200) NULL,       -- domicilio de la entidad, para el encabezado del certificado
  certificado_texto_legal TEXT NULL,            -- declaraciones del certificado (régimen fiscal de la entidad)
  CONSTRAINT chk_config_singleton CHECK (id = 1)
) ENGINE=InnoDB;

-- Aniversarios por fecha hebrea: cubre tanto Najalot (personales) como
-- Hilulot (comunitarias, ej. un rabino o personaje relevante). El evento en
-- sí (fecha hebrea + nombre) es independiente de quién quiere ser avisado:
-- una Najala puede tener varios destinatarios (hijos, viuda, sobrino...),
-- cada uno con su propio parentesco. Ver tabla aniversario_destinatarios.
CREATE TABLE aniversarios_hebreos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  alcance ENUM('personal','comunitaria') NOT NULL DEFAULT 'personal',
  nombre VARCHAR(150) NOT NULL,             -- nombre del familiar (Najala) o del rabino/personaje (Hilula)
  tratamiento_familiar ENUM('Sr.','Sra.') NULL, -- sexo del fallecido, para "el Sr." / "la Sra." en el mensaje
  dia_hebreo TINYINT NOT NULL,              -- 1-30
  mes_hebreo ENUM('Nisan','Iyar','Sivan','Tamuz','Av','Elul',
                   'Tishrei','Jeshvan','Kislev','Tevet','Shevat',
                   'Adar','Adar I','Adar II') NOT NULL,
  dias_antelacion INT NOT NULL DEFAULT 7,   -- con cuántos días de aviso previo
  activo BOOLEAN NOT NULL DEFAULT TRUE,
  observaciones VARCHAR(255),
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Destinatarios de una Najala personal (varios socios pueden recordar al
-- mismo familiar, cada uno con su propio parentesco). No se usa para
-- Hilulot comunitarias, ya que estas se envían a todos los socios activos.
CREATE TABLE aniversario_destinatarios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  aniversario_id INT NOT NULL,
  socio_id INT NOT NULL,
  parentesco VARCHAR(50),                   -- ej: 'hijo', 'esposa', 'sobrino' (relativo a esta persona, no al evento)
  FOREIGN KEY (aniversario_id) REFERENCES aniversarios_hebreos(id) ON DELETE CASCADE,
  FOREIGN KEY (socio_id) REFERENCES socios(id) ON DELETE CASCADE,
  UNIQUE KEY uq_aniversario_socio (aniversario_id, socio_id)
) ENGINE=InnoDB;

-- Catálogo de festividades que la comunidad quiere recordar (activables/desactivables)
CREATE TABLE festividades_config (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(100) NOT NULL,             -- ej: 'Rosh Hashaná', 'Ayuno de Ester', 'Asamblea general'
  tipo ENUM('festividad','ayuno','local') NOT NULL DEFAULT 'festividad',
  hebcal_event_key VARCHAR(100),            -- identificador usado por la API de Hebcal (vacío en recordatorios propios)
  es_mensual BOOLEAN NOT NULL DEFAULT FALSE, -- true para Rosh Jodesh (se repite cada mes hebreo)
  dia_hebreo TINYINT NULL,                  -- fecha hebrea fija anual (recordatorios propios y respaldo de ayunos)
  mes_hebreo ENUM('Nisan','Iyar','Sivan','Tamuz','Av','Elul','Tishrei','Jeshvan','Kislev','Tevet','Shevat','Adar','Adar I','Adar II') NULL,
  fecha_unica DATE NULL,                    -- fecha gregoriana concreta (recordatorio de una sola vez)
  dias_antelacion INT NOT NULL DEFAULT 3,
  mensaje_personalizado TEXT NULL,          -- si se rellena, sustituye a la plantilla general de festividad
  activo BOOLEAN NOT NULL DEFAULT TRUE
) ENGINE=InnoDB;

-- Resultado calculado (cache) de próximas fechas: najalot y festividades ya
-- convertidas a fecha gregoriana para el año en curso, para no repetir envíos
CREATE TABLE ocurrencias_recordatorio (
  id INT AUTO_INCREMENT PRIMARY KEY,
  tipo ENUM('aniversario','festividad','shabat') NOT NULL,  -- 'aniversario' cubre Najala e Hilula
  aniversario_id INT NULL,
  festividad_id INT NULL,
  anio INT NOT NULL,
  fecha_gregoriana DATE NOT NULL,           -- fecha del evento en sí
  fecha_envio_aviso DATE NOT NULL,          -- fecha_gregoriana - dias_antelacion
  enviado BOOLEAN NOT NULL DEFAULT FALSE,
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (aniversario_id) REFERENCES aniversarios_hebreos(id) ON DELETE CASCADE,
  FOREIGN KEY (festividad_id) REFERENCES festividades_config(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE INDEX idx_ocurrencias_fecha_envio ON ocurrencias_recordatorio(fecha_envio_aviso, enviado);

-- Log de envíos (WhatsApp/email) para trazabilidad y reintentos.
-- Va aquí (y no junto a recibos) porque necesita referenciar
-- ocurrencias_recordatorio, que se define más arriba en este bloque.
CREATE TABLE envios_log (
  id INT AUTO_INCREMENT PRIMARY KEY,
  tipo ENUM('recibo','informe','shabat','najala','hilula','festividad') NOT NULL,
  recibo_id INT NULL,
  informe_id INT NULL,
  ocurrencia_id INT NULL,                   -- para shabat/najala/festividad, ver ocurrencias_recordatorio
  socio_id INT NULL,
  destinatario VARCHAR(150) NOT NULL,       -- teléfono o email usado
  canal ENUM('whatsapp','email') NOT NULL,
  mensaje_enviado MEDIUMTEXT,                -- texto final ya con los placeholders sustituidos
  estado ENUM('pendiente','enviado','entregado','leido','fallido') NOT NULL DEFAULT 'pendiente',
  mensaje_error TEXT,
  intentos INT NOT NULL DEFAULT 0,
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  actualizado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (recibo_id) REFERENCES recibos(id),
  FOREIGN KEY (informe_id) REFERENCES informes_config(id),
  FOREIGN KEY (ocurrencia_id) REFERENCES ocurrencias_recordatorio(id),
  FOREIGN KEY (socio_id) REFERENCES socios(id)
) ENGINE=InnoDB;

-- Plantillas de mensaje editables desde la aplicación (sin tocar código).
-- Cada plantilla usa placeholders tipo {{campo}} que la app rellena según
-- el tipo de envío. Placeholders disponibles por tipo:
--   aniversario (Najala personal): {{tratamiento}}, {{apellidos_socio}},
--     {{parentesco}}, {{nombre_familiar}}, {{fecha_hebrea}}, {{fecha_gregoriana}}
--   aniversario (Hilula comunitaria): {{nombre_familiar}}, {{fecha_hebrea}}, {{fecha_gregoriana}}
--   festividad: {{nombre_festividad}}, {{fecha_gregoriana}}
--   shabat: {{fecha_gregoriana}}, {{hora_entrada}}, {{hora_salida}}, {{parasha}}, {{fecha_hebrea}}, {{horario_minja_viernes}}, {{horario_shajrit_sabado}}, {{bloque_seuda}}
--   recibo: {{tratamiento}}, {{apellidos_socio}}, {{importe}}, {{periodo}}
CREATE TABLE plantillas_mensaje (
  id INT AUTO_INCREMENT PRIMARY KEY,
  tipo ENUM('najala','hilula','festividad','shabat','recibo','informe') NOT NULL,
  canal ENUM('whatsapp','email','ambos') NOT NULL DEFAULT 'ambos',
  asunto VARCHAR(200),                      -- solo aplica a email
  cuerpo MEDIUMTEXT NOT NULL,
  activo BOOLEAN NOT NULL DEFAULT TRUE,
  actualizado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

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

-- =====================================================================
-- MEMORIA ANUAL (Ciudad Autónoma)
-- Estructura provisional: se ajustará cuando definamos el formato exacto
-- exigido por la Ciudad Autónoma. De momento guardamos por secciones
-- flexibles para poder adaptarlo sin cambiar el esquema.
-- =====================================================================

CREATE TABLE memoria_anual (
  id INT AUTO_INCREMENT PRIMARY KEY,
  ejercicio YEAR NOT NULL,
  estado ENUM('borrador','enviada') NOT NULL DEFAULT 'borrador',
  fecha_envio DATE NULL,
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE memoria_anual_secciones (
  id INT AUTO_INCREMENT PRIMARY KEY,
  memoria_id INT NOT NULL,
  titulo_seccion VARCHAR(150) NOT NULL,     -- ej: 'Actividades realizadas', 'Balance económico'
  orden INT NOT NULL DEFAULT 0,
  contenido MEDIUMTEXT,                     -- texto libre o JSON con datos estructurados
  FOREIGN KEY (memoria_id) REFERENCES memoria_anual(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================================
-- DATOS INICIALES (seed mínimo para empezar a trabajar)
-- =====================================================================

INSERT INTO roles (nombre, descripcion) VALUES
  ('administrador', 'Acceso total a la aplicación'),
  ('tesorero', 'Gestión de bancos, cajas y movimientos'),
  ('secretaria', 'Gestión de socios'),
  ('consulta', 'Solo lectura de informes');

INSERT INTO categorias_movimiento (nombre, tipo, plantilla_concepto) VALUES
  ('Cuota socio', 'entrada', 'Cuota de '),
  ('Donativo', 'entrada', 'Donativo de '),
  ('Suministros', 'salida', 'Suministros - '),
  ('Mantenimiento', 'salida', 'Mantenimiento - '),
  ('Otros', 'salida', '');

-- Coordenadas de la comunidad en Ceuta (código Plus Code VMPV+R6 Ceuta)
INSERT INTO config_comunidad (id, latitud, longitud, minutos_antelacion_velas) VALUES
  (1, 35.887063, -5.306937, 30);

-- Festividades habituales, listas para activar/desactivar y ajustar antelación
INSERT INTO festividades_config (nombre, tipo, hebcal_event_key, es_mensual, dia_hebreo, mes_hebreo, dias_antelacion, activo) VALUES
  ('Rosh Jodesh', 'festividad', 'roshChodesh', TRUE, NULL, NULL, 2, TRUE),
  ('Rosh Hashaná', 'festividad', 'roshHashana', FALSE, NULL, NULL, 5, TRUE),
  ('Iom Kipur', 'festividad', 'yomKippur', FALSE, NULL, NULL, 5, TRUE),
  ('Sucot', 'festividad', 'sukkot', FALSE, NULL, NULL, 3, TRUE),
  ('Simjat Torá', 'festividad', 'simchatTorah', FALSE, NULL, NULL, 2, TRUE),
  ('Januká', 'festividad', 'chanukah', FALSE, NULL, NULL, 3, TRUE),
  ('Purim', 'festividad', 'purim', FALSE, NULL, NULL, 3, TRUE),
  ('Pésaj', 'festividad', 'pesach', FALSE, NULL, NULL, 5, TRUE),
  ('Shavuot', 'festividad', 'shavuot', FALSE, NULL, NULL, 3, TRUE),
  ('Ayuno de Guedalía', 'ayuno', 'Tzom Gedaliah', FALSE, 3, 'Tishrei', 2, TRUE),
  ('Ayuno del 10 de Tevet', 'ayuno', 'Asara B''Tevet', FALSE, 10, 'Tevet', 2, TRUE),
  ('Ayuno de Ester', 'ayuno', 'Ta''anit Esther', FALSE, 13, 'Adar', 2, TRUE),
  ('Ayuno del 17 de Tamuz', 'ayuno', 'Tzom Tammuz', FALSE, 17, 'Tamuz', 2, TRUE),
  ('Tishá BeAv', 'ayuno', 'Tish''a B''Av', FALSE, 9, 'Av', 3, TRUE);

-- Plantilla de Najala personal (aportada por la comunidad)
INSERT INTO plantillas_mensaje (tipo, canal, cuerpo) VALUES
  ('najala', 'ambos',
'Estimado {{tratamiento}} {{apellidos_socio}}, le recordamos que la Najalá de su {{parentesco}}, {{tratamiento_familiar}} {{nombre_familiar}} tendrá lugar el próximo {{fecha_hebrea}} - {{fecha_gregoriana}}.
La comunidad está a su disposición si desea no solo asistir a los oficios del día y el shabbat previo, sino también para cualquier contribución en memoria de su {{parentesco}} o la organización de la Seudá Shelishit o un kiddush conmemorativo.
Le deseamos shabbat shalom y Kol tuv');

INSERT INTO plantillas_mensaje (tipo, canal, asunto, cuerpo) VALUES
('hilula', 'ambos', 'Recordatorio de Hilula',
'Estimados socios, les recordamos que la Hilula de {{tratamiento_familiar}} {{nombre_familiar}} tendrá lugar el próximo {{fecha_hebrea}} - {{fecha_gregoriana}}.
La comunidad organizará los actos conmemorativos oportunos; les mantendremos informados de los detalles.
Shabbat Shalom y Kol Tuv.');

INSERT INTO plantillas_mensaje (tipo, canal, asunto, cuerpo) VALUES
('festividad', 'ambos', 'Recordatorio de festividad',
'Estimados socios, les recordamos que {{nombre_festividad}} comienza el {{fecha_gregoriana}}.
Les deseamos una festividad muy feliz.
Kol Tuv.');

INSERT INTO plantillas_mensaje (tipo, canal, asunto, cuerpo) VALUES
('shabat', 'ambos', 'Horario de Shabat',
'COMUNIDAD ISRAELITA DE CEUTA
SHABBAT {{fecha_hebrea}}
{{fecha_gregoriana}}

COMIENZO SHABBAT: {{hora_entrada}}
FIN SHABBAT: {{hora_salida}}
PERASHA: {{parasha}}

HORARIO MINJA VIERNES: {{horario_minja_viernes}}
HORARIO SHAJRIT SABADO: {{horario_shajrit_sabado}}

{{bloque_seuda}}');

-- Catálogo de conceptos de recibo (sugerencias al generar recibos)
CREATE TABLE conceptos_recibo (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(150) NOT NULL UNIQUE,
  importe DECIMAL(10,2) NOT NULL DEFAULT 0   -- importe por defecto del concepto (0 = sin importe fijo)
) ENGINE=InnoDB;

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
