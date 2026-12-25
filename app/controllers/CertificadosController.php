<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\Certificado;
use App\Models\ConfigComunidad;
use App\Models\Socio;
use App\Services\CertificadoPdf;

class CertificadosController extends Controller
{
    private const ROLES = ['administrador', 'tesorero', 'secretaria'];

    public function index(): void
    {
        $this->requerirRol(self::ROLES);
        $anio = (int) ($_GET['anio'] ?? date('Y') - (date('n') <= 3 ? 1 : 0));
        if ($anio < 2000 || $anio > (int) date('Y')) {
            $anio = (int) date('Y');
        }
        $c = ConfigComunidad::obtener();
        $this->render('certificados.index', [
            'anio'   => $anio,
            'anios'  => Certificado::aniosConAportaciones(),
            'filas'  => Certificado::resumenAnual($anio),
            'config' => $c,
            'faltan' => empty($c['sepa_cif']) || empty($c['certificado_firmante']),
        ]);
    }

    public function pdf(string $socioId, string $anio): void
    {
        $this->requerirRol(self::ROLES);
        $anio = (int) $anio;
        $socio = Socio::buscarPorId((int) $socioId);
        if (!$socio || $anio < 2000 || $anio > (int) date('Y')) {
            http_response_code(404);
            die('Socio o año no válido.');
        }
        if (!$socio['desgravacion'] || empty($socio['dni_nie'])) {
            http_response_code(422);
            die('Este socio no tiene marcada la desgravación fiscal o falta su DNI/NIE. Complete su ficha.');
        }
        $lineas = Certificado::lineas((int) $socio['id'], $anio);
        if (!$lineas) {
            http_response_code(422);
            die('El socio no tiene aportaciones registradas en ' . $anio . '.');
        }
        $total = array_sum(array_map(fn($l) => round((float) $l['importe'], 2), $lineas));
        $c = ConfigComunidad::obtener();
        $numero = Certificado::emitir((int) $socio['id'], $anio, $total, (int) Auth::usuarioActual()['id']);
        $config = require __DIR__ . '/../config/config.php';

        $pdf = CertificadoPdf::generar([
            'entidad'     => (string) ($c['sepa_nombre_acreedor'] ?: $config['app']['nombre']),
            'cif'         => (string) ($c['sepa_cif'] ?? ''),
            'socio'       => trim($socio['nombre'] . ' ' . $socio['apellidos']),
            'nif'         => $socio['dni_nie'],
            'anio'        => $anio,
            'numero'      => $numero,
            'importe'     => $total,
            'lineas'      => $lineas,
            'firmante'    => (string) ($c['certificado_firmante'] ?? ''),
            'cargo'       => (string) ($c['certificado_cargo'] ?? ''),
            'domicilio'   => (string) ($c['certificado_domicilio'] ?? ''),
            'tratamiento' => (string) ($socio['tratamiento'] ?? ''),
            'texto_legal' => (string) ($c['certificado_texto_legal'] ?? ''),
            'logo'        => __DIR__ . '/../../public/img/logo.png',
        ]);
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="' . $numero . '.pdf"');
        header('Content-Length: ' . strlen($pdf));
        header('X-Content-Type-Options: nosniff');
        echo $pdf;
    }
}
