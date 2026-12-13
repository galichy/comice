<?php

namespace App\Core;

/**
 * Historial de cambios: registra quién hizo qué y cuándo.
 * Nunca interrumpe la operación principal: si la tabla no existe (migración 010 sin aplicar) o falla, se ignora.
 * Solo se inserta; la aplicación no ofrece ninguna forma de editar o borrar el historial.
 */
class Auditoria
{
    /**
     * @param string     $accion   crear | modificar | eliminar | baja | cobrar | estado | acceso …
     * @param string     $entidad  socio | recibo | movimiento | remesa | usuario | banco | caja | categoria | documento | config | certificado | sesion
     * @param array|null $antes    valores anteriores (solo los campos relevantes)
     * @param array|null $despues  valores nuevos
     */
    public static function registrar(string $accion, string $entidad, ?int $entidadId, string $resumen, ?array $antes = null, ?array $despues = null, ?array $usuario = null): void
    {
        try {
            $u = $usuario ?? Auth::usuarioActual();
            $detalle = ($antes !== null || $despues !== null)
                ? json_encode(['antes' => $antes, 'despues' => $despues], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                : null;
            Database::getConnection()->prepare(
                'INSERT INTO auditoria (usuario_id, usuario_nombre, accion, entidad, entidad_id, resumen, detalle, ip)
                 VALUES (:u, :n, :a, :e, :eid, :r, :d, :ip)'
            )->execute([
                'u'   => $u['id'] ?? null,
                'n'   => isset($u['nombre']) ? mb_substr($u['nombre'] . (isset($u['email']) ? ' <' . $u['email'] . '>' : ''), 0, 150) : null,
                'a'   => $accion,
                'e'   => $entidad,
                'eid' => $entidadId,
                'r'   => mb_substr($resumen, 0, 500),
                'd'   => $detalle,
                'ip'  => isset($_SERVER['REMOTE_ADDR']) ? substr((string) $_SERVER['REMOTE_ADDR'], 0, 45) : null,
            ]);
        } catch (\Throwable $e) {
            // la auditoría nunca debe romper la operación
        }
    }

    /**
     * Compara dos arrays y devuelve [resumen "campo: a → b; …", antes, después] solo con los campos que cambian.
     * @param array $etiquetas campo => nombre legible (solo se comparan los campos listados)
     */
    public static function diferencias(array $antes, array $despues, array $etiquetas): array
    {
        $a = [];
        $d = [];
        $txt = [];
        foreach ($etiquetas as $campo => $nombre) {
            $va = self::normalizar($antes[$campo] ?? null);
            $vd = self::normalizar($despues[$campo] ?? null);
            if ($va !== $vd) {
                $a[$nombre] = $va;
                $d[$nombre] = $vd;
                $txt[] = $nombre . ': ' . ($va === '' ? '(vacío)' : $va) . ' → ' . ($vd === '' ? '(vacío)' : $vd);
            }
        }
        return [implode('; ', $txt), $a, $d];
    }

    private static function normalizar($v): string
    {
        if ($v === null) {
            return '';
        }
        if (is_numeric($v) && str_contains((string) $v, '.')) {
            return rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.');
        }
        return trim((string) $v);
    }

    /** IBAN enmascarado para el historial: nunca se guarda completo. */
    public static function enmascararIban(?string $iban): string
    {
        $i = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $iban));
        return $i === '' ? '' : substr($i, 0, 4) . '…' . substr($i, -4);
    }
}
