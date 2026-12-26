<?php

namespace App\Services;

/**
 * Une varios PDF en uno solo (sin librerías externas), escribiendo directamente a un archivo
 * temporal para no acumular el resultado en memoria. Añade marcadores (índice del visor de PDF).
 *
 *   $u = new PdfUnir();
 *   $primera = $u->anadir($bytes, 'Marcador');   // nº de página (1-based) donde empieza
 *   $u->terminar($ruta, 'Título');
 */
class PdfUnir
{
    private $fh;
    private int $pos = 0;
    private int $sig = 4;               // 1 catálogo, 2 páginas, 3 marcadores
    private array $offsets = [];
    private array $paginas = [];        // nº de objeto de cada página
    private array $marcadores = [];     // [titulo, nº de objeto de su primera página]
    private bool $cerrado = false;

    public function __construct(string $rutaTemporal)
    {
        $this->fh = fopen($rutaTemporal, 'wb');
        if (!$this->fh) {
            throw new \RuntimeException('No se pudo crear el archivo temporal.');
        }
        $this->escribir("%PDF-1.7\n%\xE2\xE3\xCF\xD3\n");
    }

    /** Número de páginas de un PDF (lanza RuntimeException si no se puede leer). */
    public static function contarPaginas(string $bytes): int
    {
        return count((new PdfLector($bytes))->paginas());
    }

    public function totalPaginas(): int
    {
        return count($this->paginas);
    }

    /** Añade todas las páginas de $bytes. Devuelve el nº de la primera página añadida (1-based). */
    public function anadir(string $bytes, ?string $marcador = null): int
    {
        $l = new PdfLector($bytes);
        $paginas = $l->paginas();
        $primera = count($this->paginas) + 1;
        $mapa = [];
        $cola = [];

        foreach ($paginas as $pg) {
            $numPag = $this->sig++;
            $this->paginas[] = $numPag;

            $nuevo = ['Type' => ['t' => 'n', 'v' => 'Page'], 'Parent' => ['t' => 'r', 'v' => -2]];
            foreach (['MediaBox', 'CropBox', 'Rotate', 'Resources', 'UserUnit', 'Group'] as $k) {
                $v = $pg['dic']['v'][$k] ?? $pg['her'][$k] ?? null;
                if ($v !== null) {
                    $nuevo[$k] = $v;
                }
            }
            if (!isset($nuevo['MediaBox'])) {
                $nuevo['MediaBox'] = ['t' => 'a', 'v' => array_map(fn($x) => ['t' => 'x', 'v' => (string) $x], [0, 0, 595, 842])];
            }
            if (!isset($nuevo['Resources'])) {
                $nuevo['Resources'] = ['t' => 'd', 'v' => []];
            }
            if (isset($pg['dic']['v']['Contents'])) {
                $nuevo['Contents'] = $pg['dic']['v']['Contents'];
            }
            $anot = $this->anotacionesVisibles($l, $pg['dic']['v']['Annots'] ?? null);
            if ($anot) {
                $nuevo['Annots'] = ['t' => 'a', 'v' => $anot];
            }

            $this->escribirObjeto($numPag, $this->ser(['t' => 'd', 'v' => $nuevo], $l, $mapa, $cola));
            $this->vaciarCola($l, $mapa, $cola);
        }
        if ($marcador !== null) {
            $this->marcadores[] = [$marcador, $this->paginas[$primera - 1]];
        }
        return $primera;
    }

    /** Conserva sellos y firmas visibles (anotaciones con apariencia); descarta enlaces y comentarios emergentes. */
    private function anotacionesVisibles(PdfLector $l, ?array $anots): array
    {
        if (!$anots) {
            return [];
        }
        $anots = $l->res($anots);
        if ($anots['t'] !== 'a') {
            return [];
        }
        $out = [];
        foreach ($anots['v'] as $a) {
            $d = $l->res($a);
            if ($d['t'] !== 'd' || !isset($d['v']['AP'])) {
                continue;
            }
            $sub = $l->nombre($d['v']['Subtype'] ?? null);
            if (in_array($sub, ['Link', 'Popup'], true)) {
                continue;
            }
            foreach (['Parent', 'P', 'A', 'AA', 'Dest', 'Popup', 'IRT', 'StructParent', 'Next', 'Prev'] as $k) {
                unset($d['v'][$k]);
            }
            $out[] = $d;
        }
        return $out;
    }

    private function vaciarCola(PdfLector $l, array &$mapa, array &$cola): void
    {
        while ($cola) {
            $viejo = array_shift($cola);
            $nuevo = $mapa[$viejo];
            $o = $l->obj[$viejo];
            $v = $o['v'];
            if ($o['s'] !== null && $v['t'] === 'd') {
                $dic = $v['v'];
                unset($dic['Length']);
                $cab = $this->ser(['t' => 'd', 'v' => $dic], $l, $mapa, $cola);
                $cab = substr($cab, 0, -2) . '/Length ' . strlen($o['s']) . ' >>';
                $this->escribirObjeto($nuevo, $cab . "\nstream\n" . $o['s'] . "\nendstream");
            } else {
                $this->escribirObjeto($nuevo, $this->ser($v, $l, $mapa, $cola));
            }
        }
    }

    /** Serializa un valor, renumerando las referencias (las nuevas se añaden a la cola). */
    private function ser(array $v, PdfLector $l, array &$mapa, array &$cola): string
    {
        switch ($v['t']) {
            case 'd':
                $s = '<<';
                foreach ($v['v'] as $k => $x) {
                    if ($x['t'] === 'r' && $x['v'] === -2) {
                        $s .= '/' . self::nom($k) . ' 2 0 R';
                        continue;
                    }
                    $s .= '/' . self::nom($k) . ' ' . $this->ser($x, $l, $mapa, $cola);
                }
                return $s . '>>';
            case 'a':
                $partes = [];
                foreach ($v['v'] as $x) {
                    $partes[] = $this->ser($x, $l, $mapa, $cola);
                }
                return '[' . implode(' ', $partes) . ']';
            case 'n':
                return '/' . self::nom($v['v']);
            case 'r':
                $o = $v['v'];
                if (!isset($l->obj[$o])) {
                    return 'null';
                }
                if (!isset($mapa[$o])) {
                    $mapa[$o] = $this->sig++;
                    $cola[] = $o;
                }
                return $mapa[$o] . ' 0 R';
            default:
                return (string) $v['v'];
        }
    }

    private static function nom(string $n): string
    {
        return preg_replace_callback('/[^A-Za-z0-9_.+-]/', fn($m) => sprintf('#%02X', ord($m[0])), $n);
    }

    private function escribir(string $s): void
    {
        fwrite($this->fh, $s);
        $this->pos += strlen($s);
    }

    private function escribirObjeto(int $num, string $cuerpo): void
    {
        $this->offsets[$num] = $this->pos;
        $this->escribir("$num 0 obj\n$cuerpo\nendobj\n");
    }

    private static function utf16(string $t): string
    {
        return '<FEFF' . strtoupper(bin2hex(mb_convert_encoding($t, 'UTF-16BE', 'UTF-8'))) . '>';
    }

    public function terminar(string $titulo): void
    {
        $n = count($this->paginas);
        $kids = implode(' ', array_map(fn($x) => "$x 0 R", $this->paginas));
        $this->escribirObjeto(2, "<< /Type /Pages /Kids [$kids] /Count $n >>");

        $catalogo = '<< /Type /Catalog /Pages 2 0 R';
        if ($this->marcadores) {
            $m = count($this->marcadores);
            $base = $this->sig;           // nº del primer marcador
            $this->sig += $m;
            $this->escribirObjeto(3, "<< /Type /Outlines /First $base 0 R /Last " . ($base + $m - 1) . " 0 R /Count $m >>");
            foreach ($this->marcadores as $i => [$tit, $pag]) {
                $o = "<< /Title " . self::utf16($tit) . " /Parent 3 0 R /Dest [$pag 0 R /Fit]";
                if ($i > 0) {
                    $o .= ' /Prev ' . ($base + $i - 1) . ' 0 R';
                }
                if ($i < $m - 1) {
                    $o .= ' /Next ' . ($base + $i + 1) . ' 0 R';
                }
                $this->escribirObjeto($base + $i, $o . ' >>');
            }
            $catalogo .= ' /Outlines 3 0 R /PageMode /UseOutlines';
        } else {
            $this->escribirObjeto(3, '<< /Type /Outlines /Count 0 >>');
        }
        $this->escribirObjeto(1, $catalogo . ' >>');

        $info = $this->sig++;
        $this->escribirObjeto($info, '<< /Title ' . self::utf16($titulo) . ' /Producer (Comunidad Israelita de Ceuta) /CreationDate (D:' . date('YmdHis') . ') >>');

        $max = $this->sig - 1;
        $xref = $this->pos;
        $s = "xref\n0 " . ($max + 1) . "\n0000000000 65535 f \n";
        for ($i = 1; $i <= $max; $i++) {
            $s .= isset($this->offsets[$i]) ? sprintf("%010d 00000 n \n", $this->offsets[$i]) : "0000000000 65535 f \n";
        }
        $s .= "trailer\n<< /Size " . ($max + 1) . " /Root 1 0 R /Info $info 0 R >>\nstartxref\n$xref\n%%EOF\n";
        $this->escribir($s);
        fclose($this->fh);
        $this->cerrado = true;
    }

    public function __destruct()
    {
        if (!$this->cerrado && is_resource($this->fh)) {
            fclose($this->fh);
        }
    }
}
