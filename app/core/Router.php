<?php

namespace App\Core;

/**
 * Router muy simple, sin dependencias externas.
 * Registra rutas con get()/post() y las resuelve comparando contra la URL actual.
 * Soporta parámetros dinámicos con la sintaxis {nombre}, ej: /socios/editar/{id}
 */
class Router
{
    private array $rutas = [];

    public function get(string $ruta, string $controlador, string $accion): void
    {
        $this->registrar('GET', $ruta, $controlador, $accion);
    }

    public function post(string $ruta, string $controlador, string $accion): void
    {
        $this->registrar('POST', $ruta, $controlador, $accion);
    }

    private function registrar(string $metodo, string $ruta, string $controlador, string $accion): void
    {
        $this->rutas[] = compact('metodo', 'ruta', 'controlador', 'accion');
    }

    public function resolver(string $uriActual, string $metodoActual): void
    {
        $uriActual = strtok($uriActual, '?'); // quitar query string

        // Quitar el prefijo de la carpeta donde vive la app (ej. "/comunidad-ceuta/public")
        $base = Url::base();
        if ($base !== '' && strpos($uriActual, $base) === 0) {
            $uriActual = substr($uriActual, strlen($base));
        }

        $uriActual = rtrim($uriActual, '/');
        if ($uriActual === '') {
            $uriActual = '/';
        }

        // Protección CSRF para TODA petición POST (salvo el login, que aún no tiene sesión).
        // Si la subida superó post_max_size, PHP descarta el formulario entero: se deja pasar
        // porque el controlador responde con su propio aviso y no llega a guardar nada.
        if ($metodoActual === 'POST' && $uriActual !== '/login'
            && !Csrf::valido() && !\App\Services\DocumentoService::errorSubidaExcedida()) {
            http_response_code(419);
            die('La sesión del formulario ha caducado o la petición no es válida. Vuelva atrás, recargue la página e inténtelo de nuevo.');
        }

        foreach ($this->rutas as $ruta) {
            if ($ruta['metodo'] !== $metodoActual) {
                continue;
            }

            $patron = preg_replace('#\{[a-zA-Z_]+\}#', '([^/]+)', rtrim($ruta['ruta'], '/'));
            $patron = $patron === '' ? '/' : $patron;

            if (preg_match('#^' . $patron . '$#', $uriActual, $coincidencias)) {
                array_shift($coincidencias); // quitar la coincidencia completa
                $this->ejecutar($ruta['controlador'], $ruta['accion'], $coincidencias);
                return;
            }
        }

        http_response_code(404);
        require __DIR__ . '/../views/404.php';
    }

    private function ejecutar(string $controlador, string $accion, array $parametros): void
    {
        $claseCompleta = "App\\Controllers\\{$controlador}";

        if (!class_exists($claseCompleta)) {
            http_response_code(500);
            die("Controlador no encontrado: {$claseCompleta}");
        }

        $instancia = new $claseCompleta();

        if (!method_exists($instancia, $accion)) {
            http_response_code(500);
            die("Acción no encontrada: {$accion} en {$claseCompleta}");
        }

        call_user_func_array([$instancia, $accion], $parametros);
    }
}
