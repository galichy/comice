<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\Usuario;

/** Gestión de los usuarios de la aplicación (solo administrador). */
class UsuariosController extends Controller
{
    public function index(): void
    {
        $this->requerirRol(['administrador']);
        $usuarios = Usuario::listarTodos();
        foreach ($usuarios as &$u) {
            $u['bloqueado'] = Usuario::estaBloqueado($u);
        }
        unset($u);

        $this->render('usuarios.index', [
            'usuarios' => $usuarios,
            'roles'    => Usuario::listarRoles(),
            'aviso'    => $_GET['aviso'] ?? '',
            'yoId'     => Auth::usuarioActual()['id'],
        ]);
    }

    public function mostrarCrear(): void
    {
        $this->requerirRol(['administrador']);
        $this->render('usuarios.crear', ['errores' => [], 'datos' => ['debe_cambiar' => 1], 'roles' => Usuario::listarRoles()]);
    }

    public function crear(): void
    {
        $this->requerirRol(['administrador']);
        $this->exigirCsrf();

        $datos = $_POST;
        $errores = $this->validarDatos($datos, null);
        $password = (string) ($datos['password'] ?? '');
        $errores = array_merge($errores, Usuario::validarPassword($password, trim($datos['email'] ?? '')));

        if ($errores) {
            $this->render('usuarios.crear', ['errores' => $errores, 'datos' => $datos, 'roles' => Usuario::listarRoles()]);
            return;
        }

        Usuario::crear(trim($datos['nombre']), trim($datos['email']), $password, (int) $datos['rol_id'], !empty($datos['debe_cambiar']));
        $this->redirigir('/usuarios?aviso=creado');
    }

    public function mostrarEditar(string $id): void
    {
        $this->requerirRol(['administrador']);
        $u = $this->usuarioOError((int) $id);
        $this->render('usuarios.editar', $this->datosEditar($u, [], $u));
    }

    public function actualizar(string $id): void
    {
        $this->requerirRol(['administrador']);
        $this->exigirCsrf();
        $u = $this->usuarioOError((int) $id);

        $datos = $_POST;
        $datos['activo'] = !empty($datos['activo']) ? 1 : 0;
        $errores = $this->validarDatos($datos, (int) $id);
        $errores = array_merge($errores, $this->reglasAdministrador($u, (int) ($datos['rol_id'] ?? 0), (bool) $datos['activo']));

        if ($errores) {
            $this->render('usuarios.editar', $this->datosEditar($u, $errores, array_merge($u, $datos)));
            return;
        }

        Usuario::actualizar((int) $id, trim($datos['nombre']), trim($datos['email']), (int) $datos['rol_id'], (bool) $datos['activo']);
        $this->redirigir('/usuarios?aviso=guardado');
    }

    /** Activa o desactiva la cuenta (no se borran usuarios: así se conserva quién hizo cada cosa). */
    public function cambiarEstado(string $id): void
    {
        $this->requerirRol(['administrador']);
        $this->exigirCsrf();
        $u = $this->usuarioOError((int) $id);
        $activar = !$u['activo'];

        if (!$activar) {
            $errores = $this->reglasAdministrador($u, (int) $u['rol_id'], false);
            if ($errores) {
                $this->render('usuarios.editar', $this->datosEditar($u, $errores, $u));
                return;
            }
        }
        Usuario::cambiarEstado((int) $id, $activar);
        $this->redirigir('/usuarios?aviso=' . ($activar ? 'activado' : 'desactivado'));
    }

    public function restablecerPassword(string $id): void
    {
        $this->requerirRol(['administrador']);
        $this->exigirCsrf();
        $u = $this->usuarioOError((int) $id);

        $password = (string) ($_POST['password'] ?? '');
        $errores = Usuario::validarPassword($password, $u['email']);
        if ($errores) {
            $this->render('usuarios.editar', $this->datosEditar($u, $errores, $u));
            return;
        }

        Usuario::cambiarPassword((int) $id, $password, !empty($_POST['debe_cambiar']));
        $this->redirigir('/usuarios?aviso=password');
    }

    public function desbloquear(string $id): void
    {
        $this->requerirRol(['administrador']);
        $this->exigirCsrf();
        $this->usuarioOError((int) $id);
        Usuario::desbloquear((int) $id);
        $this->redirigir('/usuarios?aviso=desbloqueado');
    }

    // ------------------------------------------------------------------

    private function usuarioOError(int $id): array
    {
        $u = Usuario::buscarPorId($id);
        if (!$u) {
            http_response_code(404);
            die('Usuario no encontrado.');
        }
        return $u;
    }

    private function datosEditar(array $u, array $errores, array $datos): array
    {
        return [
            'u' => $u, 'errores' => $errores, 'datos' => $datos, 'roles' => Usuario::listarRoles(),
            'esYo' => (int) $u['id'] === (int) Auth::usuarioActual()['id'],
        ];
    }

    private function validarDatos(array $datos, ?int $id): array
    {
        $errores = [];
        if (trim($datos['nombre'] ?? '') === '') {
            $errores[] = 'El nombre es obligatorio.';
        }
        $email = trim($datos['email'] ?? '');
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errores[] = 'Indique un email válido.';
        } elseif (Usuario::existeEmail($email, $id)) {
            $errores[] = 'Ya existe un usuario con el email ' . $email . '.';
        }
        $rolesValidos = array_map('intval', array_column(Usuario::listarRoles(), 'id'));
        if (!in_array((int) ($datos['rol_id'] ?? 0), $rolesValidos, true)) {
            $errores[] = 'Seleccione un rol.';
        }
        return $errores;
    }

    /** Impide quedarse sin administradores y que alguien se desactive o se degrade a sí mismo. */
    private function reglasAdministrador(array $u, int $nuevoRolId, bool $nuevoActivo): array
    {
        $errores = [];
        $esYo = (int) $u['id'] === (int) Auth::usuarioActual()['id'];
        $eraAdminActivo = $u['rol_nombre'] === 'administrador' && $u['activo'];

        $nuevoRolNombre = '';
        foreach (Usuario::listarRoles() as $r) {
            if ((int) $r['id'] === $nuevoRolId) {
                $nuevoRolNombre = $r['nombre'];
            }
        }
        $seguiraAdminActivo = $nuevoRolNombre === 'administrador' && $nuevoActivo;

        if ($esYo && !$nuevoActivo) {
            $errores[] = 'No puede desactivar su propia cuenta.';
        }
        if ($esYo && $nuevoRolNombre !== 'administrador') {
            $errores[] = 'No puede quitarse a sí mismo el rol de administrador. Pídaselo a otro administrador.';
        }
        if ($eraAdminActivo && !$seguiraAdminActivo && Usuario::contarAdministradoresActivos((int) $u['id']) === 0) {
            $errores[] = 'Debe quedar al menos un administrador activo.';
        }
        return $errores;
    }
}
