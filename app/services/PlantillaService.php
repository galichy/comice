<?php

namespace App\Services;

class PlantillaService
{
    /**
     * Sustituye los placeholders {{clave}} de una plantilla por los valores
     * dados. Si falta algún valor para un placeholder presente en el texto,
     * lo deja vacío en vez de romper (mejor un mensaje con un hueco que un error).
     */
    public static function renderizar(string $texto, array $valores): string
    {
        return preg_replace_callback('/\{\{(\w+)\}\}/', function ($coincidencia) use ($valores) {
            $clave = $coincidencia[1];
            return $valores[$clave] ?? '';
        }, $texto);
    }
}
