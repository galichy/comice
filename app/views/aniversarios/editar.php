<?php use App\Core\Url; ?>
<h1>Editar aniversario: <?= htmlspecialchars($aniversario['nombre']) ?></h1>

<?php if (!empty($errores)): ?>
    <div class="alerta-error">
        <ul><?php foreach ($errores as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<form class="formulario" method="POST" action="<?= Url::to('/aniversarios/editar/' . $aniversario['id']) ?>">
    <?= \App\Core\Csrf::campo() ?>
    <label>Tipo *</label>
    <select name="alcance" required>
        <option value="personal" <?= $aniversario['alcance'] === 'personal' ? 'selected' : '' ?>>Najala (personal)</option>
        <option value="comunitaria" <?= $aniversario['alcance'] === 'comunitaria' ? 'selected' : '' ?>>Hilula (comunitaria)</option>
    </select>

    <label>Nombre del fallecido *</label>
    <input type="text" name="nombre" value="<?= htmlspecialchars($aniversario['nombre']) ?>" required>

    <label>Tratamiento del fallecido</label>
    <select name="tratamiento_familiar">
        <option value="">--</option>
        <option value="Sr." <?= $aniversario['tratamiento_familiar'] === 'Sr.' ? 'selected' : '' ?>>Sr.</option>
        <option value="Sra." <?= $aniversario['tratamiento_familiar'] === 'Sra.' ? 'selected' : '' ?>>Sra.</option>
    </select>

    <label>Día hebreo (1-30) *</label>
    <input type="number" name="dia_hebreo" min="1" max="30" value="<?= (int) $aniversario['dia_hebreo'] ?>" required>

    <label>Mes hebreo *</label>
    <select name="mes_hebreo" required>
        <?php foreach (['Nisan','Iyar','Sivan','Tamuz','Av','Elul','Tishrei','Jeshvan','Kislev','Tevet','Shevat','Adar','Adar I','Adar II'] as $mes): ?>
            <option value="<?= $mes ?>" <?= $aniversario['mes_hebreo'] === $mes ? 'selected' : '' ?>><?= $mes ?></option>
        <?php endforeach; ?>
    </select>

    <label>Días de antelación para el aviso</label>
    <input type="number" name="dias_antelacion" value="<?= (int) $aniversario['dias_antelacion'] ?>" min="0">

    <label>Observaciones</label>
    <textarea name="observaciones" rows="2"><?= htmlspecialchars($aniversario['observaciones'] ?? '') ?></textarea>

    <label><input type="checkbox" name="activo" value="1" <?= $aniversario['activo'] ? 'checked' : '' ?> style="width:auto;"> Activo (se generan avisos)</label>

    <button type="submit" class="btn">Guardar cambios</button>
</form>

<?php if ($aniversario['alcance'] === 'personal'): ?>
    <h2 style="font-size: 16px; margin-top: 32px;">Destinatarios de esta Najala</h2>
    <p style="color:#777; font-size: 13px;">Cada persona que quiera recibir el recordatorio, con su propio parentesco (ej. el hijo la recuerda como "padre", la viuda como "esposo").</p>

    <table>
        <thead><tr><th>Socio</th><th>Parentesco</th><th>Acciones</th></tr></thead>
        <tbody>
            <?php if (empty($destinatarios)): ?>
                <tr><td colspan="3">Todavía no hay destinatarios — no se enviará ningún aviso hasta que añadas al menos uno.</td></tr>
            <?php endif; ?>
            <?php foreach ($destinatarios as $d): ?>
                <tr>
                    <td><?= htmlspecialchars($d['socio_apellidos'] . ', ' . $d['socio_nombre']) ?></td>
                    <td><?= htmlspecialchars($d['parentesco'] ?? '') ?></td>
                    <td>
                        <?= \App\Core\Html::botonPost(Url::to('/aniversarios/' . $aniversario['id'] . '/destinatarios/quitar/' . $d['id']), 'Quitar', '¿Quitar este destinatario?') ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <form method="POST" action="<?= Url::to('/aniversarios/' . $aniversario['id'] . '/destinatarios/agregar') ?>" style="margin-top: 12px;">
    <?= \App\Core\Csrf::campo() ?>
        <label>Añadir destinatario:
            <select name="socio_id" required>
                <option value="">-- Selecciona un socio --</option>
                <?php foreach ($socios as $socio): ?>
                    <option value="<?= $socio['id'] ?>"><?= htmlspecialchars($socio['apellidos'] . ', ' . $socio['nombre']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label style="display:inline-block; margin-left: 12px;">Parentesco:
            <input type="text" name="parentesco" placeholder="Ej: hijo, esposa, sobrino" style="width: 200px;">
        </label>
        <button type="submit" class="btn" style="margin-left: 12px;">Añadir</button>
    </form>
<?php else: ?>
    <p style="color:#777; margin-top: 24px;">Esta es una Hilula comunitaria: el recordatorio se enviará a todos los socios activos automáticamente, no hace falta añadir destinatarios.</p>
<?php endif; ?>
