<?php
use App\Core\Csrf;
use App\Core\Html;
use App\Core\Url;
?>
<h1>Conceptos de recibo</h1>
<p>Conceptos que se ofrecen al generar recibos. Si un concepto tiene importe mayor que 0, al elegirlo ese importe se pone solo; con importe 0 se usa la cuota habitual del socio o lo que escribas.</p>
<?php if ($error): ?><div class="alerta-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

<form class="formulario" method="POST" action="<?= Url::to('/conceptos-recibo/crear') ?>">
    <?= Csrf::campo() ?>
    <label>Nuevo concepto <input type="text" name="nombre" maxlength="150" required></label>
    <label>Importe por defecto (€) <input type="text" name="importe" inputmode="decimal" maxlength="9" size="8" placeholder="0"></label>
    <button type="submit" class="btn">Añadir</button>
</form>

<div class="tabla-scroll">
<table>
    <thead><tr><th>Concepto</th><th>Importe por defecto (€)</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($conceptos as $c): $fid = 'imp' . (int) $c['id']; ?>
        <tr><td><?= htmlspecialchars($c['nombre']) ?></td>
            <td>
                <form id="<?= $fid ?>" class="en-linea" method="POST" action="<?= Url::to('/conceptos-recibo/importe/' . $c['id']) ?>" style="display:flex;gap:6px;align-items:center">
                    <?= Csrf::campo() ?>
                    <input type="text" name="importe" inputmode="decimal" maxlength="9" size="8" style="text-align:right" value="<?= number_format((float) $c['importe'], 2, ',', '') ?>" aria-label="Importe de <?= htmlspecialchars($c['nombre']) ?>">
                    <button type="submit" class="btn btn-sec">Guardar</button>
                </form>
            </td>
            <td><?= Html::botonPost(Url::to('/conceptos-recibo/eliminar/' . $c['id']), 'Eliminar', '¿Eliminar este concepto de la lista? Los recibos ya emitidos no cambian.') ?></td></tr>
    <?php endforeach; ?>
    <?php if (!$conceptos): ?><tr><td colspan="3" class="vacio">Sin conceptos. Aplica las actualizaciones pendientes o añade el primero arriba.</td></tr><?php endif; ?>
    </tbody>
</table>
</div>
