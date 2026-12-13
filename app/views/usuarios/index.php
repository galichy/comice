<?php
use App\Core\Csrf;
use App\Core\Url;

$avisos = [
    'creado'      => 'Usuario creado. Entréguele su email y la contraseña inicial por un canal seguro.',
    'guardado'    => 'Cambios guardados.',
    'activado'    => 'Usuario activado.',
    'desactivado' => 'Usuario desactivado. Ya no puede entrar en la aplicación.',
    'password'    => 'Contraseña restablecida. Entréguesela al usuario por un canal seguro.',
    'desbloqueado'=> 'Cuenta desbloqueada.',
];
$fmt = fn($f) => $f ? date('d/m/Y H:i', strtotime($f)) : 'Nunca';
?>
<h1>Usuarios</h1>
<p>Personas que pueden entrar en la aplicación y qué pueden hacer según su rol.</p>

<?php if (isset($avisos[$aviso])): ?><div class="alerta-ok"><?= $avisos[$aviso] ?></div><?php endif; ?>

<p><a href="<?= Url::to('/usuarios/crear') ?>" class="btn">+ Nuevo usuario</a></p>

<table>
    <thead>
        <tr><th>Nombre</th><th>Email</th><th>Rol</th><th>Estado</th><th>Último acceso</th><th>Acciones</th></tr>
    </thead>
    <tbody>
    <?php foreach ($usuarios as $u): ?>
        <tr>
            <td><strong><?= htmlspecialchars($u['nombre']) ?></strong><?= (int) $u['id'] === $yoId ? ' <span class="etiqueta">Usted</span>' : '' ?></td>
            <td><?= htmlspecialchars($u['email']) ?></td>
            <td><?= htmlspecialchars($u['rol_nombre']) ?></td>
            <td>
                <?php if (!$u['activo']): ?><span class="etiqueta neutra">Desactivado</span>
                <?php elseif ($u['bloqueado']): ?><span class="etiqueta mal">Bloqueado</span>
                <?php else: ?><span class="etiqueta ok">Activo</span><?php endif; ?>
                <?php if (!empty($u['debe_cambiar_password'])): ?><br><small class="nota">Debe cambiar la contraseña</small><?php endif; ?>
            </td>
            <td><?= $fmt($u['ultimo_acceso']) ?></td>
            <td style="white-space:nowrap;">
                <a href="<?= Url::to('/usuarios/editar/' . $u['id']) ?>">Editar</a>
                <?php if ($u['bloqueado']): ?>
                    &nbsp;|&nbsp;
                    <form method="POST" action="<?= Url::to('/usuarios/desbloquear/' . $u['id']) ?>" class="en-linea"><?= Csrf::campo() ?><button type="submit" class="enlace">Desbloquear</button></form>
                <?php endif; ?>
                <?php if ((int) $u['id'] !== $yoId): ?>
                    &nbsp;|&nbsp;
                    <form method="POST" action="<?= Url::to('/usuarios/estado/' . $u['id']) ?>" class="en-linea"
                          onsubmit="return confirm('<?= $u['activo'] ? '¿Desactivar este usuario? No podrá entrar hasta que lo reactive.' : '¿Activar este usuario?' ?>')">
                        <?= Csrf::campo() ?><button type="submit" class="enlace"><?= $u['activo'] ? 'Desactivar' : 'Activar' ?></button>
                    </form>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>

<h2 style="margin-top:28px;">Qué puede hacer cada rol</h2>
<table>
    <thead><tr><th>Rol</th><th>Puede</th></tr></thead>
    <tbody>
        <tr><td><strong>administrador</strong></td><td>Todo: usuarios, categorías, festividades, plantillas, configuración y borrado.</td></tr>
        <tr><td><strong>tesorero</strong></td><td>Ver todo y gestionar movimientos con sus justificantes. Sube y edita documentos.</td></tr>
        <tr><td><strong>secretaria</strong></td><td>Ver todo y gestionar socios, Najalot/Hilulot y documentos (también eliminarlos).</td></tr>
        <tr><td><strong>consulta</strong></td><td>Solo lectura. No ve los documentos marcados como confidenciales.</td></tr>
    </tbody>
</table>
