-- =====================================================================
-- Migración: plantillas por defecto que faltaban (solo se había creado
-- la de Najala). Puedes editarlas después desde la propia aplicación.
-- =====================================================================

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
'Estimados socios, les recordamos el horario de Shabat de esta semana ({{fecha_gregoriana}}).
Les esperamos en la sinagoga.
Shabbat Shalom.');
