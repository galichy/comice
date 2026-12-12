<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Categoria;

class CategoriasController extends Controller
{
    public function index(): void
    {
        $this->requerirRol(['administrador']);
        $this->render('categorias.index', ['categorias' => Categoria::listarTodas()]);
    }

    public function mostrarCrear(): void
    {
        $this->requerirRol(['administrador']);
        $this->render('categorias.crear', ['errores' => []]);
    }

    public function crear(): void
    {
        $this->requerirRol(['administrador']);

        $errores = $this->validar($_POST);
        if (!empty($errores)) {
            $this->render('categorias.crear', ['errores' => $errores, 'datos' => $_POST]);
            return;
        }

        Categoria::crear($_POST);
        $this->redirigir('/categorias');
    }

    public function mostrarEditar(string $id): void
    {
        $this->requerirRol(['administrador']);
        $categoria = Categoria::buscarPorId((int) $id);
        if (!$categoria) {
            http_response_code(404);
            die('Categoría no encontrada.');
        }
        $this->render('categorias.editar', ['categoria' => $categoria, 'errores' => []]);
    }

    public function actualizar(string $id): void
    {
        $this->requerirRol(['administrador']);

        $errores = $this->validar($_POST);
        if (!empty($errores)) {
            $categoria = Categoria::buscarPorId((int) $id);
            $this->render('categorias.editar', ['categoria' => $categoria, 'errores' => $errores]);
            return;
        }

        Categoria::actualizar((int) $id, $_POST);
        $this->redirigir('/categorias');
    }

    public function eliminar(string $id): void
    {
        $this->requerirRol(['administrador']);

        $id = (int) $id;
        if (Categoria::tieneMovimientosAsociados($id)) {
            $this->redirigir('/categorias?error=tiene_movimientos');
            return;
        }

        Categoria::eliminar($id);
        $this->redirigir('/categorias');
    }

    private function validar(array $datos): array
    {
        $errores = [];
        if (trim($datos['nombre'] ?? '') === '') {
            $errores[] = 'El nombre de la categoría es obligatorio.';
        }
        if (!in_array($datos['tipo'] ?? '', ['entrada', 'salida'], true)) {
            $errores[] = 'Debe indicar si es una categoría de entrada o de salida.';
        }
        return $errores;
    }
}
