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
        if (!ConceptoRecibo::crear($n)) {
            $this->redirigir('/conceptos-recibo?error=' . urlencode('Ese concepto ya existe.'));
        }
        $this->redirigir('/conceptos-recibo');
    }

    public function eliminar(string $id): void
    {
        $this->requerirRol(self::ROLES);
        ConceptoRecibo::eliminar((int) $id);
        $this->redirigir('/conceptos-recibo');
    }
}
