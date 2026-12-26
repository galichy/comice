<?php
use App\Core\Csrf;
use App\Core\Url;
$archivoObligatorio = false;
?>
<h1>Editar justificante · subvención <?= (int) $g['anio'] ?></h1>
<?php foreach ($errores as $e): ?><div class="alerta-error"><?= htmlspecialchars($e) ?></div><?php endforeach; ?>
<form class="formulario" method="POST" action="<?= Url::to('/subvenciones/gasto/' . (int) $g['id'] . '/editar') ?>" enctype="multipart/form-data">
    <?= Csrf::campo() ?>
    <?php require __DIR__ . '/_form.php'; ?>
    <small style="color:#777">Justificante actual: <a href="<?= Url::to('/subvenciones/archivo/' . (int) $g['id']) ?>" target="_blank" rel="noopener"><?= htmlspecialchars((string) $g['nombre_original']) ?></a>. Déjalo vacío para conservarlo.</small>
    <button type="submit" class="btn">Guardar</button>
    <a href="<?= Url::to('/subvenciones/' . (int) $g['anio']) ?>" style="margin-left:14px">Cancelar</a>
</form>
