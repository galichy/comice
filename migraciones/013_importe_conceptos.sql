-- Importe por defecto de cada concepto de recibo (0 = sin importe fijo).
ALTER TABLE conceptos_recibo ADD COLUMN importe DECIMAL(10,2) NOT NULL DEFAULT 0;
