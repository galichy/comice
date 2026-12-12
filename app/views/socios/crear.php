<?php use App\Core\Url; ?>
<h1>Nuevo socio</h1>

<?php if (!empty($errores)): ?>
    <div class="alerta-error">
        <ul>
            <?php foreach ($errores as $e): ?>
                <li><?= htmlspecialchars($e) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form class="formulario" method="POST" action="<?= Url::to('/socios/crear') ?>">
    <label>Tratamiento</label>
    <select name="tratamiento">
        <option value="">--</option>
        <option value="Sr.">Sr.</option>
        <option value="Sra.">Sra.</option>
    </select>

    <label>Nombre *</label>
    <input type="text" name="nombre" value="<?= htmlspecialchars($datos['nombre'] ?? '') ?>" required>

    <label>Apellidos *</label>
    <input type="text" name="apellidos" value="<?= htmlspecialchars($datos['apellidos'] ?? '') ?>" required>

    <label>DNI/NIE</label>
    <input type="text" name="dni_nie" value="<?= htmlspecialchars($datos['dni_nie'] ?? '') ?>">

    <label>Teléfono móvil * (imprescindible para WhatsApp)</label>
    <input type="text" name="telefono_movil" value="<?= htmlspecialchars($datos['telefono_movil'] ?? '') ?>" required>

    <label>Email</label>
    <input type="email" name="email" value="<?= htmlspecialchars($datos['email'] ?? '') ?>">

    <label>Dirección</label>
    <input type="text" name="direccion" value="<?= htmlspecialchars($datos['direccion'] ?? '') ?>">

    <label>Fecha de nacimiento</label>
    <input type="date" name="fecha_nacimiento" value="<?= htmlspecialchars($datos['fecha_nacimiento'] ?? '') ?>">

    <label>Fecha de alta</label>
    <input type="date" name="fecha_alta" value="<?= htmlspecialchars($datos['fecha_alta'] ?? date('Y-m-d')) ?>">

    <label>Observaciones</label>
    <textarea name="observaciones" rows="3"><?= htmlspecialchars($datos['observaciones'] ?? '') ?></textarea>

    <button type="submit" class="btn">Guardar</button>
</form>
