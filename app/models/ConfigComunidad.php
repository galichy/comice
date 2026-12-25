<?php

namespace App\Models;

use App\Core\Auditoria;
use App\Core\Database;

class ConfigComunidad
{
    public static function obtener(): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->query('SELECT * FROM config_comunidad WHERE id = 1 LIMIT 1');
        return $stmt->fetch() ?: [];
    }

    private const ETIQUETAS = [
        'latitud' => 'Latitud', 'longitud' => 'Longitud', 'minutos_antelacion_velas' => 'Minutos de antelación de velas',
        'hora_envio_recordatorio_shabat' => 'Hora de envío', 'dia_envio_recordatorio_shabat' => 'Día de envío',
        'sepa_nombre_acreedor' => 'Nombre del acreedor SEPA', 'sepa_cif' => 'CIF', 'sepa_identificador_acreedor' => 'Identificador del acreedor SEPA',
        'certificado_firmante' => 'Firmante de certificados', 'certificado_cargo' => 'Cargo del firmante', 'certificado_domicilio' => 'Domicilio de la entidad', 'certificado_texto_legal' => 'Texto legal del certificado',
    ];

    public static function actualizar(array $datos): void
    {
        $pdo = Database::getConnection();
        $antes = self::obtener();
        $nuevo = [
            'latitud'                        => $datos['latitud'],
            'longitud'                       => $datos['longitud'],
            'minutos_antelacion_velas'       => $datos['minutos_antelacion_velas'],
            'hora_envio_recordatorio_shabat' => $datos['hora_envio_recordatorio_shabat'],
            'dia_envio_recordatorio_shabat'  => $datos['dia_envio_recordatorio_shabat'],
            'sepa_nombre_acreedor'           => trim((string) ($datos['sepa_nombre_acreedor'] ?? '')) ?: null,
            'sepa_cif'                       => strtoupper(trim((string) ($datos['sepa_cif'] ?? ''))) ?: null,
            'sepa_identificador_acreedor'    => strtoupper(preg_replace('/\s+/', '', (string) ($datos['sepa_identificador_acreedor'] ?? ''))) ?: null,
            'certificado_firmante'           => trim((string) ($datos['certificado_firmante'] ?? '')) ?: null,
            'certificado_cargo'              => trim((string) ($datos['certificado_cargo'] ?? '')) ?: null,
            'certificado_domicilio'          => trim((string) ($datos['certificado_domicilio'] ?? '')) ?: null,
            'certificado_texto_legal'        => trim((string) ($datos['certificado_texto_legal'] ?? '')) ?: null,
        ];
        $pdo->prepare(
            'UPDATE config_comunidad SET
                latitud = :latitud, longitud = :longitud, minutos_antelacion_velas = :minutos_antelacion_velas,
                hora_envio_recordatorio_shabat = :hora_envio_recordatorio_shabat,
                dia_envio_recordatorio_shabat = :dia_envio_recordatorio_shabat,
                sepa_nombre_acreedor = :sepa_nombre_acreedor, sepa_cif = :sepa_cif,
                sepa_identificador_acreedor = :sepa_identificador_acreedor,
                certificado_firmante = :certificado_firmante, certificado_cargo = :certificado_cargo, certificado_domicilio = :certificado_domicilio,
                certificado_texto_legal = :certificado_texto_legal
             WHERE id = 1'
        )->execute($nuevo);

        [$txt, $a, $d] = Auditoria::diferencias($antes, $nuevo, self::ETIQUETAS);
        if ($txt !== '') {
            Auditoria::registrar('modificar', 'config', 1, 'Configuración — ' . mb_substr($txt, 0, 400), $a, $d);
        }
    }
}
