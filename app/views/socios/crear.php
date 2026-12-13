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
    <?= \App\Core\Csrf::campo() ?>
    <label>Nº de orden <small class="nota" style="display:inline">(lo asigna el operador; no es automático)</small></label>
    <input type="text" name="numero_socio" maxlength="20" value="<?= htmlspecialchars($datos['numero_socio'] ?? '') ?>">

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

    <label class="casilla">
        <input type="checkbox" name="desgravacion" value="1" id="chk-desgravacion" <?= !empty($datos['desgravacion']) ? 'checked' : '' ?>>
        Solicita justificante de desgravación fiscal
    </label>

    <div id="bloque-dni">
        <label>DNI/NIE <small class="nota" style="display:inline">(obligatorio solo si solicita desgravación)</small></label>
        <input type="text" name="dni_nie" id="campo-dni" maxlength="20" value="<?= htmlspecialchars($datos['dni_nie'] ?? '') ?>">
    </div>

    <label>Cuota habitual (€) <small class="nota" style="display:inline">(opcional; se propone al generar recibos)</small></label>
    <input type="text" name="cuota" inputmode="decimal" maxlength="10" value="<?= htmlspecialchars(isset($datos['cuota']) && $datos['cuota'] !== '' ? str_replace('.', ',', (string) $datos['cuota']) : '') ?>">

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

    <h2 style="margin-top:22px">Domiciliación bancaria (SEPA)</h2>
    <p class="nota">Solo si el socio paga los recibos por domiciliación. Deja el IBAN vacío si no. Hace falta la orden de domiciliación firmada por el socio.</p>
    <label>IBAN</label>
    <input type="text" name="iban" maxlength="40" value="<?= htmlspecialchars($datos['iban'] ?? '') ?>" placeholder="ES00 0000 0000 0000 0000 0000" autocomplete="off">
    <div class="dos-col">
        <div>
            <label>Fecha de firma del mandato</label>
            <input type="date" name="fecha_firma_mandato" max="<?= date('Y-m-d') ?>" value="<?= htmlspecialchars($datos['fecha_firma_mandato'] ?? '') ?>">
        </div>
        <div>
            <label>Titular de la cuenta (si no es el socio)</label>
            <input type="text" name="titular_cuenta" maxlength="150" value="<?= htmlspecialchars($datos['titular_cuenta'] ?? '') ?>">
        </div>
    </div>


    <label>Observaciones</label>
    <textarea name="observaciones" rows="3"><?= htmlspecialchars($datos['observaciones'] ?? '') ?></textarea>

    <button type="submit" class="btn">Guardar</button>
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
