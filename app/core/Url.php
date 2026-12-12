<?php

namespace App\Core;

/**
 * Genera URLs correctas tanto si la app vive en la raíz del dominio
 * (ej. http://comunidad-ceuta.local/) como en una subcarpeta
 * (ej. http://localhost/comunidad-ceuta/public/). La ruta base se
 * detecta automáticamente a partir de dónde está public/index.php,
 * así no hay que configurar nada a mano ni mantenerlo sincronizado.
 */
class Url
{
    private static ?string $base = null;

    public static function detectarBase(): void
    {
        // dirname(SCRIPT_NAME) da la carpeta donde vive index.php,
        // relativa a la raíz del dominio. Ej: "/comunidad-ceuta/public" o "/"
        $base = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
        self::$base = rtrim($base, '/'); // sin barra final
    }

    /** Ruta base detectada, ej: "/comunidad-ceuta/public" o "" si está en la raíz */
    public static function base(): string
    {
        if (self::$base === null) {
            self::detectarBase();
        }
        return self::$base;
    }

    /** Convierte una ruta de la app ("/dashboard") en la URL completa correcta */
    public static function to(string $ruta): string
    {
        return self::base() . $ruta;
    }
}
