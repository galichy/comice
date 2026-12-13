<?php use App\Core\Url; ?>
<h1>Subir documento</h1>
<p>Archive un documento escaneado en el repositorio de la comunidad. Quedará guardado como PDF y se podrá buscar por referencia, título, descripción o etiquetas.</p>

<form class="formulario" method="POST" action="<?= Url::to('/documentos/crear') ?>" enctype="multipart/form-data">
    <?= \App\Core\Csrf::campo() ?>
    <?php $esAlta = true; require __DIR__ . '/_form.php'; ?>
    <button type="submit" class="btn">Subir y archivar</button>
    <a href="<?= Url::to('/documentos') ?>" style="margin-left:14px;">Cancelar</a>
</form>
