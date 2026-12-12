<?php use App\Core\Url; ?>
<h1>Festividades</h1>

<table>
    <thead>
        <tr><th>Nombre</th><th>Mensual (Rosh Jodesh)</th><th>Antelación (días)</th><th>Activa</th><th>Acciones</th></tr>
    </thead>
    <tbody>
        <?php foreach ($festividades as $f): ?>
            <tr>
                <td><?= htmlspecialchars($f['nombre']) ?></td>
                <td><?= $f['es_mensual'] ? 'Sí' : 'No' ?></td>
                <td><?= (int) $f['dias_antelacion'] ?></td>
                <td><?= $f['activo'] ? 'Sí' : 'No' ?></td>
                <td><a href="<?= Url::to('/festividades/editar/' . $f['id']) ?>">Editar</a></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
