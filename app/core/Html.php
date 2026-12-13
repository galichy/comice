<?php

namespace App\Core;

/** Pequeños ayudantes para las vistas. */
class Html
{
    /**
     * Botón con aspecto de enlace que envía un POST con token CSRF.
     * Se usa en todas las acciones que modifican datos (eliminar, dar de baja, activar…),
     * que nunca deben poder lanzarse con un simple enlace.
     */
    public static function botonPost(string $url, string $texto, string $confirmar = '', string $clase = 'enlace'): string
    {
        $onsubmit = $confirmar !== ''
            ? ' onsubmit="return confirm(' . htmlspecialchars(json_encode($confirmar, JSON_UNESCAPED_UNICODE), ENT_QUOTES) . ')"'
            : '';
        return '<form method="POST" action="' . htmlspecialchars($url, ENT_QUOTES) . '" class="en-linea"' . $onsubmit . '>'
            . Csrf::campo()
            . '<button type="submit" class="' . htmlspecialchars($clase, ENT_QUOTES) . '">' . htmlspecialchars($texto) . '</button></form>';
    }
}
