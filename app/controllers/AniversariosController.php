<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Aniversario;
use App\Models\Socio;

class AniversariosController extends Controller
{
    public function index(): void
    {
        $this->requerirLogin();
        $this->render('aniversarios.index', ['aniversarios' => Aniversario::listarTodos()]);
    }

    public function mostrarCrear(): void
    {
        $this->requerirRol(['administrador', 'secretaria']);
        $this->render('aniversarios.crear', ['errores' => []]);
    }

    public function crear(): void
    {
        $this->requerirRol(['administrador', 'secretaria']);

        $errores = $this->validar($_POST);
        if (!empty($errores)) {
            $this->render('aniversarios.crear', ['errores' => $errores, 'datos' => $_POST]);
            return;
        }

        $id = Aniversario::crear($_POST);
        $this->redirigir('/aniversarios/editar/' . $id);
    }

    public function mostrarEditar(string $id): void
    {
        $this->requerirRol(['administrador', 'secretaria']);

        $aniversario = Aniversario::buscarPorId((int) $id);
        if (!$aniversario) {
            http_response_code(404);
            die('Aniversario no encontrado.');
        }

        $this->render('aniversarios.editar', [
            'aniversario'    => $aniversario,
            'errores'        => [],
            'destinatarios'  => Aniversario::listarDestinatarios((int) $id),
            'socios'         => Socio::listarTodos('alta'),
        ]);
    }

    public function actualizar(string $id): void
    {
        $this->requerirRol(['administrador', 'secretaria']);

        $errores = $this->validar($_POST);
        if (!empty($errores)) {
            $aniversario = Aniversario::buscarPorId((int) $id);
            $this->render('aniversarios.editar', [
                'aniversario'   => $aniversario,
                'errores'       => $errores,
                'destinatarios' => Aniversario::listarDestinatarios((int) $id),
                'socios'        => Socio::listarTodos('alta'),
            ]);
            return;
        }

        Aniversario::actualizar((int) $id, $_POST);
        $this->redirigir('/aniversarios/editar/' . $id);
    }

    public function eliminar(string $id): void
    {
        $this->requerirRol(['administrador']);
        Aniversario::eliminar((int) $id);
        $this->redirigir('/aniversarios');
    }

    public function agregarDestinatario(string $id): void
    {
        $this->requerirRol(['administrador', 'secretaria']);

        if (!empty($_POST['socio_id'])) {
            Aniversario::agregarDestinatario((int) $id, (int) $_POST['socio_id'], $_POST['parentesco'] ?? null);
        }

        $this->redirigir('/aniversarios/editar/' . $id);
    }

    public function quitarDestinatario(string $id, string $destinatarioId): void
    {
        $this->requerirRol(['administrador', 'secretaria']);
        Aniversario::quitarDestinatario((int) $destinatarioId);
        $this->redirigir('/aniversarios/editar/' . $id);
    }

    private function validar(array $datos): array
    {
        $errores = [];

        if (!in_array($datos['alcance'] ?? '', ['personal', 'comunitaria'], true)) {
            $errores[] = 'Debe indicar si es una Najala personal o una Hilula comunitaria.';
        }
        if (trim($datos['nombre'] ?? '') === '') {
            $errores[] = 'El nombre es obligatorio.';
        }
        $dia = (int) ($datos['dia_hebreo'] ?? 0);
        if ($dia < 1 || $dia > 30) {
            $errores[] = 'El día hebreo debe estar entre 1 y 30.';
        }
        $mesesValidos = ['Nisan','Iyar','Sivan','Tamuz','Av','Elul','Tishrei','Jeshvan','Kislev','Tevet','Shevat','Adar','Adar I','Adar II'];
        if (!in_array($datos['mes_hebreo'] ?? '', $mesesValidos, true)) {
            $errores[] = 'Debe seleccionar un mes hebreo válido.';
        }

        return $errores;
    }
}
