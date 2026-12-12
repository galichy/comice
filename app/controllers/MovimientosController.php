<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Models\Movimiento;
use App\Models\Caja;
use App\Models\Categoria;
use App\Models\Socio;

class MovimientosController extends Controller
{
    public function index(): void
    {
        $this->requerirLogin();

        $filtros = [
            'caja_id' => $_GET['caja_id'] ?? null,
            'tipo'    => $_GET['tipo'] ?? null,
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

        $rutaGuardada = null;
        if (!empty($_FILES['justificante']['name'])) {
            [$rutaGuardada, $errorArchivo] = $this->procesarArchivoSubido($_FILES['justificante']);
            if ($errorArchivo) {
                $errores[] = $errorArchivo;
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
        Movimiento::crear($datos, $usuario['id']);
        $this->redirigir('/movimientos');
    }

    /**
     * Valida y guarda el PDF subido. Devuelve [nombreArchivoGuardado, mensajeError].
     * Comprueba el contenido real del archivo (no solo la extensión) para
     * evitar que alguien suba algo distinto a un PDF con el nombre cambiado.
     */
    private function procesarArchivoSubido(array $archivo): array
    {
        if ($archivo['error'] !== UPLOAD_ERR_OK) {
            return [null, 'Hubo un error al subir el archivo. Inténtalo de nuevo.'];
        }

        $tamanoMaximo = 10 * 1024 * 1024; // 10 MB
        if ($archivo['size'] > $tamanoMaximo) {
            return [null, 'El archivo no puede superar los 10 MB.'];
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $tipoReal = $finfo->file($archivo['tmp_name']);
        if ($tipoReal !== 'application/pdf') {
            return [null, 'El justificante debe ser un archivo PDF.'];
        }

        $directorio = __DIR__ . '/../../storage/justificantes';
        if (!is_dir($directorio)) {
            mkdir($directorio, 0755, true);
        }

        $nombreUnico = 'mov_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.pdf';
        $destino = $directorio . '/' . $nombreUnico;

        if (!move_uploaded_file($archivo['tmp_name'], $destino)) {
            return [null, 'No se pudo guardar el archivo en el servidor.'];
        }

        return [$nombreUnico, null];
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
