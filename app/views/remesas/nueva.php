<?php
use App\Core\Url;

$eur = fn($n) => number_format((float) $n, 2, ',', '.') . ' €';
$ok = $cand['ok'];
$sin = $cand['sin'];
?>
<h1>Nueva remesa</h1>

<?php if (!empty($falta)): ?>
    <div class="alerta-error">Antes de continuar falta configurar:<ul style="margin:6px 0 0;padding-left:18px;"><?php foreach ($falta as $f): ?><li><?= htmlspecialchars($f) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>
<?php if (!empty($errores)): ?>
    <div class="alerta-error"><ul style="margin:0;padding-left:18px;"><?php foreach ($errores as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<?php if (!$ok): ?>
    <p>No hay recibos pendientes de socios con domiciliación completa (IBAN válido, mandato y fecha de firma).
        Genera recibos en <a href="<?= Url::to('/recibos') ?>">Recibos</a> y completa los datos bancarios en la ficha de cada socio.</p>
<?php else: ?>
<form class="formulario" method="POST" action="<?= Url::to('/remesas/nueva') ?>">
    <?= \App\Core\Csrf::campo() ?>
    <div class="dos-col">
        <div>
            <label>Banco de la comunidad (donde se abonan los cobros) *</label>
            <select name="banco_id" required>
                <option value="">-- Selecciona --</option>
                <?php foreach ($bancos as $b): ?>
                    <option value="<?= $b['id'] ?>" <?= (string) $datos['banco_id'] === (string) $b['id'] ? 'selected' : '' ?>><?= htmlspecialchars($b['nombre']) ?> · <?= htmlspecialchars(\App\Services\Sepa::formatearIban($b['iban_comunidad'])) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label>Fecha de cobro *</label>
            <input type="date" name="fecha_cobro" required value="<?= htmlspecialchars($datos['fecha_cobro']) ?>" min="<?= date('Y-m-d', strtotime('+1 day')) ?>">
            <small class="ayuda">Día laborable. Se propone con 3 días laborables de margen para subir el fichero al banco.</small>
        </div>
    </div>

    <h2 style="margin-top:22px">Recibos a incluir</h2>
    <p class="nota"><a href="#" id="m-todo">Marcar todos</a> · <a href="#" id="m-nada">Quitar todos</a> · <span id="resumen"></span></p>
    <div class="tabla-scroll">
    <table>
        <thead><tr><th></th><th>Recibo</th><th>Socio</th><th>IBAN</th><th style="text-align:right">Importe</th></tr></thead>
        <tbody>
        <?php foreach ($ok as $r): $m = $marcados === null || in_array((int) $r['id'], $marcados, true); ?>
            <tr>
                <td><input type="checkbox" name="ids[]" value="<?= $r['id'] ?>" data-imp="<?= htmlspecialchars((string) $r['importe']) ?>" <?= $m ? 'checked' : '' ?> aria-label="Incluir <?= htmlspecialchars((string) $r['numero']) ?>"></td>
                <td><?= htmlspecialchars((string) $r['numero']) ?><br><small class="nota"><?= htmlspecialchars($r['concepto'] ?: $r['periodo']) ?></small></td>
                <td><?= htmlspecialchars($r['socio_apellidos'] . ', ' . $r['socio_nombre']) ?></td>
                <td><small>…<?= htmlspecialchars(substr(\App\Services\Sepa::limpiarIban($r['iban']), -4)) ?></small></td>
                <td style="text-align:right" class="num"><?= $eur($r['importe']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <button type="submit" class="btn">Crear remesa</button>
    <a href="<?= Url::to('/remesas') ?>">Cancelar</a>
</form>
<script>
(function () {
    var cs = document.querySelectorAll('input[name="ids[]"]'), res = document.getElementById('resumen');
    function act() { var n = 0, t = 0; cs.forEach(function (c) { if (c.checked) { n++; t += parseFloat(c.dataset.imp) || 0; } });
        res.textContent = n + ' seleccionado' + (n === 1 ? '' : 's') + ' · ' + t.toLocaleString('es-ES', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + ' €'; }
    cs.forEach(function (c) { c.addEventListener('change', act); });
    document.getElementById('m-todo').addEventListener('click', function (e) { e.preventDefault(); cs.forEach(function (c) { c.checked = true; }); act(); });
    document.getElementById('m-nada').addEventListener('click', function (e) { e.preventDefault(); cs.forEach(function (c) { c.checked = false; }); act(); });
    act();
})();
</script>
<?php endif; ?>

<?php if ($sin): ?>
    <h2 style="margin-top:26px">Sin domiciliación válida (<?= count($sin) ?>)</h2>
    <p class="nota">Estos recibos pendientes no pueden ir en una remesa: falta IBAN, mandato firmado o el IBAN no es válido. Se corrige en la ficha del socio.</p>
    <div class="tabla-scroll"><table>
        <thead><tr><th>Recibo</th><th>Socio</th><th style="text-align:right">Importe</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($sin as $r): ?>
            <tr><td><?= htmlspecialchars((string) $r['numero']) ?></td>
                <td><?= htmlspecialchars($r['socio_apellidos'] . ', ' . $r['socio_nombre']) ?></td>
                <td style="text-align:right" class="num"><?= $eur($r['importe']) ?></td>
                <td><a href="<?= Url::to('/socios/editar/' . $r['socio_id']) ?>">Ficha del socio</a></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
<?php endif; ?>
