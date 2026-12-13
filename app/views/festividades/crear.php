<?php use App\Core\Url; ?>
<h1>Nuevo recordatorio</h1>
<p>Para ayunos y fechas propias de la comunidad: asambleas, cenas, charlas, aniversarios de la sinagoga…</p>

<form class="formulario" method="POST" action="<?= Url::to('/festividades/crear') ?>">
    <?= \App\Core\Csrf::campo() ?>
    <?php $f = $datos; $predefinida = false; require __DIR__ . '/_form.php'; ?>
    <button type="submit" class="btn">Guardar recordatorio</button>
</form>
