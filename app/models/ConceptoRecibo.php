<?php

namespace App\Models;

use App\Core\Auditoria;
use App\Core\Database;

class ConceptoRecibo
{
    public static function todos(): array
    {
        try {
            return Database::getConnection()->query('SELECT id, nombre, importe FROM conceptos_recibo ORDER BY nombre')->fetchAll();
        } catch (\Throwable $e) {
            return []; // migración 012 aún sin importar
        }
    }

    public static function crear(string $nombre, float $importe = 0): bool
    {
        $st = Database::getConnection()->prepare('INSERT IGNORE INTO conceptos_recibo (nombre, importe) VALUES (:n, :i)');
        $st->execute(['n' => $nombre, 'i' => number_format($importe, 2, '.', '')]);
        if ($st->rowCount() === 0) {
            return false;
        }
        Auditoria::registrar('crear', 'concepto_recibo', (int) Database::getConnection()->lastInsertId(), 'Concepto de recibo creado: ' . $nombre);
        return true;
    }

    public static function cambiarImporte(int $id, float $importe): void
    {
        $pdo = Database::getConnection();
        $st = $pdo->prepare('SELECT nombre, importe FROM conceptos_recibo WHERE id = :i');
        $st->execute(['i' => $id]);
        if ($c = $st->fetch()) {
            $nuevo = number_format($importe, 2, '.', '');
            if ($nuevo !== number_format((float) $c['importe'], 2, '.', '')) {
                $pdo->prepare('UPDATE conceptos_recibo SET importe = :n WHERE id = :i')->execute(['n' => $nuevo, 'i' => $id]);
                Auditoria::registrar('modificar', 'concepto_recibo', $id, 'Importe del concepto «' . $c['nombre'] . '»: ' . number_format((float) $c['importe'], 2, ',', '.') . ' → ' . number_format($importe, 2, ',', '.') . ' €');
            }
        }
    }

    public static function eliminar(int $id): void
    {
        $pdo = Database::getConnection();
        $st = $pdo->prepare('SELECT nombre FROM conceptos_recibo WHERE id = :i');
        $st->execute(['i' => $id]);
        if ($n = $st->fetchColumn()) {
            $pdo->prepare('DELETE FROM conceptos_recibo WHERE id = :i')->execute(['i' => $id]);
            Auditoria::registrar('eliminar', 'concepto_recibo', $id, 'Concepto de recibo eliminado: ' . $n);
        }
    }
}
