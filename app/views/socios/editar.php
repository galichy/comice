<?php use App\Core\Url; ?>
<h1>Editar socio</h1>

<?php if (!empty($errores)): ?>
    <div class="alerta-error">
        <ul>
            <?php foreach ($errores as $e): ?>
                <li><?= htmlspecialchars($e) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form class="formulario" method="POST" action="<?= Url::to('/socios/editar/' . $socio['id']) ?>">
    <label>Tratamiento</label>
    <select name="tratamiento">
        <option value="">--</option>
        <option value="Sr." <?= $socio['tratamiento'] === 'Sr.' ? 'selected' : '' ?>>Sr.</option>
        <option value="Sra." <?= $socio['tratamiento'] === 'Sra.' ? 'selected' : '' ?>>Sra.</option>
    </select>

    <label>Nombre *</label>
    <input type="text" name="nombre" value="<?= htmlspecialchars($socio['nombre']) ?>" required>

    <label>Apellidos *</label>
    <input type="text" name="apellidos" value="<?= htmlspecialchars($socio['apellidos']) ?>" required>

    <label>DNI/NIE</label>
    <input type="text" name="dni_nie" value="<?= htmlspecialchars($socio['dni_nie'] ?? '') ?>">

    <label>Teléfono móvil * (imprescindible para WhatsApp)</label>
    <input type="text" name="telefono_movil" value="<?= htmlspecialchars($socio['telefono_movil']) ?>" required>

    <label>Email</label>
    <input type="email" name="email" value="<?= htmlspecialchars($socio['email'] ?? '') ?>">

    <label>Dirección</label>
    <input type="text" name="direccion" value="<?= htmlspecialchars($socio['direccion'] ?? '') ?>">

    <label>Fecha de nacimiento</label>
    <input type="date" name="fecha_nacimiento" value="<?= htmlspecialchars($socio['fecha_nacimiento'] ?? '') ?>">

    <label>Estado</label>
    <select name="estado">
        <option value="alta" <?= $socio['estado'] === 'alta' ? 'selected' : '' ?>>Alta</option>
        <option value="baja" <?= $socio['estado'] === 'baja' ? 'selected' : '' ?>>Baja</option>
    </select>

    <label>Observaciones</label>
    <textarea name="observaciones" rows="3"><?= htmlspecialchars($socio['observaciones'] ?? '') ?></textarea>

    <button type="submit" class="btn">Guardar cambios</button>
</form>
