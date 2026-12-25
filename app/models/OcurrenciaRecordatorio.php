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
     * Sincroniza las festividades, ayunos y recordatorios propios activos.
     *  - Con fecha concreta (fecha_unica): una sola ocurrencia, si aún no ha pasado.
     *  - Con fecha hebrea fija sin clave de Hebcal (recordatorios propios): se
     *    convierte la próxima fecha con Hebcal.
     *  - Con clave de Hebcal (festividades y ayunos): se busca en el calendario del
     *    año en curso y el siguiente (así se respetan los ayunos que se aplazan si
     *    caen en Shabat). Si Hebcal no lo devuelve y hay fecha hebrea de respaldo,
     *    se usa esa.
     * Rosh Jodesh (es_mensual) genera una ocurrencia por cada mes.
     */
    public static function sincronizarFestividades(HebcalService $hebcal, float $latitud, float $longitud): array
    {
        $pdo = Database::getConnection();
        $errores = [];

        $festividades = $pdo->query('SELECT * FROM festividades_config WHERE activo = 1')->fetchAll();
        if (empty($festividades)) {
            return $errores;
        }

        $hoy = new DateTime('today');
        $viaHebcal = [];
        $pendientesRespaldo = [];

        foreach ($festividades as $f) {
            try {
                if (!empty($f['fecha_unica'])) {
                    $fecha = new DateTime($f['fecha_unica']);
                    if ($fecha >= $hoy) {
                        self::crearOcurrenciaFestividad($pdo, $f, $fecha->format('Y-m-d'));
                    }
                } elseif (empty($f['hebcal_event_key']) && !empty($f['dia_hebreo']) && !empty($f['mes_hebreo'])) {
                    self::crearDesdeFechaHebrea($pdo, $hebcal, $f, $errores);
                } else {
                    $viaHebcal[] = $f;
                }
            } catch (Exception $e) {
                $errores[] = "Error sincronizando «{$f['nombre']}»: " . $e->getMessage();
            }
        }

        if (empty($viaHebcal)) {
            return $errores;
        }

        $anioActual = (int) date('Y');
        $encontradas = [];

        foreach ([$anioActual, $anioActual + 1] as $anio) {
            try {
                $eventos = $hebcal->eventosDelAnio($anio, $latitud, $longitud);
            } catch (Exception $e) {
                $errores[] = "No se pudo consultar Hebcal para el año {$anio}: " . $e->getMessage();
                continue;
            }

            foreach ($viaHebcal as $f) {
                $frase = self::claveAFrase($f['hebcal_event_key'] ?: $f['nombre']);
                $categoriaEsperada = $f['es_mensual'] ? 'roshchodesh' : 'holiday';

                $fechasEncontradas = [];
                foreach ($eventos as $evento) {
                    $categoria = strtolower($evento['category'] ?? '');
                    $titulo = strtolower($evento['title'] ?? '');

                    if ($categoria !== $categoriaEsperada || stripos($titulo, $frase) === false) {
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
                $encontradas[$f['id']] = true;

                if ($f['es_mensual']) {
                    foreach (array_keys($fechasEncontradas) as $fechaStr) {
                        self::crearOcurrenciaFestividad($pdo, $f, $fechaStr);
                    }
                } else {
                    // Solo la primera fecha (el inicio de la festividad o el día del ayuno)
                    self::crearOcurrenciaFestividad($pdo, $f, min(array_keys($fechasEncontradas)));
                }
            }
        }

        // Respaldo: ayunos que Hebcal no devolvió pero tienen fecha hebrea guardada
        foreach ($viaHebcal as $f) {
            if (!isset($encontradas[$f['id']]) && !$f['es_mensual'] && !empty($f['dia_hebreo']) && !empty($f['mes_hebreo'])) {
                try {
                    self::crearDesdeFechaHebrea($pdo, $hebcal, $f, $errores);
                } catch (Exception $e) {
                    $errores[] = "Error sincronizando «{$f['nombre']}»: " . $e->getMessage();
                }
            }
        }

        return $errores;
    }

    private static function crearDesdeFechaHebrea($pdo, HebcalService $hebcal, array $f, array &$errores): void
    {
        $fecha = $hebcal->proximaFechaGregoriana((int) $f['dia_hebreo'], $f['mes_hebreo']);
        if (!$fecha) {
            $errores[] = "No se pudo calcular la fecha de «{$f['nombre']}».";
            return;
        }
        self::crearOcurrenciaFestividad($pdo, $f, $fecha->format('Y-m-d'));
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

    /**
     * 'roshHashana' -> 'rosh hashana' (para buscar dentro del título que da Hebcal).
     * Si la clave ya viene escrita como el título de Hebcal («Tzom Gedaliah»,
     * «Asara B'Tevet»), se usa tal cual en minúsculas.
     */
    private static function claveAFrase(string $clave): string
    {
        if (strpos($clave, ' ') !== false || strpos($clave, "'") !== false) {
            return strtolower($clave);
        }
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
    /**
     * Ocurrencias cuyo aviso toca ya. Los avisos de Shabat respetan además la hora configurada
     * (hora de Madrid) el día del envío; por eso el cron debe ejecutarse cada hora.
     */
    public static function pendientesDeHoy(?string $horaShabat = null, ?\DateTime $ahora = null): array
    {
        $pdo = Database::getConnection();
        $ahora = $ahora ?? new \DateTime('now', new \DateTimeZone('Europe/Madrid'));
        $hoy = $ahora->format('Y-m-d');
        $stmt = $pdo->prepare(
            'SELECT * FROM ocurrencias_recordatorio WHERE fecha_envio_aviso <= :hoy AND enviado = 0'
        );
        $stmt->execute(['hoy' => $hoy]);
        $filas = $stmt->fetchAll();
        if ($horaShabat === null) {
            return $filas;
        }
        return array_values(array_filter($filas, function ($o) use ($horaShabat, $hoy, $ahora) {
            if ($o['tipo'] !== 'shabat' || $o['fecha_envio_aviso'] < $hoy) {
                return true; // otros avisos, o un Shabat que ya debía haberse enviado en un día anterior
            }
            return $ahora->format('H:i:s') >= $horaShabat;
        }));
    }

    public static function marcarEnviada(int $id): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('UPDATE ocurrencias_recordatorio SET enviado = 1 WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }
}
