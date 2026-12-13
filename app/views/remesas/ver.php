<?php
use App\Core\Html;
use App\Core\Url;

$eur = fn($n) => number_format((float) $n, 2, ',', '.') . ' €';
$fecha = fn($f) => $f ? date('d/m/Y', strtotime($f)) : '—';
$avisos = [
    'creada' => 'Remesa creada. Descarga el fichero y súbelo a la banca electrónica del banco.',
    'cerrada' => $n . ' recibo' . ($n === 1 ? ' cobrado' : 's cobrados') . ' y registrado' . ($n === 1 ? '' : 's') . ' en Movimientos; ' . $d . ' marcado' . ($d === 1 ? '' : 's') . ' como impagado' . ($d === 1 ? '' : 's') . '.',
];
$errores = ['datos_cierre' => 'Elige una caja del banco de la remesa y una fecha válida.', 'no_pendiente' => 'Esa operación solo es posible en una remesa pendiente de cierre.'];
$textos = ['generada' => 'Pendiente de cierre', 'cerrada' => 'Cerrada', 'anulada' => 'Anulada'];
$clases = ['generada' => 'aviso', 'cerrada' => 'ok', 'anulada' => 'neutra'];
$abierta = $remesa['estado'] === 'generada';
?>
<h1>Remesa <?= htmlspecialchars($remesa['referencia']) ?></h1>
<p><span class="etiqueta <?= $clases[$remesa['estado']] ?>"><?= $textos[$remesa['estado']] ?></span>
    · <?= htmlspecialchars($remesa['banco_nombre']) ?> · cobro el <strong><?= $fecha($remesa['fecha_cobro']) ?></strong>
    · <?= (int) $remesa['num_recibos'] ?> recibos · <strong><?= $eur($remesa['total']) ?></strong></p>

<?php if (isset($avisos[$aviso])): ?><div class="alerta-ok"><?= htmlspecialchars($avisos[$aviso]) ?></div><?php endif; ?>
<?php if (isset($errores[$error])): ?><div class="alerta-error"><?= htmlspecialchars($errores[$error]) ?></div><?php endif; ?>

<?php if ($remesa['estado'] !== 'anulada'): ?>
    <p><a class="btn" href="<?= Url::to('/remesas/xml/' . $remesa['id']) ?>">Descargar fichero SEPA (XML)</a></p>
<?php endif; ?>

<form id="cierre" class="en-linea" method="POST" action="<?= Url::to('/remesas/cerrar/' . $remesa['id']) ?>">
    <?= \App\Core\Csrf::campo() ?>
</form>
<div class="tabla-scroll">
<table>
    <thead><tr><th>Recibo</th><th>Socio</th><th>Mandato</th><th style="text-align:right">Importe</th><th>Estado</th><?php if ($abierta): ?><th>Devuelto</th><?php endif; ?></tr></thead>
    <tbody>
    <?php foreach ($recibos as $r): ?>
        <tr>
            <td><?= htmlspecialchars((string) $r['numero']) ?></td>
            <td><?= htmlspecialchars($r['socio_apellidos'] . ', ' . $r['socio_nombre']) ?></td>
            <td><small><?= htmlspecialchars((string) $r['mandato_sepa']) ?></small></td>
            <td style="text-align:right" class="num"><?= $eur($r['importe']) ?></td>
            <td><?= htmlspecialchars(\App\Models\Recibo::ESTADOS[$r['estado']]) ?></td>
            <?php if ($abierta): ?><td><input type="checkbox" form="cierre" name="devuelto[<?= $r['id'] ?>]" value="1" aria-label="Devuelto por el banco"></td><?php endif; ?>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>

<?php if ($abierta): ?>
    <h2 style="margin-top:24px">Cerrar la remesa</h2>
    <p class="nota">Cuando el banco haya cobrado, marca los recibos que haya <strong>devuelto</strong> (si hay alguno) y confirma. Los demás se cobrarán: se creará una entrada en Movimientos en la caja elegida. Los devueltos quedan como impagados y podrás incluirlos en otra remesa.</p>
    <div class="formulario">
        <label>Caja del banco *</label>
        <select name="caja_id" form="cierre" required>
            <option value="">-- Selecciona --</option>
            <?php foreach ($cajas as $c): ?><option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['nombre']) ?></option><?php endforeach; ?>
        </select>
        <?php if (!$cajas): ?><p class="nota">No hay ninguna caja activa de este banco. Créala en «Cajas» (tipo banco).</p><?php endif; ?>
        <label>Fecha del cobro *</label>
        <input type="date" name="fecha" form="cierre" required value="<?= htmlspecialchars(min(date('Y-m-d'), $remesa['fecha_cobro']) === $remesa['fecha_cobro'] ? $remesa['fecha_cobro'] : date('Y-m-d')) ?>">
        <button type="submit" form="cierre" class="btn" onclick="return confirm('Cerrar la remesa y registrar los cobros?')">Cerrar remesa y registrar cobros</button>
    </div>
    <p><?= Html::botonPost(Url::to('/remesas/anular/' . $remesa['id']), 'Anular esta remesa', 'Anular la remesa? Los recibos quedarán libres para otra remesa.') ?></p>
<?php endif; ?>
<p><a href="<?= Url::to('/remesas') ?>">← Todas las remesas</a></p>
