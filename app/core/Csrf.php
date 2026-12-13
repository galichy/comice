<?php

namespace App\Core;

/**
 * Protección CSRF mínima: un token por sesión que viaja en un campo oculto
 * de los formularios POST y se comprueba en el servidor.
 */
class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf'];
    }

    /** Campo oculto para incluir dentro de cada <form method="POST"> */
    public static function campo(): string
    {
        return '<input type="hidden" name="_csrf" value="' . self::token() . '">';
    }

    public static function valido(): bool
    {
        $enviado = $_POST['_csrf'] ?? '';
        return is_string($enviado) && $enviado !== '' && !empty($_SESSION['csrf'])
            && hash_equals($_SESSION['csrf'], $enviado);
    }
}
