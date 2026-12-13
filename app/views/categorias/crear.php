<?php use App\Core\Url; ?>
<h1>Nueva categoría</h1>

<?php if (!empty($errores)): ?>
    <div class="alerta-error">
        <ul><?php foreach ($errores as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<form class="formulario" method="POST" action="<?= Url::to('/categorias/crear') ?>">
    <?= \App\Core\Csrf::campo() ?>
    <label>Nombre *</label>
    <input type="text" name="nombre" value="<?= htmlspecialchars($datos['nombre'] ?? '') ?>" required placeholder="Ej: Reparaciones">

    <label>Tipo *</label>
    <select name="tipo" required>
        <option value="">-- Selecciona --</option>
        <option value="entrada" <?= ($datos['tipo'] ?? '') === 'entrada' ? 'selected' : '' ?>>Entrada (ingreso)</option>
        <option value="salida" <?= ($datos['tipo'] ?? '') === 'salida' ? 'selected' : '' ?>>Salida (gasto)</option>
    </select>

    <label>Plantilla de concepto (opcional)</label>
    <input type="text" name="plantilla_concepto" value="<?= htmlspecialchars($datos['plantilla_concepto'] ?? '') ?>"
           placeholder="Ej: 'Donativo de ' o 'Mantenimiento - '">
    <p style="color:#777; font-size: 12px;">
        Este texto se rellenará automáticamente en el campo "Concepto" al elegir esta categoría
        en un movimiento, para que solo haga falta completar el resto (ej. el nombre de la persona).
    </p>

    <button type="submit" class="btn">Guardar</button>
</form>
