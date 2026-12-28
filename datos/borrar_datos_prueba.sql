-- =====================================================================
-- Borra TODOS los datos de prueba (datos_prueba.sql) para empezar con datos reales.
-- Conserva: roles, plantillas de mensaje, festividades, categorías básicas,
-- configuración hebrea y el usuario admin@test.com (cambia su contraseña
-- y su email desde la aplicación o crea uno nuevo antes de borrarlo).
-- OJO: borra también cualquier socio, movimiento, etc. que hayas creado tú.
-- =====================================================================
SET FOREIGN_KEY_CHECKS = 0;
TRUNCATE TABLE documentos;   -- ojo: borra los registros del repositorio (los PDF siguen en storage/documentos)
TRUNCATE TABLE envios_log;
TRUNCATE TABLE ocurrencias_recordatorio;
TRUNCATE TABLE certificados;
TRUNCATE TABLE auditoria;
TRUNCATE TABLE recibo_plazos;
TRUNCATE TABLE recibos;
TRUNCATE TABLE remesas;
TRUNCATE TABLE movimientos;
TRUNCATE TABLE aniversario_destinatarios;
TRUNCATE TABLE aniversarios_hebreos;
TRUNCATE TABLE informes_destinatarios;
TRUNCATE TABLE informes_config;
TRUNCATE TABLE memoria_anual_secciones;
TRUNCATE TABLE memoria_anual;
TRUNCATE TABLE cuentas_bancarias_socio;
TRUNCATE TABLE socios;
TRUNCATE TABLE cajas;
TRUNCATE TABLE bancos;
SET FOREIGN_KEY_CHECKS = 1;
DELETE FROM categorias_movimiento WHERE id > 5;
DELETE FROM usuarios WHERE email IN ('tesorero@test.com','secretaria@test.com','consulta@test.com');
