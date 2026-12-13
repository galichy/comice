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
    <?= \App\Core\Csrf::campo() ?>
    <label>Nº de orden <small class="nota" style="display:inline">(lo asigna el operador; no es automático)</small></label>
    <input type="text" name="numero_socio" maxlength="20" value="<?= htmlspecialchars($socio['numero_socio'] ?? '') ?>">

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

    <label class="casilla">
        <input type="checkbox" name="desgravacion" value="1" id="chk-desgravacion" <?= !empty($socio['desgravacion']) ? 'checked' : '' ?>>
        Solicita justificante de desgravación fiscal
    </label>

    <div id="bloque-dni">
        <label>DNI/NIE <small class="nota" style="display:inline">(obligatorio solo si solicita desgravación)</small></label>
        <input type="text" name="dni_nie" id="campo-dni" maxlength="20" value="<?= htmlspecialchars($socio['dni_nie'] ?? '') ?>">
    </div>

    <label>Cuota habitual (€) <small class="nota" style="display:inline">(opcional; se propone al generar recibos)</small></label>
    <input type="text" name="cuota" inputmode="decimal" maxlength="10" value="<?= htmlspecialchars(isset($socio['cuota']) && $socio['cuota'] !== '' ? str_replace('.', ',', (string) $socio['cuota']) : '') ?>">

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

    <h2 style="margin-top:22px">Domiciliación bancaria (SEPA)</h2>
    <p class="nota">Solo si el socio paga los recibos por domiciliación. Deja el IBAN vacío si no. Hace falta la orden de domiciliación firmada por el socio.</p>
    <label>IBAN</label>
    <input type="text" name="iban" maxlength="40" value="<?= htmlspecialchars($socio['iban'] ?? '') ?>" placeholder="ES00 0000 0000 0000 0000 0000" autocomplete="off">
    <div class="dos-col">
        <div>
            <label>Fecha de firma del mandato</label>
            <input type="date" name="fecha_firma_mandato" max="<?= date('Y-m-d') ?>" value="<?= htmlspecialchars($socio['fecha_firma_mandato'] ?? '') ?>">
        </div>
        <div>
            <label>Titular de la cuenta (si no es el socio)</label>
            <input type="text" name="titular_cuenta" maxlength="150" value="<?= htmlspecialchars($socio['titular_cuenta'] ?? '') ?>">
        </div>
    </div>
    <?php if (!empty($socio['mandato_sepa'])): ?><p class="nota">Referencia del mandato: <strong><?= htmlspecialchars($socio['mandato_sepa']) ?></strong></p><?php endif; ?>


    <label>Observaciones</label>
    <textarea name="observaciones" rows="3"><?= htmlspecialchars($socio['observaciones'] ?? '') ?></textarea>

    <button type="submit" class="btn">Guardar cambios</button>
</form>

<script>
(function () {
    var chk = document.getElementById('chk-desgravacion');
    var dni = document.getElementById('campo-dni');
    var bloque = document.getElementById('bloque-dni');
    function sync() {
        dni.required = chk.checked;
        bloque.style.opacity = chk.checked ? '1' : '.65';
    }
    chk.addEventListener('change', sync);
    sync();
})();
</script>
