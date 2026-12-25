<?php
use App\Core\Url;

// Enlace de cabecera ordenable: conserva filtro y búsqueda, y alterna ascendente/descendente.
$enlaceOrden = function (string $clave, string $texto) use ($orden, $dir, $filtro, $q): string {
    $nuevaDir = ($orden === $clave && $dir === 'asc') ? 'desc' : 'asc';
    $params = array_filter(['estado' => $filtro, 'q' => $q, 'orden' => $clave, 'dir' => $nuevaDir], fn($v) => $v !== null && $v !== '');
    $flecha = $orden === $clave ? ($dir === 'asc' ? ' ▲' : ' ▼') : '';
    return '<a href="' . Url::to('/socios?' . http_build_query($params)) . '" style="color:inherit;text-decoration:none">' . htmlspecialchars($texto) . $flecha . '</a>';
};
?>
<h1>Socios</h1>

<p>
    <a href="<?= Url::to('/socios/crear') ?>" class="btn">+ Nuevo socio</a>
    &nbsp;
    <a href="<?= Url::to('/socios') ?>">Todos</a> |
    <a href="<?= Url::to('/socios?estado=alta') ?>">Altas</a> |
    <a href="<?= Url::to('/socios?estado=baja') ?>">Bajas</a>
</p>

<form class="en-linea" method="GET" action="<?= Url::to('/socios') ?>" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-bottom:12px">
    <?php if ($filtro): ?><input type="hidden" name="estado" value="<?= htmlspecialchars($filtro) ?>"><?php endif; ?>
    <input type="hidden" name="orden" value="<?= htmlspecialchars($orden) ?>"><input type="hidden" name="dir" value="<?= htmlspecialchars($dir) ?>">
    <input type="search" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="Buscar por nombre, nº, teléfono o email" style="width:340px;max-width:100%">
    <button type="submit" class="btn">Buscar</button>
    <?php if ($q !== ''): ?><a href="<?= Url::to('/socios') ?>" style="align-self:center">Quitar búsqueda</a><?php endif; ?>
    <span style="align-self:center;color:var(--texto-suave,#666)"><?= count($socios) ?> socio<?= count($socios) === 1 ? '' : 's' ?></span>
</form>

<table>
    <thead>
        <tr>
            <th><?= $enlaceOrden('numero', 'Nº orden') ?></th>
            <th><?= $enlaceOrden('nombre', 'Nombre') ?></th>
            <th><?= $enlaceOrden('telefono', 'Teléfono móvil') ?></th>
            <th><?= $enlaceOrden('email', 'Email') ?></th>
            <th><?= $enlaceOrden('estado', 'Estado') ?></th>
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
