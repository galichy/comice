<?php use App\Core\Url; ?>
<h1>Nueva caja</h1>

<?php if (!empty($errores)): ?>
    <div class="alerta-error">
        <ul><?php foreach ($errores as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<form class="formulario" method="POST" action="<?= Url::to('/cajas/crear') ?>">
    <?= \App\Core\Csrf::campo() ?>
    <label>Nombre *</label>
    <input type="text" name="nombre" value="<?= htmlspecialchars($datos['nombre'] ?? '') ?>" required placeholder="Ej: Caja efectivo 1">

    <label>Tipo *</label>
    <select name="tipo" id="tipo-caja" onchange="mostrarOcultarBanco()" required>
        <option value="">-- Selecciona --</option>
        <option value="banco" <?= ($datos['tipo'] ?? '') === 'banco' ? 'selected' : '' ?>>Banco</option>
        <option value="efectivo" <?= ($datos['tipo'] ?? '') === 'efectivo' ? 'selected' : '' ?>>Efectivo</option>
    </select>

    <div id="campo-banco">
        <label>Banco *</label>
        <select name="banco_id">
            <option value="">-- Selecciona un banco --</option>
            <?php foreach ($bancos as $banco): ?>
                <option value="<?= $banco['id'] ?>" <?= (($datos['banco_id'] ?? '') == $banco['id']) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($banco['nombre']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if (empty($bancos)): ?>
            <p style="color:#a33; font-size: 13px;">No hay bancos registrados todavía. <a href="<?= Url::to('/bancos/crear') ?>">Crea uno primero</a>.</p>
        <?php endif; ?>
    </div>

    <label>Saldo inicial</label>
    <input type="number" step="0.01" name="saldo_actual" value="<?= htmlspecialchars($datos['saldo_actual'] ?? '0') ?>">
    <p style="color:#777; font-size: 12px;">Solo para el alta inicial. A partir de ahora, el saldo se actualizará automáticamente con los movimientos que registres.</p>

    <button type="submit" class="btn">Guardar</button>
</form>

<script>
function mostrarOcultarBanco() {
    var tipo = document.getElementById('tipo-caja').value;
    document.getElementById('campo-banco').style.display = (tipo === 'banco') ? 'block' : 'none';
}
mostrarOcultarBanco();
</script>
