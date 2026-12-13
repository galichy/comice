<?php use App\Core\Url; use App\Models\Festividad;
$f = $festividad; $predefinida = Festividad::esPredefinida($festividad); ?>
<h1>Editar: <?= htmlspecialchars($festividad['nombre']) ?></h1>

<form class="formulario" method="POST" action="<?= Url::to('/festividades/editar/' . $festividad['id']) ?>">
    <?= \App\Core\Csrf::campo() ?>
    <?php require __DIR__ . '/_form.php'; ?>
    <button type="submit" class="btn">Guardar cambios</button>
</form>
