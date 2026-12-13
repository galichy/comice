<?php use App\Core\Csrf; use App\Core\Url; ?>
<h1>Editar usuario</h1>
<p class="nota">Creado el <?= date('d/m/Y', strtotime($u['creado_en'])) ?> · último acceso: <?= $u['ultimo_acceso'] ? date('d/m/Y H:i', strtotime($u['ultimo_acceso'])) : 'nunca' ?></p>

<form class="formulario" method="POST" action="<?= Url::to('/usuarios/editar/' . $u['id']) ?>" autocomplete="off">
    <?= Csrf::campo() ?>
    <?php if (!empty($errores)): ?>
        <div class="alerta-error"><ul style="margin:0;padding-left:18px;"><?php foreach ($errores as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <label for="nombre">Nombre *</label>
    <input type="text" id="nombre" name="nombre" required maxlength="100" value="<?= htmlspecialchars($datos['nombre'] ?? '') ?>">

    <label for="email">Email *</label>
    <input type="email" id="email" name="email" required maxlength="150" value="<?= htmlspecialchars($datos['email'] ?? '') ?>">

    <label for="rol_id">Rol *</label>
    <select id="rol_id" name="rol_id" required>
        <?php foreach ($roles as $r): ?>
            <option value="<?= $r['id'] ?>" <?= (int) ($datos['rol_id'] ?? 0) === (int) $r['id'] ? 'selected' : '' ?>><?= htmlspecialchars($r['nombre'] . ' — ' . $r['descripcion']) ?></option>
        <?php endforeach; ?>
    </select>
    <?php if ($esYo): ?><p class="ayuda">Es su propia cuenta: no puede quitarse el rol de administrador ni desactivarse.</p><?php endif; ?>

    <label class="casilla">
        <input type="checkbox" name="activo" value="1" <?= !empty($datos['activo']) ? 'checked' : '' ?> <?= $esYo ? 'onclick="return false"' : '' ?>>
        Cuenta activa (puede entrar en la aplicación)
    </label>

    <button type="submit" class="btn">Guardar cambios</button>
    <a href="<?= Url::to('/usuarios') ?>" style="margin-left:14px;">Cancelar</a>
</form>

<form class="formulario" method="POST" action="<?= Url::to('/usuarios/password/' . $u['id']) ?>" autocomplete="off">
    <?= Csrf::campo() ?>
    <h2 style="margin-top:0;">Restablecer contraseña</h2>
    <p class="nota">Para quien la haya olvidado. También desbloquea la cuenta si estaba bloqueada.</p>

    <label for="password">Nueva contraseña</label>
    <div class="fila-campo">
        <input type="text" id="password" name="password" required minlength="10" autocomplete="off">
        <button type="button" class="btn btn-sec" data-generar="password">Generar</button>
    </div>

    <label class="casilla">
        <input type="checkbox" name="debe_cambiar" value="1" checked>
        Obligar a cambiarla en el siguiente acceso (recomendado)
    </label>

    <button type="submit" class="btn" onclick="return confirm('¿Restablecer la contraseña de este usuario?')">Restablecer contraseña</button>
</form>
<?php require __DIR__ . '/_generar.php'; ?>
