<?php use App\Core\Url; ?>
<h1>Cajas</h1>

<p><a href="<?= Url::to('/cajas/crear') ?>" class="btn">+ Nueva caja</a></p>

<table>
    <thead>
        <tr>
            <th>Nombre</th>
            <th>Tipo</th>
            <th>Banco</th>
            <th>Saldo actual</th>
            <th>Estado</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($cajas)): ?>
            <tr><td colspan="6">No hay cajas registradas todavía.</td></tr>
        <?php endif; ?>

        <?php foreach ($cajas as $caja): ?>
            <tr>
                <td><?= htmlspecialchars($caja['nombre']) ?></td>
                <td><?= $caja['tipo'] === 'banco' ? 'Banco' : 'Efectivo' ?></td>
                <td><?= htmlspecialchars($caja['banco_nombre'] ?? '—') ?></td>
                <td><?= number_format((float) $caja['saldo_actual'], 2, ',', '.') ?> €</td>
                <td><span class="etiqueta <?= $caja['activa'] ? 'ok' : 'neutra' ?>"><?= $caja['activa'] ? 'Activa' : 'Inactiva' ?></span></td>
                <td>
                    <a href="<?= Url::to('/cajas/editar/' . $caja['id']) ?>">Editar</a>
                    <?php if ($caja['activa']): ?>
                        &nbsp;|&nbsp;
                        <a href="<?= Url::to('/cajas/desactivar/' . $caja['id']) ?>"
                           onclick="return confirm('¿Desactivar esta caja?')">Desactivar</a>
                    <?php else: ?>
                        &nbsp;|&nbsp;
                        <a href="<?= Url::to('/cajas/activar/' . $caja['id']) ?>">Activar</a>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
