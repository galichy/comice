<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;

/** Consulta del historial de cambios (solo administrador). Es de solo lectura: no hay forma de editar ni borrar. */
class AuditoriaController extends Controller
{
    private const POR_PAGINA = 50;
    public const ENTIDADES = [
        'socio' => 'Socios', 'recibo' => 'Recibos', 'movimiento' => 'Movimientos', 'remesa' => 'Remesas', 'certificado' => 'Certificados',
        'usuario' => 'Usuarios', 'banco' => 'Bancos', 'caja' => 'Cajas', 'categoria' => 'Categorías', 'documento' => 'Documentos',
        'config' => 'Configuración', 'sesion' => 'Accesos',
    ];

    private function filtros(): array
    {
        return [
            'q'       => trim((string) ($_GET['q'] ?? '')),
            'entidad' => isset(self::ENTIDADES[$_GET['entidad'] ?? '']) ? $_GET['entidad'] : '',
            'usuario' => (int) ($_GET['usuario'] ?? 0) ?: '',
            'desde'   => $this->fecha($_GET['desde'] ?? ''),
            'hasta'   => $this->fecha($_GET['hasta'] ?? ''),
        ];
    }

    private function fecha(string $f): string
    {
        $d = \DateTime::createFromFormat('Y-m-d', $f);
        return $d && $d->format('Y-m-d') === $f ? $f : '';
    }

    private function condiciones(array $f): array
    {
        $w = ['1 = 1'];
        $p = [];
        if ($f['entidad'] !== '') { $w[] = 'entidad = :entidad'; $p['entidad'] = $f['entidad']; }
        if ($f['usuario'] !== '') { $w[] = 'usuario_id = :usuario'; $p['usuario'] = $f['usuario']; }
        if ($f['desde'] !== '') { $w[] = 'fecha >= :desde'; $p['desde'] = $f['desde'] . ' 00:00:00'; }
        if ($f['hasta'] !== '') { $w[] = 'fecha <= :hasta'; $p['hasta'] = $f['hasta'] . ' 23:59:59'; }
        $i = 0;
        foreach (preg_split('/\s+/u', $f['q']) as $palabra) {
            if ($palabra === '') { continue; }
            $k = 'q' . $i++;
            $w[] = "CONCAT_WS(' ', resumen, usuario_nombre) LIKE :$k";
            $p[$k] = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $palabra) . '%';
        }
        return [implode(' AND ', $w), $p];
    }

    public function index(): void
    {
        $this->requerirRol(['administrador']);
        $f = $this->filtros();
        [$w, $p] = $this->condiciones($f);
        $pdo = Database::getConnection();

        $st = $pdo->prepare("SELECT COUNT(*) FROM auditoria WHERE $w");
        $st->execute($p);
        $total = (int) $st->fetchColumn();
        $pagina = max(1, (int) ($_GET['pagina'] ?? 1));
        $off = ($pagina - 1) * self::POR_PAGINA;
        $st = $pdo->prepare("SELECT * FROM auditoria WHERE $w ORDER BY id DESC LIMIT " . self::POR_PAGINA . " OFFSET $off");
        $st->execute($p);

        $usuarios = $pdo->query('SELECT DISTINCT usuario_id AS id, usuario_nombre AS nombre FROM auditoria WHERE usuario_id IS NOT NULL ORDER BY usuario_nombre')->fetchAll();
        $this->render('auditoria.index', [
            'filtros' => $f, 'filas' => $st->fetchAll(), 'total' => $total, 'pagina' => $pagina,
            'paginas' => max(1, (int) ceil($total / self::POR_PAGINA)), 'usuarios' => $usuarios,
        ]);
    }

    /** Exporta a CSV (Excel) lo que muestran los filtros actuales; se anota la propia exportación. */
    public function csv(): void
    {
        $this->requerirRol(['administrador']);
        $f = $this->filtros();
        [$w, $p] = $this->condiciones($f);
        $st = Database::getConnection()->prepare("SELECT fecha, usuario_nombre, accion, entidad, entidad_id, resumen, ip FROM auditoria WHERE $w ORDER BY id DESC LIMIT 20000");
        $st->execute($p);
        \App\Core\Auditoria::registrar('exportar', 'sesion', null, 'Exportación del historial de cambios a CSV');

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="historial_' . date('Ymd_His') . '.csv"');
        header('X-Content-Type-Options: nosniff');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF"); // para que Excel reconozca los acentos
        fputcsv($out, ['Fecha', 'Usuario', 'Acción', 'Dato', 'Id', 'Resumen', 'IP'], ';');
        while ($r = $st->fetch()) {
            // evita que Excel interprete como fórmula un texto que empiece por = + - @
            $r['resumen'] = preg_match('/^[=+\-@]/', $r['resumen']) ? "'" . $r['resumen'] : $r['resumen'];
            fputcsv($out, array_values($r), ';');
        }
        fclose($out);
    }
}
