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

        $this->render('dashboard.index', [
            'usuario'        => Auth::usuarioActual(),
            'cajas'          => $cajas,
            'saldoTotal'     => $saldoTotal,
            'sociosActivos'  => $sociosActivos,
            'aniversarios'   => $aniversarios,
            'mesEntradas'    => (float) $mes['entradas'],
            'mesSalidas'     => (float) $mes['salidas'],
            'ultimos'        => $ultimos,
        ]);
    }
}
