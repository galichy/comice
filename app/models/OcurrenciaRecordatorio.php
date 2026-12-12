<?php

namespace App\Models;

use App\Core\Database;
use App\Services\HebcalService;
use DateTime;
use Exception;

class OcurrenciaRecordatorio
{
    /**
     * Recalcula la PRÓXIMA fecha gregoriana de cada aniversario activo
     * (Najala personal o Hilula comunitaria) y crea la ocurrencia si aún
     * no existe. Como siempre calcula "la próxima a partir de hoy", esto
     * se puede llamar en cada ejecución del cron sin duplicar filas: una
     * vez pasada una ocurrencia, la siguiente llamada calculará ya la del
     * año que viene.
     */
    public static function sincronizarAniversarios(HebcalService $hebcal): array
    {
        $pdo = Database::getConnection();
        $errores = [];

        $stmt = $pdo->query('SELECT * FROM aniversarios_hebreos WHERE activo = 1');
        $aniversarios = $stmt->fetchAll();

        foreach ($aniversarios as $a) {
            try {
                $fecha = $hebcal->proximaFechaGregoriana((int) $a['dia_hebreo'], $a['mes_hebreo']);
                if (!$fecha) {
                    $errores[] = "No se pudo calcular la fecha para el aniversario #{$a['id']} ({$a['nombre']}).";
                    continue;
                }

                self::crearSiNoExiste($pdo, [
                    'tipo'              => 'aniversario',
                    'aniversario_id'    => $a['id'],
                    'festividad_id'     => null,
                    'anio'              => (int) $fecha->format('Y'),
                    'fecha_gregoriana'  => $fecha->format('Y-m-d'),
                    'fecha_envio_aviso' => (clone $fecha)->modify('-' . (int) $a['dias_antelacion'] . ' days')->format('Y-m-d'),
                ]);
            } catch (Exception $e) {
                $errores[] = "Error sincronizando aniversario #{$a['id']}: " . $e->getMessage();
            }
        }

        return $errores;
    }

    /**
     * Sincroniza las festividades activas para el año en curso y el siguiente
     * (para no quedarnos sin la de enero al ejecutar el cron en diciembre).
     * Rosh Jodesh (es_mensual) genera una ocurrencia por cada mes que Hebcal
     * devuelva; el resto genera una sola ocurrencia (el primer día de la festividad).
     */
    public static function sincronizarFestividades(HebcalService $hebcal, float $latitud, float $longitud): array
    {
        $pdo = Database::getConnection();
        $errores = [];

        $stmt = $pdo->query('SELECT * FROM festividades_config WHERE activo = 1');
        $festividades = $stmt->fetchAll();
        if (empty($festividades)) {
            return $errores;
        }

        $anioActual = (int) date('Y');

        foreach ([$anioActual, $anioActual + 1] as $anio) {
            try {
                $eventos = $hebcal->eventosDelAnio($anio, $latitud, $longitud);
            } catch (Exception $e) {
                $errores[] = "No se pudo consultar Hebcal para el año {$anio}: " . $e->getMessage();
                continue;
            }

            foreach ($festividades as $f) {
                $frase = self::claveAFrase($f['hebcal_event_key'] ?: $f['nombre']);
                $categoriaEsperada = $f['es_mensual'] ? 'roshchodesh' : 'holiday';

                $fechasEncontradas = [];
                foreach ($eventos as $evento) {
                    $categoria = strtolower($evento['category'] ?? '');
                    $titulo = strtolower($evento['title'] ?? '');

                    if ($categoria !== $categoriaEsperada) {
                        continue;
                    }
                    if (stripos($titulo, $frase) === false) {
                        continue;
                    }

                    $fechaEvento = substr($evento['date'] ?? '', 0, 10); // YYYY-MM-DD
                    if ($fechaEvento) {
                        $fechasEncontradas[$fechaEvento] = true;
                    }
                }

                if (empty($fechasEncontradas)) {
                    continue;
                }

                if ($f['es_mensual']) {
                    // Una ocurrencia por cada fecha de Rosh Jodesh encontrada
                    foreach (array_keys($fechasEncontradas) as $fechaStr) {
                        self::crearOcurrenciaFestividad($pdo, $f, $fechaStr);
                    }
                } else {
                    // Solo la primera fecha (el inicio de la festividad)
                    $primeraFecha = min(array_keys($fechasEncontradas));
                    self::crearOcurrenciaFestividad($pdo, $f, $primeraFecha);
                }
            }
        }

        return $errores;
    }

    private static function crearOcurrenciaFestividad($pdo, array $festividad, string $fechaStr): void
    {
        $fecha = new DateTime($fechaStr);
        self::crearSiNoExiste($pdo, [
            'tipo'              => 'festividad',
            'aniversario_id'    => null,
            'festividad_id'     => $festividad['id'],
            'anio'              => (int) $fecha->format('Y'),
            'fecha_gregoriana'  => $fecha->format('Y-m-d'),
            'fecha_envio_aviso' => (clone $fecha)->modify('-' . (int) $festividad['dias_antelacion'] . ' days')->format('Y-m-d'),
        ]);
    }

    /** 'roshHashana' -> 'rosh hashana' (para buscar dentro del título que da Hebcal) */
    private static function claveAFrase(string $clave): string
    {
        $conEspacios = preg_replace('/(?<!^)[A-Z]/', ' $0', $clave);
        return strtolower($conEspacios);
    }

    /**
     * Calcula y guarda (si no existe ya) la ocurrencia del próximo Shabat.
     * El "día de envío" no es una antelación en días fija, sino un día de
     * la semana configurado (ej. "jueves para el Shabat del viernes").
     */
    public static function sincronizarShabat(HebcalService $hebcal, array $config): array
    {
        $errores = [];
        $pdo = Database::getConnection();

        try {
            $shabat = $hebcal->proximoShabat((float) $config['latitud'], (float) $config['longitud']);
        } catch (Exception $e) {
            return ["No se pudo consultar el horario de Shabat en Hebcal: " . $e->getMessage()];
        }

        if (!$shabat['entrada']) {
            return ['Hebcal no devolvió una hora de encendido de velas para el próximo Shabat.'];
        }

        $fechaEntrada = $shabat['entrada'];
        $diasSemana = ['domingo', 'lunes', 'martes', 'miercoles', 'jueves', 'viernes', 'sabado'];
        $diaConfigurado = array_search($config['dia_envio_recordatorio_shabat'], $diasSemana, true);

        // Retrocedemos desde el viernes de entrada hasta el día de la semana configurado
        $fechaEnvio = clone $fechaEntrada;
        $diaEntradaIndice = (int) $fechaEntrada->format('w'); // 0=domingo ... 6=sábado
        $diferencia = $diaEntradaIndice - $diaConfigurado;
        if ($diferencia < 0) {
            $diferencia += 7;
        }
        $fechaEnvio->modify('-' . $diferencia . ' days');

        self::crearSiNoExiste($pdo, [
            'tipo'              => 'shabat',
            'aniversario_id'    => null,
            'festividad_id'     => null,
            'anio'              => (int) $fechaEntrada->format('Y'),
            'fecha_gregoriana'  => $fechaEntrada->format('Y-m-d'),
            'fecha_envio_aviso' => $fechaEnvio->format('Y-m-d'),
        ]);

        return $errores;
    }

    private static function crearSiNoExiste($pdo, array $datos): void
    {
        // Evita duplicar la misma ocurrencia si el cron se ejecuta varias veces
        $sqlComprobar = 'SELECT id FROM ocurrencias_recordatorio WHERE tipo = :tipo AND fecha_gregoriana = :fecha_gregoriana';
        $params = ['tipo' => $datos['tipo'], 'fecha_gregoriana' => $datos['fecha_gregoriana']];

        if ($datos['aniversario_id'] !== null) {
            $sqlComprobar .= ' AND aniversario_id = :aniversario_id';
            $params['aniversario_id'] = $datos['aniversario_id'];
        }
        if ($datos['festividad_id'] !== null) {
            $sqlComprobar .= ' AND festividad_id = :festividad_id';
            $params['festividad_id'] = $datos['festividad_id'];
        }

        $stmt = $pdo->prepare($sqlComprobar);
        $stmt->execute($params);
        if ($stmt->fetch()) {
            return; // ya existe, no duplicamos
        }

        $stmt = $pdo->prepare(
            'INSERT INTO ocurrencias_recordatorio
                (tipo, aniversario_id, festividad_id, anio, fecha_gregoriana, fecha_envio_aviso, enviado)
             VALUES
                (:tipo, :aniversario_id, :festividad_id, :anio, :fecha_gregoriana, :fecha_envio_aviso, 0)'
        );
        $stmt->execute([
            'tipo'              => $datos['tipo'],
            'aniversario_id'    => $datos['aniversario_id'],
            'festividad_id'     => $datos['festividad_id'],
            'anio'              => $datos['anio'],
            'fecha_gregoriana'  => $datos['fecha_gregoriana'],
            'fecha_envio_aviso' => $datos['fecha_envio_aviso'],
        ]);
    }

    /** Ocurrencias cuyo aviso toca enviar hoy (o antes, por si el cron falló algún día) y aún no se han enviado */
    public static function pendientesDeHoy(): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT * FROM ocurrencias_recordatorio WHERE fecha_envio_aviso <= CURDATE() AND enviado = 0'
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function marcarEnviada(int $id): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('UPDATE ocurrencias_recordatorio SET enviado = 1 WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }
}
