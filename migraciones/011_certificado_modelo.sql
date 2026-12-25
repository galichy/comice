-- Certificado de aportaciones según el modelo oficial de la Comunidad:
-- domicilio de la entidad y texto de las declaraciones (Ley 24/1992, Ley 30/1994, R.D. 765/1995).
ALTER TABLE config_comunidad ADD COLUMN certificado_domicilio VARCHAR(200) NULL AFTER certificado_cargo;

UPDATE config_comunidad SET
  sepa_cif = COALESCE(sepa_cif, 'R1100026B'),
  certificado_firmante = COALESCE(certificado_firmante, 'Jose Bentolila Alfon'),
  certificado_cargo = COALESCE(certificado_cargo, 'Presidente'),
  certificado_domicilio = COALESCE(certificado_domicilio, 'calle Sargento Coriat nº 8'),
  certificado_texto_legal = COALESCE(certificado_texto_legal,
'Primero.- Que la citada Comunidad es miembro de la Federación de Comunidades Judías de España (FCJE), inscrita en el Registro antes citado con el Nº 84 y destinataria de los beneficios indicados en el Acuerdo de Cooperación del Estado Español y la citada Federación, aprobados por Ley 24/1992 de 10 de Noviembre (BOE Nº 272 de 12 de Noviembre).

Segundo.- Que esta Comunidad se encuentra incluida entre las reguladas en la Sección 1ª del Capítulo 1 de la Ley 30/1994, en virtud de lo establecido en las disposiciones adicionales 5ª (apartado 1) y 6ª.

Tercero.- Que los donativos que seguidamente se especifican han sido destinados por la entidad donataria al cumplimiento de sus finalidades religiosas, las cuales, en virtud de lo establecido en el apartado 1 de la disposición adicional segunda del R.D. 765/1995, son consideradas análogas a las que se mencionan en el artículo 42.1.a de la Ley 30/1994.')
WHERE id = 1;
