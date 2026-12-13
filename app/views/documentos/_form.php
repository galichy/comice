<?php
use App\Models\Documento;
use App\Services\DocumentoService;
/**
 * Campos comunes de alta y edición. Espera $datos (array), $errores y $esAlta (bool).
 */
?>
<?php if (!empty($errores)): ?>
    <div class="alerta-error"><ul style="margin:0;padding-left:18px;"><?php foreach ($errores as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<?php if ($esAlta): ?>
    <label for="archivo">Archivo escaneado *</label>
    <input type="file" id="archivo" name="archivo[]" multiple accept="<?= DocumentoService::ACCEPT ?>" required>
    <p class="ayuda">Un PDF, o una o varias imágenes (JPG, PNG, GIF, TIFF, BMP, WEBP). Las imágenes se convierten solas a un
        PDF optimizado; si elige varias, se unen en un único PDF en el orden elegido. Máximo 15 MB por archivo.</p>
<?php endif; ?>

<label for="titulo">Título *</label>
<input type="text" id="titulo" name="titulo" required maxlength="200" value="<?= htmlspecialchars($datos['titulo'] ?? '') ?>"
       placeholder="Ej: Acta de la asamblea general ordinaria">

<div class="dos-col">
    <div>
        <label for="referencia">Referencia</label>
        <input type="text" id="referencia" name="referencia" maxlength="60" value="<?= htmlspecialchars($datos['referencia'] ?? '') ?>"
               placeholder="Se asigna la siguiente libre">
    </div>
    <div>
        <label for="anio">Año del repositorio</label>
        <input type="number" id="anio" name="anio" min="1990" max="<?= (int) date('Y') + 1 ?>" value="<?= htmlspecialchars((string) ($datos['anio'] ?? date('Y'))) ?>">
    </div>
</div>
<p class="ayuda">La referencia es única dentro de cada año. Si la deja vacía se asigna la siguiente (AAAA-001, AAAA-002…).</p>

<div class="dos-col">
    <div>
        <label for="tipo">Tipo de documento *</label>
        <select id="tipo" name="tipo" required>
            <?php foreach (Documento::TIPOS as $k => $t): ?>
                <option value="<?= $k ?>" <?= ($datos['tipo'] ?? 'otro') === $k ? 'selected' : '' ?>><?= htmlspecialchars($t) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <label for="fecha_documento">Fecha del documento</label>
        <input type="date" id="fecha_documento" name="fecha_documento" value="<?= htmlspecialchars($datos['fecha_documento'] ?? '') ?>">
    </div>
</div>

<label for="descripcion">Descripción (para poder buscarlo después)</label>
<textarea id="descripcion" name="descripcion" rows="4" placeholder="De qué trata, quién interviene, importes, acuerdos…"><?= htmlspecialchars($datos['descripcion'] ?? '') ?></textarea>

<label for="etiquetas">Etiquetas</label>
<input type="text" id="etiquetas" name="etiquetas" maxlength="255" value="<?= htmlspecialchars($datos['etiquetas'] ?? '') ?>"
       placeholder="Separadas por comas: subvención, Ciudad Autónoma, obras">

<label class="casilla">
    <input type="checkbox" name="confidencial" value="1" <?= !empty($datos['confidencial']) ? 'checked' : '' ?>>
    Confidencial (no lo verá el rol «consulta»)
</label>

<script>
(function () {
    var anio = document.getElementById('anio');
    var ref = document.getElementById('referencia');
    var fecha = document.getElementById('fecha_documento');
    var anioTocado = false;
    var refInicial = ref.value;
    var patron = /^\d{4}-\d+$/;
    function refAuto() { return ref.value === '' || ref.value === refInicial && patron.test(ref.value); }
    // Si cambia el año y la referencia era la propuesta, se vacía para que el servidor asigne la siguiente libre de ese año
    anio.addEventListener('change', function () { anioTocado = true; if (refAuto()) { ref.value = ''; refInicial = ''; } });
    // Al indicar la fecha del documento se propone su año, salvo que ya se haya elegido otro a mano
    fecha.addEventListener('change', function () {
        if (!anioTocado && fecha.value) {
            var y = fecha.value.substr(0, 4);
            if (y !== anio.value) { anio.value = y; if (refAuto()) { ref.value = ''; refInicial = ''; } }
        }
    });
})();
</script>
