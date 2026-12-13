<?php use App\Core\Url; ?>
<h1>Socios</h1>

<p>
    <a href="<?= Url::to('/socios/crear') ?>" class="btn">+ Nuevo socio</a>
    &nbsp;
    <a href="<?= Url::to('/socios') ?>">Todos</a> |
    <a href="<?= Url::to('/socios?estado=alta') ?>">Altas</a> |
    <a href="<?= Url::to('/socios?estado=baja') ?>">Bajas</a>
</p>

<table>
    <thead>
        <tr>
            <th>Nº orden</th>
            <th>Nombre</th>
            <th>Teléfono móvil</th>
            <th>Email</th>
            <th>Estado</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($socios)): ?>
            <tr><td colspan="6">No hay socios registrados todavía.</td></tr>
        <?php endif; ?>

        <?php foreach ($socios as $socio): ?>
            <tr>
                <td><?= htmlspecialchars($socio['numero_socio'] ?? '—') ?></td>
                <td><?= htmlspecialchars($socio['apellidos'] . ', ' . $socio['nombre']) ?>
                    <?php if (!empty($socio['desgravacion'])): ?><span class="etiqueta neutra" title="Solicita justificante de desgravación fiscal">Desgravación</span><?php endif; ?>
                </td>
                <td><?= htmlspecialchars($socio['telefono_movil']) ?></td>
                <td><?= htmlspecialchars($socio['email'] ?? '') ?></td>
                <td><span class="etiqueta <?= $socio['estado'] === 'alta' ? 'ok' : 'neutra' ?>"><?= $socio['estado'] === 'alta' ? 'Alta' : 'Baja' ?></span></td>
                <td>
                    <a href="<?= Url::to('/socios/editar/' . $socio['id']) ?>">Editar</a>
                    &nbsp;|&nbsp;
                    <a href="<?= Url::to('/recibos?socio_id=' . $socio['id']) ?>">Recibos</a>
                    <?php if ($socio['estado'] === 'alta'): ?>
                        &nbsp;|&nbsp;
                        <?= \App\Core\Html::botonPost(Url::to('/socios/baja/' . $socio['id']), 'Dar de baja', '¿Dar de baja a este socio?') ?>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
