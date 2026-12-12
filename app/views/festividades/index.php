<?php use App\Core\Url; use App\Models\Festividad;
$avisos = [
    'creada'       => 'Recordatorio creado.',
    'guardada'     => 'Cambios guardados.',
    'eliminada'    => 'Recordatorio eliminado.',
    'conhistorial' => 'No se puede eliminar porque ya tiene envíos registrados. Desactívalo para que no se vuelva a avisar.',
];
$etiquetas = ['festividad' => '', 'ayuno' => 'aviso', 'local' => 'neutra'];
$cuando = function (array $f): string {
    if (!empty($f['es_mensual'])) return 'Cada mes hebreo';
    if (!empty($f['fecha_unica'])) return date('d/m/Y', strtotime($f['fecha_unica'])) . ' (una vez)';
    if (!empty($f['dia_hebreo']) && !empty($f['mes_hebreo']) && empty($f['hebcal_event_key'])) return $f['dia_hebreo'] . ' de ' . $f['mes_hebreo'] . ' (cada año)';
    if (!empty($f['hebcal_event_key'])) return 'Calendario hebreo (automático)';
    return '—';
};
?>
<h1>Festividades, ayunos y recordatorios</h1>
<p>Lo que se avisa a los socios en el calendario hebreo. Las fechas de las festividades y ayunos las calcula el calendario hebreo; los recordatorios propios llevan la fecha que tú indiques.</p>

<?php if ($aviso && isset($avisos[$aviso])): ?>
    <div class="alerta-ok"><?= htmlspecialchars($avisos[$aviso]) ?></div>
<?php endif; ?>

<p>
    <a href="<?= Url::to('/festividades/crear') ?>" class="btn">+ Nuevo recordatorio</a>
    <a href="<?= Url::to('/festividades/crear?tipo=ayuno') ?>">+ Añadir un ayuno</a>
</p>

<table>
    <thead>
        <tr><th>Nombre</th><th>Tipo</th><th>Cuándo</th><th>Antelación</th><th>Estado</th><th>Acciones</th></tr>
    </thead>
    <tbody>
        <?php foreach ($festividades as $f): ?>
            <tr>
                <td><strong><?= htmlspecialchars($f['nombre']) ?></strong>
                    <?php if (!empty($f['mensaje_personalizado'])): ?><br><small style="color:#5A6384;">con mensaje propio</small><?php endif; ?></td>
                <td><span class="etiqueta <?= $etiquetas[$f['tipo']] ?? '' ?>"><?= htmlspecialchars(Festividad::TIPOS[$f['tipo']] ?? $f['tipo']) ?></span></td>
                <td><?= htmlspecialchars($cuando($f)) ?></td>
                <td><?= (int) $f['dias_antelacion'] ?> días</td>
                <td><span class="etiqueta <?= $f['activo'] ? 'ok' : 'neutra' ?>"><?= $f['activo'] ? 'Activo' : 'Inactivo' ?></span></td>
                <td>
                    <a href="<?= Url::to('/festividades/editar/' . $f['id']) ?>">Editar</a>
                    <?php if (!Festividad::esPredefinida($f)): ?>
                        &nbsp;|&nbsp;
                        <a href="<?= Url::to('/festividades/eliminar/' . $f['id']) ?>"
                           onclick="return confirm('¿Eliminar este recordatorio?')">Eliminar</a>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
