<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Plantilla;

class PlantillasController extends Controller
{
    public function index(): void
    {
        $this->requerirRol(['administrador']);
        $this->render('plantillas.index', ['plantillas' => Plantilla::listarTodas()]);
    }

    public function mostrarEditar(string $id): void
    {
        $this->requerirRol(['administrador']);
        $plantilla = Plantilla::buscarPorId((int) $id);
        if (!$plantilla) {
            http_response_code(404);
            die('Plantilla no encontrada.');
        }
        $this->render('plantillas.editar', ['plantilla' => $plantilla, 'guardado' => false]);
    }

    public function actualizar(string $id): void
    {
        $this->requerirRol(['administrador']);
        Plantilla::actualizar((int) $id, $_POST);
        $this->render('plantillas.editar', ['plantilla' => Plantilla::buscarPorId((int) $id), 'guardado' => true]);
    }
}
