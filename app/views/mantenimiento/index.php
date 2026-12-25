<?php
use App\Core\Csrf;
use App\Core\Url;

$pendientes = count(array_filter($migraciones, fn($m) => $m['aplicada_en'] === null));
?>
<h1>Actualizar base de datos</h1>
<p>Cuando se despliega una versión nueva de la aplicación puede traer cambios en la base de datos. Aquí se aplican con un clic, en orden, sin usar phpMyAdmin.
Haz antes una copia de seguridad si hay cambios pendientes.</p>

<?php if ($resultados !== null): ?>
    <?php foreach ($resultados as $r): ?>
        <div class="<?= $r['resultado'] === 'error' ? 'alerta-error' : 'alerta-ok' ?>">
            <strong><?= htmlspecialchars($r['nombre']) ?></strong>: <?= htmlspecialchars($r['resultado']) ?>
            <?= $r['error'] ? ' — ' . htmlspecialchars($r['error']) : '' ?>
        </div>
    <?php endforeach; ?>
    <?php if (!$resultados): ?><div class="alerta-ok">No había nada pendiente.</div><?php endif; ?>
<?php endif; ?>

<?php if ($pendientes > 0): ?>
<form class="en-linea" method="POST" action="<?= Url::to('/mantenimiento/actualizar') ?>">
    <?= Csrf::campo() ?>
    <button type="submit" class="btn">Aplicar <?= $pendientes ?> actualización<?= $pendientes === 1 ? '' : 'es' ?> pendiente<?= $pendientes === 1 ? '' : 's' ?></button>
</form>
<?php else: ?>
<p><strong>La base de datos está al día.</strong></p>
<?php endif; ?>

<div class="tabla-scroll">
<table>
    <thead><tr><th>Migración</th><th>Estado</th></tr></thead>
    <tbody>
    <?php foreach ($migraciones as $m): ?>
        <tr><td><?= htmlspecialchars($m['nombre']) ?></td>
            <td><?= $m['aplicada_en'] ? 'Aplicada · ' . date('d/m/Y H:i', strtotime($m['aplicada_en'])) : '<span class="etiqueta mal">Pendiente</span>' ?></td></tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
