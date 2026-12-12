<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Banco;

class BancosController extends Controller
{
    public function index(): void
    {
        $this->requerirLogin();
        $this->render('bancos.index', ['bancos' => Banco::listarTodos()]);
    }

    public function mostrarCrear(): void
    {
        $this->requerirRol(['administrador', 'tesorero']);
        $this->render('bancos.crear', ['errores' => []]);
    }

    public function crear(): void
    {
        $this->requerirRol(['administrador', 'tesorero']);

        $errores = $this->validar($_POST);
        if (!empty($errores)) {
            $this->render('bancos.crear', ['errores' => $errores, 'datos' => $_POST]);
            return;
        }

        Banco::crear($_POST);
        $this->redirigir('/bancos');
    }

    public function mostrarEditar(string $id): void
    {
        $this->requerirRol(['administrador', 'tesorero']);
        $banco = Banco::buscarPorId((int) $id);
        if (!$banco) {
            http_response_code(404);
            die('Banco no encontrado.');
        }
        $this->render('bancos.editar', ['banco' => $banco, 'errores' => []]);
    }

    public function actualizar(string $id): void
    {
        $this->requerirRol(['administrador', 'tesorero']);

        $errores = $this->validar($_POST);
        if (!empty($errores)) {
            $banco = Banco::buscarPorId((int) $id);
            $this->render('bancos.editar', ['banco' => $banco, 'errores' => $errores]);
            return;
        }

        Banco::actualizar((int) $id, $_POST);
        $this->redirigir('/bancos');
    }

    public function eliminar(string $id): void
    {
        $this->requerirRol(['administrador']);

        $id = (int) $id;
        if (Banco::tieneCajasAsociadas($id)) {
            // No lo borramos: hay cajas que dependen de este banco.
            // Redirigimos con un aviso simple vía query string.
            $this->redirigir('/bancos?error=tiene_cajas');
            return;
        }

        Banco::eliminar($id);
        $this->redirigir('/bancos');
    }

    private function validar(array $datos): array
    {
        $errores = [];
        if (trim($datos['nombre'] ?? '') === '') {
            $errores[] = 'El nombre del banco es obligatorio.';
        }
        return $errores;
    }
}
