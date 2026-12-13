<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\Banco;
use App\Models\Caja;
use App\Models\ConfigComunidad;
use App\Models\Remesa;
use App\Services\Sepa;

class RemesasController extends Controller
{
    private const ROLES = ['administrador', 'tesorero'];

    public function index(): void
    {
        $this->requerirRol(self::ROLES);
        $this->render('remesas.index', [
            'remesas' => Remesa::listar(),
            'config'  => ConfigComunidad::obtener(),
            'aviso'   => (string) ($_GET['ok'] ?? ''),
            'error'   => (string) ($_GET['error'] ?? ''),
        ]);
    }

    private function bancosConIban(): array
    {
        return array_values(array_filter(Banco::listarTodos(), fn($b) => !empty($b['iban_comunidad']) && Sepa::ibanValido($b['iban_comunidad'])));
    }

    /** Qué falta configurar antes de poder generar remesas. */
    private function faltaConfiguracion(): array
    {
        $c = ConfigComunidad::obtener();
        $falta = [];
        if (empty($c['sepa_nombre_acreedor']) || empty($c['sepa_identificador_acreedor'])) {
            $falta[] = 'Nombre e identificador del acreedor SEPA (menú «Config. hebreo», apartado de domiciliaciones).';
        }
        if (!$this->bancosConIban()) {
            $falta[] = 'Al menos un banco con un IBAN de la comunidad válido (menú «Bancos»).';
        }
        return $falta;
    }

    public function mostrarNueva(): void
    {
        $this->requerirRol(self::ROLES);
        $this->render('remesas.nueva', $this->datosNueva(['errores' => [], 'datos' => ['banco_id' => '', 'fecha_cobro' => $this->fechaSugerida()]]));
    }

    private function datosNueva(array $extra): array
    {
        return $extra + ['falta' => $this->faltaConfiguracion(), 'bancos' => $this->bancosConIban(), 'cand' => Remesa::candidatos(), 'marcados' => null];
    }

    /** Tres días laborables por delante (margen habitual para subir el fichero al banco). */
    private function fechaSugerida(): string
    {
        $d = new \DateTime('today');
        $n = 0;
        while ($n < 3) {
            $d->modify('+1 day');
            if ((int) $d->format('N') < 6) {
                $n++;
            }
        }
        return $d->format('Y-m-d');
    }

    public function crear(): void
    {
        $this->requerirRol(self::ROLES);
        $bancoId = (int) ($_POST['banco_id'] ?? 0);
        $fecha = (string) ($_POST['fecha_cobro'] ?? '');
        $ids = is_array($_POST['ids'] ?? null) ? $_POST['ids'] : [];

        $errores = [];
        if ($f = $this->faltaConfiguracion()) {
            $errores[] = 'Falta configuración: ' . implode(' ', $f);
        }
        $bancoOk = false;
        foreach ($this->bancosConIban() as $b) {
            $bancoOk = $bancoOk || (int) $b['id'] === $bancoId;
        }
        if (!$bancoOk) {
            $errores[] = 'Elige el banco de la comunidad donde se abonarán los cobros.';
        }
        $fd = \DateTime::createFromFormat('Y-m-d', $fecha);
        if (!$fd || $fd->format('Y-m-d') !== $fecha) {
            $errores[] = 'La fecha de cobro no es válida.';
        } elseif ($fecha <= date('Y-m-d')) {
            $errores[] = 'La fecha de cobro debe ser posterior a hoy.';
        } elseif ((int) $fd->format('N') >= 6) {
            $errores[] = 'La fecha de cobro debe ser un día laborable (no sábado ni domingo).';
        }
        if (!$ids) {
            $errores[] = 'Marca al menos un recibo.';
        }

        if ($errores) {
            $this->render('remesas.nueva', $this->datosNueva([
                'errores' => $errores,
                'datos' => ['banco_id' => $bancoId ?: '', 'fecha_cobro' => $fecha],
                'marcados' => array_map('intval', $ids),
            ]));
            return;
        }
        try {
            $id = Remesa::crear($bancoId, $fecha, $ids, (int) Auth::usuarioActual()['id']);
        } catch (\RuntimeException $e) {
            $this->redirigir('/remesas?error=sin_recibos');
        }
        $this->redirigir('/remesas/' . $id . '?ok=creada');
    }

    public function ver(string $id): void
    {
        $this->requerirRol(self::ROLES);
        $remesa = Remesa::buscar((int) $id);
        if (!$remesa) {
            http_response_code(404);
            die('Remesa no encontrada.');
        }
        $this->render('remesas.ver', [
            'remesa'  => $remesa,
            'recibos' => Remesa::recibos((int) $id),
            'cajas'   => array_values(array_filter(Caja::listarTodas(), fn($c) => $c['activa'] && (int) $c['banco_id'] === (int) $remesa['banco_id'])),
            'aviso'   => (string) ($_GET['ok'] ?? ''),
            'error'   => (string) ($_GET['error'] ?? ''),
            'n'       => (int) ($_GET['n'] ?? 0),
            'd'       => (int) ($_GET['d'] ?? 0),
        ]);
    }

    public function xml(string $id): void
    {
        $this->requerirRol(self::ROLES);
        $remesa = Remesa::buscar((int) $id);
        if (!$remesa || $remesa['estado'] === 'anulada') {
            http_response_code(404);
            die('Remesa no encontrada.');
        }
        $c = ConfigComunidad::obtener();
        $ops = [];
        foreach (Remesa::recibos((int) $id) as $r) {
            if (!$r['iban'] || !$r['mandato_sepa'] || !$r['fecha_firma_mandato'] || !Sepa::ibanValido($r['iban'])) {
                http_response_code(422);
                die('El recibo ' . htmlspecialchars((string) $r['numero']) . ' ya no tiene una domiciliación válida. Revise la ficha del socio.');
            }
            $ops[] = [
                'recibo'      => $r['numero'] ?: ('R' . $r['id']),
                'importe'     => $r['importe'],
                'mandato'     => $r['mandato_sepa'],
                'fecha_firma' => $r['fecha_firma_mandato'],
                'deudor'      => $r['titular'] ?: ($r['socio_nombre'] . ' ' . $r['socio_apellidos']),
                'iban'        => $r['iban'],
                'concepto'    => ($r['concepto'] ?: $r['periodo']),
                'secuencia'   => Remesa::secuencia((int) $r['socio_id'], (int) $id),
            ];
        }
        $xml = Sepa::xmlAdeudos([
            'msg_id'          => $remesa['referencia'],
            'acreedor_nombre' => $c['sepa_nombre_acreedor'] ?? '',
            'acreedor_id'     => $c['sepa_identificador_acreedor'] ?? '',
            'acreedor_iban'   => $remesa['iban_comunidad'],
            'fecha_cobro'     => $remesa['fecha_cobro'],
        ], $ops);
        header('Content-Type: application/xml; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $remesa['referencia'] . '.xml"');
        header('Content-Length: ' . strlen($xml));
        header('X-Content-Type-Options: nosniff');
        echo $xml;
    }

    public function cerrar(string $id): void
    {
        $this->requerirRol(self::ROLES);
        $remesa = Remesa::buscar((int) $id);
        if (!$remesa) {
            http_response_code(404);
            die('Remesa no encontrada.');
        }
        $cajaId = (int) ($_POST['caja_id'] ?? 0);
        $fecha = (string) ($_POST['fecha'] ?? '');
        $caja = $cajaId ? Caja::buscarPorId($cajaId) : null;
        $fd = \DateTime::createFromFormat('Y-m-d', $fecha);
        if (!$caja || !$caja['activa'] || (int) $caja['banco_id'] !== (int) $remesa['banco_id']
            || !$fd || $fd->format('Y-m-d') !== $fecha || $fecha > date('Y-m-d', strtotime('+1 day'))) {
            $this->redirigir('/remesas/' . (int) $id . '?error=datos_cierre');
        }
        $dev = is_array($_POST['devuelto'] ?? null) ? array_keys($_POST['devuelto']) : [];
        try {
            $r = Remesa::cerrar((int) $id, $cajaId, $fecha, $dev, (int) Auth::usuarioActual()['id']);
        } catch (\RuntimeException $e) {
            $this->redirigir('/remesas/' . (int) $id . '?error=no_pendiente');
        }
        $this->redirigir('/remesas/' . (int) $id . '?ok=cerrada&n=' . $r['cobrados'] . '&d=' . $r['devueltos']);
    }

    public function anular(string $id): void
    {
        $this->requerirRol(self::ROLES);
        $ok = Remesa::anular((int) $id);
        $this->redirigir($ok ? '/remesas?ok=anulada' : '/remesas/' . (int) $id . '?error=no_pendiente');
    }
}
