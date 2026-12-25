<?php
// Aplica las migraciones pendientes desde la línea de comandos: php cron/migrar.php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/../app/autoload.php';
foreach (\App\Services\Migrador::aplicarPendientes() as $r) {
    echo $r['nombre'] . ': ' . $r['resultado'] . ($r['error'] ? ' — ' . $r['error'] : '') . "\n";
}
echo "Hecho.\n";
