<?php
use App\Core\Url;
use App\Services\DocumentoService;
?>
<h1>Editar documento</h1>

<p class="nota" style="margin-bottom:10px;">
    <a href="<?= Url::to('/documentos/ver/' . $doc['id']) ?>" target="_blank">📄 Abrir el PDF</a>
    · <?= (int) $doc['paginas'] ? (int) $doc['paginas'] . ' pág. · ' : '' ?><?= DocumentoService::bytes((int) $doc['tamano_bytes']) ?>
    · origen: <?= htmlspecialchars($doc['formato_origen'] ?? '—') ?>
    · subido el <?= date('d/m/Y H:i', strtotime($doc['fecha_subida'])) ?> por <?= htmlspecialchars($doc['usuario_nombre']) ?>
</p>

<form class="formulario" method="POST" action="<?= Url::to('/documentos/editar/' . $doc['id']) ?>">
    <?= \App\Core\Csrf::campo() ?>
    <?php $esAlta = false; require __DIR__ . '/_form.php'; ?>
    <button type="submit" class="btn">Guardar cambios</button>
    <a href="<?= Url::to('/documentos?anio=' . (int) $doc['anio']) ?>" style="margin-left:14px;">Cancelar</a>
    <p class="ayuda">Para cambiar el archivo en sí, suba un documento nuevo y elimine este.</p>
</form>
