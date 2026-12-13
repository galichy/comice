<?php use App\Core\Csrf; use App\Core\Url; ?>
<h1>Nuevo usuario</h1>

<form class="formulario" method="POST" action="<?= Url::to('/usuarios/crear') ?>" autocomplete="off">
    <?= Csrf::campo() ?>
    <?php if (!empty($errores)): ?>
        <div class="alerta-error"><ul style="margin:0;padding-left:18px;"><?php foreach ($errores as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <label for="nombre">Nombre *</label>
    <input type="text" id="nombre" name="nombre" required maxlength="100" value="<?= htmlspecialchars($datos['nombre'] ?? '') ?>">

    <label for="email">Email * <small class="nota" style="display:inline">(es su usuario para entrar)</small></label>
    <input type="email" id="email" name="email" required maxlength="150" value="<?= htmlspecialchars($datos['email'] ?? '') ?>">

    <label for="rol_id">Rol *</label>
    <select id="rol_id" name="rol_id" required>
        <option value="">-- Selecciona --</option>
        <?php foreach ($roles as $r): ?>
            <option value="<?= $r['id'] ?>" <?= (int) ($datos['rol_id'] ?? 0) === (int) $r['id'] ? 'selected' : '' ?>><?= htmlspecialchars($r['nombre'] . ' — ' . $r['descripcion']) ?></option>
        <?php endforeach; ?>
    </select>

    <label for="password">Contraseña inicial *</label>
    <div class="fila-campo">
        <input type="text" id="password" name="password" required minlength="10" autocomplete="off" value="<?= htmlspecialchars($datos['password'] ?? '') ?>">
        <button type="button" class="btn btn-sec" data-generar="password">Generar</button>
    </div>
    <p class="ayuda">Mínimo 10 caracteres con letras y números.</p>

    <label class="casilla">
        <input type="checkbox" name="debe_cambiar" value="1" <?= !empty($datos['debe_cambiar']) ? 'checked' : '' ?>>
        Obligar a cambiarla en el primer acceso (recomendado)
    </label>

    <button type="submit" class="btn">Crear usuario</button>
    <a href="<?= Url::to('/usuarios') ?>" style="margin-left:14px;">Cancelar</a>
</form>
<?php require __DIR__ . '/_generar.php'; ?>
