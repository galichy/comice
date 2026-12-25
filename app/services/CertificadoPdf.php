<?php

namespace App\Services;

/** Certificado anual de donativos, según el modelo de la Comunidad Israelita de Ceuta (firma del Presidente). */
class CertificadoPdf
{
    private const MESES = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];

    /**
     * @param array $d ['entidad','cif','domicilio','firmante','cargo','socio','tratamiento','nif','anio','numero','importe','texto_legal','logo']
     */
    public static function generar(array $d): string
    {
        $pdf = new PdfTexto(ReciboPdf::logoJpeg($d['logo']));
        $pdf->familia = 'T';
        $izq = 62;
        $ancho = 470;
        $tam = 11.5;
        $negro = [0, 0, 0];
        $pdf->marcaAgua(PdfTexto::ANCHO / 2, 480, 330, 0.12);

        $entidad = mb_strtoupper($d['entidad']);
        $pdf->texto($izq, $pdf->y, $entidad, 12.5, true, $negro);
        $pdf->linea($izq, $pdf->y - 2, $izq + mb_strlen($entidad) * 12.5 * 0.60, $pdf->y - 2, $negro, 0.8);
        $pdf->textoDerecha($izq + $ancho, $pdf->y, 'Nº ' . $d['numero'], 9, false, [0.35, 0.35, 0.35]);
        $pdf->y -= 38;

        $cargo = $d['cargo'] !== '' ? $d['cargo'] : 'Presidente';
        $apertura = ($d['firmante'] !== '' ? $d['firmante'] . ', ' : '') . $cargo . ' de la Entidad Religiosa denominada ' . $d['entidad']
            . ($d['domicilio'] !== '' ? ', con domicilio en ' . $d['domicilio'] : '')
            . ($d['cif'] !== '' ? ' e inscrita en el Registro Legal con C.I.F. Nº ' . $d['cif'] : '') . '.';
        $pdf->parrafo($apertura, $izq, $ancho, $tam, false, 1.4, $negro);
        $pdf->y -= 20;

        $pdf->texto($izq, $pdf->y, 'D E C L A R A :', $tam, true, $negro);
        $pdf->y -= 28;
        if (trim($d['texto_legal']) !== '') {
            foreach (preg_split('/\R{2,}/u', trim($d['texto_legal'])) as $apartado) {
                $pdf->parrafo(preg_replace('/\s*\R\s*/u', ' ', trim($apartado)), $izq, $ancho, $tam, false, 1.4, $negro);
                $pdf->y -= 12;
            }
        }
        $pdf->parrafo('Por todo ello', $izq, $ancho, $tam, false, 1.4, $negro);
        $pdf->y -= 14;
        $pdf->texto($izq, $pdf->y, 'C E R T I F I C A :', $tam, true, $negro);
        $pdf->y -= 28;

        $pdf->parrafo('Que según consta en los registros contables de ésta Comunidad,', $izq, $ancho, $tam, false, 1.4, $negro);
        $pdf->y -= 12;
        $trat = $d['tratamiento'] === 'Sra.' ? 'Dña.' : 'D.';
        $pdf->texto($izq, $pdf->y, $trat . ' ' . $d['socio'], $tam, true, $negro);
        $pdf->y -= $tam * 1.5;
        $pdf->parrafo('con N.I.F. ' . $d['nif'], $izq, $ancho, $tam, false, 1.4, $negro);
        $eur = number_format((float) $d['importe'], 2, ',', '.');
        $pdf->parrafo(
            'durante el periodo comprendido entre el 1 de Enero al 31 de Diciembre de ' . $d['anio']
            . ', ha efectuado de forma voluntaria e irrevocable donativos dinerarios a ésta Comunidad por un importe total de Euros: ' . $eur . '.',
            $izq, $ancho, $tam, false, 1.4, $negro
        );
        $pdf->y -= 16;

        $hoy = (int) date('j') . ' de ' . self::MESES[(int) date('n') - 1] . ' de ' . date('Y');
        if ($pdf->y < 190) {
            $pdf->nuevaPagina();
        }
        $pdf->parrafo(
            'Y para que conste a los efectos de servir como justificación para la declaración del Impuesto de la Renta de las Personas Físicas correspondiente al ejercicio del año '
            . $d['anio'] . ', expido, a petición del interesado, el presente certificado con el Visto Bueno del ' . $cargo
            . ' de la ' . $d['entidad'] . ' a ' . $hoy . '.',
            $izq, $ancho, $tam, false, 1.4, $negro
        );
        $pdf->y -= 36;
        $pdf->texto($izq + 30, $pdf->y, 'El ' . $cargo, $tam, false, $negro);
        return $pdf->build();
    }
}
