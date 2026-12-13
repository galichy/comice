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

        $idAcr = strtoupper(preg_replace('/\s+/', '', (string) ($_POST['sepa_identificador_acreedor'] ?? '')));
        if ($idAcr !== '' && !preg_match('/^ES\d{2}[A-Z0-9]{3}[A-Z0-9]{9}$/', $idAcr)) {
            $errores[] = 'El identificador del acreedor SEPA debe tener el formato ES + 2 dígitos + 3 caracteres (sufijo, normalmente 000) + CIF de 9 caracteres. Ej.: ES12000G12345678.';
        }
        if (mb_strlen((string) ($_POST['sepa_nombre_acreedor'] ?? '')) > 70) {
            $errores[] = 'El nombre del acreedor SEPA admite como máximo 70 caracteres.';
        }

        if (!empty($errores)) {
            $this->render('config_comunidad.editar', ['config' => $_POST, 'errores' => $errores, 'guardado' => false]);
            return;
        }

        ConfigComunidad::actualizar($_POST);
        $this->render('config_comunidad.editar', ['config' => ConfigComunidad::obtener(), 'errores' => [], 'guardado' => true]);
    }
}
