<?php use App\Core\Url; ?>
<h1>Editar festividad: <?= htmlspecialchars($festividad['nombre']) ?></h1>

<form class="formulario" method="POST" action="<?= Url::to('/festividades/editar/' . $festividad['id']) ?>">
    <label>Días de antelación para el aviso *</label>
    <input type="number" name="dias_antelacion" value="<?= (int) $festividad['dias_antelacion'] ?>" required min="0">

    <label><input type="checkbox" name="activo" value="1" <?= $festividad['activo'] ? 'checked' : '' ?> style="width:auto;"> Activa (se recuerda a los socios)</label>

    <button type="submit" class="btn">Guardar cambios</button>
</form>
