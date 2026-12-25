<?php
use App\Core\Csrf;
use App\Core\Html;
use App\Core\Url;
?>
<h1>Conceptos de recibo</h1>
<p>Lista de conceptos que se sugieren al generar recibos. Al generarlos también puedes escribir uno distinto.</p>
<?php if ($error): ?><div class="alerta-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

<form class="formulario" method="POST" action="<?= Url::to('/conceptos-recibo/crear') ?>">
    <?= Csrf::campo() ?>
    <label>Nuevo concepto <input type="text" name="nombre" maxlength="150" required></label>
    <button type="submit" class="btn">Añadir</button>
</form>

<div class="tabla-scroll">
<table>
    <thead><tr><th>Concepto</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($conceptos as $c): ?>
        <tr><td><?= htmlspecialchars($c['nombre']) ?></td>
            <td><?= Html::botonPost(Url::to('/conceptos-recibo/eliminar/' . $c['id']), 'Eliminar', '¿Eliminar este concepto de la lista? Los recibos ya emitidos no cambian.') ?></td></tr>
    <?php endforeach; ?>
    <?php if (!$conceptos): ?><tr><td colspan="2" class="vacio">Sin conceptos. Importa la migración 012 o añade el primero arriba.</td></tr><?php endif; ?>
    </tbody>
</table>
</div>
