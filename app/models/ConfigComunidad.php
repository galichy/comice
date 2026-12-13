<?php

namespace App\Models;

use App\Core\Database;

class ConfigComunidad
{
    public static function obtener(): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->query('SELECT * FROM config_comunidad WHERE id = 1 LIMIT 1');
        return $stmt->fetch() ?: [];
    }

    public static function actualizar(array $datos): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'UPDATE config_comunidad SET
                latitud = :latitud,
                longitud = :longitud,
                minutos_antelacion_velas = :minutos_antelacion_velas,
                hora_envio_recordatorio_shabat = :hora_envio_recordatorio_shabat,
                dia_envio_recordatorio_shabat = :dia_envio_recordatorio_shabat,
                sepa_nombre_acreedor = :sepa_nombre_acreedor,
                sepa_cif = :sepa_cif,
                sepa_identificador_acreedor = :sepa_identificador_acreedor
             WHERE id = 1'
        );
        $stmt->execute([
            'latitud'                        => $datos['latitud'],
            'longitud'                       => $datos['longitud'],
            'minutos_antelacion_velas'       => $datos['minutos_antelacion_velas'],
            'hora_envio_recordatorio_shabat' => $datos['hora_envio_recordatorio_shabat'],
            'dia_envio_recordatorio_shabat'  => $datos['dia_envio_recordatorio_shabat'],
            'sepa_nombre_acreedor'           => trim((string) ($datos['sepa_nombre_acreedor'] ?? '')) ?: null,
            'sepa_cif'                       => strtoupper(trim((string) ($datos['sepa_cif'] ?? ''))) ?: null,
            'sepa_identificador_acreedor'    => strtoupper(preg_replace('/\s+/', '', (string) ($datos['sepa_identificador_acreedor'] ?? ''))) ?: null,
        ]);
    }
}
