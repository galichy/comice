<?php

namespace App\Controllers;

use App\Core\Auditoria;
use App\Core\Auth;
use App\Core\Controller;
use App\Models\ConfigComunidad;
use App\Models\SubvencionGasto;
use App\Services\DocumentoService;
use App\Services\PdfUnir;
use App\Services\SubvencionPdf;

class SubvencionesController extends Controller
{
    private const ROLES = ['administrador', 'tesorero', 'secretaria'];

    private function directorio(): string
    {
        return __DIR__ . '/../../storage/subvenciones';
    }

    private function anioValido(string $a): int
    {
        $n = (int) $a;
        if ($n < 2000 || $n > 2100) {
            http_response_code(404);
            die('Ejercicio no válido.');
        }
        return $n;
    }

    public function index(): void
    {
        $this->requerirRol(self::ROLES);
        $this->render('subvenciones.index', ['anios' => SubvencionGasto::anios(), 'actual' => (int) date('Y')]);
    }

    public function abrirAnio(): void
    {
        $this->requerirRol(self::ROLES);
        $this->redirigir('/subvenciones/' . $this->anioValido((string) ($_POST['anio'] ?? '')));
    }

    public function anio(string $anio): void
    {
        $this->requerirRol(self::ROLES);
        $anio = $this->anioValido($anio);
        $this->render('subvenciones.anio', [
            'anio' => $anio, 'gastos' => SubvencionGasto::listar($anio), 'partidas' => SubvencionGasto::partidas($anio),
            'errores' => [], 'datos' => ['fecha_gasto' => '', 'partida' => '', 'explicacion' => '', 'importe_gasto' => '', 'importe_subvencionable' => ''],
            'aviso' => $_GET['aviso'] ?? '',
        ]);
    }

    public function crear(string $anio): void
    {
        $this->requerirRol(self::ROLES);
        $anio = $this->anioValido($anio);
        $datos = $_POST;
        $excedida = DocumentoService::errorSubidaExcedida();
        $errores = $excedida ? [$excedida] : $this->validar($datos);
        $archivos = DocumentoService::normalizar($_FILES['archivo'] ?? null);
        if (!$errores && !$archivos) {
            $errores[] = 'Adjunte el justificante (PDF o foto).';
        }
        if (!$errores) {
            $res = $this->guardarArchivo($archivos, $anio, $datos['partida']);
            if (is_string($res)) {
                $errores[] = $res;
            }
        }
        if ($errores) {
            $this->render('subvenciones.anio', [
                'anio' => $anio, 'gastos' => SubvencionGasto::listar($anio), 'partidas' => SubvencionGasto::partidas($anio),
                'errores' => $errores, 'datos' => $datos + ['explicacion' => ''], 'aviso' => '',
            ]);
            return;
        }
        $datos['importe_gasto'] = $datos['_gasto'];
        $datos['importe_subvencionable'] = $datos['_subv'];
        SubvencionGasto::crear($anio, $datos, Auth::usuarioActual()['id'] ?? null, $res['ruta'], $res['meta']);
        $this->redirigir('/subvenciones/' . $anio . '?aviso=subido');
    }

    public function mostrarEditar(string $id): void
    {
        $this->requerirRol(self::ROLES);
        $g = $this->gastoOError((int) $id);
        $this->render('subvenciones.editar', ['g' => $g, 'datos' => $g, 'errores' => [], 'partidas' => SubvencionGasto::partidas((int) $g['anio'])]);
    }

    public function actualizar(string $id): void
    {
        $this->requerirRol(self::ROLES);
        $g = $this->gastoOError((int) $id);
        $datos = $_POST;
        $excedida = DocumentoService::errorSubidaExcedida();
        $errores = $excedida ? [$excedida] : $this->validar($datos);
        $archivos = DocumentoService::normalizar($_FILES['archivo'] ?? null);
        $res = null;
        if (!$errores && $archivos) {
            $res = $this->guardarArchivo($archivos, (int) $g['anio'], $datos['partida']);
            if (is_string($res)) {
                $errores[] = $res;
            }
        }
        if ($errores) {
            $this->render('subvenciones.editar', ['g' => $g, 'datos' => array_merge($g, $datos), 'errores' => $errores, 'partidas' => SubvencionGasto::partidas((int) $g['anio'])]);
            return;
        }
        $datos['importe_gasto'] = $datos['_gasto'];
        $datos['importe_subvencionable'] = $datos['_subv'];
        SubvencionGasto::actualizar((int) $id, $datos, $res ? $res['ruta'] : null, $res ? $res['meta'] : []);
        $this->redirigir('/subvenciones/' . (int) $g['anio'] . '?aviso=editado');
    }

    public function eliminar(string $id): void
    {
        $this->requerirRol(self::ROLES);
        $g = $this->gastoOError((int) $id);
        SubvencionGasto::eliminar((int) $id);
        $this->redirigir('/subvenciones/' . (int) $g['anio'] . '?aviso=eliminado');
    }

    public function ver(string $id): void
    {
        $this->requerirRol(self::ROLES);
        $g = $this->gastoOError((int) $id);
        $ruta = $this->rutaArchivo($g);
        $nombre = preg_replace('/[^A-Za-z0-9._-]+/', '_', $g['partida']) . '.pdf';
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="' . $nombre . '"');
        header('Content-Length: ' . filesize($ruta));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        readfile($ruta);
        exit;
    }

    // ------------------------------------------------------------------
    // Documento final
    // ------------------------------------------------------------------

    public function mostrarGenerar(string $anio): void
    {
        $this->requerirRol(self::ROLES);
        $anio = $this->anioValido($anio);
        $gastos = SubvencionGasto::listar($anio); // ya vienen por fecha del gasto
        $this->render('subvenciones.generar', ['anio' => $anio, 'gastos' => $gastos, 'error' => $_GET['error'] ?? '']);
    }

    public function generar(string $anio): void
    {
        $this->requerirRol(self::ROLES);
        $anio = $this->anioValido($anio);
        $volver = fn(string $m) => $this->redirigir('/subvenciones/' . $anio . '/generar?error=' . urlencode($m));

        $todos = [];
        foreach (SubvencionGasto::listar($anio) as $g) {
            $todos[(int) $g['id']] = $g;
        }
        $filas = [];
        foreach ((array) ($_POST['orden'] ?? []) as $id) {
            $id = (int) $id;
            if (isset($todos[$id]) && !isset($filas[$id])) {
                $filas[$id] = $todos[$id];
            }
        }
        if (!$filas) {
            $volver('Marque al menos un documento para incluir.');
        }

        @set_time_limit(300);
        @ini_set('memory_limit', '512M');

        // 1) Páginas de cada justificante (y comprobación de que todos se pueden leer)
        $bytes = [];
        foreach ($filas as $id => &$f) {
            try {
                $contenido = (string) file_get_contents($this->rutaArchivo($f));
                $f['paginas'] = PdfUnir::contarPaginas($contenido);
            } catch (\Throwable $e) {
                $volver('No se puede incluir «' . $f['partida'] . '» (' . date('d/m/Y', strtotime($f['fecha_gasto'])) . '): ' . $e->getMessage());
            }
            unset($contenido);
        }
        unset($f);

        // 2) Numeración: portada + índice, y luego cada justificante
        $lista = array_values($filas);
        $pag = SubvencionPdf::paginasPrevias($lista) + 1;
        foreach ($lista as &$f) {
            $f['pag_ini'] = $pag;
            $f['pag_fin'] = $pag + $f['paginas'] - 1;
            $pag += $f['paginas'];
        }
        unset($f);

        $config = ConfigComunidad::obtener();
        $cfg = require __DIR__ . '/../config/config.php';
        $titulo = trim((string) ($_POST['titulo'] ?? '')) ?: 'Justificación de subvención';
        $portada = SubvencionPdf::generar([
            'entidad' => (string) (($config['sepa_nombre_acreedor'] ?? '') ?: ($cfg['app']['nombre'] ?? 'Comunidad Israelita de Ceuta')),
            'cif' => (string) ($config['sepa_cif'] ?? ''),
            'domicilio' => (string) ($config['certificado_domicilio'] ?? ''),
            'titulo' => mb_substr($titulo, 0, 120), 'anio' => $anio,
            'concedente' => mb_substr(trim((string) ($_POST['concedente'] ?? '')), 0, 200),
            'logo' => __DIR__ . '/../../public/img/logo.png',
            'fecha' => SubvencionPdf::fechaTexto(new \DateTime('now', new \DateTimeZone('Europe/Madrid'))),
        ], $lista);

        // 3) Unir todo en un archivo temporal que se borra tras la descarga
        $tmp = tempnam(sys_get_temp_dir(), 'subv');
        try {
            $u = new PdfUnir($tmp);
            $u->anadir($portada, 'Portada e índice');
            foreach ($lista as $i => $f) {
                $u->anadir((string) file_get_contents($this->rutaArchivo($f)), ($i + 1) . '. ' . $f['partida'] . ' (' . date('d/m/Y', strtotime($f['fecha_gasto'])) . ')');
            }
            if ($u->totalPaginas() !== $pag - 1) {
                throw new \RuntimeException('La numeración de páginas no coincide; no se descarga para evitar un índice erróneo.');
            }
            $u->terminar($titulo . ' ' . $anio);
        } catch (\Throwable $e) {
            @unlink($tmp);
            $volver('No se pudo montar el documento: ' . $e->getMessage());
        }

        Auditoria::registrar('generar', 'subvencion', $anio, "Documento de subvención $anio generado: " . count($lista) . ' justificantes, ' . ($pag - 1) . ' páginas');

        $nombre = 'Justificacion_subvencion_' . $anio . '.pdf';
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $nombre . '"');
        header('Content-Length: ' . filesize($tmp));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        readfile($tmp);
        @unlink($tmp);
        exit;
    }

    // ------------------------------------------------------------------

    private function gastoOError(int $id): array
    {
        $g = SubvencionGasto::obtener($id);
        if (!$g) {
            http_response_code(404);
            die('Gasto no encontrado.');
        }
        return $g;
    }

    private function rutaArchivo(array $g): string
    {
        if (!preg_match('#^\d{4}/[A-Za-z0-9_]+\.pdf$#', $g['archivo_path'])) {
            http_response_code(404);
            die('Ruta de archivo no válida.');
        }
        $r = $this->directorio() . '/' . $g['archivo_path'];
        if (!is_file($r)) {
            http_response_code(404);
            die('El justificante ya no existe en el servidor.');
        }
        return $r;
    }

    /** Guarda el justificante como PDF y comprueba que se podrá unir al documento final. @return array|string ruta+meta o mensaje de error */
    private function guardarArchivo(array $archivos, int $anio, string $titulo)
    {
        $res = DocumentoService::guardar($archivos, $this->directorio() . '/' . $anio, 'sub', $titulo);
        if ($res['error']) {
            return $res['error'];
        }
        $ruta = $this->directorio() . '/' . $anio . '/' . $res['nombre'];
        try {
            $res['meta']['paginas'] = PdfUnir::contarPaginas((string) file_get_contents($ruta));
        } catch (\Throwable $e) {
            @unlink($ruta);
            return 'No se puede usar este PDF para el documento final: ' . $e->getMessage();
        }
        return ['ruta' => $anio . '/' . $res['nombre'], 'meta' => $res['meta']];
    }

    /** Valida y normaliza los campos de un gasto (importes con coma o punto). */
    private function validar(array &$d): array
    {
        $e = [];
        $d['partida'] = trim((string) ($d['partida'] ?? ''));
        $d['explicacion'] = trim((string) ($d['explicacion'] ?? ''));
        if ($d['partida'] === '' || mb_strlen($d['partida']) > 200) {
            $e[] = 'Escriba el título de la partida (máximo 200 caracteres).';
        }
        $f = \DateTime::createFromFormat('Y-m-d', (string) ($d['fecha_gasto'] ?? ''));
        if (!$f || $f->format('Y-m-d') !== $d['fecha_gasto']) {
            $e[] = 'La fecha del gasto no es válida.';
        }
        $g = self::importe($d['importe_gasto'] ?? '');
        $s = self::importe($d['importe_subvencionable'] ?? '');
        if ($g === null || $g <= 0) {
            $e[] = 'El importe del gasto debe ser mayor que 0.';
        }
        if ($s === null) {
            $e[] = 'El importe subvencionable no es válido (use 0 si no es subvencionable).';
        }
        if ($g !== null && $s !== null && $g > 0 && $s > $g) {
            $e[] = 'El importe subvencionable no puede superar el importe del gasto.';
        }
        $d['_gasto'] = $g;
        $d['_subv'] = $s;
        return $e;
    }

    private static function importe($v): ?float
    {
        $v = str_replace(['€', ' '], '', trim((string) $v));
        if (preg_match('/^\d{1,3}(\.\d{3})+(,\d+)?$/', $v)) {
            $v = str_replace('.', '', $v);
        }
        $v = str_replace(',', '.', $v);
        return is_numeric($v) && (float) $v >= 0 && (float) $v < 1e9 ? round((float) $v, 2) : null;
    }
}
