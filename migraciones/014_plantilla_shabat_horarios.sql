-- La plantilla de Shabat incluye ahora las horas de entrada y salida y la parashá.
-- Solo se cambia si todavía es el texto original (si la editaste, no se toca).
UPDATE plantillas_mensaje SET cuerpo = 'Estimados socios, les recordamos el horario de Shabat de esta semana ({{fecha_gregoriana}}):
Entrada de Shabat: {{hora_entrada}}
Salida de Shabat: {{hora_salida}}
{{parasha}}
Les esperamos en la sinagoga.
Shabbat Shalom.'
WHERE tipo = 'shabat' AND cuerpo = 'Estimados socios, les recordamos el horario de Shabat de esta semana ({{fecha_gregoriana}}).
Les esperamos en la sinagoga.
Shabbat Shalom.';
