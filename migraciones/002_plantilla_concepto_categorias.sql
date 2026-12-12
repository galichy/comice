-- =====================================================================
-- Migración: plantillas de concepto para categorías de movimiento
-- Ejecutar UNA VEZ sobre una base de datos que ya tenga el esquema
-- original (no borra ni toca socios, bancos, cajas ni movimientos ya
-- existentes, solo añade una columna nueva y la rellena para las
-- categorías de ejemplo).
-- =====================================================================

ALTER TABLE categorias_movimiento
  ADD COLUMN plantilla_concepto VARCHAR(255) NULL AFTER tipo;

-- Rellenar plantilla para las categorías de ejemplo que ya existían
-- (si has cambiado sus nombres, ajusta el WHERE de cada UPDATE)
UPDATE categorias_movimiento SET plantilla_concepto = 'Cuota de '        WHERE nombre = 'Cuota socio';
UPDATE categorias_movimiento SET plantilla_concepto = 'Donativo de '     WHERE nombre = 'Donativo';
UPDATE categorias_movimiento SET plantilla_concepto = 'Suministros - '   WHERE nombre = 'Suministros';
UPDATE categorias_movimiento SET plantilla_concepto = 'Mantenimiento - ' WHERE nombre = 'Mantenimiento';
