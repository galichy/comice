-- Datos semanales del mensaje de Shabbat (se rellenan en la pantalla Shabbat)
CREATE TABLE IF NOT EXISTS shabat_semana (
  fecha_sabado DATE NOT NULL PRIMARY KEY,
  minja_viernes VARCHAR(60) NULL,
  shajrit_sabado VARCHAR(60) NULL,
  seuda_ofrecida_por VARCHAR(150) NULL,
  motivo VARCHAR(255) NULL,
  actualizado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Nuevo formato del mensaje. Solo se cambia si la plantilla sigue siendo una de las anteriores por defecto.
UPDATE plantillas_mensaje SET cuerpo = 'COMUNIDAD ISRAELITA DE CEUTA
SHABBAT {{fecha_hebrea}}
{{fecha_gregoriana}}

COMIENZO SHABBAT: {{hora_entrada}}
FIN SHABBAT: {{hora_salida}}
PERASHA: {{parasha}}

HORARIO MINJA VIERNES: {{horario_minja_viernes}}
HORARIO SHAJRIT SABADO: {{horario_shajrit_sabado}}

{{bloque_seuda}}'
WHERE tipo = 'shabat' AND cuerpo IN ('Estimados socios, les recordamos el horario de Shabat de esta semana ({{fecha_gregoriana}}).
Les esperamos en la sinagoga.
Shabbat Shalom.', 'Estimados socios, les recordamos el horario de Shabat de esta semana ({{fecha_gregoriana}}):
Entrada de Shabat: {{hora_entrada}}
Salida de Shabat: {{hora_salida}}
{{parasha}}
Les esperamos en la sinagoga.
Shabbat Shalom.');
