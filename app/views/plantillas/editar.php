<?php use App\Core\Url; ?>
<h1>Editar plantilla: <?= htmlspecialchars(ucfirst($plantilla['tipo'])) ?></h1>

<?php if (!empty($guardado)): ?>
    <div style="background:#e2f7e2; border:1px solid #2a7; padding:10px; border-radius:4px; margin-bottom:16px;">Guardado correctamente.</div>
<?php endif; ?>

<p style="color:#777; font-size: 13px;">
    Placeholders disponibles para este tipo:
    <?php if ($plantilla['tipo'] === 'najala'): ?>
        <code>{{tratamiento}}</code> <code>{{apellidos_socio}}</code> <code>{{parentesco}}</code>
        <code>{{tratamiento_familiar}}</code> <code>{{nombre_familiar}}</code> <code>{{fecha_hebrea}}</code> <code>{{fecha_gregoriana}}</code>
    <?php elseif ($plantilla['tipo'] === 'hilula'): ?>
        <code>{{tratamiento_familiar}}</code> <code>{{nombre_familiar}}</code> <code>{{fecha_hebrea}}</code> <code>{{fecha_gregoriana}}</code>
    <?php elseif ($plantilla['tipo'] === 'festividad'): ?>
        <code>{{nombre_festividad}}</code> <code>{{fecha_gregoriana}}</code>
    <?php elseif ($plantilla['tipo'] === 'shabat'): ?>
        <code>{{fecha_hebrea}}</code> <code>{{fecha_gregoriana}}</code> <code>{{hora_entrada}}</code> <code>{{hora_salida}}</code> <code>{{parasha}}</code>
        <code>{{horario_minja_viernes}}</code> <code>{{horario_shajrit_sabado}}</code> <code>{{bloque_seuda}}</code>
        (o por separado <code>{{seuda_ofrecida_por}}</code> <code>{{motivo}}</code>). Minjá, shajrit y seudá se rellenan cada semana en <b>Shabbat</b>.
    <?php endif; ?>
</p>

<form class="formulario" method="POST" action="<?= Url::to('/plantillas/editar/' . $plantilla['id']) ?>">
    <?= \App\Core\Csrf::campo() ?>
    <label>Canal</label>
    <select name="canal">
        <option value="whatsapp" <?= $plantilla['canal'] === 'whatsapp' ? 'selected' : '' ?>>Solo WhatsApp</option>
        <option value="email" <?= $plantilla['canal'] === 'email' ? 'selected' : '' ?>>Solo email</option>
        <option value="ambos" <?= $plantilla['canal'] === 'ambos' ? 'selected' : '' ?>>Ambos</option>
    </select>

    <label>Asunto (solo aplica al email)</label>
    <input type="text" name="asunto" value="<?= htmlspecialchars($plantilla['asunto'] ?? '') ?>">

    <label>Cuerpo del mensaje *</label>
    <textarea name="cuerpo" rows="8" required><?= htmlspecialchars($plantilla['cuerpo']) ?></textarea>

    <label><input type="checkbox" name="activo" value="1" <?= $plantilla['activo'] ? 'checked' : '' ?> style="width:auto;"> Plantilla activa</label>

    <button type="submit" class="btn">Guardar cambios</button>
</form>
