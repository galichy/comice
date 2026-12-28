<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\Caja;
use App\Models\ReciboPlazo;
use App\Models\Vencimiento;

/** Listado de vencimientos por fecha y forma de pago, previsión de entradas y cobro en lote. */
class VencimientosController extends Controller
{
    private const ROLES_GESTION = ['administrador', 'tesorero', 'secretaria'];

    private static function fecha($f): string
    {
        $d = is_string($f) ? \DateTime::createFromFormat('Y-m-d', $f) : false;
        return $d && $d->format('Y-m-d') === $f ? $f : '';
    }

    private static function filtros(array $o): array
    {
        $t = fn(string $k): string => is_string($o[$k] ?? null) ? trim($o[$k]) : '';
        return [
            'desde'   => self::fecha($t('desde')),
            'hasta'   => self::fecha($t('hasta')),
            'forma'   => isset(Vencimiento::formas()[$t('forma')]) ? $t('forma') : '',
            'caja_id' => (int) $t('caja_id') ?: '',
            'q'       => $t('q'),
            'grupo'   => isset(Vencimiento::AGRUPAR[$t('grupo')]) ? $t('grupo') : 'dia',
        ];
    }

    public function index(): void
    {
        $this->requerirLogin();
        $this->mostrar(self::filtros($_GET));
    }

    private function mostrar(array $f, string $error = '', array $marcados = [], string $fechaCobro = ''): void
    {
        // La previsión respeta forma, caja y búsqueda, pero no el intervalo de fechas
        $todos = Vencimiento::pendientes(array_diff_key($f, ['desde' => 1, 'hasta' => 1]));
        $filas = array_values(array_filter($todos, fn($v) => ($f['desde'] === '' || $v['vencimiento'] >= $f['desde'])
            && ($f['hasta'] === '' || $v['vencimiento'] <= $f['hasta'])));
        $hoy = date('Y-m-d');
        $this->render('vencimientos.index', [
            'f'          => $f,
            'hoy'        => $hoy,
            'filas'      => $filas,
            'todos'      => $todos,
            'grupos'     => Vencimiento::agrupar($filas, $f['grupo']),
            'prevision'  => Vencimiento::prevision($todos, $hoy),
            'sinFecha'   => Vencimiento::sinFecha(),
            'cajas'      => Caja::listarTodas(),
            'gestiona'   => in_array(Auth::usuarioActual()['rol_nombre'] ?? '', self::ROLES_GESTION, true),
            'migrado'    => ReciboPlazo::disponible(),
            'aviso'      => (string) ($_GET['ok'] ?? ''),
            'cantidad'   => (int) ($_GET['n'] ?? 0),
            'cobrado'    => (int) ($_GET['c'] ?? 0),
            'error'      => $error,
            'marcados'   => $marcados,
            'fechaCobro' => $fechaCobro ?: $hoy,
        ]);
    }

    public function cobrar(): void
    {
        $this->requerirRol(self::ROLES_GESTION);
        $f = self::filtros($_POST);
        $ids = is_array($_POST['ids'] ?? null) ? array_filter($_POST['ids'], 'is_string') : [];
        $fecha = self::fecha($_POST['fecha_cobro'] ?? '');
        if (!$ids) {
            $error = 'Marca al menos un plazo para cobrar.';
        } elseif ($fecha === '' || $fecha > date('Y-m-d', strtotime('+1 day'))) {
            $error = 'La fecha de cobro no es válida o es futura.';
        } else {
            try {
                $r = ReciboPlazo::cobrarVarios($ids, $fecha, (int) Auth::usuarioActual()['id']);
                $this->redirigir('/vencimientos?' . http_build_query(array_filter($f) + ['ok' => 'cobrados', 'n' => $r['n'], 'c' => $r['centimos']]));
            } catch (\DomainException $e) {
                $error = $e->getMessage();
            }
        }
        $this->mostrar($f, $error, array_map('intval', $ids), $fecha);
    }

    /** El listado filtrado, para Excel. */
    public function csv(): void
    {
        $this->requerirLogin();
        $formas = Vencimiento::formas();
        // Un texto que empiece por = + - @ se ejecutaría como fórmula en Excel
        $txt = fn($t) => preg_match('/^[=+\-@\t\r]/', (string) $t) ? "'" . $t : (string) $t;
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="vencimientos_' . date('Y-m-d') . '.csv"');
        header('X-Content-Type-Options: nosniff');
        $s = fopen('php://output', 'w');
        fwrite($s, "\xEF\xBB\xBF");
        $linea = fn(array $c) => fputcsv($s, $c, ';', '"', '');
        $linea(['Vencimiento', 'Forma de pago', 'Socio', 'Nº de orden', 'Recibo', 'Plazo', 'Concepto', 'Caja o banco', 'Remesa', 'Importe']);
        foreach (Vencimiento::pendientes(self::filtros($_GET)) as $v) {
            $linea([date('d/m/Y', strtotime($v['vencimiento'])), $formas[$v['forma']] ?? $v['forma'], $txt($v['socio']), $txt($v['numero_socio']),
                $v['numero'], $v['orden'] . ' de ' . $v['n_plazos'], $txt($v['concepto']), $txt($v['destino']), $v['remesa'],
                number_format((float) $v['importe'], 2, ',', '')]);
        }
        fclose($s);
    }
}
