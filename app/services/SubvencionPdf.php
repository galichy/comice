<?php

namespace App\Services;

/**
 * Portada e índice del documento de justificación de una subvención.
 * Cada fila: partida, explicacion, fecha_gasto (Y-m-d), importe_gasto, importe_subvencionable,
 * paginas (nº de páginas del justificante) y, al generar, pag_ini / pag_fin dentro del PDF final.
 */
class SubvencionPdf
{
    private const MESES = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
    private const AZUL = [0.05, 0.16, 0.36];
    private const GRIS = [0.4, 0.43, 0.5];
    private const Y_INI = 790;
    private const Y_FIN = 70;

    public static function eur(float $v): string
    {
        return number_format($v, 2, ',', '.') . ' €';
    }

    /** Parte el texto en líneas de como mucho $max caracteres (máx. $lineas; recorta con «…»). */
    public static function lineas(string $t, int $max, int $lineas = 99): array
    {
        $t = trim(preg_replace('/\s+/u', ' ', $t));
        if ($t === '') {
            return [''];
        }
        $out = [];
        $act = '';
        foreach (explode(' ', $t) as $w) {
            while (mb_strlen($w) > $max) {
                if ($act !== '') {
                    $out[] = $act;
                    $act = '';
                }
                $out[] = mb_substr($w, 0, $max);
                $w = mb_substr($w, $max);
            }
            if ($act === '') {
                $act = $w;
            } elseif (mb_strlen($act) + 1 + mb_strlen($w) <= $max) {
                $act .= ' ' . $w;
            } else {
                $out[] = $act;
                $act = $w;
            }
        }
        if ($act !== '') {
            $out[] = $act;
        }
        if (count($out) > $lineas) {
            $out = array_slice($out, 0, $lineas);
            $out[$lineas - 1] = rtrim(mb_substr($out[$lineas - 1], 0, max(1, $max - 1))) . '…';
        }
        return $out;
    }

    private static function alturaFila(array $f): array
    {
        $tit = self::lineas($f['partida'], 36);
        $exp = trim((string) $f['explicacion']) !== '' ? self::lineas($f['explicacion'], 46, 2) : [];
        return [$tit, $exp, 6 + count($tit) * 11.5 + count($exp) * 9.5];
    }

    /** Reparte las filas en páginas de índice. @return array<int, array> filas por página */
    private static function distribuir(array $filas): array
    {
        $paginas = [[]];
        $y = self::Y_INI - 62;          // hueco para título y cabecera de tabla
        foreach ($filas as $f) {
            $h = self::alturaFila($f)[2];
            if ($y - $h < self::Y_FIN && $paginas[count($paginas) - 1]) {
                $paginas[] = [];
                $y = self::Y_INI - 62;
            }
            $paginas[count($paginas) - 1][] = $f;
            $y -= $h;
        }
        return $paginas;
    }

    /** Páginas que ocupan portada + índice (los justificantes empiezan en la siguiente). */
    public static function paginasPrevias(array $filas): int
    {
        return 1 + count(self::distribuir($filas));
    }

    /**
     * @param array $d ['entidad','cif','domicilio','titulo','anio','concedente','logo','fecha'(texto)]
     */
    public static function generar(array $d, array $filas): string
    {
        $pdf = new PdfTexto(ReciboPdf::logoJpeg($d['logo'] ?? ''));
        $pdf->pie = false;
        $izq = 50;
        $der = 545;

        // ---------------- Portada ----------------
        $y = 770;
        $ancho = $pdf->logo($izq, $y - 40, 56);
        $pdf->texto($izq + $ancho + ($ancho ? 14 : 0), $y - 8, mb_strtoupper($d['entidad']), 14, true, self::AZUL);
        $sub = trim(($d['cif'] !== '' ? 'CIF ' . $d['cif'] : '') . ($d['domicilio'] !== '' ? '  ·  ' . $d['domicilio'] : ''));
        if ($sub !== '') {
            $pdf->texto($izq + $ancho + ($ancho ? 14 : 0), $y - 26, $sub, 9, false, self::GRIS);
        }
        $pdf->linea($izq, $y - 56, $der, $y - 56, self::AZUL, 1.2);

        $y = 560;
        foreach (self::lineas($d['titulo'], 34) as $l) {
            $pdf->texto($izq, $y, $l, 26, true, self::AZUL);
            $y -= 32;
        }
        $pdf->texto($izq, $y - 4, 'Ejercicio ' . $d['anio'], 18, false, [0.1, 0.1, 0.2]);
        $y -= 36;
        if (trim((string) $d['concedente']) !== '') {
            foreach (self::lineas('Presentado ante: ' . $d['concedente'], 70) as $l) {
                $pdf->texto($izq, $y, $l, 12, false, self::GRIS);
                $y -= 16;
            }
        }
        $y -= 14;

        $totG = $totS = 0.0;
        $porPartida = [];
        foreach ($filas as $f) {
            $totG += (float) $f['importe_gasto'];
            $totS += (float) $f['importe_subvencionable'];
            $k = mb_strtolower(trim($f['partida']));
            $porPartida[$k] = $porPartida[$k] ?? ['t' => trim($f['partida']), 'g' => 0.0, 's' => 0.0, 'n' => 0];
            $porPartida[$k]['g'] += (float) $f['importe_gasto'];
            $porPartida[$k]['s'] += (float) $f['importe_subvencionable'];
            $porPartida[$k]['n']++;
        }
        $pdf->texto($izq, $y, 'Resumen por partida', 11, true, self::AZUL);
        $pdf->linea($izq, $y - 4, $der, $y - 4);
        $y -= 20;
        $pdf->texto($izq, $y, 'Partida', 8, true, self::GRIS);
        $pdf->textoDerecha(400, $y, 'Docs.', 8, true, self::GRIS);
        $pdf->textoDerecha(470, $y, 'Gasto', 8, true, self::GRIS);
        $pdf->textoDerecha($der, $y, 'Subvencionable', 8, true, self::GRIS);
        $y -= 15;
        $mostradas = 0;
        foreach ($porPartida as $p) {
            if ($mostradas >= 14 || $y < 150) {
                $pdf->texto($izq, $y, '… y ' . (count($porPartida) - $mostradas) . ' partidas más (ver índice)', 9, false, self::GRIS);
                $y -= 15;
                break;
            }
            $pdf->texto($izq, $y, self::lineas($p['t'], 52, 1)[0], 9.5);
            $pdf->textoDerecha(400, $y, (string) $p['n'], 9.5);
            $pdf->textoDerecha(470, $y, self::eur($p['g']), 9.5);
            $pdf->textoDerecha($der, $y, self::eur($p['s']), 9.5);
            $y -= 14;
            $mostradas++;
        }
        $pdf->linea($izq, $y + 6, $der, $y + 6);
        $y -= 8;
        $pdf->texto($izq, $y, 'TOTAL', 10, true, self::AZUL);
        $pdf->textoDerecha(400, $y, (string) count($filas), 10, true, self::AZUL);
        $pdf->textoDerecha(470, $y, self::eur($totG), 10, true, self::AZUL);
        $pdf->textoDerecha($der, $y, self::eur($totS), 10, true, self::AZUL);

        $pdf->texto($izq, 60, 'Documento elaborado el ' . $d['fecha'], 8.5, false, self::GRIS);

        // ---------------- Índice ----------------
        $paginas = self::distribuir($filas);
        $n = 0;
        foreach ($paginas as $i => $grupo) {
            $pdf->nuevaPagina();
            $y = self::Y_INI;
            $pdf->texto($izq, $y, 'Índice de documentos justificativos', 15, true, self::AZUL);
            $pdf->textoDerecha($der, $y, 'Ejercicio ' . $d['anio'], 10, false, self::GRIS);
            $y -= 28;
            $pdf->texto($izq, $y, 'Nº', 8, true, self::GRIS);
            $pdf->texto($izq + 24, $y, 'Partida y explicación', 8, true, self::GRIS);
            $pdf->texto(300, $y, 'Fecha', 8, true, self::GRIS);
            $pdf->textoDerecha(410, $y, 'Gasto', 8, true, self::GRIS);
            $pdf->textoDerecha(485, $y, 'Subvencionable', 8, true, self::GRIS);
            $pdf->textoDerecha($der, $y, 'Pág.', 8, true, self::GRIS);
            $pdf->linea($izq, $y - 5, $der, $y - 5, self::AZUL, 0.9);
            $y -= 22;
            foreach ($grupo as $f) {
                $n++;
                [$tit, $exp, $h] = self::alturaFila($f);
                $yy = $y;
                $pdf->texto($izq, $yy, (string) $n, 9.5, true);
                foreach ($tit as $l) {
                    $pdf->texto($izq + 24, $yy, $l, 9.5, true);
                    $yy -= 11.5;
                }
                foreach ($exp as $l) {
                    $pdf->texto($izq + 24, $yy, $l, 8, false, self::GRIS);
                    $yy -= 9.5;
                }
                $pdf->texto(300, $y, date('d/m/Y', strtotime($f['fecha_gasto'])), 9);
                $pdf->textoDerecha(410, $y, self::eur((float) $f['importe_gasto']), 9);
                $pdf->textoDerecha(485, $y, self::eur((float) $f['importe_subvencionable']), 9);
                $rango = $f['pag_ini'] === $f['pag_fin'] ? (string) $f['pag_ini'] : $f['pag_ini'] . '–' . $f['pag_fin'];
                $pdf->textoDerecha($der, $y, $rango, 9.5, true);
                $y -= $h;
                $pdf->linea($izq, $y + 10.5, $der, $y + 10.5, [0.88, 0.89, 0.92], 0.5);
            }
            if ($i === count($paginas) - 1) {
                $pdf->texto($izq + 24, $y - 6, 'TOTAL', 9.5, true, self::AZUL);
                $pdf->textoDerecha(410, $y - 6, self::eur($totG), 9, true, self::AZUL);
                $pdf->textoDerecha(485, $y - 6, self::eur($totS), 9, true, self::AZUL);
            }
        }
        return $pdf->build();
    }

    public static function fechaTexto(\DateTime $d): string
    {
        return (int) $d->format('j') . ' de ' . self::MESES[(int) $d->format('n') - 1] . ' de ' . $d->format('Y');
    }
}
