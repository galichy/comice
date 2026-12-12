<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Festividad;
use PDOException;

class FestividadesController extends Controller
{
    public function index(): void
    {
        $this->requerirRol(['administrador']);
        $this->render('festividades.index', [
            'festividades' => Festividad::listarTodas(),
            'aviso'        => $_GET['aviso'] ?? null,
        ]);
    }

    public function mostrarCrear(): void
    {
        $this->requerirRol(['administrador']);
        $this->render('festividades.crear', ['datos' => ['tipo' => $_GET['tipo'] ?? 'local', 'modo' => 'hebreo'], 'errores' => []]);
    }

    public function crear(): void
    {
        $this->requerirRol(['administrador']);
        $errores = $this->validar($_POST, false);
        if ($errores) {
            $this->render('festividades.crear', ['datos' => $_POST, 'errores' => $errores]);
            return;
        }
        Festividad::crear($_POST);
        $this->redirigir('/festividades?aviso=creada');
    }

    public function mostrarEditar(string $id): void
    {
        $this->requerirRol(['administrador']);
        $festividad = Festividad::buscarPorId((int) $id);
        if (!$festividad) {
            http_response_code(404);
            die('Recordatorio no encontrado.');
        }
        $festividad['modo'] = $festividad['fecha_unica'] ? 'gregoriana' : 'hebreo';
        $this->render('festividades.editar', ['festividad' => $festividad, 'errores' => []]);
    }

    public function actualizar(string $id): void
    {
        $this->requerirRol(['administrador']);
        $actual = Festividad::buscarPorId((int) $id);
        if (!$actual) {
            http_response_code(404);
            die('Recordatorio no encontrado.');
        }
        $errores = $this->validar($_POST, Festividad::esPredefinida($actual));
        if ($errores) {
            $this->render('festividades.editar', ['festividad' => array_merge($actual, $_POST, ['id' => $actual['id'], 'hebcal_event_key' => $actual['hebcal_event_key']]), 'errores' => $errores]);
            return;
        }
        Festividad::actualizar((int) $id, $_POST);
        $this->redirigir('/festividades?aviso=guardada');
    }

    public function eliminar(string $id): void
    {
        $this->requerirRol(['administrador']);
        try {
            Festividad::eliminar((int) $id);
            $this->redirigir('/festividades?aviso=eliminada');
        } catch (PDOException $e) {
            // Tiene envíos registrados: se conserva el histórico y se aconseja desactivar
            $this->redirigir('/festividades?aviso=conhistorial');
        }
    }

    private function validar(array $d, bool $predefinida): array
    {
        $errores = [];
        if (trim((string) ($d['nombre'] ?? '')) === '') {
            $errores[] = 'El nombre es obligatorio.';
        }
        if ((int) ($d['dias_antelacion'] ?? 0) < 0) {
            $errores[] = 'Los días de antelación no pueden ser negativos.';
        }
        if ($predefinida) {
            return $errores;
        }
        if (!isset(Festividad::TIPOS[$d['tipo'] ?? ''])) {
            $errores[] = 'Elige un tipo.';
        }
        $modo = $d['modo'] ?? '';
        if ($modo === 'hebreo') {
            $dia = (int) ($d['dia_hebreo'] ?? 0);
            if ($dia < 1 || $dia > 30) {
                $errores[] = 'El día hebreo debe estar entre 1 y 30.';
            }
            if (!in_array($d['mes_hebreo'] ?? '', Festividad::MESES, true)) {
                $errores[] = 'Elige el mes hebreo.';
            }
        } elseif ($modo === 'gregoriana') {
            $f = \DateTime::createFromFormat('Y-m-d', (string) ($d['fecha_unica'] ?? ''));
            if (!$f || $f->format('Y-m-d') !== $d['fecha_unica']) {
                $errores[] = 'Indica una fecha válida.';
            }
        } else {
            $errores[] = 'Indica cuándo se produce (fecha hebrea anual o fecha concreta).';
        }
        return $errores;
    }
}
