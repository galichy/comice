<?php use App\Core\Url; ?>
<h1>Editar banco</h1>

<?php if (!empty($errores)): ?>
    <div class="alerta-error">
        <ul><?php foreach ($errores as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<form class="formulario" method="POST" action="<?= Url::to('/bancos/editar/' . $banco['id']) ?>">
    <?= \App\Core\Csrf::campo() ?>
    <label>Nombre *</label>
    <input type="text" name="nombre" value="<?= htmlspecialchars($banco['nombre']) ?>" required>

    <label>IBAN de la comunidad en este banco</label>
    <input type="text" name="iban_comunidad" value="<?= htmlspecialchars($banco['iban_comunidad'] ?? '') ?>">

    <label>Observaciones</label>
    <textarea name="observaciones" rows="3"><?= htmlspecialchars($banco['observaciones'] ?? '') ?></textarea>

    <button type="submit" class="btn">Guardar cambios</button>
</form>
