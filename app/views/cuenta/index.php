<?php use App\Core\Csrf; use App\Core\Url; ?>
<h1>Mi cuenta</h1>

<?php if ($aviso === 'cambiada'): ?><div class="alerta-ok">Contraseña cambiada correctamente.</div><?php endif; ?>
<?php if ($forzado): ?>
    <div class="alerta-error"><strong>Debe elegir una contraseña propia antes de continuar.</strong> La actual la fijó un administrador.</div>
<?php endif; ?>

<p class="nota"><?= htmlspecialchars($yo['nombre']) ?> · <?= htmlspecialchars($yo['email']) ?> · rol <?= htmlspecialchars($yo['rol_nombre']) ?></p>

<form class="formulario" method="POST" action="<?= Url::to('/mi-cuenta') ?>" autocomplete="off">
    <?= Csrf::campo() ?>
    <h2 style="margin-top:0;">Cambiar contraseña</h2>
    <?php if (!empty($errores)): ?>
        <div class="alerta-error"><ul style="margin:0;padding-left:18px;"><?php foreach ($errores as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <label for="actual">Contraseña actual</label>
    <input type="password" id="actual" name="actual" required autocomplete="current-password">

    <label for="nueva">Nueva contraseña</label>
    <input type="password" id="nueva" name="nueva" required minlength="10" autocomplete="new-password">
    <p class="ayuda">Mínimo 10 caracteres, con letras y números.</p>

    <label for="repetir">Repita la nueva contraseña</label>
    <input type="password" id="repetir" name="repetir" required minlength="10" autocomplete="new-password">

    <button type="submit" class="btn">Cambiar contraseña</button>
</form>
