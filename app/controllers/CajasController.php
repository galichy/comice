<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Caja;
use App\Models\Banco;

class CajasController extends Controller
{
    public function index(): void
    {
        $this->requerirLogin();
        $this->render('cajas.index', ['cajas' => Caja::listarTodas()]);
    }

    public function mostrarCrear(): void
    {
        $this->requerirRol(['administrador', 'tesorero']);
        $this->render('cajas.crear', ['errores' => [], 'bancos' => Banco::listarTodos()]);
    }

    public function crear(): void
    {
        $this->requerirRol(['administrador', 'tesorero']);

        $errores = $this->validar($_POST);
        if (!empty($errores)) {
            $this->render('cajas.crear', [
                'errores' => $errores,
                'datos'   => $_POST,
                'bancos'  => Banco::listarTodos(),
            ]);
            return;
        }

        Caja::crear($_POST);
        $this->redirigir('/cajas');
    }

    public function mostrarEditar(string $id): void
    {
        $this->requerirRol(['administrador', 'tesorero']);
        $caja = Caja::buscarPorId((int) $id);
        if (!$caja) {
            http_response_code(404);
            die('Caja no encontrada.');
        }
        $this->render('cajas.editar', [
            'caja'   => $caja,
            'errores'=> [],
            'bancos' => Banco::listarTodos(),
        ]);
    }

    public function actualizar(string $id): void
    {
        $this->requerirRol(['administrador', 'tesorero']);

        $errores = $this->validar($_POST);
        if (!empty($errores)) {
            $caja = Caja::buscarPorId((int) $id);
            $this->render('cajas.editar', [
                'caja'   => $caja,
                'errores'=> $errores,
                'bancos' => Banco::listarTodos(),
            ]);
            return;
        }

        Caja::actualizar((int) $id, $_POST);
        $this->redirigir('/cajas');
    }

    public function desactivar(string $id): void
    {
        $this->requerirRol(['administrador']);
        Caja::cambiarEstado((int) $id, false);
        $this->redirigir('/cajas');
    }

    public function activar(string $id): void
    {
        $this->requerirRol(['administrador']);
        Caja::cambiarEstado((int) $id, true);
        $this->redirigir('/cajas');
    }

    private function validar(array $datos): array
    {
        $errores = [];

        if (trim($datos['nombre'] ?? '') === '') {
            $errores[] = 'El nombre de la caja es obligatorio.';
        }
        if (!in_array($datos['tipo'] ?? '', ['banco', 'efectivo'], true)) {
            $errores[] = 'Debe indicar el tipo de caja (banco o efectivo).';
        }
        if (($datos['tipo'] ?? '') === 'banco' && empty($datos['banco_id'])) {
            $errores[] = 'Debe seleccionar a qué banco pertenece esta caja.';
        }

        return $errores;
    }
}
