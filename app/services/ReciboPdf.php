<?php

namespace App\Services;

/**
 * Genera el PDF de un recibo (A4, ocupa la mitad superior) sin librerías externas.
 * Texto con Helvetica (WinAnsi) y el logotipo incrustado como JPEG.
 */
class ReciboPdf
{
    private static function cp1252(string $t): string
    {
        $r = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $t);
        return $r === false ? $t : $r;
    }

    private static function esc(string $t): string
    {
        return str_replace(['\\', '(', ')', "\r", "\n"], ['\\\\', '\\(', '\\)', ' ', ' '], self::cp1252($t));
    }

    /** Anchura aproximada (pt) de un texto Helvetica; suficiente para recortar y alinear. */
    private static function ancho(string $t, float $tam, bool $negrita = false): float
    {
        return mb_strlen($t) * $tam * ($negrita ? 0.56 : 0.52);
    }

    private static function recortar(string $t, float $maxAncho, float $tam): string
    {
        if (self::ancho($t, $tam) <= $maxAncho) {
            return $t;
        }
        $max = max(1, (int) floor($maxAncho / ($tam * 0.52)) - 1);
        return rtrim(mb_substr($t, 0, $max)) . '...';
    }

    public static function logoJpeg(string $ruta): ?array
    {
        if (!is_file($ruta) || !function_exists('imagecreatefrompng')) {
            return null;
        }
        $src = @imagecreatefrompng($ruta);
        if (!$src) {
            return null;
        }
        $w = imagesx($src);
        $h = imagesy($src);
        $lienzo = imagecreatetruecolor($w, $h);
        imagefill($lienzo, 0, 0, imagecolorallocate($lienzo, 255, 255, 255));
        imagecopy($lienzo, $src, 0, 0, 0, 0, $w, $h);
        ob_start();
        imagejpeg($lienzo, null, 85);
        $datos = ob_get_clean();
        return ['datos' => $datos, 'w' => $w, 'h' => $h];
    }

    /**
     * @param array  $r      fila de Recibo::buscarPorId
     * @param string $nombre nombre de la entidad
     * @param string $logo   ruta del logotipo PNG
     * @param array  $plazos filas de ReciboPlazo::deRecibo (se detallan en la mitad inferior)
     */
    public static function generar(array $r, string $nombre, string $logo, array $plazos = []): string
    {
        $eur = number_format((float) $r['importe'], 2, ',', '.') . ' EUR';
        $fecha = fn($f) => $f ? date('d/m/Y', strtotime($f)) : '';
        $estados = ['pendiente' => 'PENDIENTE DE COBRO', 'enviado' => 'PENDIENTE DE COBRO', 'impagado' => 'IMPAGADO',
                    'cobrado' => 'COBRADO', 'anulado' => 'ANULADO'];
        $estado = $estados[$r['estado']] ?? strtoupper($r['estado']);

        if ($estado === 'PENDIENTE DE COBRO' && array_filter(array_column($plazos, 'fecha_cobro'))) {
            $estado = 'COBRADO EN PARTE';
        }

        $c = '';                       // contenido de la página
        $texto = function (float $x, float $y, string $t, float $tam = 11, bool $neg = false, array $rgb = [0.1, 0.1, 0.2]) use (&$c) {
            $c .= sprintf("BT /%s %.1f Tf %.3f %.3f %.3f rg %.1f %.1f Td (%s) Tj ET\n",
                $neg ? 'F2' : 'F1', $tam, $rgb[0], $rgb[1], $rgb[2], $x, $y, self::esc($t));
        };
        $linea = function (float $x1, float $y1, float $x2, float $y2, array $rgb = [0.8, 0.82, 0.88], float $g = 0.7) use (&$c) {
            $c .= sprintf("%.3f %.3f %.3f RG %.2f w %.1f %.1f m %.1f %.1f l S\n", $rgb[0], $rgb[1], $rgb[2], $g, $x1, $y1, $x2, $y2);
        };

        // Página A4: 595 x 842. Recibo en la parte superior.
        $izq = 50;
        $der = 545;
        $y = 790;
        $l = self::logoJpeg($logo);
        $xTitulo = $izq;
        if ($l) {
            $alto = 54;
            $anch = $alto * $l['w'] / $l['h'];
            $c .= sprintf("q %.1f 0 0 %.1f %.1f %.1f cm /Im1 Do Q\n", $anch, $alto, $izq, $y - $alto + 14);
            $xTitulo = $izq + $anch + 14;
        }
        $texto($xTitulo, $y, self::recortar($nombre, 330, 14), 14, true, [0.05, 0.16, 0.36]);
        $texto($xTitulo, $y - 18, 'Recibo de cuota', 10.5, false, [0.35, 0.38, 0.45]);

        // Caja con número a la derecha
        $texto($der - 120, $y, 'RECIBO Nº', 8.5, true, [0.45, 0.48, 0.55]);
        $texto($der - 120, $y - 16, $r['numero'] ?? ('#' . $r['id']), 15, true, [0.05, 0.16, 0.36]);

        $linea($izq, $y - 50, $der, $y - 50, [0.78, 0.62, 0.2], 1.4);

        $fila = function (float $yy, string $etq, string $val, bool $grande = false) use ($texto, $izq) {
            $texto($izq, $yy, mb_strtoupper($etq), 8, true, [0.45, 0.48, 0.55]);
            $texto($izq + 120, $yy - 1, $val, $grande ? 15 : 11.5, $grande);
        };
        $yy = $y - 84;
        $socio = trim($r['socio_apellidos'] . ', ' . $r['socio_nombre']);
        $fila($yy, 'Socio', self::recortar($socio, 360, 11.5));
        $yy -= 26;
        if (!empty($r['numero_socio'])) {
            $fila($yy, 'Nº de orden', (string) $r['numero_socio']);
            $yy -= 26;
        }
        $fila($yy, 'Concepto', self::recortar((string) ($r['concepto'] ?: $r['periodo']), 360, 11.5));
        $yy -= 26;
        $fila($yy, 'Periodo', (string) $r['periodo']);
        $yy -= 26;
        $fila($yy, 'Fecha de emisión', $fecha($r['fecha_emision']));
        $yy -= 26;
        if ($r['estado'] === 'cobrado' && $r['fecha_cobro']) {
            $fila($yy, 'Fecha de cobro', $fecha($r['fecha_cobro']));
            $yy -= 26;
        }
        $linea($izq, $yy + 8, $der, $yy + 8);
        $yy -= 26;
        $fila($yy, 'Importe', $eur, true);
        $yy -= 40;

        // Sello de estado
        $col = $r['estado'] === 'cobrado' ? [0.06, 0.45, 0.28] : (in_array($r['estado'], ['impagado', 'anulado'], true) ? [0.7, 0.15, 0.1] : [0.6, 0.4, 0.05]);
        $c .= sprintf("%.3f %.3f %.3f RG 1.5 w %.1f %.1f %.1f 26 re S\n", $col[0], $col[1], $col[2], $izq, $yy - 8, mb_strlen($estado) * 12 * 0.72 + 24);
        $texto($izq + 12, $yy + 1, $estado, 12, true, $col);

        if (!empty($r['observaciones'])) {
            $texto($izq, $yy - 40, self::recortar('Observaciones: ' . $r['observaciones'], 495, 9.5), 9.5, false, [0.35, 0.38, 0.45]);
        }
        $linea($izq, 440, $der, 440, [0.85, 0.87, 0.92], 0.5);
        $texto($izq, 426, 'Documento generado el ' . date('d/m/Y') . ' · ' . $nombre, 8, false, [0.5, 0.52, 0.58]);

        if ($plazos) {
            $texto($izq, 396, 'Forma de pago', 12, true, [0.05, 0.16, 0.36]);
            $cols = [$izq, $izq + 30, $izq + 120, $izq + 215, $izq + 330];
            foreach (['Nº', 'VENCIMIENTO', 'IMPORTE', 'FORMA DE PAGO', 'SITUACIÓN'] as $i => $t) {
                $texto($cols[$i], 378, $t, 8, true, [0.45, 0.48, 0.55]);
            }
            $linea($izq, 372, $der, 372);
            foreach (array_values($plazos) as $i => $p) {
                $yp = 359 - $i * 13.5;
                $texto($cols[0], $yp, (string) ($i + 1), 9.5);
                $texto($cols[1], $yp, $fecha($p['vencimiento']), 9.5);
                $texto($cols[2], $yp, number_format((float) $p['importe'], 2, ',', '.') . ' EUR', 9.5);
                $texto($cols[3], $yp, \App\Models\ReciboPlazo::FORMAS[$p['forma_pago']] ?? $p['forma_pago'], 9.5);
                $texto($cols[4], $yp, $p['fecha_cobro'] ? 'Cobrado el ' . $fecha($p['fecha_cobro']) : 'Pendiente', 9.5, false,
                    $p['fecha_cobro'] ? [0.06, 0.45, 0.28] : [0.6, 0.4, 0.05]);
            }
        }

        // ---- Estructura PDF ----
        $objs = [];
        $objs[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objs[2] = '<< /Type /Pages /Kids [3 0 R] /Count 1 >>';
        $recursos = '/Font << /F1 5 0 R /F2 6 0 R >>' . ($l ? ' /XObject << /Im1 7 0 R >>' : '');
        $objs[3] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << $recursos >> /Contents 4 0 R >>";
        $objs[4] = "<< /Length " . strlen($c) . " >>\nstream\n$c\nendstream";
        $objs[5] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objs[6] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
        if ($l) {
            $objs[7] = sprintf("<< /Type /XObject /Subtype /Image /Width %d /Height %d /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length %d >>\nstream\n%s\nendstream",
                $l['w'], $l['h'], strlen($l['datos']), $l['datos']);
        }

        $pdf = "%PDF-1.4\n";
        $pos = [];
        foreach ($objs as $n => $o) {
            $pos[$n] = strlen($pdf);
            $pdf .= "$n 0 obj\n$o\nendobj\n";
        }
        $xref = strlen($pdf);
        $max = max(array_keys($objs));
        $pdf .= "xref\n0 " . ($max + 1) . "\n0000000000 65535 f \n";
        for ($i = 1; $i <= $max; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $pos[$i]);
        }
        $pdf .= "trailer\n<< /Size " . ($max + 1) . " /Root 1 0 R >>\nstartxref\n$xref\n%%EOF\n";
        return $pdf;
    }
}
