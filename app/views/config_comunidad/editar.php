<?php use App\Core\Url; ?>
<h1>Configuración del calendario hebreo</h1>

<?php if (!empty($guardado)): ?>
    <div style="background:#e2f7e2; border:1px solid #2a7; padding:10px; border-radius:4px; margin-bottom:16px;">Guardado correctamente.</div>
<?php endif; ?>

<?php if (!empty($errores)): ?>
    <div class="alerta-error">
        <ul><?php foreach ($errores as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<form class="formulario" method="POST" action="<?= Url::to('/config-comunidad') ?>">
    <?= \App\Core\Csrf::campo() ?>
    <label>Latitud (coordenadas de Ceuta) *</label>
    <input type="text" name="latitud" value="<?= htmlspecialchars($config['latitud'] ?? '') ?>" required>

    <label>Longitud *</label>
    <input type="text" name="longitud" value="<?= htmlspecialchars($config['longitud'] ?? '') ?>" required>

    <label>Minutos de antelación para el encendido de velas *</label>
    <input type="number" name="minutos_antelacion_velas" value="<?= htmlspecialchars($config['minutos_antelacion_velas'] ?? '30') ?>" required>
    <p style="color:#777; font-size: 12px;">Minutos antes de la puesta de sol en que se enciende habitualmente. Suele ser entre 18 y 40 minutos.</p>

    <label>Día de la semana para enviar el recordatorio de Shabat *</label>
    <select name="dia_envio_recordatorio_shabat" required>
        <?php foreach (['domingo','lunes','martes','miercoles','jueves','viernes'] as $dia): ?>
            <option value="<?= $dia ?>" <?= ($config['dia_envio_recordatorio_shabat'] ?? '') === $dia ? 'selected' : '' ?>>
                <?= ucfirst($dia) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <p style="color:#777; font-size: 12px;">Ej: si eliges "jueves", el aviso del Shabat del viernes se enviará ese jueves.</p>

    <label>Hora de envío del recordatorio de Shabat</label>
    <input type="time" name="hora_envio_recordatorio_shabat" value="<?= htmlspecialchars(substr($config['hora_envio_recordatorio_shabat'] ?? '10:00:00', 0, 5)) ?>">
    <p style="color:#777; font-size: 12px;">Nota: el cron se ejecuta una vez al día (normalmente por la mañana); este campo queda guardado para cuando se afine la hora exacta del envío.</p>

    <h2 style="margin-top:22px">Datos del acreedor para domiciliaciones (SEPA)</h2>
    <p class="nota">Los facilita el banco al contratar el servicio de adeudos directos. Sin ellos no se pueden generar remesas.</p>
    <label>Nombre del acreedor</label>
    <input type="text" name="sepa_nombre_acreedor" maxlength="70" value="<?= htmlspecialchars($config['sepa_nombre_acreedor'] ?? '') ?>" placeholder="Comunidad Israelita de Ceuta">
    <label>CIF</label>
    <input type="text" name="sepa_cif" maxlength="20" value="<?= htmlspecialchars($config['sepa_cif'] ?? '') ?>">
    <label>Identificador del acreedor SEPA</label>
    <input type="text" name="sepa_identificador_acreedor" maxlength="35" value="<?= htmlspecialchars($config['sepa_identificador_acreedor'] ?? '') ?>" placeholder="ES12000G12345678">

    <h2 style="margin-top:22px">Certificados de aportaciones (desgravación fiscal)</h2>
    <label>Firmante</label>
    <input type="text" name="certificado_firmante" maxlength="100" value="<?= htmlspecialchars($config['certificado_firmante'] ?? '') ?>" placeholder="Nombre y apellidos de quien firma">
    <label>Cargo</label>
    <input type="text" name="certificado_cargo" maxlength="100" value="<?= htmlspecialchars($config['certificado_cargo'] ?? '') ?>" placeholder="Tesorero / Presidente…">
    <label>Domicilio de la entidad</label>
    <input type="text" name="certificado_domicilio" maxlength="200" value="<?= htmlspecialchars($config['certificado_domicilio'] ?? '') ?>" placeholder="calle Sargento Coriat nº 8">
    <label>Declaraciones del certificado (Primero, Segundo, Tercero…)</label>
    <textarea name="certificado_texto_legal" rows="10"><?= htmlspecialchars($config['certificado_texto_legal'] ?? '') ?></textarea>
    <p class="nota">Aparece tal cual bajo «DECLARA». Separa cada apartado con una línea en blanco. El CIF es el de «Datos SEPA» (arriba).</p>

    <button type="submit" class="btn">Guardar</button>
</form>
