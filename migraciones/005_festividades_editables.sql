-- =====================================================================
-- Migración 005: festividades editables, ayunos y recordatorios propios
-- Ejecutar UNA vez sobre una base ya creada con el esquema anterior.
-- (Si importaste el esquema actual de este repositorio, NO hace falta.)
-- =====================================================================

ALTER TABLE festividades_config
  ADD COLUMN tipo ENUM('festividad','ayuno','local') NOT NULL DEFAULT 'festividad' AFTER nombre,
  ADD COLUMN dia_hebreo TINYINT NULL AFTER es_mensual,
  ADD COLUMN mes_hebreo ENUM('Nisan','Iyar','Sivan','Tamuz','Av','Elul','Tishrei','Jeshvan','Kislev','Tevet','Shevat','Adar','Adar I','Adar II') NULL AFTER dia_hebreo,
  ADD COLUMN fecha_unica DATE NULL AFTER mes_hebreo,
  ADD COLUMN mensaje_personalizado TEXT NULL AFTER dias_antelacion;

INSERT INTO festividades_config (nombre, tipo, hebcal_event_key, es_mensual, dia_hebreo, mes_hebreo, dias_antelacion, activo) VALUES
  ('Ayuno de Guedalía', 'ayuno', 'Tzom Gedaliah', FALSE, 3, 'Tishrei', 2, TRUE),
  ('Ayuno del 10 de Tevet', 'ayuno', 'Asara B''Tevet', FALSE, 10, 'Tevet', 2, TRUE),
  ('Ayuno de Ester', 'ayuno', 'Ta''anit Esther', FALSE, 13, 'Adar', 2, TRUE),
  ('Ayuno del 17 de Tamuz', 'ayuno', 'Tzom Tammuz', FALSE, 17, 'Tamuz', 2, TRUE),
  ('Tishá BeAv', 'ayuno', 'Tish''a B''Av', FALSE, 9, 'Av', 3, TRUE);
