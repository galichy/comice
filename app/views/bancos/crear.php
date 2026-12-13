<?php use App\Core\Url; ?>
<h1>Nuevo banco</h1>

<?php if (!empty($errores)): ?>
    <div class="alerta-error">
        <ul><?php foreach ($errores as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<form class="formulario" method="POST" action="<?= Url::to('/bancos/crear') ?>">
    <?= \App\Core\Csrf::campo() ?>
    <label>Nombre *</label>
    <input type="text" name="nombre" value="<?= htmlspecialchars($datos['nombre'] ?? '') ?>" required placeholder="Ej: CaixaBank">

    <label>IBAN de la comunidad en este banco</label>
    <input type="text" name="iban_comunidad" value="<?= htmlspecialchars($datos['iban_comunidad'] ?? '') ?>" placeholder="ES00 0000 0000 0000 0000 0000">

    <label>Observaciones</label>
    <textarea name="observaciones" rows="3"><?= htmlspecialchars($datos['observaciones'] ?? '') ?></textarea>

    <button type="submit" class="btn">Guardar</button>
</form>
