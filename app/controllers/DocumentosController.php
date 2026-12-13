<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Url;
use App\Models\Documento;
use App\Services\DocumentoService;

class DocumentosController extends Controller
{
    private const ROLES_ESCRITURA = ['administrador', 'secretaria', 'tesorero'];

    private function directorio(): string
    {
        return __DIR__ . '/../../storage/documentos';
    }

    /** El rol "consulta" no ve los documentos marcados como confidenciales */
    private function veConfidenciales(): bool
    {
        return (Auth::usuarioActual()['rol_nombre'] ?? '') !== 'consulta';
    }

    public function index(): void
    {
        $this->requerirLogin();
        $verConf = $this->veConfidenciales();

        $filtros = [
            'q'          => trim($_GET['q'] ?? ''),
            'anio'       => $_GET['anio'] ?? '',
            'tipo'       => $_GET['tipo'] ?? '',
            'desde'      => $_GET['desde'] ?? '',
            'hasta'      => $_GET['hasta'] ?? '',
            'usuario_id' => $_GET['usuario_id'] ?? '',
        ];
        $pagina = max(1, (int) ($_GET['pagina'] ?? 1));
        $res = Documento::buscar($filtros, $pagina, $verConf);

        $this->render('documentos.index', [
            'filtros'   => $filtros,
            'pagina'    => min($pagina, $res['paginas']),
            'resultado' => $res,
            'anios'     => Documento::aniosConConteo($verConf),
            'usuarios'  => Documento::usuariosQueHanSubido(),
            'aviso'     => $_GET['aviso'] ?? '',
            'refAviso'  => $_GET['ref'] ?? '',
        ]);
    }

    public function mostrarCrear(): void
    {
        $this->requerirRol(self::ROLES_ESCRITURA);
        $anio = (int) date('Y');
        $this->render('documentos.crear', [
            'errores' => [],
            'datos'   => ['anio' => $anio, 'referencia' => Documento::siguienteReferencia($anio), 'tipo' => 'otro'],
        ]);
    }

    public function crear(): void
    {
        $this->requerirRol(self::ROLES_ESCRITURA);

        $datos = $_POST;
        $excedida = DocumentoService::errorSubidaExcedida();
        $errores = $excedida ? [$excedida] : $this->validar($datos, null);

        $archivos = DocumentoService::normalizar($_FILES['archivo'] ?? null);
        if (empty($errores) && !$archivos) {
            $errores[] = 'Seleccione el archivo escaneado (PDF o imagen).';
        }

        if (empty($errores)) {
            $res = DocumentoService::guardar(
                $archivos,
                $this->directorio() . '/' . (int) $datos['anio'],
                'doc',
                $datos['referencia'] . ' ' . $datos['titulo']
            );
            if ($res['error']) {
                $errores[] = $res['error'];
            }
        }

        if (!empty($errores)) {
            $this->render('documentos.crear', ['errores' => $errores, 'datos' => $datos]);
            return;
        }

        $rutaRelativa = (int) $datos['anio'] . '/' . $res['nombre'];
        $duplicado = Documento::buscarPorHash($res['meta']['hash_sha256']);

        try {
            Documento::crear($datos, Auth::usuarioActual()['id'], $rutaRelativa, $res['meta']);
        } catch (\Throwable $e) {
            @unlink($this->directorio() . '/' . $rutaRelativa);
            throw $e;
        }

        $destino = '/documentos?anio=' . (int) $datos['anio'];
        if ($duplicado) {
            // Aviso no bloqueante: puede haber motivos legítimos para archivarlo dos veces
            $destino .= '&aviso=duplicado&ref=' . urlencode($duplicado['referencia'] . ' (' . $duplicado['anio'] . ')');
        } else {
            $destino .= '&aviso=subido';
        }
        $this->redirigir($destino);
    }

    public function mostrarEditar(string $id): void
    {
        $this->requerirRol(self::ROLES_ESCRITURA);
        $doc = $this->documentoOError((int) $id);
        $this->render('documentos.editar', ['errores' => [], 'datos' => $doc, 'doc' => $doc]);
    }

    public function actualizar(string $id): void
    {
        $this->requerirRol(self::ROLES_ESCRITURA);
        $doc = $this->documentoOError((int) $id);

        $datos = $_POST;
        $errores = $this->validar($datos, (int) $id);
        if (!empty($errores)) {
            $this->render('documentos.editar', ['errores' => $errores, 'datos' => array_merge($doc, $datos), 'doc' => $doc]);
            return;
        }

        Documento::actualizar((int) $id, $datos);
        $this->redirigir('/documentos?anio=' . (int) $datos['anio'] . '&aviso=editado');
    }

    public function eliminar(string $id): void
    {
        $this->requerirRol(['administrador', 'secretaria']);
        $doc = $this->documentoOError((int) $id);
        Documento::eliminar((int) $id);
        $this->redirigir('/documentos?anio=' . (int) $doc['anio'] . '&aviso=eliminado');
    }

    /** Muestra el PDF en el navegador, o lo descarga con ?descargar=1 */
    public function ver(string $id): void
    {
        $this->requerirLogin();
        $doc = $this->documentoOError((int) $id);

        // Defensa en profundidad: la ruta guardada solo puede ser AAAA/nombre.pdf
        if (!preg_match('#^\d{4}/[A-Za-z0-9_]+\.pdf$#', $doc['archivo_path'])) {
            http_response_code(404);
            die('Ruta de archivo no válida.');
        }
        $ruta = $this->directorio() . '/' . $doc['archivo_path'];
        if (!is_file($ruta)) {
            http_response_code(404);
            die('El archivo ya no existe en el servidor.');
        }

        $nombre = preg_replace('/[^A-Za-z0-9._-]+/', '_', $doc['referencia']) . '.pdf';
        $modo = isset($_GET['descargar']) ? 'attachment' : 'inline';

        header('Content-Type: application/pdf');
        header('Content-Disposition: ' . $modo . '; filename="' . $nombre . '"');
        header('Content-Length: ' . filesize($ruta));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        readfile($ruta);
        exit;
    }

    /** Devuelve el documento o corta con 404; oculta los confidenciales al rol "consulta". */
    private function documentoOError(int $id): array
    {
        $doc = Documento::buscarPorId($id);
        if (!$doc || ($doc['confidencial'] && !$this->veConfidenciales())) {
            http_response_code(404);
            die('Documento no encontrado.');
        }
        return $doc;
    }

    /** Valida y completa $datos (año por defecto, referencia propuesta). */
    private function validar(array &$datos, ?int $docId): array
    {
        $errores = [];

        $datos['titulo'] = trim($datos['titulo'] ?? '');
        if ($datos['titulo'] === '') {
            $errores[] = 'El título es obligatorio.';
        }

        if (!isset(Documento::TIPOS[$datos['tipo'] ?? ''])) {
            $errores[] = 'Seleccione el tipo de documento.';
        }

        $fecha = trim($datos['fecha_documento'] ?? '');
        if ($fecha !== '') {
            $d = \DateTime::createFromFormat('Y-m-d', $fecha);
            if (!$d || $d->format('Y-m-d') !== $fecha) {
                $errores[] = 'La fecha del documento no es válida.';
                $fecha = '';
            }
        }
        $datos['fecha_documento'] = $fecha;

        // Año de archivo: el indicado o, si se deja vacío, el de la fecha del documento (o el actual)
        $anio = (int) ($datos['anio'] ?? 0);
        if ($anio === 0) {
            $anio = $fecha !== '' ? (int) substr($fecha, 0, 4) : (int) date('Y');
        }
        if ($anio < 1990 || $anio > (int) date('Y') + 1) {
            $errores[] = 'El año de archivo no es válido.';
        }
        $datos['anio'] = $anio;

        $ref = trim($datos['referencia'] ?? '');
        if ($ref === '' && !$errores) {
            $ref = Documento::siguienteReferencia($anio);
        }
        if ($ref === '') {
            // Solo se queda vacía si ya hay otro error (título, fecha o año); no se añade ruido
        } elseif (mb_strlen($ref) > 60) {
            $errores[] = 'La referencia no puede superar los 60 caracteres.';
        } elseif (!$errores && Documento::existeReferencia($anio, $ref, $docId)) {
            $errores[] = 'Ya existe un documento con la referencia «' . $ref . '» en ' . $anio . '. Use otra (la siguiente libre es ' . Documento::siguienteReferencia($anio) . ').';
        }
        $datos['referencia'] = $ref;

        return $errores;
    }
}
