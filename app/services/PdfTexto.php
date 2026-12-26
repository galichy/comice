<?php

namespace App\Services;

/** Generador mínimo de PDF de texto (A4, Helvetica, varias páginas, logotipo JPEG opcional) sin librerías externas. */
class PdfTexto
{
    public const ANCHO = 595;
    public const ALTO = 842;
    private array $paginas = [];
    private string $c = '';
    private ?array $logo = null;
    public float $y = 0;
    /** Familia tipográfica: 'H' = Helvetica, 'T' = Times. */
    public string $familia = 'H';
    /** Pie «Página X de N» en cada página (se desactiva cuando el PDF se une a otros). */
    public bool $pie = true;

    public function __construct(?array $logoJpeg = null)
    {
        $this->logo = $logoJpeg;
        $this->nuevaPagina();
    }

    public function nuevaPagina(): void
    {
        if ($this->c !== '') {
            $this->paginas[] = $this->c;
        }
        $this->c = '';
        $this->y = self::ALTO - 56;
    }

    private static function cp(string $t): string
    {
        $r = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $t);
        return str_replace(['\\', '(', ')', "\r", "\n"], ['\\\\', '\\(', '\\)', ' ', ' '], $r === false ? $t : $r);
    }

    public static function ancho(string $t, float $tam, bool $neg = false): float
    {
        return mb_strlen($t) * $tam * ($neg ? 0.57 : 0.53);
    }

    private function factor(bool $neg): float
    {
        return $this->familia === 'T' ? ($neg ? 0.49 : 0.45) : ($neg ? 0.57 : 0.53);
    }

    public function texto(float $x, float $y, string $t, float $tam = 11, bool $neg = false, array $rgb = [0.1, 0.1, 0.2]): void
    {
        $f = $this->familia === 'T' ? ($neg ? 'F4' : 'F3') : ($neg ? 'F2' : 'F1');
        $this->c .= sprintf("BT /%s %.1f Tf %.3f %.3f %.3f rg %.1f %.1f Td (%s) Tj ET\n", $f, $tam, $rgb[0], $rgb[1], $rgb[2], $x, $y, self::cp($t));
    }

    public function textoDerecha(float $xDer, float $y, string $t, float $tam = 11, bool $neg = false, array $rgb = [0.1, 0.1, 0.2]): void
    {
        $this->texto($xDer - mb_strlen($t) * $tam * $this->factor($neg), $y, $t, $tam, $neg, $rgb);
    }

    public function linea(float $x1, float $y1, float $x2, float $y2, array $rgb = [0.8, 0.82, 0.88], float $g = 0.7): void
    {
        $this->c .= sprintf("%.3f %.3f %.3f RG %.2f w %.1f %.1f m %.1f %.1f l S\n", $rgb[0], $rgb[1], $rgb[2], $g, $x1, $y1, $x2, $y2);
    }

    public function logo(float $x, float $y, float $alto): float
    {
        if (!$this->logo) {
            return 0;
        }
        $ancho = $alto * $this->logo['w'] / $this->logo['h'];
        $this->c .= sprintf("q %.1f 0 0 %.1f %.1f %.1f cm /Im1 Do Q\n", $ancho, $alto, $x, $y);
        return $ancho;
    }

    /** Logotipo muy tenue centrado, como marca de agua (se dibuja antes del texto de la página). */
    public function marcaAgua(float $centroX, float $centroY, float $alto, float $opacidad = 0.12): void
    {
        if (!$this->logo) {
            return;
        }
        $ancho = $alto * $this->logo['w'] / $this->logo['h'];
        $this->c .= sprintf("q /GS1 gs %.1f 0 0 %.1f %.1f %.1f cm /Im1 Do Q\n", $ancho, $alto, $centroX - $ancho / 2, $centroY - $alto / 2);
        $this->opacidad = $opacidad;
    }

    private float $opacidad = 0.12;

    /** Párrafo con salto de línea automático; pasa de página si hace falta. Devuelve la nueva y. */
    public function parrafo(string $t, float $x, float $ancho, float $tam = 11, bool $neg = false, float $interlineado = 1.45, array $rgb = [0.1, 0.1, 0.2]): float
    {
        $max = max(10, (int) floor($ancho / ($tam * $this->factor($neg))));
        foreach (preg_split('/\R/u', $t) as $bloque) {
            $lineas = $bloque === '' ? [''] : explode("\n", wordwrap($bloque, $max, "\n", true));
            foreach ($lineas as $l) {
                if ($this->y < 90) {
                    $this->nuevaPagina();
                }
                $this->texto($x, $this->y, $l, $tam, $neg, $rgb);
                $this->y -= $tam * $interlineado;
            }
        }
        return $this->y;
    }

    public function build(): string
    {
        if ($this->c !== '') {
            $this->paginas[] = $this->c;
            $this->c = '';
        }
        $objs = [1 => '<< /Type /Catalog /Pages 2 0 R >>'];
        $n = count($this->paginas);
        $kids = [];
        $objs[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objs[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
        $objs[6] = '<< /Type /Font /Subtype /Type1 /BaseFont /Times-Roman /Encoding /WinAnsiEncoding >>';
        $objs[7] = '<< /Type /Font /Subtype /Type1 /BaseFont /Times-Bold /Encoding /WinAnsiEncoding >>';
        $objs[8] = sprintf('<< /Type /ExtGState /ca %.2f /CA %.2f >>', $this->opacidad, $this->opacidad);
        $siguiente = 9;
        $imgRef = '';
        $objs[5] = '<< >>';
        if ($this->logo) {
            $objs[5] = sprintf("<< /Type /XObject /Subtype /Image /Width %d /Height %d /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length %d >>\nstream\n%s\nendstream",
                $this->logo['w'], $this->logo['h'], strlen($this->logo['datos']), $this->logo['datos']);
            $imgRef = ' /XObject << /Im1 5 0 R >>';
        }
        foreach ($this->paginas as $i => $contenido) {
            $pagObj = $siguiente++;
            $conObj = $siguiente++;
            $kids[] = "$pagObj 0 R";
            $pie = sprintf("BT /F1 8 Tf 0.5 0.52 0.58 rg 56 36 Td (%s) Tj ET\n", self::cp('Página ' . ($i + 1) . ' de ' . $n));
            if ($this->pie) {
                $contenido .= $pie;
            }
            $objs[$pagObj] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 3 0 R /F2 4 0 R /F3 6 0 R /F4 7 0 R >> /ExtGState << /GS1 8 0 R >>' . $imgRef . " >> /Contents $conObj 0 R >>";
            $objs[$conObj] = '<< /Length ' . strlen($contenido) . " >>\nstream\n$contenido\nendstream";
        }
        $objs[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . $n . ' >>';
        ksort($objs);

        $pdf = "%PDF-1.4\n";
        $pos = [];
        foreach ($objs as $k => $o) {
            $pos[$k] = strlen($pdf);
            $pdf .= "$k 0 obj\n$o\nendobj\n";
        }
        $xref = strlen($pdf);
        $max = max(array_keys($objs));
        $pdf .= "xref\n0 " . ($max + 1) . "\n0000000000 65535 f \n";
        for ($i = 1; $i <= $max; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $pos[$i]);
        }
        return $pdf . "trailer\n<< /Size " . ($max + 1) . " /Root 1 0 R >>\nstartxref\n$xref\n%%EOF\n";
    }
}
