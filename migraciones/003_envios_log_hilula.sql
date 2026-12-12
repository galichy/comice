-- =====================================================================
-- Migración: envios_log necesita distinguir 'hilula' de 'najala'
-- (al añadir las Hilulot comunitarias no actualicé este ENUM)
-- =====================================================================

ALTER TABLE envios_log
  MODIFY COLUMN tipo ENUM('recibo','informe','shabat','najala','hilula','festividad') NOT NULL;
