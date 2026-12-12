<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Socio;

class SociosController extends Controller
{
    public function index(): void
    {
        $this->requerirLogin();

        $filtro = $_GET['estado'] ?? null;
        $socios = Socio::listarTodos($filtro);

        $this->render('socios.index', [
            'socios' => $socios,
            'filtro' => $filtro,
        ]);
    }

    public function mostrarCrear(): void
    {
        $this->requerirRol(['administrador', 'secretaria']);
        $this->render('socios.crear', ['errores' => []]);
    }

    public function crear(): void
    {
        $this->requerirRol(['administrador', 'secretaria']);

        $errores = $this->validar($_POST);

        if (!empty($errores)) {
            $this->render('socios.crear', ['errores' => $errores, 'datos' => $_POST]);
            return;
        }

        $datos = $_POST;
        $datos['fecha_alta'] = $datos['fecha_alta'] ?? date('Y-m-d');

        Socio::crear($datos);
        $this->redirigir('/socios');
    }

    public function mostrarEditar(string $id): void
    {
        $this->requerirRol(['administrador', 'secretaria']);

        $socio = Socio::buscarPorId((int) $id);
        if (!$socio) {
            http_response_code(404);
            die('Socio no encontrado.');
        }

        $this->render('socios.editar', ['socio' => $socio, 'errores' => []]);
    }

    public function actualizar(string $id): void
    {
        $this->requerirRol(['administrador', 'secretaria']);

        $errores = $this->validar($_POST);

        if (!empty($errores)) {
            $socio = Socio::buscarPorId((int) $id);
            $this->render('socios.editar', ['socio' => $socio, 'errores' => $errores]);
            return;
        }

        Socio::actualizar((int) $id, $_POST);
        $this->redirigir('/socios');
    }

    public function darDeBaja(string $id): void
    {
        $this->requerirRol(['administrador']);
        Socio::darDeBaja((int) $id);
        $this->redirigir('/socios');
    }

    /** Validación mínima de campos obligatorios. Ampliar según necesidad. */
    private function validar(array $datos): array
    {
        $errores = [];

        if (trim($datos['nombre'] ?? '') === '') {
            $errores[] = 'El nombre es obligatorio.';
        }
        if (trim($datos['apellidos'] ?? '') === '') {
            $errores[] = 'Los apellidos son obligatorios.';
        }
        if (trim($datos['telefono_movil'] ?? '') === '') {
            $errores[] = 'El teléfono móvil es obligatorio (imprescindible para WhatsApp).';
        }
        if (!empty($datos['email']) && !filter_var($datos['email'], FILTER_VALIDATE_EMAIL)) {
            $errores[] = 'El email no tiene un formato válido.';
        }

        return $errores;
    }
}
