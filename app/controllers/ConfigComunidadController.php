<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\ConfigComunidad;

class ConfigComunidadController extends Controller
{
    public function mostrarEditar(): void
    {
        $this->requerirRol(['administrador']);
        $this->render('config_comunidad.editar', ['config' => ConfigComunidad::obtener(), 'errores' => [], 'guardado' => false]);
    }

    public function actualizar(): void
    {
        $this->requerirRol(['administrador']);

        $errores = [];
        if (!is_numeric($_POST['latitud'] ?? '') || !is_numeric($_POST['longitud'] ?? '')) {
            $errores[] = 'Latitud y longitud deben ser números.';
        }
        if (!is_numeric($_POST['minutos_antelacion_velas'] ?? '')) {
            $errores[] = 'Los minutos de antelación deben ser un número.';
        }

        if (!empty($errores)) {
            $this->render('config_comunidad.editar', ['config' => $_POST, 'errores' => $errores, 'guardado' => false]);
            return;
        }

        ConfigComunidad::actualizar($_POST);
        $this->render('config_comunidad.editar', ['config' => ConfigComunidad::obtener(), 'errores' => [], 'guardado' => true]);
    }
}
