<?php

namespace App\Services;

use App\Core\Auditoria;
use App\Core\Database;
use PDO;

/**
 * Aplica las migraciones de /migraciones (a partir de la 005) que aún no consten como aplicadas.
 * Si una migración choca con algo que ya existe (tabla, columna o índice duplicado) se entiende
 * que ya estaba aplicada a mano y solo se registra, sin repetir sus sentencias.
 */
class Migrador
{
    private const PRIMERA = 5;
    private const YA_EXISTE = [1050, 1060, 1061, 1062]; // tabla, columna, índice y clave duplicados

    private static function pdo(): PDO
    {
        $pdo = Database::getConnection();
        $pdo->exec('CREATE TABLE IF NOT EXISTS migraciones_aplicadas (
            nombre VARCHAR(150) PRIMARY KEY,
            aplicada_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB');
        return $pdo;
    }

    /** @return string[] nombres de fichero, ordenados */
    private static function ficheros(): array
    {
        $dir = __DIR__ . '/../../migraciones';
        $r = [];
        foreach (glob($dir . '/*.sql') ?: [] as $f) {
            $n = basename($f);
            if (preg_match('/^(\d{3})_/', $n, $m) && (int) $m[1] >= self::PRIMERA) {
                $r[] = $n;
            }
        }
        sort($r);
        return $r;
    }

    public static function estado(): array
    {
        $aplicadas = self::pdo()->query('SELECT nombre, aplicada_en FROM migraciones_aplicadas')->fetchAll(PDO::FETCH_KEY_PAIR);
        $r = [];
        foreach (self::ficheros() as $f) {
            $r[] = ['nombre' => $f, 'aplicada_en' => $aplicadas[$f] ?? null];
        }
        return $r;
    }

    public static function numeroPendientes(): int
    {
        try {
            return count(array_filter(self::estado(), fn($m) => $m['aplicada_en'] === null));
        } catch (\Throwable $e) {
            return 0;
        }
    }

    /** @return array<int, array{nombre:string, resultado:string, error:?string}> */
    public static function aplicarPendientes(): array
    {
        $pdo = self::pdo();
        $resultados = [];
        foreach (self::estado() as $m) {
            if ($m['aplicada_en'] !== null) {
                continue;
            }
            $sql = (string) file_get_contents(__DIR__ . '/../../migraciones/' . $m['nombre']);
            $resultado = 'aplicada';
            try {
                foreach (self::sentencias($sql) as $s) {
                    $pdo->exec($s);
                }
            } catch (\PDOException $e) {
                if (in_array((int) ($e->errorInfo[1] ?? 0), self::YA_EXISTE, true)) {
                    $resultado = 'ya estaba aplicada';
                } else {
                    $resultados[] = ['nombre' => $m['nombre'], 'resultado' => 'error', 'error' => $e->getMessage()];
                    break; // no seguir con las siguientes si una falla
                }
            }
            $pdo->prepare('INSERT IGNORE INTO migraciones_aplicadas (nombre) VALUES (:n)')->execute(['n' => $m['nombre']]);
            Auditoria::registrar('modificar', 'base_datos', null, 'Migración ' . $m['nombre'] . ': ' . $resultado);
            $resultados[] = ['nombre' => $m['nombre'], 'resultado' => $resultado, 'error' => null];
        }
        return $resultados;
    }

    /** Divide un script SQL en sentencias respetando cadenas y comentarios. */
    public static function sentencias(string $sql): array
    {
        $out = [];
        $act = '';
        $n = strlen($sql);
        for ($i = 0; $i < $n; $i++) {
            $c = $sql[$i];
            $sig = $sql[$i + 1] ?? '';
            if ($c === '-' && $sig === '-' && (($sql[$i + 2] ?? ' ') === ' ' || ($sql[$i + 2] ?? '') === "\n")) {
                while ($i < $n && $sql[$i] !== "\n") {
                    $i++;
                }
                $act .= "\n";
            } elseif ($c === '/' && $sig === '*') {
                $fin = strpos($sql, '*/', $i + 2);
                $i = $fin === false ? $n : $fin + 1;
            } elseif ($c === "'" || $c === '"' || $c === '`') {
                $act .= $c;
                for ($i++; $i < $n; $i++) {
                    $act .= $sql[$i];
                    if ($sql[$i] === '\\' && $c !== '`') {
                        $act .= $sql[++$i] ?? '';
                    } elseif ($sql[$i] === $c) {
                        if (($sql[$i + 1] ?? '') === $c) {
                            $act .= $sql[++$i];
                        } else {
                            break;
                        }
                    }
                }
            } elseif ($c === ';') {
                if (trim($act) !== '') {
                    $out[] = trim($act);
                }
                $act = '';
            } else {
                $act .= $c;
            }
        }
        if (trim($act) !== '') {
            $out[] = trim($act);
        }
        return $out;
    }
}
