<?php

namespace App\Services;

/**
 * Lector mínimo de PDF, sin librerías: localiza los objetos recorriendo el archivo
 * (no depende de la tabla xref, así que sirve también para PDF con xref comprimida
 * o con actualizaciones incrementales) y entiende los flujos de objetos (ObjStm).
 *
 * Valores: ['t' => d|a|n|r|s|x|k, 'v' => ...]
 *   d diccionario (v = [nombre => valor]), a array, n nombre (sin /), r referencia (v = nº de objeto),
 *   s cadena (v = texto tal cual, con paréntesis o <>), x número (texto), k true/false/null.
 */
class PdfLector
{
    /** @var array<int, array{v: array, s: ?string}> */
    public array $obj = [];
    public ?int $raiz = null;
    private string $d;
    private int $n;

    public function __construct(string $datos)
    {
        $this->d = $datos;
        $this->n = strlen($datos);
        if (strpos(substr($datos, 0, 1024), '%PDF-') === false) {
            throw new \RuntimeException('No es un PDF.');
        }
        $this->escanear();
        $this->buscarRaiz();
    }

    // ------------------------------------------------------------------
    // Escaneo de objetos
    // ------------------------------------------------------------------

    private function escanear(): void
    {
        $d = $this->d;
        $p = 0;
        $cifrado = false;
        while (preg_match('/(?<![0-9A-Za-z])(\d{1,10})\s+(\d{1,5})\s+obj(?![A-Za-z])/', $d, $m, PREG_OFFSET_CAPTURE, $p)) {
            $num = (int) $m[1][0];
            $inicio = $m[0][1] + strlen($m[0][0]);
            $q = $inicio;
            try {
                $v = $this->valor($q);
            } catch (\Throwable $e) {
                $p = $inicio;
                continue;
            }
            $flujo = null;
            if ($v['t'] === 'd' && preg_match('/\G\s*stream(\r\n|\n|\r)/A', $d, $mm, 0, $q)) {
                $ds = $q + strlen($mm[0]);
                $len = isset($v['v']['Length']) && $v['v']['Length']['t'] === 'x' ? (int) $v['v']['Length']['v'] : -1;
                if ($len >= 0 && $ds + $len <= $this->n && preg_match('/\G\s*endstream/A', $d, $_, 0, $ds + $len)) {
                    $flujo = substr($d, $ds, $len);
                    $q = $ds + $len;
                } else {
                    $e = strpos($d, 'endstream', $ds);
                    if ($e === false) {
                        $e = $this->n;
                    }
                    $len = $e - $ds;
                    if ($len >= 2 && substr($d, $ds + $len - 2, 2) === "\r\n") {
                        $len -= 2;
                    } elseif ($len >= 1 && ($d[$ds + $len - 1] === "\n" || $d[$ds + $len - 1] === "\r")) {
                        $len -= 1;
                    }
                    $flujo = substr($d, $ds, $len);
                    $q = $e;
                }
            }
            $this->obj[$num] = ['v' => $v, 's' => $flujo];
            if ($v['t'] === 'd') {
                $tipo = $this->nombre($v['v']['Type'] ?? null);
                if ($tipo === 'ObjStm' && $flujo !== null) {
                    $this->cargarObjStm($v, $flujo);
                } elseif ($tipo === 'XRef') {
                    if (isset($v['v']['Root']) && $v['v']['Root']['t'] === 'r') {
                        $this->raiz = $v['v']['Root']['v'];
                    }
                    $cifrado = $cifrado || isset($v['v']['Encrypt']);
                }
            }
            $p = max($q, $inicio);
        }

        if (preg_match_all('/trailer\s*(?=<<)/', $d, $mt, PREG_OFFSET_CAPTURE)) {
            foreach ($mt[0] as $t) {
                $q = $t[1] + strlen($t[0]);
                try {
                    $tr = $this->valor($q);
                } catch (\Throwable $e) {
                    continue;
                }
                if ($tr['t'] === 'd') {
                    if (isset($tr['v']['Root']) && $tr['v']['Root']['t'] === 'r') {
                        $this->raiz = $tr['v']['Root']['v'];
                    }
                    $cifrado = $cifrado || isset($tr['v']['Encrypt']);
                }
            }
        }
        if ($cifrado) {
            throw new \RuntimeException('El PDF está protegido o cifrado. Imprímalo de nuevo a PDF («Guardar como PDF») sin protección.');
        }
    }

    private function buscarRaiz(): void
    {
        $ok = $this->raiz !== null && isset($this->obj[$this->raiz]) && $this->obj[$this->raiz]['v']['t'] === 'd';
        if (!$ok) {
            $this->raiz = null;
            foreach ($this->obj as $n => $o) {
                if ($o['v']['t'] === 'd' && $this->nombre($o['v']['v']['Type'] ?? null) === 'Catalog') {
                    $this->raiz = $n;
                }
            }
        }
        if ($this->raiz === null) {
            throw new \RuntimeException('No se encuentra la estructura del PDF (¿está dañado?).');
        }
    }

    private function cargarObjStm(array $dic, string $flujo): void
    {
        $datos = $this->decodificar($dic, $flujo);
        if ($datos === null) {
            return;
        }
        $nObj = (int) ($dic['v']['N']['v'] ?? 0);
        $primero = (int) ($dic['v']['First']['v'] ?? 0);
        if ($nObj <= 0 || $primero <= 0) {
            return;
        }
        $cab = [];
        $q = 0;
        $dd = $this->d;
        $this->d = $datos; // el analizador trabaja sobre $this->d
        $nn = $this->n;
        $this->n = strlen($datos);
        try {
            for ($i = 0; $i < $nObj; $i++) {
                $a = $this->valor($q);
                $b = $this->valor($q);
                $cab[] = [(int) $a['v'], (int) $b['v']];
            }
            foreach ($cab as [$num, $off]) {
                $q = $primero + $off;
                try {
                    $v = $this->valor($q);
                } catch (\Throwable $e) {
                    continue;
                }
                $this->obj[$num] = ['v' => $v, 's' => null];
            }
        } catch (\Throwable $e) {
            // flujo de objetos ilegible: se ignora
        } finally {
            $this->d = $dd;
            $this->n = $nn;
        }
    }

    /** Descomprime FlateDecode (con predictor PNG/TIFF básico). null si usa otro filtro. */
    private function decodificar(array $dic, string $flujo): ?string
    {
        $f = $dic['v']['Filter'] ?? null;
        $filtros = [];
        if ($f) {
            $f = $this->res($f);
            if ($f['t'] === 'n') {
                $filtros = [$f['v']];
            } elseif ($f['t'] === 'a') {
                foreach ($f['v'] as $x) {
                    $filtros[] = $this->nombre($x);
                }
            }
        }
        if ($filtros && $filtros !== ['FlateDecode'] && $filtros !== ['Fl']) {
            return null;
        }
        if (!$filtros) {
            return $flujo;
        }
        $r = @gzuncompress($flujo);
        if ($r === false) {
            $r = @gzinflate(substr($flujo, 2));
        }
        if ($r === false) {
            return null;
        }
        $dp = $dic['v']['DecodeParms'] ?? null;
        if ($dp) {
            $dp = $this->res($dp);
            if ($dp['t'] === 'a') {
                $dp = $this->res($dp['v'][0] ?? ['t' => 'k', 'v' => 'null']);
            }
            $pred = $dp['t'] === 'd' ? (int) ($dp['v']['Predictor']['v'] ?? 1) : 1;
            if ($pred >= 10) {
                $cols = (int) ($dp['v']['Columns']['v'] ?? 1);
                $r = self::predictorPng($r, max(1, $cols));
            }
        }
        return $r;
    }

    private static function predictorPng(string $s, int $fila): string
    {
        $out = '';
        $prev = str_repeat("\0", $fila);
        $total = strlen($s);
        for ($i = 0; $i + $fila + 1 <= $total; $i += $fila + 1) {
            $tipo = ord($s[$i]);
            $cur = substr($s, $i + 1, $fila);
            $b = array_values(unpack('C*', $cur));
            $pv = array_values(unpack('C*', $prev));
            for ($j = 0; $j < $fila; $j++) {
                $izq = $j > 0 ? $b[$j - 1] : 0;
                $arr = $pv[$j];
                $ai = $j > 0 ? $pv[$j - 1] : 0;
                switch ($tipo) {
                    case 1: $b[$j] = ($b[$j] + $izq) & 255; break;
                    case 2: $b[$j] = ($b[$j] + $arr) & 255; break;
                    case 3: $b[$j] = ($b[$j] + (($izq + $arr) >> 1)) & 255; break;
                    case 4:
                        $pa = abs($arr - $ai); $pb = abs($izq - $ai); $pc = abs($izq + $arr - 2 * $ai);
                        $pr = ($pa <= $pb && $pa <= $pc) ? $izq : ($pb <= $pc ? $arr : $ai);
                        $b[$j] = ($b[$j] + $pr) & 255;
                        break;
                }
            }
            $prev = pack('C*', ...$b);
            $out .= $prev;
        }
        return $out;
    }

    // ------------------------------------------------------------------
    // Analizador de valores
    // ------------------------------------------------------------------

    public function nombre(?array $v): ?string
    {
        if ($v === null) {
            return null;
        }
        $v = $this->res($v);
        return $v['t'] === 'n' ? $v['v'] : null;
    }

    /** Sigue referencias hasta un valor directo. */
    public function res(array $v): array
    {
        for ($i = 0; $i < 20 && $v['t'] === 'r'; $i++) {
            if (!isset($this->obj[$v['v']])) {
                return ['t' => 'k', 'v' => 'null'];
            }
            $v = $this->obj[$v['v']]['v'];
        }
        return $v;
    }

    private function saltar(int &$p): void
    {
        $d = $this->d;
        $n = $this->n;
        while ($p < $n) {
            $c = $d[$p];
            if ($c === ' ' || $c === "\n" || $c === "\r" || $c === "\t" || $c === "\f" || $c === "\0") {
                $p++;
            } elseif ($c === '%') {
                while ($p < $n && $d[$p] !== "\n" && $d[$p] !== "\r") {
                    $p++;
                }
            } else {
                break;
            }
        }
    }

    private function valor(int &$p, int $prof = 0): array
    {
        if ($prof > 60) {
            throw new \RuntimeException('Estructura demasiado profunda.');
        }
        $this->saltar($p);
        if ($p >= $this->n) {
            throw new \RuntimeException('Fin inesperado.');
        }
        $d = $this->d;
        $c = $d[$p];

        if ($c === '<' && ($d[$p + 1] ?? '') === '<') {
            $p += 2;
            $dic = [];
            while (true) {
                $this->saltar($p);
                if ($p >= $this->n) {
                    throw new \RuntimeException('Diccionario sin cerrar.');
                }
                if ($d[$p] === '>' && ($d[$p + 1] ?? '') === '>') {
                    $p += 2;
                    break;
                }
                $k = $this->valor($p, $prof + 1);
                if ($k['t'] !== 'n') {
                    throw new \RuntimeException('Clave no válida.');
                }
                $dic[$k['v']] = $this->valor($p, $prof + 1);
            }
            return ['t' => 'd', 'v' => $dic];
        }
        if ($c === '[') {
            $p++;
            $a = [];
            while (true) {
                $this->saltar($p);
                if ($p >= $this->n) {
                    throw new \RuntimeException('Array sin cerrar.');
                }
                if ($d[$p] === ']') {
                    $p++;
                    break;
                }
                $a[] = $this->valor($p, $prof + 1);
            }
            return ['t' => 'a', 'v' => $a];
        }
        if ($c === '/') {
            $p++;
            $ini = $p;
            while ($p < $this->n && strpos(" \n\r\t\f\0()<>[]{}/%", $d[$p]) === false) {
                $p++;
            }
            $nom = substr($d, $ini, $p - $ini);
            if (strpos($nom, '#') !== false) {
                $nom = preg_replace_callback('/#([0-9A-Fa-f]{2})/', fn($m) => chr(hexdec($m[1])), $nom);
            }
            return ['t' => 'n', 'v' => $nom];
        }
        if ($c === '(') {
            $ini = $p;
            $nivel = 0;
            while ($p < $this->n) {
                $x = $d[$p];
                if ($x === '\\') {
                    $p += 2;
                    continue;
                }
                if ($x === '(') {
                    $nivel++;
                } elseif ($x === ')') {
                    $nivel--;
                    if ($nivel === 0) {
                        $p++;
                        break;
                    }
                }
                $p++;
            }
            return ['t' => 's', 'v' => substr($d, $ini, $p - $ini)];
        }
        if ($c === '<') {
            $e = strpos($d, '>', $p);
            if ($e === false) {
                throw new \RuntimeException('Cadena hexadecimal sin cerrar.');
            }
            $r = substr($d, $p, $e - $p + 1);
            $p = $e + 1;
            return ['t' => 's', 'v' => $r];
        }
        // Número, referencia o palabra clave
        if (!preg_match('/\G[^\s\[\]<>()\/%{}]+/A', $d, $m, 0, $p)) {
            throw new \RuntimeException('Carácter inesperado en el PDF.');
        }
        $tok = $m[0];
        if (ctype_digit($tok) && preg_match('/\G\s+(\d+)\s+R(?![A-Za-z0-9])/A', $d, $mr, 0, $p + strlen($tok))) {
            $p += strlen($tok) + strlen($mr[0]);
            return ['t' => 'r', 'v' => (int) $tok];
        }
        $p += strlen($tok);
        if ($tok === 'true' || $tok === 'false' || $tok === 'null') {
            return ['t' => 'k', 'v' => $tok];
        }
        if (preg_match('/^[+-]?(\d+\.?\d*|\.\d+)$/', $tok)) {
            return ['t' => 'x', 'v' => $tok];
        }
        throw new \RuntimeException('Elemento no reconocido en el PDF.');
    }

    // ------------------------------------------------------------------
    // Páginas
    // ------------------------------------------------------------------

    /**
     * Hojas del árbol de páginas, con los atributos heredables ya resueltos.
     * @return array<int, array{dic: array, her: array}>
     */
    public function paginas(int $max = 3000): array
    {
        $raiz = $this->obj[$this->raiz]['v'];
        if (!isset($raiz['v']['Pages'])) {
            throw new \RuntimeException('El PDF no tiene páginas.');
        }
        $out = [];
        $vistos = [];
        $this->recorrer($raiz['v']['Pages'], [], $out, $vistos, 0, $max);
        if (!$out) {
            throw new \RuntimeException('El PDF no tiene páginas legibles.');
        }
        return $out;
    }

    private function recorrer(array $nodoV, array $her, array &$out, array &$vistos, int $prof, int $max): void
    {
        if ($prof > 40 || count($out) > $max) {
            return;
        }
        if ($nodoV['t'] === 'r') {
            if (isset($vistos[$nodoV['v']])) {
                return;
            }
            $vistos[$nodoV['v']] = true;
        }
        $nodo = $this->res($nodoV);
        if ($nodo['t'] !== 'd') {
            return;
        }
        foreach (['Resources', 'MediaBox', 'CropBox', 'Rotate'] as $k) {
            if (isset($nodo['v'][$k])) {
                $her[$k] = $nodo['v'][$k];
            }
        }
        $tipo = $this->nombre($nodo['v']['Type'] ?? null);
        if (isset($nodo['v']['Kids']) && $tipo !== 'Page') {
            $kids = $this->res($nodo['v']['Kids']);
            if ($kids['t'] === 'a') {
                foreach ($kids['v'] as $k) {
                    $this->recorrer($k, $her, $out, $vistos, $prof + 1, $max);
                }
            }
            return;
        }
        $out[] = ['dic' => $nodo, 'her' => $her];
    }
}
