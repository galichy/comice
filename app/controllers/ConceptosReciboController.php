<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\ConceptoRecibo;

class ConceptosReciboController extends Controller
{
    private const ROLES = ['administrador', 'tesorero'];

    public function index(): void
    {
        $this->requerirRol(self::ROLES);
        $this->render('conceptos_recibo.index', ['conceptos' => ConceptoRecibo::todos(), 'error' => $_GET['error'] ?? '']);
    }

    public function crear(): void
    {
        $this->requerirRol(self::ROLES);
        $n = trim((string) ($_POST['nombre'] ?? ''));
        if ($n === '' || mb_strlen($n) > 150) {
            $this->redirigir('/conceptos-recibo?error=' . urlencode('Escribe un concepto (máximo 150 caracteres).'));
        }
        $imp = self::leerImporte($_POST['importe'] ?? '');
        if ($imp === null) {
            $this->redirigir('/conceptos-recibo?error=' . urlencode('El importe no es válido (usa 0 si no tiene importe fijo).'));
        }
        if (!ConceptoRecibo::crear($n, $imp)) {
            $this->redirigir('/conceptos-recibo?error=' . urlencode('Ese concepto ya existe.'));
        }
        $this->redirigir('/conceptos-recibo');
    }

    public function importe(string $id): void
    {
        $this->requerirRol(self::ROLES);
        $imp = self::leerImporte($_POST['importe'] ?? '');
        if ($imp === null) {
            $this->redirigir('/conceptos-recibo?error=' . urlencode('El importe no es válido.'));
        }
        ConceptoRecibo::cambiarImporte((int) $id, $imp);
        $this->redirigir('/conceptos-recibo');
    }

    /** Importe ≥ 0 con coma o punto; vacío cuenta como 0. null si no es válido. */
    private static function leerImporte($v): ?float
    {
        $v = str_replace(',', '.', trim((string) $v));
        if ($v === '') {
            return 0.0;
        }
        return is_numeric($v) && (float) $v >= 0 && (float) $v < 100000 ? (float) $v : null;
    }

    public function eliminar(string $id): void
    {
        $this->requerirRol(self::ROLES);
        ConceptoRecibo::eliminar((int) $id);
        $this->redirigir('/conceptos-recibo');
    }
}
