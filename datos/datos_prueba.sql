-- =====================================================================
-- DATOS DE PRUEBA - Comunidad Israelita de Ceuta
-- Todo lo de este archivo es FICTICIO (nombres, teléfonos, IBAN, importes).
-- Ejecutar UNA sola vez, sobre la base ya creada con esquema_bbdd.sql.
-- Para quitar estos datos antes de empezar con datos reales: borrar_datos_prueba.sql
-- Contraseña de todos los usuarios de prueba: admin1234  (cambiarla)
-- =====================================================================

SET NAMES utf8mb4;

-- Coordenadas de la comunidad (Plus Code VMPV+R6 Ceuta)
UPDATE config_comunidad SET latitud = 35.887063, longitud = -5.306937,
  sepa_nombre_acreedor = 'Comunidad Israelita de Ceuta', sepa_cif = 'G00000000',
  sepa_identificador_acreedor = 'ES12000G00000000',
  certificado_firmante = 'Nombre Apellidos (PRUEBA)', certificado_cargo = 'Tesorero' WHERE id = 1;  -- DATOS DE PRUEBA: sustituir por los reales

-- ---------- Usuarios de la aplicación (uno por rol) ----------
INSERT IGNORE INTO usuarios (nombre, email, password_hash, rol_id, activo)
SELECT n, e, '$2y$10$CbFf4QQrE2OP7HzpQBXFtu37Ome/3U7ni8AWkaIrzchUIEMpdk2De', r.id, 1 FROM (
  SELECT 'Administrador' AS n, 'admin@test.com' AS e, 'administrador' AS rol UNION ALL
  SELECT 'Tesorero de prueba', 'tesorero@test.com', 'tesorero' UNION ALL
  SELECT 'Secretaria de prueba', 'secretaria@test.com', 'secretaria' UNION ALL
  SELECT 'Consulta de prueba', 'consulta@test.com', 'consulta'
) u JOIN roles r ON r.nombre = u.rol;

SET @adm := (SELECT id FROM usuarios WHERE email = 'admin@test.com');
SET @tes := (SELECT id FROM usuarios WHERE email = 'tesorero@test.com');

-- ---------- Socios (12: 11 en alta y 1 de baja) ----------
INSERT INTO socios (id, numero_socio, nombre, apellidos, dni_nie, direccion, telefono_movil, email, tratamiento, fecha_nacimiento, fecha_alta, fecha_baja, estado, observaciones) VALUES
(1, 'S-001', 'Jacob', 'Benarroch Cohen', '00000001X', 'Calle de Prueba 3, 51000 Ceuta', '+34 600 000 001', 'jacob.benarroch@example.com', 'Sr.', '1958-03-14', '2019-01-10', NULL, 'alta', 'DATO DE PRUEBA'),
(2, 'S-002', 'Ester', 'Toledano Pinto', '00000002X', 'Calle de Prueba 6, 51001 Ceuta', '+34 600 000 002', 'ester.toledano@example.com', 'Sra.', '1962-07-02', '2019-01-10', NULL, 'alta', 'DATO DE PRUEBA'),
(3, 'S-003', 'Ruth', 'Serfaty Abecasis', '00000003X', 'Calle de Prueba 9, 51002 Ceuta', '+34 600 000 003', 'ruth.serfaty@example.com', 'Sra.', '1971-11-23', '2020-02-01', NULL, 'alta', 'DATO DE PRUEBA'),
(4, 'S-004', 'David', 'Bendayan Levy', '00000004X', 'Calle de Prueba 12, 51003 Ceuta', '+34 600 000 004', 'david.bendayan@example.com', 'Sr.', '1949-05-30', '2018-09-15', NULL, 'alta', 'DATO DE PRUEBA'),
(5, 'S-005', 'Samuel', 'Hachuel Benzaquen', '00000005X', 'Calle de Prueba 15, 51004 Ceuta', '+34 600 000 005', NULL, 'Sr.', '1983-01-19', '2021-03-07', NULL, 'alta', 'DATO DE PRUEBA'),
(6, 'S-006', 'Sara', 'Cohen Marrache', '00000006X', 'Calle de Prueba 18, 51005 Ceuta', '+34 600 000 006', 'sara.cohen@example.com', 'Sra.', '1990-09-08', '2022-06-12', NULL, 'alta', 'DATO DE PRUEBA'),
(7, 'S-007', 'Abraham', 'Pinto Azancot', '00000007X', 'Calle de Prueba 21, 51006 Ceuta', '+34 600 000 007', NULL, 'Sr.', '1944-12-01', '2017-01-05', '2025-10-20', 'baja', 'DATO DE PRUEBA. Baja voluntaria.'),
(8, 'S-008', 'Isaac', 'Bengio Elmaleh', '00000008X', 'Calle de Prueba 24, 51007 Ceuta', '+34 600 000 008', 'isaac.bengio@example.com', 'Sr.', '1975-04-17', '2020-10-11', NULL, 'alta', 'DATO DE PRUEBA'),
(9, 'S-009', 'Raquel', 'Azancot Benarroch', '00000009X', 'Calle de Prueba 27, 51008 Ceuta', '+34 600 000 009', 'raquel.azancot@example.com', 'Sra.', '1987-08-25', '2021-09-01', NULL, 'alta', 'DATO DE PRUEBA'),
(10, 'S-010', 'Moisés', 'Levy Bendayan', '00000010X', 'Calle de Prueba 30, 51000 Ceuta', '+34 600 000 010', NULL, 'Sr.', '2001-02-11', '2023-01-15', NULL, 'alta', 'DATO DE PRUEBA'),
(11, 'S-011', 'Rebeca', 'Benzaquen Toledano', '00000011X', 'Calle de Prueba 33, 51001 Ceuta', '+34 600 000 011', 'rebeca.benzaquen@example.com', 'Sra.', '1996-06-06', '2023-05-20', NULL, 'alta', 'DATO DE PRUEBA'),
(12, 'S-012', 'Daniel', 'Marrache Serfaty', '00000012X', 'Calle de Prueba 36, 51002 Ceuta', '+34 600 000 012', 'daniel.marrache@example.com', 'Sr.', '1968-10-29', '2019-11-03', NULL, 'alta', 'DATO DE PRUEBA');

-- DNI opcional: solo lo tienen los socios que piden justificante de desgravación fiscal
UPDATE socios SET dni_nie = NULL WHERE id NOT IN (1, 2, 4, 8, 12);
UPDATE socios SET desgravacion = 1 WHERE id IN (1, 2, 4, 8, 12);
-- Nº de orden: lo asigna el operador a mano (aquí, de ejemplo, con huecos y sin seguir el id)
UPDATE socios SET numero_socio = CONCAT('N-', LPAD(id * 3, 3, '0')) WHERE numero_socio IS NOT NULL;

-- ---------- Cuentas bancarias de socios (recibos domiciliados) ----------
INSERT INTO cuentas_bancarias_socio (socio_id, iban, titular, activa, mandato_sepa, fecha_alta, fecha_firma_mandato) VALUES
(1, 'ES0421000418450000000001', NULL, 1, 'CIC-00001', '2025-01-15', '2025-01-15'),
(2, 'ES7421000418450000000002', NULL, 1, 'CIC-00002', '2025-01-15', '2025-01-15'),
(3, 'ES4721000418450000000003', NULL, 1, 'CIC-00003', '2025-01-15', '2025-01-15'),
(4, 'ES2021000418450000000004', NULL, 1, 'CIC-00004', '2025-01-15', '2025-01-15'),
(6, 'ES6321000418450000000006', NULL, 1, 'CIC-00006', '2025-01-15', '2025-01-15'),
(8, 'ES0921000418450000000008', NULL, 1, 'CIC-00008', '2025-01-15', '2025-01-15'),
(12, 'ES9521000418450000000012', NULL, 1, 'CIC-00012', '2025-01-15', '2025-01-15');

-- ---------- Bancos y cajas ----------
INSERT INTO bancos (id, nombre, iban_comunidad, observaciones) VALUES
  (1, 'CaixaBank', 'ES91 2100 0418 4502 0005 1332', 'Cuenta principal (DATO DE PRUEBA)'),
  (2, 'Santander', 'ES79 2100 0813 6101 2345 6789', 'Cuenta de subvenciones (DATO DE PRUEBA)');

INSERT INTO cajas (id, nombre, tipo, banco_id, saldo_actual, activa) VALUES
  (1, 'Banco 1', 'banco', 1, 0, 1),
  (2, 'Banco 2', 'banco', 2, 0, 1),
  (3, 'Caja efectivo 1', 'efectivo', NULL, 0, 1),
  (4, 'Caja efectivo 2', 'efectivo', NULL, 0, 1);

-- ---------- Categorías adicionales (las 5 básicas ya vienen con el esquema) ----------
INSERT INTO categorias_movimiento (id, nombre, tipo, plantilla_concepto) VALUES
  (6, 'Subvención', 'entrada', 'Subvención - '),
  (7, 'Celebraciones y kiddush', 'salida', 'Kiddush - '),
  (8, 'Material de culto', 'salida', 'Material de culto - '),
  (9, 'Seguros', 'salida', 'Seguro - ');

-- ---------- Movimientos (los saldos de las cajas se recalculan al final) ----------
INSERT INTO movimientos (id, caja_id, tipo, categoria_id, socio_id, concepto, importe, fecha, justificante_path, usuario_id) VALUES
(1, 1, 'entrada', NULL, NULL, 'Saldo inicial 01/01/2026', 4200.00, '2026-01-01', NULL, @adm),
(2, 2, 'entrada', NULL, NULL, 'Saldo inicial 01/01/2026', 1300.00, '2026-01-01', NULL, @adm),
(3, 3, 'entrada', NULL, NULL, 'Saldo inicial 01/01/2026', 310.50, '2026-01-01', NULL, @tes),
(4, 4, 'entrada', NULL, NULL, 'Saldo inicial 01/01/2026', 600.00, '2026-01-01', NULL, @adm),
(5, 1, 'entrada', 1, 1, 'Cuota de Benarroch Cohen, Jacob', 120.00, '2026-02-03', NULL, @adm),
(6, 1, 'entrada', 1, 2, 'Cuota de Toledano Pinto, Ester', 120.00, '2026-02-05', NULL, @tes),
(7, 1, 'entrada', 1, 3, 'Cuota de Serfaty Abecasis, Ruth', 120.00, '2026-02-10', NULL, @adm),
(8, 3, 'entrada', 1, 4, 'Cuota de Bendayan Levy, David', 120.00, '2026-03-01', NULL, @adm),
(9, 1, 'entrada', 1, 5, 'Cuota de Hachuel Benzaquen, Samuel', 120.00, '2026-03-15', NULL, @tes),
(10, 3, 'entrada', 1, 6, 'Cuota de Cohen Marrache, Sara', 120.00, '2026-04-02', NULL, @adm),
(11, 1, 'entrada', 2, NULL, 'Donativo de Moisés Israel', 250.00, '2026-03-20', NULL, @adm),
(12, 3, 'entrada', 2, 8, 'Donativo de Bengio Elmaleh, Isaac', 100.00, '2026-04-10', NULL, @tes),
(13, 3, 'entrada', 2, 12, 'Donativo de Marrache Serfaty, Daniel', 180.00, '2026-09-14', NULL, @adm),
(14, 2, 'entrada', 6, NULL, 'Subvención - Ciudad Autónoma de Ceuta, actividades 2026', 2400.00, '2026-05-05', NULL, @adm),
(15, 1, 'salida', 3, NULL, 'Suministros - Electricidad enero', 131.80, '2026-02-05', 'factura-luz-enero.pdf', @tes),
(16, 1, 'salida', 3, NULL, 'Suministros - Electricidad febrero', 149.57, '2026-03-05', NULL, @adm),
(17, 1, 'salida', 3, NULL, 'Suministros - Electricidad marzo', 139.46, '2026-04-05', NULL, @adm),
(18, 1, 'salida', 3, NULL, 'Suministros - Electricidad abril', 153.03, '2026-05-05', 'factura-luz-abril.pdf', @tes),
(19, 1, 'salida', 3, NULL, 'Suministros - Electricidad mayo', 154.29, '2026-06-05', NULL, @adm),
(20, 1, 'salida', 3, NULL, 'Suministros - Electricidad junio', 121.80, '2026-07-05', NULL, @adm),
(21, 1, 'salida', 3, NULL, 'Suministros - Electricidad julio', 118.76, '2026-08-05', 'factura-luz-julio.pdf', @tes),
(22, 1, 'salida', 3, NULL, 'Suministros - Electricidad agosto', 166.57, '2026-09-05', NULL, @adm),
(23, 1, 'salida', 3, NULL, 'Suministros - Electricidad septiembre', 133.04, '2026-10-05', NULL, @adm),
(24, 1, 'salida', 3, NULL, 'Suministros - Electricidad octubre', 131.59, '2026-11-05', 'factura-luz-octubre.pdf', @tes),
(25, 1, 'salida', 3, NULL, 'Suministros - Electricidad noviembre', 175.75, '2026-12-05', NULL, @adm),
(26, 1, 'salida', 3, NULL, 'Suministros - Agua primer semestre', 96.40, '2026-07-02', NULL, @adm),
(27, 3, 'salida', 4, NULL, 'Mantenimiento - Reparación del aire acondicionado', 185.00, '2026-06-18', 'presupuesto-aire.pdf', @tes),
(28, 2, 'salida', 4, NULL, 'Mantenimiento - Pintura de la sala de oración', 620.00, '2026-07-22', 'factura-pintura.pdf', @adm),
(29, 3, 'salida', 7, NULL, 'Kiddush - Shabat Parashat Vayeshev', 74.50, '2026-12-05', NULL, @adm),
(30, 4, 'salida', 7, NULL, 'Kiddush - Rosh Hashaná', 212.80, '2026-09-12', NULL, @tes),
(31, 1, 'salida', 8, NULL, 'Material de culto - Rollo de Torá, reparación', 340.00, '2026-08-25', 'factura-sofer.pdf', @adm),
(32, 1, 'salida', 9, NULL, 'Seguro - Responsabilidad civil local', 410.00, '2026-01-20', 'poliza-rc-2026.pdf', @adm),
(33, 4, 'salida', 5, NULL, 'Otros - Material de oficina', 38.90, '2026-10-02', NULL, @tes),
(34, 1, 'entrada', 1, 3, 'Cuota de Serfaty Abecasis, Ruth', 35.00, '2026-11-18', NULL, @adm);

UPDATE cajas c SET saldo_actual = COALESCE((
  SELECT SUM(CASE m.tipo WHEN 'entrada' THEN m.importe ELSE -m.importe END)
  FROM movimientos m WHERE m.caja_id = c.id), 0);

-- ---------- Recibos (cuota anual 2026) ----------
INSERT INTO recibos (socio_id, periodo, importe, estado, fecha_emision, fecha_envio, canal_envio, movimiento_id) VALUES
(1, 'Anual 2026', 120.00, 'cobrado', '2026-01-15', '2026-01-15 10:05:00', 'whatsapp', 5),
(2, 'Anual 2026', 120.00, 'cobrado', '2026-01-15', '2026-01-15 10:05:00', 'whatsapp', 6),
(3, 'Anual 2026', 120.00, 'cobrado', '2026-01-15', '2026-01-15 10:05:00', 'whatsapp', 7),
(4, 'Anual 2026', 120.00, 'cobrado', '2026-01-15', '2026-01-15 10:05:00', 'whatsapp', 8),
(5, 'Anual 2026', 120.00, 'cobrado', '2026-01-15', '2026-01-15 10:05:00', 'whatsapp', 9),
(6, 'Anual 2026', 120.00, 'cobrado', '2026-01-15', '2026-01-15 10:05:00', 'whatsapp', 10),
(8, 'Anual 2026', 120.00, 'enviado', '2026-01-15', '2026-01-15 10:07:00', 'ambos', NULL),
(9, 'Anual 2026', 120.00, 'enviado', '2026-01-15', '2026-01-15 10:07:00', 'whatsapp', NULL),
(10, 'Anual 2026', 60.00, 'pendiente', '2026-12-01', NULL, NULL, NULL),
(11, 'Anual 2026', 120.00, 'impagado', '2026-01-15', '2026-01-15 10:09:00', 'email', NULL),
(12, 'Anual 2026', 120.00, 'pendiente', '2026-12-01', NULL, NULL, NULL);
-- Número correlativo, concepto y fecha de cobro de los recibos de ejemplo
UPDATE recibos SET numero = CONCAT('R-', YEAR(fecha_emision), '-', LPAD(id, 4, '0')) WHERE numero IS NULL;
UPDATE recibos SET concepto = CONCAT('Cuota ', periodo) WHERE concepto IS NULL;
UPDATE recibos r JOIN movimientos m ON m.id = r.movimiento_id SET r.fecha_cobro = m.fecha WHERE r.estado = 'cobrado';
-- Cuota habitual de cada socio (el 10 es joven: media cuota; el 12 no tiene fijada)
UPDATE socios SET cuota = 120.00 WHERE id NOT IN (10, 12);
UPDATE socios SET cuota = 60.00 WHERE id = 10;

-- ---------- Registro de envíos (ejemplos de recibos ya enviados) ----------
INSERT INTO envios_log (tipo, recibo_id, socio_id, destinatario, canal, mensaje_enviado, estado, intentos)
SELECT 'recibo', r.id, r.socio_id, s.telefono_movil, 'whatsapp',
       CONCAT('Estimado ', s.tratamiento, ' ', SUBSTRING_INDEX(s.apellidos, ' ', 1), ', le adjuntamos el recibo de la cuota ', r.periodo, ' por importe de 120,00 €. Gracias por su colaboración.'),
       CASE r.estado WHEN 'cobrado' THEN 'leido' ELSE 'entregado' END, 1
FROM recibos r JOIN socios s ON s.id = r.socio_id
WHERE r.estado IN ('cobrado','enviado') AND r.canal_envio IN ('whatsapp','ambos');

INSERT INTO envios_log (tipo, recibo_id, socio_id, destinatario, canal, mensaje_enviado, estado, mensaje_error, intentos)
SELECT 'recibo', r.id, r.socio_id, s.email, 'email', 'Recibo de la cuota Anual 2026', 'fallido', 'Buzón de correo no disponible (dato de prueba)', 2
FROM recibos r JOIN socios s ON s.id = r.socio_id WHERE r.estado = 'impagado';

-- ---------- Informes periódicos y destinatarios ----------
INSERT INTO informes_config (id, nombre, tipo, periodicidad, activo, proxima_generacion) VALUES
  (1, 'Informe mensual de tesorería', 'tesoreria', 'mensual', 1, '2027-01-01'),
  (2, 'Listado trimestral de socios', 'socios', 'trimestral', 1, '2027-01-01'),
  (3, 'Resumen anual para la Junta Directiva', 'personalizado', 'anual', 1, '2027-01-15');

INSERT INTO informes_destinatarios (informe_id, nombre, email, telefono_movil) VALUES
  (1, 'Presidente de la Comunidad', 'presidente@example.com', '+34 600 111 001'),
  (1, 'Tesorero', 'tesorero@example.com', '+34 600 111 002'),
  (2, 'Secretaria', 'secretaria@example.com', '+34 600 111 003'),
  (3, 'Presidente de la Comunidad', 'presidente@example.com', '+34 600 111 001'),
  (3, 'Junta Directiva', 'junta@example.com', NULL);

-- ---------- Najalot (personales) y Hilulot (comunitarias) ----------
INSERT INTO aniversarios_hebreos (id, alcance, nombre, tratamiento_familiar, dia_hebreo, mes_hebreo, dias_antelacion, activo, observaciones) VALUES
  (1, 'personal', 'Moisés Benarroch', 'Sr.', 10, 'Tevet', 7, 1, 'DATO DE PRUEBA'),
  (2, 'personal', 'Raquel Serfaty', 'Sra.', 25, 'Shevat', 7, 1, 'DATO DE PRUEBA'),
  (3, 'personal', 'Salomón Pinto', 'Sr.', 5, 'Nisan', 10, 1, 'DATO DE PRUEBA'),
  (4, 'personal', 'Esther Bendayan', 'Sra.', 12, 'Av', 7, 1, 'DATO DE PRUEBA'),
  (5, 'comunitaria', 'Rabino Moisés ben Maimón (Rambam)', NULL, 20, 'Tevet', 5, 1, 'Hilula'),
  (6, 'comunitaria', 'Rabí Shimon bar Yojai', NULL, 18, 'Iyar', 5, 1, 'Hilula (Lag BaOmer)');

INSERT INTO aniversario_destinatarios (aniversario_id, socio_id, parentesco) VALUES
  (1, 1, 'hijo'), (1, 2, 'nuera'), (1, 9, 'hija'), (1, 8, 'sobrino'),
  (2, 3, 'hija'), (2, 11, 'nieta'),
  (3, 5, 'hijo'), (3, 12, 'nieto'), (3, 6, 'hija'),
  (4, 4, 'hijo'), (4, 10, 'nieto');

-- ---------- Memoria anual para la Ciudad Autónoma ----------
INSERT INTO memoria_anual (id, ejercicio, estado, fecha_envio) VALUES
  (1, 2025, 'enviada', '2026-02-27'),
  (2, 2026, 'borrador', NULL);

INSERT INTO memoria_anual_secciones (memoria_id, titulo_seccion, orden, contenido) VALUES
  (1, 'Presentación de la entidad', 1, 'La Comunidad Israelita de Ceuta es una entidad religiosa y cultural que mantiene la sinagoga y la vida comunitaria de la ciudad. (Texto de prueba)'),
  (1, 'Actividades realizadas', 2, 'Oficios de Shabat y festividades, actividades educativas y culturales abiertas a la ciudad. (Texto de prueba)'),
  (1, 'Balance económico', 3, 'Resumen de ingresos y gastos del ejercicio 2025. (Texto de prueba)'),
  (2, 'Presentación de la entidad', 1, 'Pendiente de redactar. (Texto de prueba)'),
  (2, 'Actividades realizadas', 2, 'Pendiente de redactar. (Texto de prueba)'),
  (2, 'Balance económico', 3, 'Pendiente de redactar. (Texto de prueba)');
