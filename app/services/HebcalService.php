<?php

namespace App\Services;

use DateTime;
use Exception;

/**
 * Encapsula las llamadas a la API pública de Hebcal (https://www.hebcal.com/home/195/hebcal-rest-api).
 * No requiere API key, es gratuita.
 */
class HebcalService
{
    private const BASE_URL = 'https://www.hebcal.com';

    // Nuestros nombres de mes (en el ENUM de la BD) -> nombre que espera Hebcal en sus parámetros
    private const MAPA_MESES = [
        'Nisan'   => 'Nisan',
        'Iyar'    => 'Iyyar',
        'Sivan'   => 'Sivan',
        'Tamuz'   => 'Tamuz',
        'Av'      => 'Av',
        'Elul'    => 'Elul',
        'Tishrei' => 'Tishrei',
        'Jeshvan' => 'Cheshvan',
        'Kislev'  => 'Kislev',
        'Tevet'   => 'Tevet',
        'Shevat'  => 'Sh\'vat',
        'Adar'    => 'Adar',
        'Adar I'  => 'Adar I',
        'Adar II' => 'Adar II',
    ];

    /**
     * Petición HTTP GET genérica a Hebcal, devuelve el JSON ya decodificado.
     * Lanza una excepción si la petición falla, para que quien la llame decida
     * cómo tratar el error (ej. no marcar la ocurrencia como sincronizada).
     */
    private function peticion(string $ruta, array $parametros): array
    {
        $url = self::BASE_URL . $ruta . '?' . http_build_query($parametros);

        $contexto = stream_context_create([
            'http' => ['timeout' => 10, 'ignore_errors' => true],
        ]);

        $respuesta = @file_get_contents($url, false, $contexto);

        if ($respuesta === false) {
            throw new Exception("No se pudo conectar con Hebcal: {$url}");
        }

        $datos = json_decode($respuesta, true);

        if (!is_array($datos)) {
            throw new Exception("Respuesta inválida de Hebcal para: {$url}");
        }

        return $datos;
    }

    /**
     * Convierte una fecha hebrea recurrente (día + mes, sin año) a la fecha
     * gregoriana que le corresponde en la PRÓXIMA ocurrencia a partir de
     * $desde (por defecto, hoy). Prueba varios años hebreos candidatos hasta
     * encontrar uno cuya fecha gregoriana resultante sea >= $desde.
     */
    public function proximaFechaGregoriana(int $diaHebreo, string $mesHebreo, ?DateTime $desde = null): ?DateTime
    {
        $desde = $desde ?? new DateTime('today');
        $mesHebcal = self::MAPA_MESES[$mesHebreo] ?? $mesHebreo;

        // Año hebreo aproximado del año gregoriano actual: el año hebreo N
        // empieza (Rosh Hashaná) en septiembre/octubre del año gregoriano N-3761.
        // Probamos el candidato de este año y el del siguiente, y nos quedamos
        // con la primera fecha resultante que sea igual o posterior a $desde.
        $anioGregorianoBase = (int) $desde->format('Y');
        $candidatosAnioHebreo = [
            $anioGregorianoBase + 3760,
            $anioGregorianoBase + 3761,
            $anioGregorianoBase + 3762, // margen extra por si acaso, ej. fechas de Tishrei
        ];

        $mejorFecha = null;

        foreach ($candidatosAnioHebreo as $anioHebreo) {
            try {
                $datos = $this->peticion('/converter', [
                    'cfg' => 'json',
                    'h2g' => 1,
                    'hy'  => $anioHebreo,
                    'hm'  => $mesHebcal,
                    'hd'  => $diaHebreo,
                    'strict' => 1,
                ]);
            } catch (Exception $e) {
                continue; // probamos el siguiente candidato
            }

            if (empty($datos['gy']) || empty($datos['gm']) || empty($datos['gd'])) {
                continue;
            }

            $fecha = DateTime::createFromFormat('Y-n-j', "{$datos['gy']}-{$datos['gm']}-{$datos['gd']}");
            if (!$fecha) {
                continue;
            }
            $fecha->setTime(0, 0, 0);

            if ($fecha >= $desde && ($mejorFecha === null || $fecha < $mejorFecha)) {
                $mejorFecha = $fecha;
            }
        }

        return $mejorFecha;
    }

    /**
     * Devuelve los eventos del calendario hebreo (festividades, Rosh Jodesh)
     * para un año gregoriano completo, usando latitud/longitud para que las
     * fechas de inicio de festividad (que dependen de la puesta de sol) sean
     * correctas para Ceuta.
     */
    public function eventosDelAnio(int $anioGregoriano, float $latitud, float $longitud, string $tzid = 'Europe/Madrid'): array
    {
        $datos = $this->peticion('/hebcal', [
            'cfg'       => 'json',
            'v'         => 1,
            'year'      => $anioGregoriano,
            'month'     => 'x', // año completo
            'maj'       => 'on', // festividades mayores
            'min'       => 'on', // festividades menores
            'mf'        => 'on', // ayunos menores (Guedalía, 10 de Tevet, Ester, 17 de Tamuz)
            'mod'       => 'on', // festividades modernas
            'nx'        => 'on', // Rosh Jodesh
            'latitude'  => $latitud,
            'longitude' => $longitud,
            'tzid'      => $tzid,
        ]);

        return $datos['items'] ?? [];
    }

    /**
     * Horarios de Shabat (encendido de velas / havdalá) para la próxima
     * fecha a partir de hoy, en la ubicación indicada.
     * Devuelve ['entrada' => DateTime|null, 'salida' => DateTime|null, 'parashat' => string|null]
     */
    public function proximoShabat(float $latitud, float $longitud, string $tzid = 'Europe/Madrid'): array
    {
        $datos = $this->peticion('/shabbat', [
            'cfg'       => 'json',
            'latitude'  => $latitud,
            'longitude' => $longitud,
            'tzid'      => $tzid,
            'M'         => 'on', // havdalah con "havdalah minutes" por defecto (fin del shabat)
        ]);

        $entrada = null;
        $salida = null;
        $parashat = null;

        foreach ($datos['items'] ?? [] as $item) {
            if (($item['category'] ?? '') === 'candles') {
                $entrada = new DateTime($item['date']);
            }
            if (($item['category'] ?? '') === 'havdalah') {
                $salida = new DateTime($item['date']);
            }
            if (($item['category'] ?? '') === 'parashat') {
                $parashat = $item['title'] ?? null;
            }
        }

        return ['entrada' => $entrada, 'salida' => $salida, 'parashat' => $parashat];
    }
}
