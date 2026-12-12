<?php use App\Core\Url; ?>
<h1>Bancos</h1>

<?php if (($_GET['error'] ?? '') === 'tiene_cajas'): ?>
    <div class="alerta-error">No se puede eliminar este banco porque tiene cajas asociadas. Elimina o reasigna esas cajas primero.</div>
<?php endif; ?>

<p><a href="<?= Url::to('/bancos/crear') ?>" class="btn">+ Nuevo banco</a></p>

<table>
    <thead>
        <tr>
            <th>Nombre</th>
            <th>IBAN comunidad</th>
            <th>Observaciones</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($bancos)): ?>
            <tr><td colspan="4">No hay bancos registrados todavía.</td></tr>
        <?php endif; ?>

        <?php foreach ($bancos as $banco): ?>
            <tr>
                <td><?= htmlspecialchars($banco['nombre']) ?></td>
                <td><?= htmlspecialchars($banco['iban_comunidad'] ?? '') ?></td>
                <td><?= htmlspecialchars($banco['observaciones'] ?? '') ?></td>
                <td>
                    <a href="<?= Url::to('/bancos/editar/' . $banco['id']) ?>">Editar</a>
                    &nbsp;|&nbsp;
                    <a href="<?= Url::to('/bancos/eliminar/' . $banco['id']) ?>"
                       onclick="return confirm('¿Eliminar este banco? Solo se puede si no tiene cajas asociadas.')">Eliminar</a>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
