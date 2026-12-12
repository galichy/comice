<?php
use App\Models\Festividad;
/** Campos comunes de alta y edición. Espera $f (array con los datos) y $predefinida (bool). */
$modo = $f['modo'] ?? (!empty($f['fecha_unica']) ? 'gregoriana' : 'hebreo');
?>
<?php if (!empty($errores)): ?>
    <div class="alerta-error"><ul style="margin:0;padding-left:18px;"><?php foreach ($errores as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<label for="nombre">Nombre *</label>
<input type="text" id="nombre" name="nombre" required value="<?= htmlspecialchars($f['nombre'] ?? '') ?>" placeholder="Ej: Asamblea general, Ayuno de Ester, Cena de Januká">

<?php if (!$predefinida): ?>
    <label for="tipo">Tipo *</label>
    <select id="tipo" name="tipo">
        <?php foreach (Festividad::TIPOS as $k => $t): ?>
            <option value="<?= $k ?>" <?= ($f['tipo'] ?? 'local') === $k ? 'selected' : '' ?>><?= $t ?></option>
        <?php endforeach; ?>
    </select>

    <label for="modo">¿Cuándo se produce? *</label>
    <select id="modo" name="modo">
        <option value="hebreo" <?= $modo === 'hebreo' ? 'selected' : '' ?>>Todos los años en la misma fecha hebrea</option>
        <option value="gregoriana" <?= $modo === 'gregoriana' ? 'selected' : '' ?>>Una sola vez, en una fecha concreta</option>
    </select>

    <div id="bloque-hebreo">
        <label for="dia_hebreo">Día hebreo (1-30)</label>
        <input type="number" id="dia_hebreo" name="dia_hebreo" min="1" max="30" value="<?= htmlspecialchars((string) ($f['dia_hebreo'] ?? '')) ?>">
        <label for="mes_hebreo">Mes hebreo</label>
        <select id="mes_hebreo" name="mes_hebreo">
            <option value="">-- Selecciona --</option>
            <?php foreach (Festividad::MESES as $m): ?>
                <option value="<?= $m ?>" <?= ($f['mes_hebreo'] ?? '') === $m ? 'selected' : '' ?>><?= $m ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div id="bloque-gregoriana">
        <label for="fecha_unica">Fecha</label>
        <input type="date" id="fecha_unica" name="fecha_unica" value="<?= htmlspecialchars((string) ($f['fecha_unica'] ?? '')) ?>">
    </div>
<?php else: ?>
    <p class="nota">Esta fecha la calcula automáticamente el calendario hebreo (Hebcal), por eso no se cambia aquí. Sí puedes ajustar el aviso, el mensaje y si está activa.</p>
<?php endif; ?>

<label for="dias_antelacion">Días de antelación para el aviso *</label>
<input type="number" id="dias_antelacion" name="dias_antelacion" min="0" required value="<?= (int) ($f['dias_antelacion'] ?? 3) ?>">

<label for="mensaje_personalizado">Mensaje a los socios (opcional)</label>
<textarea id="mensaje_personalizado" name="mensaje_personalizado" rows="5" placeholder="Si lo dejas vacío se usa la plantilla general de festividades."><?= htmlspecialchars($f['mensaje_personalizado'] ?? '') ?></textarea>
<p class="nota">Puedes usar <code>{{nombre_festividad}}</code>, <code>{{fecha_gregoriana}}</code> y <code>{{fecha_hebrea}}</code>. Ejemplo: «Les recordamos que el {{fecha_gregoriana}} se celebra {{nombre_festividad}}. Les esperamos.»</p>

<label style="font-weight:600;"><input type="checkbox" name="activo" value="1" <?= !isset($f['activo']) || $f['activo'] ? 'checked' : '' ?>> Activo (se recuerda a los socios)</label>

<?php if (!$predefinida): ?>
<script>
(function () {
    var modo = document.getElementById('modo');
    function ver() {
        document.getElementById('bloque-hebreo').style.display = modo.value === 'hebreo' ? '' : 'none';
        document.getElementById('bloque-gregoriana').style.display = modo.value === 'gregoriana' ? '' : 'none';
    }
    modo.addEventListener('change', ver); ver();
})();
</script>
<?php endif; ?>
