-- Comienzo y fin de Shabbat en dos líneas (solo si la plantilla sigue siendo la de la migración 015).
UPDATE plantillas_mensaje SET cuerpo = 'COMUNIDAD ISRAELITA DE CEUTA
SHABBAT {{fecha_hebrea}}
{{fecha_gregoriana}}

COMIENZO SHABBAT: {{hora_entrada}}
FIN SHABBAT: {{hora_salida}}
PERASHA: {{parasha}}

HORARIO MINJA VIERNES: {{horario_minja_viernes}}
HORARIO SHAJRIT SABADO: {{horario_shajrit_sabado}}

{{bloque_seuda}}'
WHERE tipo = 'shabat' AND cuerpo = 'COMUNIDAD ISRAELITA DE CEUTA
SHABBAT {{fecha_hebrea}}
{{fecha_gregoriana}}

COMIENZO Y FIN SHABBAT: {{hora_entrada}} - {{hora_salida}}
PERASHA: {{parasha}}

HORARIO MINJA VIERNES: {{horario_minja_viernes}}
HORARIO SHAJRIT SABADO: {{horario_shajrit_sabado}}

{{bloque_seuda}}';
