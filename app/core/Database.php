<?php

namespace App\Core;

use PDO;
use PDOException;

/**
 * Conexión PDO única compartida por toda la aplicación (patrón singleton).
 * Evita abrir una conexión nueva en cada modelo.
 */
class Database
{
    private static ?PDO $instance = null;

    public static function getConnection(): PDO
    {
        if (self::$instance === null) {
            $config = require __DIR__ . '/../config/config.php';
            $db = $config['db'];

            $dsn = "mysql:host={$db['host']};dbname={$db['name']};charset={$db['charset']}";

            try {
                self::$instance = new PDO($dsn, $db['user'], $db['pass'], [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]);
            } catch (PDOException $e) {
                // No mostrar detalles de conexión al usuario final
                error_log('Error de conexión a BD: ' . $e->getMessage());
                http_response_code(500);
                die('Error de conexión con la base de datos. Contacte con el administrador.');
            }
        }

        return self::$instance;
    }
}
