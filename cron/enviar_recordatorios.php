<?php
/**
 * Ejecutar UNA VEZ AL DÍA vía cron de cPanel, ej:
 *   php /home/usuario/comunidad-ceuta/cron/enviar_recordatorios.php
 *
 * Qué hace, en orden:
 *  1. Sincroniza con Hebcal las próximas fechas de: aniversarios (Najalot/Hilulot),
 *     festividades activas, y el próximo Shabat. Esto añade filas nuevas a
 *     ocurrencias_recordatorio si no existían ya (no duplica si se ejecuta más de una vez).
 *  2. Busca en ocurrencias_recordatorio las que tocan hoy (o antes, por si el cron
 *     falló algún día) y aún no se han enviado.
 *  3. Para cada una, calcula destinatarios, rellena la plantilla correspondiente,
 *     y registra + intenta enviar (email real vía mail() de PHP; WhatsApp queda
 *     registrado como "pendiente" hasta integrar Twilio).
 *  4. Marca cada ocurrencia como enviada para no repetirla mañana.
 *
 * IMPORTANTE: este script necesita salida a internet hacia hebcal.com. Si el
 * hosting bloquea salidas HTTP salientes, falla el paso 1 (se registra el
 * error pero el script no se detiene del todo).
 */

require __DIR__ . '/../app/autoload.php';

use App\Models\ConfigComunidad;
use App\Models\OcurrenciaRecordatorio;
use App\Services\HebcalService;
use App\Services\EnvioService;

echo "=== Recordatorios — " . date('Y-m-d H:i:s') . " ===\n";

$config = ConfigComunidad::obtener();
if (empty($config)) {
    die("No hay fila de configuración en config_comunidad. Revisa la base de datos.\n");
}

$hebcal = new HebcalService();

echo "\n--- Paso 1: sincronizando fechas con Hebcal ---\n";

$erroresAniversarios = OcurrenciaRecordatorio::sincronizarAniversarios($hebcal);
foreach ($erroresAniversarios as $e) {
    echo "  [AVISO] {$e}\n";
}

$erroresFestividades = OcurrenciaRecordatorio::sincronizarFestividades($hebcal, (float) $config['latitud'], (float) $config['longitud']);
foreach ($erroresFestividades as $e) {
    echo "  [AVISO] {$e}\n";
}

$erroresShabat = OcurrenciaRecordatorio::sincronizarShabat($hebcal, $config);
foreach ($erroresShabat as $e) {
    echo "  [AVISO] {$e}\n";
}

echo "Sincronización completada.\n";

echo "\n--- Paso 2: procesando recordatorios pendientes de hoy ---\n";

$pendientes = OcurrenciaRecordatorio::pendientesDeHoy((string) $config['hora_envio_recordatorio_shabat']);

if (empty($pendientes)) {
    echo "No hay recordatorios pendientes para hoy.\n";
} else {
    foreach ($pendientes as $ocurrencia) {
        echo "\nOcurrencia #{$ocurrencia['id']} (tipo: {$ocurrencia['tipo']}, fecha del evento: {$ocurrencia['fecha_gregoriana']}):\n";

        $resumen = EnvioService::procesarOcurrencia($ocurrencia);
        foreach ($resumen as $linea) {
            echo "  - {$linea}\n";
        }

        OcurrenciaRecordatorio::marcarEnviada((int) $ocurrencia['id']);
    }
}

echo "\n=== Fin ===\n";
