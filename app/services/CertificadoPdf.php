<?php

namespace App\Services;

class CertificadoPdf
{
    private const MESES = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];

    /**
     * @param array $d ['entidad','cif','socio','nif','anio','numero','importe','lineas','firmante','cargo','texto_legal','logo']
     */
    public static function generar(array $d): string
    {
        $eur = fn($n) => number_format((float) $n, 2, ',', '.') . ' EUR';
        $pdf = new PdfTexto(ReciboPdf::logoJpeg($d['logo']));
        $izq = 56;
        $der = 539;
        $ancho = $der - $izq;
        $azul = [0.05, 0.16, 0.36];
        $gris = [0.35, 0.38, 0.45];

        $y = $pdf->y;
        $a = $pdf->logo($izq, $y - 44, 56);
        $x = $izq + ($a ? $a + 14 : 0);
        $pdf->texto($x, $y - 8, $d['entidad'], 14, true, $azul);
        if ($d['cif']) {
            $pdf->texto($x, $y - 26, 'CIF ' . $d['cif'], 10, false, $gris);
        }
        $pdf->textoDerecha($der, $y - 8, 'Nº ' . $d['numero'], 10, true, $azul);
        $pdf->linea($izq, $y - 62, $der, $y - 62, [0.78, 0.62, 0.2], 1.4);
        $pdf->y = $y - 96;

        $pdf->texto($izq, $pdf->y, 'CERTIFICADO DE APORTACIONES ' . $d['anio'], 15, true, $azul);
        $pdf->y -= 34;

        $pdf->parrafo(
            $d['entidad'] . ($d['cif'] ? ', con CIF ' . $d['cif'] : '') . ', CERTIFICA que '
            . $d['socio'] . ($d['nif'] ? ', con NIF/NIE ' . $d['nif'] : '')
            . ', ha aportado a esta entidad durante el año ' . $d['anio'] . ' la cantidad total de '
            . $eur($d['importe']) . ', en concepto de cuotas y donativos, con el siguiente detalle:',
            $izq, $ancho, 11
        );
        $pdf->y -= 8;

        // Tabla de aportaciones
        $col = [$izq, $izq + 78, $der];
        $pdf->texto($col[0], $pdf->y, 'FECHA', 8, true, $gris);
        $pdf->texto($col[1], $pdf->y, 'CONCEPTO', 8, true, $gris);
        $pdf->textoDerecha($col[2], $pdf->y, 'IMPORTE', 8, true, $gris);
        $pdf->linea($izq, $pdf->y - 5, $der, $pdf->y - 5);
        $pdf->y -= 20;
        foreach ($d['lineas'] as $l) {
            if ($pdf->y < 150) {
                $pdf->nuevaPagina();
            }
            $conc = (string) $l['concepto'];
            $max = (int) floor(($col[2] - 90 - $col[1]) / (10 * 0.53));
            if (mb_strlen($conc) > $max) {
                $conc = rtrim(mb_substr($conc, 0, $max - 3)) . '...';
            }
            $pdf->texto($col[0], $pdf->y, date('d/m/Y', strtotime($l['fecha'])), 10);
            $pdf->texto($col[1], $pdf->y, $conc, 10);
            $pdf->textoDerecha($col[2], $pdf->y, $eur($l['importe']), 10);
            $pdf->y -= 16;
        }
        $pdf->linea($izq, $pdf->y + 8, $der, $pdf->y + 8, [0.6, 0.62, 0.7], 0.8);
        $pdf->texto($col[1], $pdf->y - 8, 'TOTAL ' . $d['anio'], 10.5, true, $azul);
        $pdf->textoDerecha($col[2], $pdf->y - 8, $eur($d['importe']), 11, true, $azul);
        $pdf->y -= 40;

        $pdf->parrafo('Las aportaciones se han realizado de forma pura, simple e irrevocable y, salvo que se indique otra cosa, sin contraprestación alguna, para el sostenimiento de la actividad y de los fines de la entidad.', $izq, $ancho, 10.5);
        if (!empty($d['texto_legal'])) {
            $pdf->y -= 6;
            $pdf->parrafo($d['texto_legal'], $izq, $ancho, 10.5);
        }

        if ($pdf->y < 190) {
            $pdf->nuevaPagina();
        }
        $pdf->y -= 14;
        $hoy = (int) date('j') . ' de ' . self::MESES[(int) date('n') - 1] . ' de ' . date('Y');
        $pdf->parrafo('Y para que conste, a los efectos oportunos, se expide el presente certificado en Ceuta, a ' . $hoy . '.', $izq, $ancho, 11);
        $pdf->y -= 50;
        $pdf->linea($izq, $pdf->y + 40, $izq + 190, $pdf->y + 40, [0.4, 0.42, 0.5], 0.6);
        if ($d['firmante']) {
            $pdf->texto($izq, $pdf->y + 26, $d['firmante'], 10.5, true);
        }
        if ($d['cargo']) {
            $pdf->texto($izq, $pdf->y + 12, $d['cargo'], 10, false, $gris);
        }
        return $pdf->build();
    }
}
