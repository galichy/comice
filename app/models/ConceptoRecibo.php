<?php

namespace App\Models;

use App\Core\Auditoria;
use App\Core\Database;

class ConceptoRecibo
{
    public static function todos(): array
    {
        try {
            return Database::getConnection()->query('SELECT id, nombre FROM conceptos_recibo ORDER BY nombre')->fetchAll();
        } catch (\Throwable $e) {
            return []; // migración 012 aún sin importar
        }
    }

    public static function crear(string $nombre): bool
    {
        $st = Database::getConnection()->prepare('INSERT IGNORE INTO conceptos_recibo (nombre) VALUES (:n)');
        $st->execute(['n' => $nombre]);
        if ($st->rowCount() === 0) {
            return false;
        }
        Auditoria::registrar('crear', 'concepto_recibo', (int) Database::getConnection()->lastInsertId(), 'Concepto de recibo creado: ' . $nombre);
        return true;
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
