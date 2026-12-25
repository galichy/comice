<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\CuentaSocio;
use App\Models\Socio;

class SociosController extends Controller
{
    public function index(): void
    {
        $this->requerirLogin();

        $filtro = $_GET['estado'] ?? null;
        $filtro = in_array($filtro, ['alta', 'baja'], true) ? $filtro : null;
        $orden = (string) ($_GET['orden'] ?? 'nombre');
        $dir = ($_GET['dir'] ?? 'asc') === 'desc' ? 'desc' : 'asc';
        $q = trim((string) ($_GET['q'] ?? ''));
        $socios = Socio::listarTodos($filtro, $orden, $dir, $q);

        $this->render('socios.index', [
            'socios' => $socios,
            'filtro' => $filtro,
            'orden'  => $orden,
            'dir'    => $dir,
            'q'      => $q,
        ]);
    }

    public function mostrarCrear(): void
    {
        $this->requerirRol(['administrador', 'secretaria']);
        $this->render('socios.crear', ['errores' => []]);
    }

    public function crear(): void
    {
        $this->requerirRol(['administrador', 'secretaria']);

        $errores = $this->validar($_POST);

        if (!empty($errores)) {
            $this->render('socios.crear', ['errores' => $errores, 'datos' => $_POST]);
            return;
        }

        $datos = $_POST;
        $datos['fecha_alta'] = $datos['fecha_alta'] ?? date('Y-m-d');

        $nuevoId = Socio::crear($datos);
        CuentaSocio::guardar($nuevoId, (string) ($_POST['iban'] ?? ''), $_POST['titular_cuenta'] ?? null, $_POST['fecha_firma_mandato'] ?? null);
        $this->redirigir('/socios');
    }

    public function mostrarEditar(string $id): void
    {
        $this->requerirRol(['administrador', 'secretaria']);

        $socio = Socio::buscarPorId((int) $id);
        if (!$socio) {
            http_response_code(404);
            die('Socio no encontrado.');
        }

        $cuenta = CuentaSocio::activa((int) $id);
        $socio['iban'] = $cuenta ? \App\Services\Sepa::formatearIban($cuenta['iban']) : '';
        $socio['titular_cuenta'] = $cuenta['titular'] ?? '';
        $socio['fecha_firma_mandato'] = $cuenta['fecha_firma_mandato'] ?? '';
        $socio['mandato_sepa'] = $cuenta['mandato_sepa'] ?? '';
        $this->render('socios.editar', ['socio' => $socio, 'errores' => []]);
    }

    public function actualizar(string $id): void
    {
        $this->requerirRol(['administrador', 'secretaria']);

        $errores = $this->validar($_POST, (int) $id);

        if (!empty($errores)) {
            // Se conserva lo que el usuario había escrito, no se vuelve a los datos guardados
            $socio = Socio::buscarPorId((int) $id);
            if (!$socio) {
                http_response_code(404);
                die('Socio no encontrado.');
            }
            $socio = array_merge($socio, $_POST, ['desgravacion' => empty($_POST['desgravacion']) ? 0 : 1]);
            $this->render('socios.editar', ['socio' => $socio, 'errores' => $errores]);
            return;
        }

        Socio::actualizar((int) $id, $_POST);
        CuentaSocio::guardar((int) $id, (string) ($_POST['iban'] ?? ''), $_POST['titular_cuenta'] ?? null, $_POST['fecha_firma_mandato'] ?? null);
        $this->redirigir('/socios');
    }

    public function darDeBaja(string $id): void
    {
        $this->requerirRol(['administrador']);
        Socio::darDeBaja((int) $id);
        $this->redirigir('/socios');
    }

    /** Validación de campos obligatorios y de las reglas del Nº de orden y del DNI. */
    private function validar(array $datos, ?int $socioId = null): array
    {
        $errores = [];

        if (trim($datos['nombre'] ?? '') === '') {
            $errores[] = 'El nombre es obligatorio.';
        }
        if (trim($datos['apellidos'] ?? '') === '') {
            $errores[] = 'Los apellidos son obligatorios.';
        }
        if (trim($datos['telefono_movil'] ?? '') === '') {
            $errores[] = 'El teléfono móvil es obligatorio (imprescindible para WhatsApp).';
        }
        $numero = trim($datos['numero_socio'] ?? '');
        if ($numero !== '' && Socio::existeNumeroOrden($numero, $socioId)) {
            $errores[] = 'El Nº de orden "' . $numero . '" ya está asignado a otro socio.';
        }
        // El DNI/NIE solo es imprescindible si el socio pide justificante de desgravación
        if (!empty($datos['desgravacion']) && trim($datos['dni_nie'] ?? '') === '') {
            $errores[] = 'Para emitir justificantes de desgravación fiscal hace falta el DNI/NIE del socio.';
        }
        $errores = array_merge($errores, CuentaSocio::validar($datos));
        $cuota = str_replace(',', '.', trim($datos['cuota'] ?? ''));
        if ($cuota !== '' && (!is_numeric($cuota) || (float) $cuota < 0)) {
            $errores[] = 'La cuota debe ser un importe válido (por ejemplo 120 o 120,50).';
        }
        if (!empty($datos['email']) && !filter_var($datos['email'], FILTER_VALIDATE_EMAIL)) {
            $errores[] = 'El email no tiene un formato válido.';
        }

        return $errores;
    }
}
