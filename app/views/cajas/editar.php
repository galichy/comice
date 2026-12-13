<?php use App\Core\Url; ?>
<h1>Editar caja</h1>

<?php if (!empty($errores)): ?>
    <div class="alerta-error">
        <ul><?php foreach ($errores as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<form class="formulario" method="POST" action="<?= Url::to('/cajas/editar/' . $caja['id']) ?>">
    <?= \App\Core\Csrf::campo() ?>
    <label>Nombre *</label>
    <input type="text" name="nombre" value="<?= htmlspecialchars($caja['nombre']) ?>" required>

    <label>Tipo *</label>
    <select name="tipo" id="tipo-caja" onchange="mostrarOcultarBanco()" required>
        <option value="banco" <?= $caja['tipo'] === 'banco' ? 'selected' : '' ?>>Banco</option>
        <option value="efectivo" <?= $caja['tipo'] === 'efectivo' ? 'selected' : '' ?>>Efectivo</option>
    </select>

    <div id="campo-banco">
        <label>Banco *</label>
        <select name="banco_id">
            <option value="">-- Selecciona un banco --</option>
            <?php foreach ($bancos as $banco): ?>
                <option value="<?= $banco['id'] ?>" <?= ($caja['banco_id'] == $banco['id']) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($banco['nombre']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <label>Saldo actual</label>
    <input type="text" value="<?= number_format((float) $caja['saldo_actual'], 2, ',', '.') ?> €" disabled>
    <p style="color:#777; font-size: 12px;">El saldo no se edita aquí: cambia automáticamente al registrar movimientos en esta caja.</p>

    <button type="submit" class="btn">Guardar cambios</button>
</form>

<script>
function mostrarOcultarBanco() {
    var tipo = document.getElementById('tipo-caja').value;
    document.getElementById('campo-banco').style.display = (tipo === 'banco') ? 'block' : 'none';
}
mostrarOcultarBanco();
</script>
