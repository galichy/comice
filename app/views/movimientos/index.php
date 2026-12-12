<?php use App\Core\Url; ?>
<h1>Movimientos</h1>

<p><a href="<?= Url::to('/movimientos/crear') ?>" class="btn">+ Nuevo movimiento</a></p>

<form method="GET" action="<?= Url::to('/movimientos') ?>" style="margin-bottom: 16px;">
    <label style="display:inline-block; margin-right: 8px;">Caja:
        <select name="caja_id" onchange="this.form.submit()">
            <option value="">Todas</option>
            <?php foreach ($cajas as $caja): ?>
                <option value="<?= $caja['id'] ?>" <?= ($filtros['caja_id'] == $caja['id']) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($caja['nombre']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </label>

    <label style="display:inline-block;">Tipo:
        <select name="tipo" onchange="this.form.submit()">
            <option value="">Todos</option>
            <option value="entrada" <?= $filtros['tipo'] === 'entrada' ? 'selected' : '' ?>>Entradas</option>
            <option value="salida" <?= $filtros['tipo'] === 'salida' ? 'selected' : '' ?>>Salidas</option>
        </select>
    </label>
</form>

<table>
    <thead>
        <tr>
            <th>Fecha</th>
            <th>Caja</th>
            <th>Tipo</th>
            <th>Categoría</th>
            <th>Concepto</th>
            <th>Socio</th>
            <th>Importe</th>
            <th>Registrado por</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($movimientos)): ?>
            <tr><td colspan="9">No hay movimientos registrados todavía.</td></tr>
        <?php endif; ?>

        <?php foreach ($movimientos as $mov): ?>
            <tr>
                <td><?= htmlspecialchars($mov['fecha']) ?></td>
                <td><?= htmlspecialchars($mov['caja_nombre']) ?></td>
                <td class="<?= $mov['tipo'] === 'entrada' ? 'entrada' : 'salida' ?>">
                    <?= $mov['tipo'] === 'entrada' ? '↑ Entrada' : '↓ Salida' ?>
                </td>
                <td><?= htmlspecialchars($mov['categoria_nombre'] ?? '—') ?></td>
                <td><?= htmlspecialchars($mov['concepto']) ?></td>
                <td><?= $mov['socio_nombre'] ? htmlspecialchars($mov['socio_apellidos'] . ', ' . $mov['socio_nombre']) : '—' ?></td>
                <td class="num <?= $mov['tipo'] === 'entrada' ? 'entrada' : 'salida' ?>"><?= $mov['tipo'] === 'entrada' ? '+' : '−' ?><?= number_format((float) $mov['importe'], 2, ',', '.') ?> €</td>
                <td><?= htmlspecialchars($mov['usuario_nombre']) ?></td>
                <td>
                    <?php if (!empty($mov['justificante_path'])): ?>
                        <a href="<?= Url::to('/movimientos/justificante/' . $mov['id']) ?>" target="_blank">📄 PDF</a>
                        &nbsp;|&nbsp;
                    <?php endif; ?>
                    <a href="<?= Url::to('/movimientos/eliminar/' . $mov['id']) ?>"
                       onclick="return confirm('¿Eliminar este movimiento? El saldo de la caja se recalculará.')">Eliminar</a>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
