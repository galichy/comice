<?php use App\Core\Url; ?>
<h1>Categorías de movimiento</h1>

<?php if (($_GET['error'] ?? '') === 'tiene_movimientos'): ?>
    <div class="alerta-error">No se puede eliminar esta categoría porque ya hay movimientos registrados con ella.</div>
<?php endif; ?>

<p><a href="<?= Url::to('/categorias/crear') ?>" class="btn">+ Nueva categoría</a></p>

<h2 style="font-size: 16px; margin-top: 24px;">Entradas</h2>
<table>
    <thead>
        <tr><th>Nombre</th><th>Plantilla de concepto</th><th>Acciones</th></tr>
    </thead>
    <tbody>
        <?php $hayEntradas = false; foreach ($categorias as $cat): if ($cat['tipo'] !== 'entrada') continue; $hayEntradas = true; ?>
            <tr>
                <td><?= htmlspecialchars($cat['nombre']) ?></td>
                <td><em><?= htmlspecialchars($cat['plantilla_concepto'] ?? '') ?></em></td>
                <td>
                    <a href="<?= Url::to('/categorias/editar/' . $cat['id']) ?>">Editar</a>
                    &nbsp;|&nbsp;
                    <a href="<?= Url::to('/categorias/eliminar/' . $cat['id']) ?>"
                       onclick="return confirm('¿Eliminar esta categoría?')">Eliminar</a>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$hayEntradas): ?><tr><td colspan="3">No hay categorías de entrada.</td></tr><?php endif; ?>
    </tbody>
</table>

<h2 style="font-size: 16px; margin-top: 24px;">Salidas</h2>
<table>
    <thead>
        <tr><th>Nombre</th><th>Plantilla de concepto</th><th>Acciones</th></tr>
    </thead>
    <tbody>
        <?php $haySalidas = false; foreach ($categorias as $cat): if ($cat['tipo'] !== 'salida') continue; $haySalidas = true; ?>
            <tr>
                <td><?= htmlspecialchars($cat['nombre']) ?></td>
                <td><em><?= htmlspecialchars($cat['plantilla_concepto'] ?? '') ?></em></td>
                <td>
                    <a href="<?= Url::to('/categorias/editar/' . $cat['id']) ?>">Editar</a>
                    &nbsp;|&nbsp;
                    <a href="<?= Url::to('/categorias/eliminar/' . $cat['id']) ?>"
                       onclick="return confirm('¿Eliminar esta categoría?')">Eliminar</a>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$haySalidas): ?><tr><td colspan="3">No hay categorías de salida.</td></tr><?php endif; ?>
    </tbody>
</table>
