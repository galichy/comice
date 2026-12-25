-- Catálogo de conceptos para los recibos (se ofrecen como sugerencias al generar recibos).
CREATE TABLE IF NOT EXISTS conceptos_recibo (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(150) NOT NULL UNIQUE
) ENGINE=InnoDB;

INSERT IGNORE INTO conceptos_recibo (nombre) VALUES
('Aperitivo Succot'),('Certificado de Judeidad'),('Cuota anual hebrá'),('Donativo'),('Guelila'),
('Inscrip. Najalot - Calendario'),('Jamishi'),('Kipur'),('Lulav'),('Maftir'),('Mare haketab'),('Mashlim'),
('Mishmará b. Yaakov'),('Necesitados'),('P. ejal c. nidre arvit'),('P. ejal l. mizmor'),('Pesah'),
('Petijat ejal nehila'),('Ptija hejal minja'),('Ptijat hejal musaf'),('Revihi'),('Rosh Hashana'),
('Rosh Hashana 1er día'),('Rosh Hashana 2º día'),('Sefer'),('Sefer rishon'),('Sefer sheni'),('Seuda Shabat'),
('Shajarit ptijal ejal'),('Shavuot'),('Shishi'),('Shlishli'),('Shlishli - maftir h. yona'),('Simja Torah'),
('Sucot 1ª'),('Sucot 2ª'),('Suscripción Yom Kipur');
