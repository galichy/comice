<?php
/**
 * Autoloader mínimo, sin Composer.
 * Convierte App\Core\Router  ->  app/core/Router.php
 * (Los directorios están en minúscula, las clases en PascalCase, según convención de este proyecto)
 */
spl_autoload_register(function (string $clase) {
    $prefijo = 'App\\';

    if (strncmp($prefijo, $clase, strlen($prefijo)) !== 0) {
        return; // no es una clase de nuestro namespace
    }

    $resto = substr($clase, strlen($prefijo));         // ej: Controllers\SociosController
    $partes = explode('\\', $resto);
    $nombreClase = array_pop($partes);                  // ej: SociosController
    $carpeta = strtolower(implode('/', $partes));        // ej: controllers

    $ruta = __DIR__ . '/' . $carpeta . '/' . $nombreClase . '.php';

    if (file_exists($ruta)) {
        require $ruta;
    }
});
