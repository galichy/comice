<?php use App\Core\Url; ?>
<h1>Nuevo aniversario</h1>

<?php if (!empty($errores)): ?>
    <div class="alerta-error">
        <ul><?php foreach ($errores as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<form class="formulario" method="POST" action="<?= Url::to('/aniversarios/crear') ?>">
    <?= \App\Core\Csrf::campo() ?>
    <label>Tipo *</label>
    <select name="alcance" required>
        <option value="">-- Selecciona --</option>
        <option value="personal" <?= ($datos['alcance'] ?? '') === 'personal' ? 'selected' : '' ?>>Najala (personal — recordada por familiares concretos)</option>
        <option value="comunitaria" <?= ($datos['alcance'] ?? '') === 'comunitaria' ? 'selected' : '' ?>>Hilula (comunitaria — se avisa a todos los socios)</option>
    </select>

    <label>Nombre del fallecido *</label>
    <input type="text" name="nombre" value="<?= htmlspecialchars($datos['nombre'] ?? '') ?>" required placeholder="Ej: Moisés Israel">

    <label>Tratamiento del fallecido</label>
    <select name="tratamiento_familiar">
        <option value="">--</option>
        <option value="Sr." <?= ($datos['tratamiento_familiar'] ?? '') === 'Sr.' ? 'selected' : '' ?>>Sr.</option>
        <option value="Sra." <?= ($datos['tratamiento_familiar'] ?? '') === 'Sra.' ? 'selected' : '' ?>>Sra.</option>
    </select>

    <label>Día hebreo (1-30) *</label>
    <input type="number" name="dia_hebreo" min="1" max="30" value="<?= htmlspecialchars($datos['dia_hebreo'] ?? '') ?>" required>

    <label>Mes hebreo *</label>
    <select name="mes_hebreo" required>
        <option value="">-- Selecciona --</option>
        <?php foreach (['Nisan','Iyar','Sivan','Tamuz','Av','Elul','Tishrei','Jeshvan','Kislev','Tevet','Shevat','Adar','Adar I','Adar II'] as $mes): ?>
            <option value="<?= $mes ?>" <?= ($datos['mes_hebreo'] ?? '') === $mes ? 'selected' : '' ?>><?= $mes ?></option>
        <?php endforeach; ?>
    </select>

    <label>Días de antelación para el aviso</label>
    <input type="number" name="dias_antelacion" value="<?= htmlspecialchars($datos['dias_antelacion'] ?? '7') ?>" min="0">

    <label>Observaciones</label>
    <textarea name="observaciones" rows="2"><?= htmlspecialchars($datos['observaciones'] ?? '') ?></textarea>

    <button type="submit" class="btn">Guardar y continuar</button>
</form>

<?php if (($datos['alcance'] ?? '') !== 'comunitaria'): ?>
<p style="color:#777; font-size: 13px; margin-top: 12px;">
    Tras guardar, en la siguiente pantalla podrás añadir los destinatarios (familiares) si es una Najala personal.
</p>
<?php endif; ?>
