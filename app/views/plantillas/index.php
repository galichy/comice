<?php use App\Core\Url; ?>
<h1>Plantillas de mensaje</h1>

<table>
    <thead>
        <tr><th>Tipo</th><th>Canal</th><th>Activa</th><th>Acciones</th></tr>
    </thead>
    <tbody>
        <?php foreach ($plantillas as $p): ?>
            <tr>
                <td><?= htmlspecialchars(ucfirst($p['tipo'])) ?></td>
                <td><?= htmlspecialchars($p['canal']) ?></td>
                <td><?= $p['activo'] ? 'Sí' : 'No' ?></td>
                <td><a href="<?= Url::to('/plantillas/editar/' . $p['id']) ?>">Editar</a></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
