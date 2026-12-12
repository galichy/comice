<?php use App\Core\Url; ?>
<h1>Najalot e Hilulot</h1>

<p><a href="<?= Url::to('/aniversarios/crear') ?>" class="btn">+ Nuevo aniversario</a></p>

<table>
    <thead>
        <tr>
            <th>Nombre</th>
            <th>Tipo</th>
            <th>Fecha hebrea</th>
            <th>Antelación</th>
            <th>Destinatarios</th>
            <th>Activo</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($aniversarios)): ?>
            <tr><td colspan="7">No hay aniversarios registrados todavía.</td></tr>
        <?php endif; ?>
        <?php foreach ($aniversarios as $a): ?>
            <tr>
                <td><?= htmlspecialchars($a['nombre']) ?></td>
                <td><?= $a['alcance'] === 'personal' ? 'Najala (personal)' : 'Hilula (comunitaria)' ?></td>
                <td><?= (int) $a['dia_hebreo'] ?> de <?= htmlspecialchars($a['mes_hebreo']) ?></td>
                <td><?= (int) $a['dias_antelacion'] ?> días antes</td>
                <td><?= $a['alcance'] === 'personal' ? (int) $a['num_destinatarios'] : 'Todos los socios' ?></td>
                <td><?= $a['activo'] ? 'Sí' : 'No' ?></td>
                <td>
                    <a href="<?= Url::to('/aniversarios/editar/' . $a['id']) ?>">Editar</a>
                    &nbsp;|&nbsp;
                    <a href="<?= Url::to('/aniversarios/eliminar/' . $a['id']) ?>"
                       onclick="return confirm('¿Eliminar este aniversario? Se borrarán también sus destinatarios.')">Eliminar</a>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
