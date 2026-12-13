<?php use App\Core\Url; ?>
<h1>Editar categoría</h1>

<?php if (!empty($errores)): ?>
    <div class="alerta-error">
        <ul><?php foreach ($errores as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<form class="formulario" method="POST" action="<?= Url::to('/categorias/editar/' . $categoria['id']) ?>">
    <?= \App\Core\Csrf::campo() ?>
    <label>Nombre *</label>
    <input type="text" name="nombre" value="<?= htmlspecialchars($categoria['nombre']) ?>" required>

    <label>Tipo *</label>
    <select name="tipo" required>
        <option value="entrada" <?= $categoria['tipo'] === 'entrada' ? 'selected' : '' ?>>Entrada (ingreso)</option>
        <option value="salida" <?= $categoria['tipo'] === 'salida' ? 'selected' : '' ?>>Salida (gasto)</option>
    </select>

    <label>Plantilla de concepto (opcional)</label>
    <input type="text" name="plantilla_concepto" value="<?= htmlspecialchars($categoria['plantilla_concepto'] ?? '') ?>">

    <button type="submit" class="btn">Guardar cambios</button>
</form>
