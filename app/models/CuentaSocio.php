<?php

namespace App\Models;

use App\Core\Auditoria;
use App\Core\Database;
use App\Services\Sepa;

/** Cuenta de domiciliación del socio (una activa por socio) y su mandato SEPA. */
class CuentaSocio
{
    public static function activa(int $socioId): ?array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT * FROM cuentas_bancarias_socio WHERE socio_id = :s AND activa = 1 ORDER BY id DESC LIMIT 1'
        );
        $stmt->execute(['s' => $socioId]);
        return $stmt->fetch() ?: null;
    }

    /** Referencia única e irrepetible del mandato: se fija al crearlo y no cambia aunque cambie el IBAN. */
    public static function nuevaReferencia(int $socioId): string
    {
        return 'CIC-' . str_pad((string) $socioId, 5, '0', STR_PAD_LEFT);
    }

    /**
     * Guarda la domiciliación. IBAN vacío = sin domiciliación (se desactiva la cuenta).
     * Si cambia el IBAN se mantiene la referencia del mandato (es una modificación del mandato, no uno nuevo).
     */
    public static function guardar(int $socioId, string $iban, ?string $titular, ?string $fechaFirma): void
    {
        $pdo = Database::getConnection();
        $iban = Sepa::limpiarIban($iban);
        $actual = self::activa($socioId);

        if ($iban === '') {
            if ($actual) {
                $pdo->prepare('UPDATE cuentas_bancarias_socio SET activa = 0 WHERE socio_id = :s')->execute(['s' => $socioId]);
                Auditoria::registrar('modificar', 'socio', $socioId, 'Domiciliación retirada (IBAN ' . Auditoria::enmascararIban($actual['iban']) . ')',
                    ['IBAN' => Auditoria::enmascararIban($actual['iban'])], ['IBAN' => '']);
            }
            return;
        }
        $titular = $titular !== null && trim($titular) !== '' ? trim($titular) : null;
        $fechaFirma = $fechaFirma !== null && $fechaFirma !== '' ? $fechaFirma : null;

        if ($actual) {
            $pdo->prepare(
                'UPDATE cuentas_bancarias_socio SET iban = :iban, titular = :t, fecha_firma_mandato = :f,
                        mandato_sepa = COALESCE(NULLIF(mandato_sepa, \'\'), :m) WHERE id = :id'
            )->execute(['iban' => $iban, 't' => $titular, 'f' => $fechaFirma, 'm' => self::nuevaReferencia($socioId), 'id' => $actual['id']]);
            [$txt, $a, $d] = Auditoria::diferencias(
                ['iban' => Auditoria::enmascararIban($actual['iban']), 'titular' => $actual['titular'], 'firma' => $actual['fecha_firma_mandato']],
                ['iban' => Auditoria::enmascararIban($iban), 'titular' => $titular, 'firma' => $fechaFirma],
                ['iban' => 'IBAN', 'titular' => 'Titular de la cuenta', 'firma' => 'Fecha de firma del mandato']
            );
            if ($txt !== '') {
                Auditoria::registrar('modificar', 'socio', $socioId, 'Domiciliación del socio nº ' . $socioId . ' — ' . $txt, $a, $d);
            }
            return;
        }
        $pdo->prepare(
            'INSERT INTO cuentas_bancarias_socio (socio_id, iban, titular, activa, mandato_sepa, fecha_firma_mandato)
             VALUES (:s, :iban, :t, 1, :m, :f)'
        )->execute(['s' => $socioId, 'iban' => $iban, 't' => $titular, 'm' => self::nuevaReferencia($socioId), 'f' => $fechaFirma]);
        Auditoria::registrar('modificar', 'socio', $socioId, 'Domiciliación alta para el socio nº ' . $socioId . ' (IBAN ' . Auditoria::enmascararIban($iban) . ', mandato ' . self::nuevaReferencia($socioId) . ')');
    }

    /** Valida los campos del formulario; devuelve la lista de errores. */
    public static function validar(array $d): array
    {
        $errores = [];
        $iban = trim((string) ($d['iban'] ?? ''));
        if ($iban === '') {
            return $errores;
        }
        if (!Sepa::ibanValido($iban)) {
            $errores[] = 'El IBAN no es válido (IBAN español de 24 caracteres con dígitos de control correctos).';
        }
        $f = (string) ($d['fecha_firma_mandato'] ?? '');
        $fd = \DateTime::createFromFormat('Y-m-d', $f);
        if ($f === '' || !$fd || $fd->format('Y-m-d') !== $f) {
            $errores[] = 'Indica la fecha en que el socio firmó la orden de domiciliación (obligatoria para el fichero bancario).';
        } elseif ($f > date('Y-m-d')) {
            $errores[] = 'La fecha de firma del mandato no puede ser futura.';
        }
        if (mb_strlen(trim((string) ($d['titular_cuenta'] ?? ''))) > 150) {
            $errores[] = 'El titular de la cuenta es demasiado largo.';
        }
        return $errores;
    }
}
