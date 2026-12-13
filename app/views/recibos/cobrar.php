<?php
use App\Core\Url;

$eur = fn($n) => number_format((float) $n, 2, ',', '.') . ' €';
$total = array_sum(array_column($recibos, 'importe'));
?>
<h1>Cobrar recibos</h1>

<?php if (!empty($errores)): ?>
    <div class="alerta-error"><ul style="margin:0;padding-left:18px;"><?php foreach ($errores as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>
<?php if (!empty($omitidos)): ?>
    <div class="alerta-error"><?= (int) $omitidos ?> recibo<?= $omitidos === 1 ? '' : 's' ?> de la selección no se pueden cobrar (ya cobrados o anulados) y se han descartado.</div>
<?php endif; ?>

<p>Se registrará una <strong>entrada</strong> en Movimientos por cada recibo (categoría «Cuota socio») y se sumará al saldo de la caja elegida.</p>

<div class="tabla-scroll">
<table>
    <thead><tr><th>Nº</th><th>Socio</th><th>Concepto</th><th style="text-align:right">Importe</th></tr></thead>
    <tbody>
    <?php foreach ($recibos as $r): ?>
        <tr>
            <td><?= htmlspecialchars($r['numero']) ?></td>
            <td><?= htmlspecialchars($r['socio_apellidos'] . ', ' . $r['socio_nombre']) ?></td>
            <td><?= htmlspecialchars($r['concepto'] ?: $r['periodo']) ?></td>
            <td style="text-align:right" class="num"><?= $eur($r['importe']) ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
    <tfoot><tr><th colspan="3" style="text-align:right">Total (<?= count($recibos) ?>)</th><th style="text-align:right" class="num"><?= $eur($total) ?></th></tr></tfoot>
</table>
</div>

<form class="formulario" method="POST" action="<?= Url::to('/recibos/cobrar') ?>">
    <?= \App\Core\Csrf::campo() ?>
    <?php foreach ($recibos as $r): ?><input type="hidden" name="ids[]" value="<?= (int) $r['id'] ?>"><?php endforeach; ?>

    <label>Caja o banco donde se ingresa *</label>
    <select name="caja_id" required>
        <option value="">-- Selecciona --</option>
        <?php foreach ($cajas as $c): ?>
            <option value="<?= $c['id'] ?>" <?= (string) $datos['caja_id'] === (string) $c['id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($c['nombre']) ?> (<?= $c['tipo'] === 'banco' ? 'Banco' : 'Efectivo' ?>)
            </option>
        <?php endforeach; ?>
    </select>

    <label>Fecha del cobro *</label>
    <input type="date" name="fecha" required value="<?= htmlspecialchars($datos['fecha']) ?>" max="<?= date('Y-m-d') ?>">

    <button type="submit" class="btn">Confirmar cobro de <?= $eur($total) ?></button>
    <a href="<?= Url::to('/recibos') ?>">Cancelar</a>
</form>
