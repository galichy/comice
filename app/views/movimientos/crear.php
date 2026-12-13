<?php use App\Core\Url; ?>
<h1>Nuevo movimiento</h1>

<?php if (!empty($errores)): ?>
    <div class="alerta-error">
        <ul><?php foreach ($errores as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<form class="formulario" method="POST" action="<?= Url::to('/movimientos/crear') ?>" enctype="multipart/form-data">
    <?= \App\Core\Csrf::campo() ?>
    <label>Caja *</label>
    <select name="caja_id" required>
        <option value="">-- Selecciona --</option>
        <?php foreach ($cajas as $caja): ?>
            <?php if (!$caja['activa']) continue; // no se registran movimientos en cajas inactivas ?>
            <option value="<?= $caja['id'] ?>" <?= (($datos['caja_id'] ?? '') == $caja['id']) ? 'selected' : '' ?>>
                <?= htmlspecialchars($caja['nombre']) ?> (<?= $caja['tipo'] === 'banco' ? 'Banco' : 'Efectivo' ?>)
            </option>
        <?php endforeach; ?>
    </select>

    <label>Tipo *</label>
    <select name="tipo" id="tipo-mov" onchange="filtrarCategorias()" required>
        <option value="">-- Selecciona --</option>
        <option value="entrada" <?= ($datos['tipo'] ?? '') === 'entrada' ? 'selected' : '' ?>>Entrada</option>
        <option value="salida" <?= ($datos['tipo'] ?? '') === 'salida' ? 'selected' : '' ?>>Salida</option>
    </select>

    <label>Categoría</label>
    <select name="categoria_id" id="categoria-mov" onchange="aplicarPlantillaConcepto()">
        <option value="">-- Sin categoría --</option>
        <?php foreach ($categorias as $cat): ?>
            <option value="<?= $cat['id'] ?>" data-tipo="<?= $cat['tipo'] ?>"
                data-plantilla="<?= htmlspecialchars($cat['plantilla_concepto'] ?? '') ?>"
                <?= (($datos['categoria_id'] ?? '') == $cat['id']) ? 'selected' : '' ?>>
                <?= htmlspecialchars($cat['nombre']) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <label>Concepto *</label>
    <input type="text" name="concepto" id="concepto-mov" value="<?= htmlspecialchars($datos['concepto'] ?? '') ?>" required
           placeholder="Ej: Donativo de Moisés Israel">
    <p style="color:#777; font-size: 12px;">
        Al elegir una categoría se rellena un texto de partida (si la categoría lo tiene configurado) — completa el resto.
    </p>

    <label>Importe (€) *</label>
    <input type="number" step="0.01" min="0.01" name="importe" value="<?= htmlspecialchars($datos['importe'] ?? '') ?>" required>

    <label>Fecha *</label>
    <input type="date" name="fecha" value="<?= htmlspecialchars($datos['fecha'] ?? date('Y-m-d')) ?>" required>

    <label>Socio relacionado (opcional)</label>
    <select name="socio_id" id="socio-mov" onchange="aplicarNombreSocio()">
        <option value="">-- Ninguno --</option>
        <?php foreach ($socios as $socio): ?>
            <option value="<?= $socio['id'] ?>" data-nombre="<?= htmlspecialchars($socio['apellidos'] . ', ' . $socio['nombre']) ?>"
                <?= (($datos['socio_id'] ?? '') == $socio['id']) ? 'selected' : '' ?>>
                <?= htmlspecialchars($socio['apellidos'] . ', ' . $socio['nombre']) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <label>Justificante (opcional)</label>
    <input type="file" name="justificante[]" multiple accept="<?= \App\Services\DocumentoService::ACCEPT ?>">
    <p class="ayuda">PDF o imágenes (JPG, PNG, GIF, TIFF, BMP, WEBP). Las imágenes se convierten solas a un PDF optimizado;
        si elige varias, se unen en un único PDF en el orden elegido. Máximo 15 MB por archivo.</p>

    <button type="submit" class="btn">Guardar movimiento</button>
</form>

<script>
function filtrarCategorias() {
    var tipo = document.getElementById('tipo-mov').value;
    var select = document.getElementById('categoria-mov');
    var opciones = select.querySelectorAll('option[data-tipo]');
    opciones.forEach(function (op) {
        op.style.display = (tipo === '' || op.dataset.tipo === tipo) ? '' : 'none';
    });
    var seleccionada = select.options[select.selectedIndex];
    if (seleccionada && seleccionada.dataset.tipo && seleccionada.dataset.tipo !== tipo) {
        select.value = '';
    }
}

function aplicarPlantillaConcepto() {
    var select = document.getElementById('categoria-mov');
    var opcion = select.options[select.selectedIndex];
    var concepto = document.getElementById('concepto-mov');
    var plantilla = opcion ? (opcion.dataset.plantilla || '') : '';

    // Solo autocompleta si el campo está vacío o si el usuario no ha escrito
    // nada distinto de una plantilla anterior (para no borrar lo ya escrito)
    if (plantilla && (concepto.value === '' || concepto.dataset.autocompletado === concepto.value)) {
        concepto.value = plantilla;
        concepto.dataset.autocompletado = plantilla;
        concepto.focus();
        concepto.setSelectionRange(plantilla.length, plantilla.length);
    }
}

function aplicarNombreSocio() {
    var select = document.getElementById('socio-mov');
    var opcion = select.options[select.selectedIndex];
    var concepto = document.getElementById('concepto-mov');
    var nombre = opcion ? (opcion.dataset.nombre || '') : '';

    if (nombre && concepto.value && !concepto.value.includes(nombre)) {
        concepto.value = concepto.value + nombre;
        concepto.dataset.autocompletado = concepto.value;
    }
}

filtrarCategorias();
</script>
