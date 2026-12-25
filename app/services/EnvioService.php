<?php

namespace App\Services;

use App\Models\Aniversario;
use App\Models\Festividad;
use App\Models\Plantilla;
use App\Models\Socio;
use App\Core\Database;
use DateTime;
use IntlDateFormatter;

class EnvioService
{
    private const MESES_ES = [
        'Nisan' => 'Nisán', 'Iyar' => 'Iyar', 'Sivan' => 'Sivan', 'Tamuz' => 'Tamuz',
        'Av' => 'Av', 'Elul' => 'Elul', 'Tishrei' => 'Tishrei', 'Jeshvan' => 'Jeshvan',
        'Kislev' => 'Kislev', 'Tevet' => 'Tevet', 'Shevat' => 'Shevat',
        'Adar' => 'Adar', 'Adar I' => 'Adar I', 'Adar II' => 'Adar II',
    ];

    /**
     * Procesa una ocurrencia de recordatorio: calcula destinatarios, rellena
     * la plantilla para cada uno, y registra + intenta enviar el mensaje.
     * Devuelve un array de líneas de log (para el resumen del cron).
     */
    public static function procesarOcurrencia(array $ocurrencia): array
    {
        switch ($ocurrencia['tipo']) {
            case 'aniversario':
                return self::procesarAniversario($ocurrencia);
            case 'festividad':
                return self::procesarFestividad($ocurrencia);
            case 'shabat':
                return self::procesarShabat($ocurrencia);
            default:
                return ["Tipo de ocurrencia desconocido: {$ocurrencia['tipo']}"];
        }
    }

    private static function procesarAniversario(array $ocurrencia): array
    {
        $resumen = [];
        $aniversario = Aniversario::buscarPorId((int) $ocurrencia['aniversario_id']);
        if (!$aniversario) {
            return ["Aniversario #{$ocurrencia['aniversario_id']} ya no existe."];
        }

        $fechaGregoriana = self::formatearFechaEs($ocurrencia['fecha_gregoriana']);
        $fechaHebreaTexto = $aniversario['dia_hebreo'] . ' de ' . (self::MESES_ES[$aniversario['mes_hebreo']] ?? $aniversario['mes_hebreo']);

        if ($aniversario['alcance'] === 'personal') {
            $plantilla = Plantilla::buscarActivaPorTipo('najala');
            if (!$plantilla) {
                return ["No hay una plantilla activa de tipo 'najala'."];
            }

            $destinatarios = Aniversario::listarDestinatarios((int) $aniversario['id']);
            if (empty($destinatarios)) {
                return ["Najala '{$aniversario['nombre']}' no tiene destinatarios asignados, no se envía nada."];
            }

            foreach ($destinatarios as $d) {
                $socio = Socio::buscarPorId((int) $d['socio_id']);
                if (!$socio) {
                    continue;
                }
                $variables = [
                    'tratamiento'          => $socio['tratamiento'] ?? '',
                    'apellidos_socio'      => $socio['apellidos'],
                    'parentesco'           => $d['parentesco'] ?? '',
                    'tratamiento_familiar' => $aniversario['tratamiento_familiar'] ?? '',
                    'nombre_familiar'      => $aniversario['nombre'],
                    'fecha_hebrea'         => $fechaHebreaTexto,
                    'fecha_gregoriana'     => $fechaGregoriana,
                ];
                $resumen[] = self::registrarYEnviar('najala', $plantilla, $socio, $variables, (int) $ocurrencia['id']);
            }
        } else {
            // Hilula comunitaria: a todos los socios activos
            $plantilla = Plantilla::buscarActivaPorTipo('hilula');
            if (!$plantilla) {
                return ["No hay una plantilla activa de tipo 'hilula'."];
            }

            foreach (Socio::listarTodos('alta') as $socio) {
                $variables = [
                    'tratamiento_familiar' => $aniversario['tratamiento_familiar'] ?? '',
                    'nombre_familiar'      => $aniversario['nombre'],
                    'fecha_hebrea'         => $fechaHebreaTexto,
                    'fecha_gregoriana'     => $fechaGregoriana,
                ];
                $resumen[] = self::registrarYEnviar('hilula', $plantilla, $socio, $variables, (int) $ocurrencia['id']);
            }
        }

        return $resumen;
    }

    private static function procesarFestividad(array $ocurrencia): array
    {
        $festividad = Festividad::buscarPorId((int) $ocurrencia['festividad_id']);
        if (!$festividad) {
            return ["Festividad #{$ocurrencia['festividad_id']} ya no existe."];
        }

        // Si el recordatorio tiene mensaje propio se usa ese; si no, la plantilla general
        if (trim((string) ($festividad['mensaje_personalizado'] ?? '')) !== '') {
            $plantilla = [
                'cuerpo' => $festividad['mensaje_personalizado'],
                'canal'  => 'ambos',
                'asunto' => $festividad['nombre'],
            ];
        } else {
            $plantilla = Plantilla::buscarActivaPorTipo('festividad');
            if (!$plantilla) {
                return ["No hay una plantilla activa de tipo 'festividad'."];
            }
        }

        $fechaHebrea = (!empty($festividad['dia_hebreo']) && !empty($festividad['mes_hebreo']))
            ? $festividad['dia_hebreo'] . ' de ' . $festividad['mes_hebreo']
            : '';

        $resumen = [];
        foreach (Socio::listarTodos('alta') as $socio) {
            $variables = [
                'nombre_festividad' => $festividad['nombre'],
                'fecha_gregoriana'  => self::formatearFechaEs($ocurrencia['fecha_gregoriana']),
                'fecha_hebrea'      => $fechaHebrea,
            ];
            $resumen[] = self::registrarYEnviar('festividad', $plantilla, $socio, $variables, (int) $ocurrencia['id']);
        }
        return $resumen;
    }

    private static function procesarShabat(array $ocurrencia): array
    {
        $plantilla = Plantilla::buscarActivaPorTipo('shabat');
        if (!$plantilla) {
            return ["No hay una plantilla activa de tipo 'shabat'. Créala en Plantillas antes de que esto funcione."];
        }

        // Horarios de entrada y salida de Shabat para Ceuta (se consultan una sola vez para todos los socios)
        $horarios = [];
        try {
            $config = \App\Models\ConfigComunidad::obtener();
            $horarios = (new \App\Services\HebcalService())->proximoShabat((float) $config['latitud'], (float) $config['longitud']);
        } catch (\Throwable $e) {
            $horarios = [];
        }
        $varsShabat = self::variablesShabat($ocurrencia, $horarios);

        $resumen = [];
        if (empty($varsShabat['hora_entrada'])) {
            $resumen[] = 'AVISO: no se pudieron obtener las horas de Shabat de Hebcal; el mensaje sale sin horarios.';
        }
        foreach (Socio::listarTodos('alta') as $socio) {
            $variables = $varsShabat;
            $resumen[] = self::registrarYEnviar('shabat', $plantilla, $socio, $variables, (int) $ocurrencia['id']);
        }
        return $resumen;
    }

    /**
     * Variables de la plantilla de Shabat. La ocurrencia es del viernes (entrada); el Shabat es el sábado siguiente.
     * Horas y parashá salen de Hebcal (vacías si no constan); minjá, shajrit, seudá y motivo, de la pantalla Shabbat.
     */
    public static function variablesShabat(array $ocurrencia, array $horarios): array
    {
        $sabado = (new DateTime($ocurrencia['fecha_gregoriana']))->modify('+1 day')->format('Y-m-d');
        $semana = \App\Models\ShabatSemana::datosParaMensaje($sabado);
        $v = [
            'fecha_hebrea'     => \App\Services\HebcalService::fechaHebreaTexto($sabado),
            'fecha_gregoriana' => self::formatearFechaEs($sabado),
            'hora_entrada' => '', 'hora_salida' => '', 'parasha' => '',
            'horario_minja_viernes'  => $semana['minja_viernes'] !== '' ? $semana['minja_viernes'] : 'por confirmar',
            'horario_shajrit_sabado' => $semana['shajrit_sabado'] !== '' ? $semana['shajrit_sabado'] : 'por confirmar',
            'seuda_ofrecida_por' => $semana['seuda_ofrecida_por'],
            'motivo'             => $semana['motivo'],
            'bloque_seuda'       => '',
        ];
        if ($semana['seuda_ofrecida_por'] !== '') {
            $v['bloque_seuda'] = 'SEUDA SHELISHIT OFRECIDA POR: ' . $semana['seuda_ofrecida_por']
                . ($semana['motivo'] !== '' ? "\n\nMOTIVO: " . $semana['motivo'] : '');
        }
        $entrada = $horarios['entrada'] ?? null;
        // Solo se usan los horarios si corresponden al Shabat de esta ocurrencia
        if ($entrada instanceof \DateTime && $entrada->format('Y-m-d') === $ocurrencia['fecha_gregoriana']) {
            $v['hora_entrada'] = $entrada->format('H:i');
            if (($horarios['salida'] ?? null) instanceof \DateTime) {
                $v['hora_salida'] = $horarios['salida']->format('H:i');
            }
            if (!empty($horarios['parashat'])) {
                $v['parasha'] = preg_replace('/^Parashá\s+/u', '', \App\Services\HebcalService::traducirEvento((string) $horarios['parashat']));
            }
        }
        return $v;
    }

    /**
     * Registra el envío en envios_log para cada canal disponible del socio,
     * e intenta enviarlo de verdad por email (WhatsApp queda "pendiente"
     * hasta que se integre Twilio en el siguiente módulo).
     */
    private static function registrarYEnviar(string $tipo, array $plantilla, array $socio, array $variables, int $ocurrenciaId): string
    {
        $mensaje = preg_replace("/\n{3,}/", "\n\n", trim(PlantillaService::renderizar($plantilla['cuerpo'], $variables)));
        $lineas = [];

        $enviarWhatsapp = in_array($plantilla['canal'], ['whatsapp', 'ambos'], true) && !empty($socio['telefono_movil']);
        $enviarEmail    = in_array($plantilla['canal'], ['email', 'ambos'], true) && !empty($socio['email']);

        if ($enviarWhatsapp) {
            self::registrarEnvio($tipo, $ocurrenciaId, $socio, $socio['telefono_movil'], 'whatsapp', $mensaje, 'pendiente', 'Integración con Twilio pendiente de configurar.');
            $lineas[] = "WhatsApp a {$socio['telefono_movil']}: pendiente (falta integrar Twilio).";
        }

        if ($enviarEmail) {
            $asunto = PlantillaService::renderizar($plantilla['asunto'] ?? 'Comunidad Israelita de Ceuta', $variables);
            $enviado = self::enviarEmailReal($socio['email'], $asunto, $mensaje);
            self::registrarEnvio($tipo, $ocurrenciaId, $socio, $socio['email'], 'email', $mensaje,
                $enviado ? 'enviado' : 'fallido',
                $enviado ? null : 'Fallo al enviar con mail() de PHP. Revisa la configuración de correo del servidor.');
            $lineas[] = "Email a {$socio['email']}: " . ($enviado ? 'enviado' : 'FALLO');
        }

        if (!$enviarWhatsapp && !$enviarEmail) {
            $lineas[] = "Socio {$socio['apellidos']}: sin teléfono ni email disponible para el canal de la plantilla, no se envía nada.";
        }

        return implode(' / ', $lineas);
    }

    private static function registrarEnvio(string $tipo, int $ocurrenciaId, array $socio, string $destinatario, string $canal, string $mensaje, string $estado, ?string $error): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO envios_log (tipo, ocurrencia_id, socio_id, destinatario, canal, mensaje_enviado, estado, mensaje_error)
             VALUES (:tipo, :ocurrencia_id, :socio_id, :destinatario, :canal, :mensaje_enviado, :estado, :mensaje_error)'
        );
        $stmt->execute([
            'tipo'            => $tipo,
            'ocurrencia_id'   => $ocurrenciaId,
            'socio_id'        => $socio['id'],
            'destinatario'    => $destinatario,
            'canal'           => $canal,
            'mensaje_enviado' => $mensaje,
            'estado'          => $estado,
            'mensaje_error'   => $error,
        ]);
    }

    /**
     * Envío real por email usando la función mail() nativa de PHP.
     * En un hosting cPanel normal esto funciona sin configuración adicional
     * (usa el sendmail local). En XAMPP local NO funciona salvo que
     * configures un SMTP en php.ini — es normal que falle en local.
     */
    private static function enviarEmailReal(string $destinatario, string $asunto, string $cuerpo): bool
    {
        $cabeceras = "Content-Type: text/plain; charset=UTF-8\r\n";
        return @mail($destinatario, $asunto, $cuerpo, $cabeceras);
    }

    private static function formatearFechaEs(string $fechaYmd): string
    {
        $fecha = new DateTime($fechaYmd);
        $meses = ['enero','febrero','marzo','abril','mayo','junio','julio','agosto','septiembre','octubre','noviembre','diciembre'];
        return (int) $fecha->format('j') . ' de ' . $meses[(int) $fecha->format('n') - 1] . ' de ' . $fecha->format('Y');
    }
}
