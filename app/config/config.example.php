<?php
/**
 * Configuración general de la aplicación.
 * IMPORTANTE: en producción, mover las credenciales fuera del código
 * (por ejemplo a un archivo .env fuera del document root) si el hosting
 * lo permite. Como mínimo, este archivo NUNCA debe estar dentro de /public.
 */

return [
    'db' => [
        'host'    => 'localhost',
        'name'    => 'comunidad_ceuta',
        'user'    => 'CAMBIAR_USUARIO_BD',
        'pass'    => 'CAMBIAR_PASSWORD_BD',
        'charset' => 'utf8mb4',
    ],

    'app' => [
        'nombre'   => 'Comunidad Israelita de Ceuta',
        'url_base' => '/', // ej: '/app/' si no está en la raíz del dominio
        'debug'    => false, // poner a true solo en desarrollo local
    ],

    'session' => [
        'nombre'  => 'comunidad_ceuta_session',
        'minutos_expiracion' => 120,
    ],
];
