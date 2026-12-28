<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Database;
use App\Models\Caja;
use App\Models\Movimiento;

class DashboardController extends Controller
{
    public function index(): void
    {
        $this->requerirLogin();
        $pdo = Database::getConnection();

        $cajas = array_values(array_filter(Caja::listarTodas(), fn($c) => (int) $c['activa'] === 1));
        $saldoTotal = array_sum(array_map(fn($c) => (float) $c['saldo_actual'], $cajas));

        $sociosActivos = (int) $pdo->query("SELECT COUNT(*) FROM socios WHERE estado = 'alta'")->fetchColumn();
        $aniversarios = (int) $pdo->query('SELECT COUNT(*) FROM aniversarios_hebreos WHERE activo = 1')->fetchColumn();

        $mes = $pdo->query(
            "SELECT COALESCE(SUM(CASE WHEN tipo = 'entrada' THEN importe END), 0) AS entradas,
                    COALESCE(SUM(CASE WHEN tipo = 'salida' THEN importe END), 0) AS salidas
             FROM movimientos
             WHERE YEAR(fecha) = YEAR(CURDATE()) AND MONTH(fecha) = MONTH(CURDATE())"
        )->fetch();

        $ultimos = array_slice(Movimiento::listarTodos(), 0, 6);

        $recibos = ['pendiente' => ['n' => 0, 'total' => 0.0], 'impagado' => ['n' => 0, 'total' => 0.0]];
        $impagados = [];
        $remesasAbiertas = 0;
        try {
            $cob = \App\Models\ReciboPlazo::sqlCobrado('r');   // lo ya cobrado en plazos no está pendiente
            foreach ($pdo->query("SELECT CASE WHEN estado = 'impagado' THEN 'impagado' ELSE 'pendiente' END AS g, COUNT(*) n, COALESCE(SUM(importe - $cob),0) t
                                  FROM recibos r WHERE estado IN ('pendiente','enviado','impagado') GROUP BY g")->fetchAll() as $r) {
                $recibos[$r['g']] = ['n' => (int) $r['n'], 'total' => (float) $r['t']];
            }
            $impagados = $pdo->query("SELECT r.id, r.numero, r.importe - $cob AS importe, r.fecha_emision, s.nombre, s.apellidos FROM recibos r JOIN socios s ON s.id = r.socio_id
                                      WHERE r.estado = 'impagado' ORDER BY r.fecha_emision, r.id LIMIT 5")->fetchAll();
            $remesasAbiertas = (int) $pdo->query("SELECT COUNT(*) FROM remesas WHERE estado = 'generada'")->fetchColumn();
        } catch (\Throwable $e) {
            // tablas de recibos o remesas aún sin migrar: el panel sigue funcionando sin este bloque
        }

        $this->render('dashboard.index', [
            'usuario'        => Auth::usuarioActual(),
            'cajas'          => $cajas,
            'saldoTotal'     => $saldoTotal,
            'sociosActivos'  => $sociosActivos,
            'aniversarios'   => $aniversarios,
            'mesEntradas'    => (float) $mes['entradas'],
            'mesSalidas'     => (float) $mes['salidas'],
            'ultimos'        => $ultimos,
            'migracionesPendientes' => Auth::usuarioActual()['rol_nombre'] === 'administrador' ? \App\Services\Migrador::numeroPendientes() : 0,
            'recibos'        => $recibos,
            'impagados'      => $impagados,
            'remesasAbiertas' => $remesasAbiertas,
        ]);
    }
}
