<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Caja;
use App\Models\Recibo;
use App\Models\ReciboPlazo;
use App\Models\Socio;
use App\Services\ReciboPdf;

class RecibosController extends Controller
{
    /** Quién puede generar, cobrar y cambiar estados (consulta solo ve). */
    private const ROLES_GESTION = ['administrador', 'tesorero', 'secretaria'];

    private function usuarioId(): int
    {
        return (int) \App\Core\Auth::usuarioActual()['id'];
    }

    public function index(): void
    {
        $this->requerirLogin();
        $filtros = [
            'q'        => trim((string) ($_GET['q'] ?? '')),
            'estado'   => (string) ($_GET['estado'] ?? ''),
            'periodo'  => (string) ($_GET['periodo'] ?? ''),
            'socio_id' => (int) ($_GET['socio_id'] ?? 0) ?: '',
            'orden'    => (string) ($_GET['orden'] ?? ''),
            'dir'      => ($_GET['dir'] ?? '') === 'asc' ? 'asc' : (($_GET['dir'] ?? '') === 'desc' ? 'desc' : ''),
        ];
        $socioFiltro = $filtros['socio_id'] ? Socio::buscarPorId((int) $filtros['socio_id']) : null;
        $this->render('recibos.index', [
            'filtros'     => $filtros,
            'resultado'   => Recibo::listar($filtros, (int) ($_GET['pagina'] ?? 1)),
            'resumen'     => Recibo::resumen($filtros),
            'periodos'    => Recibo::periodos(),
            'pagina'      => max(1, (int) ($_GET['pagina'] ?? 1)),
            'socioFiltro' => $socioFiltro,
            'aviso'       => (string) ($_GET['ok'] ?? ''),
            'cantidad'    => (int) ($_GET['n'] ?? 0),
            'error'       => (string) ($_GET['error'] ?? ''),
        ]);
    }

    /** JSON con los eventos del calendario hebreo de una fecha (para el selector de fecha de emisión). */
    public function fechaInfo(): void
    {
        $this->requerirLogin();
        $f = (string) ($_GET['fecha'] ?? '');
        $eventos = [];
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $f) && strtotime($f) !== false) {
            $eventos = (new \App\Services\HebcalService())->eventosDeFecha($f);
        }
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['eventos' => $eventos], JSON_UNESCAPED_UNICODE);
    }

    // ------------------------------------------------------------ generar

    public function mostrarGenerar(): void
    {
        $this->requerirRol(self::ROLES_GESTION);
        $datos = $this->valoresPorDefecto();
        // Tras generar volvemos aquí conservando periodo, concepto y fecha para seguir con el mismo concepto
        $extra = ['errores' => [], 'datos' => $datos];
        if (isset($_GET['ok'])) {
            foreach (['periodo' => 20, 'concepto' => 255] as $k => $max) {
                $v = trim((string) ($_GET[$k] ?? ''));
                if ($v !== '' && mb_strlen($v) <= $max) {
                    $datos[$k] = $v;
                }
            }
            $f = (string) ($_GET['fecha'] ?? '');
            if (($dt = \DateTime::createFromFormat('Y-m-d', $f)) && $dt->format('Y-m-d') === $f) {
                $datos['fecha_emision'] = $f;
            }
            $extra = ['errores' => [], 'datos' => $datos, 'marcados' => [], 'importes' => [],
                'creados' => (int) ($_GET['n'] ?? 0), 'omitidos' => (int) ($_GET['omitidos'] ?? 0), 'reciboId' => (int) ($_GET['recibo'] ?? 0)];
        }
        $this->render('recibos.generar', $this->datosGenerar($extra));
    }

    private function valoresPorDefecto(): array
    {
        return [
            'periodo'       => 'Anual ' . date('Y'),
            'concepto'      => 'Cuota anual ' . date('Y'),
            'importe_base'  => '',
            'fecha_emision' => date('Y-m-d'),
        ];
    }

    private function datosGenerar(array $extra): array
    {
        $periodo = trim((string) (($extra['datos']['periodo'] ?? '')));
        $concepto = trim((string) (($extra['datos']['concepto'] ?? '')));
        return $extra + [
            'socios'     => Socio::listarTodos('alta'),
            'yaTienen'   => $periodo !== '' ? Recibo::sociosConReciboEnPeriodo($periodo, $concepto) : [],
            'porPeriodo' => Recibo::sociosPorPeriodo(),
        ];
    }

    public function generar(): void
    {
        $this->requerirRol(self::ROLES_GESTION);
        $d = [
            'periodo'       => trim((string) ($_POST['periodo'] ?? '')),
            'concepto'      => trim((string) ($_POST['concepto'] ?? '')),
            'importe_base'  => trim((string) ($_POST['importe_base'] ?? '')),
            'fecha_emision' => (string) ($_POST['fecha_emision'] ?? ''),
        ];
        $errores = [];
        if ($d['periodo'] === '' || mb_strlen($d['periodo']) > 20) {
            $errores[] = 'El periodo es obligatorio (máximo 20 caracteres), por ejemplo «Anual 2026» o «2026-09».';
        }
        if ($d['concepto'] === '' || mb_strlen($d['concepto']) > 255) {
            $errores[] = 'El concepto es obligatorio (máximo 255 caracteres).';
        }
        $f = \DateTime::createFromFormat('Y-m-d', $d['fecha_emision']);
        if (!$f || $f->format('Y-m-d') !== $d['fecha_emision']) {
            $errores[] = 'La fecha de emisión no es válida.';
        }

        $seleccion = $_POST['socio'] ?? [];
        $importes = $_POST['importe'] ?? [];
        $items = [];
        if (is_array($seleccion)) {
            foreach (array_keys($seleccion) as $sid) {
                $sid = (int) $sid;
                $imp = str_replace(',', '.', trim((string) ($importes[$sid] ?? '')));
                if ($imp === '' || !is_numeric($imp) || (float) $imp <= 0 || (float) $imp > 99999999) {
                    $sc = Socio::buscarPorId($sid);
                    $errores[] = 'Falta un importe válido (mayor que 0) para ' . ($sc ? $sc['apellidos'] . ', ' . $sc['nombre'] : 'el socio ' . $sid) . '.';
                    continue;
                }
                $items[] = ['socio_id' => $sid, 'importe' => number_format((float) $imp, 2, '.', '')];
            }
        }
        if (!$items && !$errores) {
            $errores[] = 'Marca al menos un socio.';
        }
        // Solo socios en alta
        if ($items) {
            $validos = array_column(Socio::listarTodos('alta'), 'id');
            $items = array_values(array_filter($items, fn($i) => in_array($i['socio_id'], array_map('intval', $validos), true)));
            if (!$items && !$errores) {
                $errores[] = 'Ninguno de los socios marcados está en alta.';
            }
        }

        if ($errores) {
            $this->render('recibos.generar', $this->datosGenerar([
                'errores' => array_values(array_unique($errores)),
                'datos'   => $d,
                'marcados' => is_array($seleccion) ? array_map('intval', array_keys($seleccion)) : [],
                'importes' => is_array($importes) ? $importes : [],
            ]));
            return;
        }

        $res = Recibo::generarLote($items, $d['periodo'], $d['concepto'], $d['fecha_emision']);
        $this->redirigir('/recibos/generar?' . http_build_query([
            'ok' => 'generados', 'n' => $res['creados'], 'omitidos' => $res['omitidos'],
            'periodo' => $d['periodo'], 'concepto' => $d['concepto'], 'fecha' => $d['fecha_emision'],
            'recibo' => $res['creados'] === 1 ? $res['ultimo_id'] : null,
        ]));
    }

    // ------------------------------------------------------------ cobrar

    /** Página de confirmación: elegir caja y fecha. Admite uno o varios recibos (ids[]). */
    public function mostrarCobrar(): void
    {
        $this->requerirRol(self::ROLES_GESTION);
        $ids = $_GET['ids'] ?? [];
        $recibos = is_array($ids) ? Recibo::buscarPorIds($ids) : [];
        $cobrables = array_values(array_filter($recibos, [Recibo::class, 'cobrableDeUnaVez']));
        if (!$cobrables) {
            $this->redirigir('/recibos?error=nada_que_cobrar');
        }
        $this->render('recibos.cobrar', [
            'recibos' => $cobrables,
            'omitidos' => count($recibos) - count($cobrables),
            'cajas'   => array_values(array_filter(Caja::listarTodas(), fn($c) => $c['activa'])),
            'errores' => [],
            'datos'   => ['caja_id' => '', 'fecha' => date('Y-m-d')],
        ]);
    }

    public function cobrar(): void
    {
        $this->requerirRol(self::ROLES_GESTION);
        $ids = is_array($_POST['ids'] ?? null) ? $_POST['ids'] : [];
        $cajaId = (int) ($_POST['caja_id'] ?? 0);
        $fecha = (string) ($_POST['fecha'] ?? '');

        $errores = [];
        $caja = $cajaId ? Caja::buscarPorId($cajaId) : null;
        if (!$caja || !$caja['activa']) {
            $errores[] = 'Elige la caja o banco donde se ingresa el cobro.';
        }
        $f = \DateTime::createFromFormat('Y-m-d', $fecha);
        if (!$f || $f->format('Y-m-d') !== $fecha) {
            $errores[] = 'La fecha de cobro no es válida.';
        } elseif ($fecha > date('Y-m-d', strtotime('+1 day'))) {
            $errores[] = 'La fecha de cobro no puede ser futura.';
        }
        if ($errores) {
            $recibos = array_values(array_filter(Recibo::buscarPorIds($ids), [Recibo::class, 'cobrableDeUnaVez']));
            if (!$recibos) {
                $this->redirigir('/recibos?error=nada_que_cobrar');
            }
            $this->render('recibos.cobrar', [
                'recibos' => $recibos, 'omitidos' => 0,
                'cajas'   => array_values(array_filter(Caja::listarTodas(), fn($c) => $c['activa'])),
                'errores' => $errores,
                'datos'   => ['caja_id' => $cajaId, 'fecha' => $fecha],
            ]);
            return;
        }

        $n = Recibo::cobrar($ids, $cajaId, $fecha, $this->usuarioId());
        $this->redirigir($n > 0 ? '/recibos?ok=cobrados&n=' . $n : '/recibos?error=nada_que_cobrar');
    }

    // ------------------------------------------------------------ forma de pago (plazos)

    public function mostrarFormaPago(string $id): void
    {
        $this->requerirLogin();
        $this->vistaFormaPago((int) $id);
    }

    private function vistaFormaPago(int $id, array $errores = [], ?array $enviados = null): void
    {
        $r = Recibo::buscarPorId($id);
        if (!$r) {
            $this->redirigir('/recibos');
        }
        if (!ReciboPlazo::disponible()) {
            $this->redirigir('/recibos?error=falta_migracion');
        }
        $plazos = ReciboPlazo::deRecibo($id);
        $pendientes = array_values(array_filter($plazos, fn($p) => $p['fecha_cobro'] === null));
        $gestiona = in_array(\App\Core\Auth::usuarioActual()['rol_nombre'] ?? '', self::ROLES_GESTION, true);
        $impedimento = ReciboPlazo::impedimento($r);
        $enUso = array_column($pendientes, 'caja_id');
        $this->render('recibos.forma_pago', [
            'r'           => $r,
            'plazos'      => $plazos,
            'gestiona'    => $gestiona,
            'impedimento' => $impedimento,
            'cajas'       => array_values(array_filter(Caja::listarTodas(), fn($c) => $c['activa'] || in_array($c['id'], $enUso))),
            'errores'     => $errores,
            'aviso'       => (string) ($_GET['ok'] ?? ''),
            'error'       => (string) ($_GET['error'] ?? ''),
            'cantidad'    => (int) ($_GET['n'] ?? 0),
            'filas'       => $enviados ?? array_map(fn($p) => [
                'vencimiento' => $p['vencimiento'], 'importe' => number_format((float) $p['importe'], 2, ',', ''),
                'forma' => $p['forma_pago'], 'caja' => (string) $p['caja_id'], 'cobrado' => false, 'fecha_cobro' => '',
            ], $pendientes),
        ]);
    }

    /** «1.234,56», «1234,56» o «1234.56» en céntimos; null si no es un importe positivo. */
    private static function leerImporte(string $t): ?int
    {
        $t = str_replace([' ', '€'], '', trim($t));
        if (str_contains($t, ',')) {
            $t = str_replace(',', '.', str_replace('.', '', $t));
        }
        if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $t)) {
            return null;
        }
        $c = ReciboPlazo::centimos($t);
        return $c > 0 ? $c : null;
    }

    private static function fechaValida(string $f): bool
    {
        $d = \DateTime::createFromFormat('Y-m-d', $f);
        return $d && $d->format('Y-m-d') === $f;
    }

    public function guardarFormaPago(string $id): void
    {
        $this->requerirRol(self::ROLES_GESTION);
        if (!ReciboPlazo::disponible()) {
            $this->redirigir('/recibos?error=falta_migracion');
        }
        $errores = [];
        $plazos = [];
        $filas = [];
        $n = 0;
        foreach (is_array($_POST['plazo'] ?? null) ? $_POST['plazo'] : [] as $p) {
            if (!is_array($p)) {
                continue;
            }
            $n++;
            $v = fn(string $k): string => is_string($p[$k] ?? null) ? trim($p[$k]) : '';
            $f = ['vencimiento' => $v('vencimiento'), 'importe' => $v('importe'), 'forma' => $v('forma'), 'caja' => $v('caja'),
                  'cobrado' => $v('cobrado') === '1', 'fecha_cobro' => $v('fecha_cobro')];
            $filas[] = $f;
            $c = self::leerImporte($f['importe']);
            $caja = Caja::buscarPorId((int) $f['caja']);
            if (!self::fechaValida($f['vencimiento'])) {
                $errores[] = "Plazo $n: la fecha de vencimiento no es válida.";
            }
            if ($c === null) {
                $errores[] = "Plazo $n: el importe debe ser mayor que 0, con dos decimales como máximo.";
            }
            if (!isset(ReciboPlazo::FORMAS[$f['forma']])) {
                $errores[] = "Plazo $n: elige la forma de pago.";
            }
            if (!$caja || !$caja['activa']) {
                $errores[] = "Plazo $n: elige una caja o banco activo.";
            }
            if ($f['cobrado'] && (!self::fechaValida($f['fecha_cobro']) || $f['fecha_cobro'] > date('Y-m-d', strtotime('+1 day')))) {
                $errores[] = "Plazo $n: la fecha de cobro no es válida o es futura.";
            }
            $plazos[] = ['vencimiento' => $f['vencimiento'], 'centimos' => (int) $c, 'forma' => $f['forma'],
                'caja_id' => (int) $f['caja'], 'fecha_cobro' => $f['cobrado'] ? $f['fecha_cobro'] : null];
        }
        if (!$errores) {
            try {
                $cobrados = ReciboPlazo::guardar((int) $id, $plazos, $this->usuarioId());
                $this->redirigir('/recibos/forma-pago/' . (int) $id . '?ok=guardado&n=' . $cobrados);
                return;
            } catch (\DomainException $e) {
                $errores[] = $e->getMessage();
            }
        }
        $this->vistaFormaPago((int) $id, $errores, $filas);
    }

    public function quitarFormaPago(string $id): void
    {
        $this->requerirRol(self::ROLES_GESTION);
        $this->redirigir('/recibos/forma-pago/' . (int) $id . (ReciboPlazo::quitar((int) $id) ? '?ok=quitado' : '?error=no_quitado'));
    }

    public function deshacerPlazo(string $plazoId): void
    {
        $this->requerirRol(self::ROLES_GESTION);
        $p = ReciboPlazo::buscar((int) $plazoId);
        if (!$p) {
            $this->redirigir('/recibos?error=estado_no_valido');
        }
        $this->redirigir('/recibos/forma-pago/' . (int) $p['recibo_id'] . (ReciboPlazo::deshacer($p) ? '?ok=deshecho' : '?error=no_deshecho'));
    }

    // ------------------------------------------------------------ cambios de estado (POST)

    private function accion(string $id, callable $fn, string $ok): void
    {
        $this->requerirRol(self::ROLES_GESTION);
        $hecho = $fn((int) $id);
        $this->redirigir($hecho ? '/recibos?ok=' . $ok : '/recibos?error=estado_no_valido');
    }

    public function impagado(string $id): void { $this->accion($id, [Recibo::class, 'marcarImpagado'], 'impagado'); }
    public function reabrir(string $id): void { $this->accion($id, [Recibo::class, 'reabrir'], 'reabierto'); }
    public function anular(string $id): void { $this->accion($id, [Recibo::class, 'anular'], 'anulado'); }
    public function deshacer(string $id): void { $this->accion($id, [Recibo::class, 'deshacerCobro'], 'deshecho'); }

    // ------------------------------------------------------------ PDF

    public function pdf(string $id): void
    {
        $this->requerirLogin();
        $r = Recibo::buscarPorId((int) $id);
        if (!$r) {
            http_response_code(404);
            die('Recibo no encontrado.');
        }
        $config = require __DIR__ . '/../config/config.php';
        $pdf = ReciboPdf::generar($r, (string) $config['app']['nombre'], __DIR__ . '/../../public/img/logo.png', ReciboPlazo::deRecibo((int) $id));
        $nombre = preg_replace('/[^A-Za-z0-9_-]+/', '_', (string) ($r['numero'] ?: 'recibo_' . $r['id'])) . '.pdf';
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="' . $nombre . '"');
        header('Content-Length: ' . strlen($pdf));
        header('X-Content-Type-Options: nosniff');
        echo $pdf;
    }
}
