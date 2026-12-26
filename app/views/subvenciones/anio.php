<?php
use App\Core\Csrf;
use App\Core\Html;
use App\Core\Url;
use App\Services\DocumentoService;
use App\Services\SubvencionPdf;

$avisos = ['subido' => 'Justificante archivado.', 'editado' => 'Cambios guardados.', 'eliminado' => 'Justificante eliminado.'];
$totG = $totS = 0.0;
foreach ($gastos as $g) { $totG += (float) $g['importe_gasto']; $totS += (float) $g['importe_subvencionable']; }
$archivoObligatorio = true;
?>
<h1>Subvención <?= (int) $anio ?></h1>
<p><a href="<?= Url::to('/subvenciones') ?>">← Ejercicios</a></p>
<?php if (isset($avisos[$aviso])): ?><div class="alerta-ok"><?= $avisos[$aviso] ?></div><?php endif; ?>
<?php foreach ($errores as $e): ?><div class="alerta-error"><?= htmlspecialchars($e) ?></div><?php endforeach; ?>

<?php if ($gastos): ?>
<p><a class="btn" href="<?= Url::to('/subvenciones/' . (int) $anio . '/generar') ?>">Preparar documento de la subvención</a></p>
<?php endif; ?>

<div class="tabla-scroll">
<table>
    <thead><tr><th>Fecha</th><th>Partida y explicación</th><th style="text-align:right">Gasto</th><th style="text-align:right">Subvencionable</th><th>PDF</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($gastos as $g): ?>
        <tr><td><?= date('d/m/Y', strtotime($g['fecha_gasto'])) ?></td>
            <td><b><?= htmlspecialchars($g['partida']) ?></b><?php if ($g['explicacion']): ?><br><small style="color:#666"><?= nl2br(htmlspecialchars($g['explicacion'])) ?></small><?php endif; ?></td>
            <td style="text-align:right;white-space:nowrap"><?= SubvencionPdf::eur((float) $g['importe_gasto']) ?></td>
            <td style="text-align:right;white-space:nowrap"><?= SubvencionPdf::eur((float) $g['importe_subvencionable']) ?></td>
            <td><a href="<?= Url::to('/subvenciones/archivo/' . $g['id']) ?>" target="_blank" rel="noopener"><?= (int) $g['paginas'] ?> pág.</a>
                <small style="color:#888"><?= DocumentoService::bytes((int) $g['tamano_bytes']) ?></small></td>
            <td style="white-space:nowrap"><a class="btn btn-sec" href="<?= Url::to('/subvenciones/gasto/' . $g['id'] . '/editar') ?>">Editar</a>
                <?= Html::botonPost(Url::to('/subvenciones/gasto/' . $g['id'] . '/eliminar'), 'Eliminar', '¿Quitar este justificante de la subvención ' . (int) $anio . '?') ?></td></tr>
    <?php endforeach; ?>
    <?php if ($gastos): ?>
        <tr><td></td><td><b>Total</b></td><td style="text-align:right"><b><?= SubvencionPdf::eur($totG) ?></b></td><td style="text-align:right"><b><?= SubvencionPdf::eur($totS) ?></b></td><td colspan="2"></td></tr>
    <?php else: ?>
        <tr><td colspan="6" class="vacio">Sin justificantes en <?= (int) $anio ?>. Sube el primero abajo.</td></tr>
    <?php endif; ?>
    </tbody>
</table>
</div>

<h2>Añadir justificante</h2>
<form class="formulario" method="POST" action="<?= Url::to('/subvenciones/' . (int) $anio . '/crear') ?>" enctype="multipart/form-data">
    <?= Csrf::campo() ?>
    <?php require __DIR__ . '/_form.php'; ?>
    <button type="submit" class="btn">Subir y archivar</button>
</form>
