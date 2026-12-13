<?php

namespace App\Models;

use App\Core\Auditoria;
use App\Core\Database;

/**
 * Repositorio de documentos escaneados, archivados por año.
 * El borrado es lógico (eliminado_en): el PDF se conserva en disco.
 */
class Documento
{
    public const TIPOS = [
        'acta'           => 'Acta / asamblea',
        'contrato'       => 'Contrato / convenio',
        'factura'        => 'Factura',
        'subvencion'     => 'Subvención / Ciudad Autónoma',
        'correspondencia'=> 'Correspondencia / oficio',
        'certificado'    => 'Certificado',
        'legal'          => 'Documentación legal / estatutos',
        'seguro'         => 'Seguro',
        'otro'           => 'Otro',
    ];

    public const POR_PAGINA = 25;

    /**
     * Búsqueda con filtros: q (palabras, todas deben aparecer), anio, tipo,
     * desde / hasta (fecha del documento), usuario_id.
     * $verConfidenciales = false oculta los marcados como confidenciales.
     */
    public static function buscar(array $f, int $pagina, bool $verConfidenciales): array
    {
        [$where, $params] = self::condiciones($f, $verConfidenciales);
        $pdo = Database::getConnection();

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM documentos d WHERE $where");
        $stmt->execute($params);
        $total = (int) $stmt->fetchColumn();

        $pagina = max(1, $pagina);
        $offset = ($pagina - 1) * self::POR_PAGINA;
        $limite = self::POR_PAGINA;

        $stmt = $pdo->prepare(
            "SELECT d.*, u.nombre AS usuario_nombre
             FROM documentos d
             JOIN usuarios u ON u.id = d.usuario_id
             WHERE $where
             ORDER BY d.anio DESC, d.fecha_subida DESC, d.id DESC
             LIMIT $limite OFFSET $offset"
        );
        $stmt->execute($params);

        return ['filas' => $stmt->fetchAll(), 'total' => $total, 'paginas' => max(1, (int) ceil($total / self::POR_PAGINA))];
    }

    private static function condiciones(array $f, bool $verConfidenciales): array
    {
        $where = ['d.eliminado_en IS NULL'];
        $params = [];

        if (!$verConfidenciales) {
            $where[] = 'd.confidencial = 0';
        }
        if (!empty($f['anio'])) {
            $where[] = 'd.anio = :anio';
            $params['anio'] = (int) $f['anio'];
        }
        if (!empty($f['tipo']) && isset(self::TIPOS[$f['tipo']])) {
            $where[] = 'd.tipo = :tipo';
            $params['tipo'] = $f['tipo'];
        }
        if (!empty($f['desde'])) {
            $where[] = 'd.fecha_documento >= :desde';
            $params['desde'] = $f['desde'];
        }
        if (!empty($f['hasta'])) {
            $where[] = 'd.fecha_documento <= :hasta';
            $params['hasta'] = $f['hasta'];
        }
        if (!empty($f['usuario_id'])) {
            $where[] = 'd.usuario_id = :usuario_id';
            $params['usuario_id'] = (int) $f['usuario_id'];
        }

        // Cada palabra debe aparecer en alguno de los campos de texto
        $q = trim((string) ($f['q'] ?? ''));
        if ($q !== '') {
            $i = 0;
            foreach (preg_split('/\s+/u', $q) as $palabra) {
                if ($palabra === '') {
                    continue;
                }
                $clave = 'q' . $i++;
                $where[] = "CONCAT_WS(' ', d.referencia, d.titulo, d.descripcion, d.etiquetas, d.nombre_original) LIKE :$clave";
                $params[$clave] = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $palabra) . '%';
            }
        }

        return [implode(' AND ', $where), $params];
    }

    /** Años con documentos y cuántos hay en cada uno (para las pestañas del repositorio). */
    public static function aniosConConteo(bool $verConfidenciales): array
    {
        $pdo = Database::getConnection();
        $sql = 'SELECT anio, COUNT(*) AS n FROM documentos WHERE eliminado_en IS NULL'
            . ($verConfidenciales ? '' : ' AND confidencial = 0')
            . ' GROUP BY anio ORDER BY anio DESC';
        return $pdo->query($sql)->fetchAll();
    }

    public static function usuariosQueHanSubido(): array
    {
        $pdo = Database::getConnection();
        return $pdo->query(
            'SELECT DISTINCT u.id, u.nombre FROM documentos d JOIN usuarios u ON u.id = d.usuario_id
             WHERE d.eliminado_en IS NULL ORDER BY u.nombre'
        )->fetchAll();
    }

    public static function buscarPorId(int $id): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT d.*, u.nombre AS usuario_nombre
             FROM documentos d JOIN usuarios u ON u.id = d.usuario_id
             WHERE d.id = :id AND d.eliminado_en IS NULL LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    /** Siguiente referencia libre del año con el formato AAAA-001, AAAA-002… */
    public static function siguienteReferencia(int $anio): string
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT referencia FROM documentos WHERE anio = :a AND referencia LIKE :p');
        $stmt->execute(['a' => $anio, 'p' => $anio . '-%']);
        $max = 0;
        foreach ($stmt->fetchAll(\PDO::FETCH_COLUMN) as $ref) {
            if (preg_match('/^' . $anio . '-(\d+)$/', $ref, $m)) {
                $max = max($max, (int) $m[1]);
            }
        }
        return sprintf('%d-%03d', $anio, $max + 1);
    }

    /** La referencia es única dentro de cada año (incluye los borrados, que siguen ocupando su número). */
    public static function existeReferencia(int $anio, string $referencia, ?int $exceptoId = null): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM documentos WHERE anio = :a AND referencia = :r AND id <> :id');
        $stmt->execute(['a' => $anio, 'r' => $referencia, 'id' => $exceptoId ?? 0]);
        return (int) $stmt->fetchColumn() > 0;
    }

    /** ¿Ya se subió exactamente este mismo archivo? Devuelve el documento existente. */
    public static function buscarPorHash(string $hash): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT id, anio, referencia, titulo FROM documentos WHERE hash_sha256 = :h AND eliminado_en IS NULL LIMIT 1');
        $stmt->execute(['h' => $hash]);
        return $stmt->fetch() ?: null;
    }

    public static function crear(array $d, int $usuarioId, string $archivoPath, array $meta): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO documentos
                (anio, referencia, titulo, descripcion, tipo, etiquetas, fecha_documento, usuario_id, confidencial,
                 archivo_path, nombre_original, formato_origen, tamano_bytes, paginas, hash_sha256)
             VALUES
                (:anio, :referencia, :titulo, :descripcion, :tipo, :etiquetas, :fecha_documento, :usuario_id, :confidencial,
                 :archivo_path, :nombre_original, :formato_origen, :tamano_bytes, :paginas, :hash_sha256)'
        );
        $stmt->execute([
            'anio'            => (int) $d['anio'],
            'referencia'      => $d['referencia'],
            'titulo'          => $d['titulo'],
            'descripcion'     => self::textoONulo($d['descripcion'] ?? null),
            'tipo'            => $d['tipo'],
            'etiquetas'       => self::textoONulo($d['etiquetas'] ?? null),
            'fecha_documento' => self::textoONulo($d['fecha_documento'] ?? null),
            'usuario_id'      => $usuarioId,
            'confidencial'    => empty($d['confidencial']) ? 0 : 1,
            'archivo_path'    => $archivoPath,
            'nombre_original' => $meta['nombre_original'] ?? null,
            'formato_origen'  => $meta['formato_origen'] ?? null,
            'tamano_bytes'    => (int) ($meta['tamano_bytes'] ?? 0),
            'paginas'         => $meta['paginas'] ?? null,
            'hash_sha256'     => $meta['hash_sha256'] ?? null,
        ]);
        $nuevo = (int) $pdo->lastInsertId();
        Auditoria::registrar('crear', 'documento', $nuevo, 'Documento subido: ' . ($d['referencia'] ?? '') . ' · ' . ($d['titulo'] ?? '')
            . (!empty($d['confidencial']) ? ' (confidencial)' : ''));
        return $nuevo;
    }

    /** Solo se editan los datos descriptivos; el archivo no se sustituye (se sube otro documento). */
    public static function actualizar(int $id, array $d): void
    {
        $pdo = Database::getConnection();
        $antes = self::buscarPorId($id);
        $stmt = $pdo->prepare(
            'UPDATE documentos SET
                anio = :anio, referencia = :referencia, titulo = :titulo, descripcion = :descripcion,
                tipo = :tipo, etiquetas = :etiquetas, fecha_documento = :fecha_documento, confidencial = :confidencial
             WHERE id = :id AND eliminado_en IS NULL'
        );
        $stmt->execute([
            'id'              => $id,
            'anio'            => (int) $d['anio'],
            'referencia'      => $d['referencia'],
            'titulo'          => $d['titulo'],
            'descripcion'     => self::textoONulo($d['descripcion'] ?? null),
            'tipo'            => $d['tipo'],
            'etiquetas'       => self::textoONulo($d['etiquetas'] ?? null),
            'fecha_documento' => self::textoONulo($d['fecha_documento'] ?? null),
            'confidencial'    => empty($d['confidencial']) ? 0 : 1,
        ]);
        if ($antes) {
            [$txt, $a, $dd] = Auditoria::diferencias($antes, ['anio' => $d['anio'], 'referencia' => $d['referencia'], 'titulo' => $d['titulo'], 'descripcion' => $d['descripcion'] ?? '',
                'tipo' => $d['tipo'], 'etiquetas' => $d['etiquetas'] ?? '', 'fecha_documento' => $d['fecha_documento'] ?? '', 'confidencial' => empty($d['confidencial']) ? 0 : 1],
                ['anio' => 'Año', 'referencia' => 'Referencia', 'titulo' => 'Título', 'descripcion' => 'Descripción', 'tipo' => 'Tipo', 'etiquetas' => 'Etiquetas',
                 'fecha_documento' => 'Fecha del documento', 'confidencial' => 'Confidencial']);
            if ($txt !== '') {
                Auditoria::registrar('modificar', 'documento', $id, 'Documento ' . $antes['referencia'] . ' — ' . $txt, $a, $dd);
            }
        }
    }

    /** Borrado lógico: desaparece de las listas pero el archivo sigue en el servidor. */
    public static function eliminar(int $id): void
    {
        $pdo = Database::getConnection();
        $antes = self::buscarPorId($id);
        $stmt = $pdo->prepare('UPDATE documentos SET eliminado_en = NOW() WHERE id = :id AND eliminado_en IS NULL');
        $stmt->execute(['id' => $id]);
        if ($antes && $stmt->rowCount() > 0) {
            Auditoria::registrar('eliminar', 'documento', $id, 'Documento retirado: ' . $antes['referencia'] . ' · ' . $antes['titulo'] . ' (el archivo se conserva en el servidor)');
        }
    }

    private static function textoONulo($v): ?string
    {
        $v = trim((string) ($v ?? ''));
        return $v === '' ? null : $v;
    }
}
