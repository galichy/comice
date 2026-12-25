<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Models\Movimiento;
use App\Models\Caja;
use App\Models\Categoria;
use App\Models\Socio;
use App\Services\DocumentoService;

class MovimientosController extends Controller
{
    public function index(): void
    {
        $this->requerirLogin();

        $filtros = [
            'caja_id' => $_GET['caja_id'] ?? null,
            'tipo'    => $_GET['tipo'] ?? null,
            'orden'   => (string) ($_GET['orden'] ?? ''),
            'dir'     => ($_GET['dir'] ?? '') === 'asc' ? 'asc' : 'desc',
        ];

        $this->render('movimientos.index', [
            'movimientos' => Movimiento::listarTodos($filtros),
            'cajas'       => Caja::listarTodas(),
            'filtros'     => $filtros,
        ]);
    }

    public function mostrarCrear(): void
    {
        $this->requerirRol(['administrador', 'tesorero']);

        $this->render('movimientos.crear', [
            'errores'    => [],
            'cajas'      => Caja::listarTodas(),
            'categorias' => Categoria::listarTodas(),
            'socios'     => Socio::listarTodos('alta'),
        ]);
    }

    public function crear(): void
    {
        $this->requerirRol(['administrador', 'tesorero']);

        $errores = $this->validar($_POST);
        if ($excedida = DocumentoService::errorSubidaExcedida()) {
            $errores = [$excedida];
        }

        // El justificante solo se procesa si el resto del formulario es correcto
        // (así no quedan PDF huérfanos en el servidor). Admite PDF o imágenes:
        // las imágenes se convierten a PDF optimizado automáticamente.
        $rutaGuardada = null;
        $archivos = DocumentoService::normalizar($_FILES['justificante'] ?? null);
        if (empty($errores) && $archivos) {
            $res = DocumentoService::guardar(
                $archivos,
                __DIR__ . '/../../storage/justificantes',
                'mov',
                'Justificante: ' . trim($_POST['concepto'] ?? '')
            );
            if ($res['error']) {
                $errores[] = $res['error'];
            } else {
                $rutaGuardada = $res['nombre'];
            }
        }

        if (!empty($errores)) {
            $this->render('movimientos.crear', [
                'errores'    => $errores,
                'datos'      => $_POST,
                'cajas'      => Caja::listarTodas(),
                'categorias' => Categoria::listarTodas(),
                'socios'     => Socio::listarTodos('alta'),
            ]);
            return;
        }

        $usuario = Auth::usuarioActual();
        $datos = $_POST;
        $datos['justificante_path'] = $rutaGuardada;
        try {
            Movimiento::crear($datos, $usuario['id']);
        } catch (\Throwable $e) {
            if ($rutaGuardada) {
                @unlink(__DIR__ . '/../../storage/justificantes/' . $rutaGuardada);
            }
            throw $e;
        }
        $this->redirigir('/movimientos');
    }

    /** Sirve el PDF del justificante (requiere sesión, no es de acceso público) */
    public function verJustificante(string $id): void
    {
        $this->requerirLogin();

        $mov = Movimiento::buscarPorId((int) $id);
        if (!$mov || empty($mov['justificante_path'])) {
            http_response_code(404);
            die('Justificante no encontrado.');
        }

        $ruta = __DIR__ . '/../../storage/justificantes/' . $mov['justificante_path'];
        if (!file_exists($ruta)) {
            http_response_code(404);
            die('El archivo ya no existe en el servidor.');
        }

        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="justificante_movimiento_' . $mov['id'] . '.pdf"');
        header('Content-Length: ' . filesize($ruta));
        readfile($ruta);
        exit;
    }

    public function eliminar(string $id): void
    {
        $this->requerirRol(['administrador']);
        Movimiento::eliminar((int) $id);
        $this->redirigir('/movimientos');
    }

    private function validar(array $datos): array
    {
        $errores = [];

        if (empty($datos['caja_id'])) {
            $errores[] = 'Debe seleccionar una caja.';
        }
        if (!in_array($datos['tipo'] ?? '', ['entrada', 'salida'], true)) {
            $errores[] = 'Debe indicar si es una entrada o una salida.';
        }
        if (trim($datos['concepto'] ?? '') === '') {
            $errores[] = 'El concepto es obligatorio.';
        }
        if (!is_numeric($datos['importe'] ?? '') || (float) $datos['importe'] <= 0) {
            $errores[] = 'El importe debe ser un número mayor que 0.';
        }
        if (empty($datos['fecha'])) {
            $errores[] = 'La fecha es obligatoria.';
        }

        return $errores;
    }
}
