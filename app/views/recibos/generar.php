<?php
use App\Core\Url;

$marcados = $marcados ?? null;      // null = primera visita: se marcan todos los que no tienen recibo
$importes = $importes ?? [];
$yaTienen = array_map('intval', $yaTienen ?? []);
$cuotaTxt = fn($v) => $v === null || $v === '' ? '' : number_format((float) $v, 2, ',', '');
?>
<h1>Generar recibos</h1>
<p>Crea de una vez los recibos de un periodo. Cada socio recibe el importe de su cuota habitual (editable aquí); los que ya tienen recibo en ese periodo se omiten.</p>

<?php if (!empty($errores)): ?>
    <div class="alerta-error"><ul style="margin:0;padding-left:18px;"><?php foreach ($errores as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<form class="formulario" method="POST" action="<?= Url::to('/recibos/generar') ?>">
    <?= \App\Core\Csrf::campo() ?>
    <div class="dos-col">
        <div>
            <label>Periodo *</label>
            <input type="text" name="periodo" maxlength="20" required value="<?= htmlspecialchars($datos['periodo']) ?>">
            <small class="ayuda">Texto libre que agrupa los recibos: «Anual 2026», «2026-09»…</small>
        </div>
        <div>
            <label>Fecha de emisión *</label>
            <input type="date" name="fecha_emision" required value="<?= htmlspecialchars($datos['fecha_emision']) ?>">
        </div>
    </div>
    <label>Concepto *</label>
    <?php $conceptos = \App\Models\ConceptoRecibo::todos(); ?>
    <?php if ($conceptos): ?>
    <select id="elegir-concepto" aria-label="Elegir un concepto de la lista">
        <option value="">— Elegir de la lista de conceptos —</option>
        <?php foreach ($conceptos as $cr): ?><option value="<?= htmlspecialchars($cr['nombre']) ?>"><?= htmlspecialchars($cr['nombre']) ?></option><?php endforeach; ?>
    </select>
    <?php endif; ?>
    <input type="text" id="campo-concepto" name="concepto" maxlength="255" required value="<?= htmlspecialchars($datos['concepto']) ?>">
    <small class="ayuda">Elige uno de la lista o escribe el que quieras. La lista se edita en Administración → Conceptos de recibo.</small>
    <script>
        (function () {
            var sel = document.getElementById('elegir-concepto'), campo = document.getElementById('campo-concepto');
            if (sel) sel.addEventListener('change', function () { if (sel.value) { campo.value = sel.value; sel.value = ''; campo.focus(); } });
        })();
    </script>

    <label>Importe para los socios sin cuota habitual (€)</label>
    <input type="text" id="importe-base" name="importe_base" inputmode="decimal" maxlength="10" value="<?= htmlspecialchars($datos['importe_base']) ?>" placeholder="Opcional">
    <small class="ayuda">Se usa solo en los socios cuya cuota no está fijada. Puedes cambiar cualquier importe en la tabla.</small>

    <h2 style="margin-top:22px">Socios</h2>
    <p class="nota">Se marcan los socios en alta con cuota habitual fijada. Para incluir a los demás, escribe su importe (o el importe de arriba) y márcalos.<br>
        <a href="#" id="marcar-todo">Marcar todos</a> ·
        <a href="#" id="marcar-nada">Quitar todos</a> ·
        <span id="resumen-sel"></span>
    </p>
    <div style="display:flex;gap:12px;flex-wrap:wrap;align-items:center;margin-bottom:10px">
        <input type="search" id="filtro-socio" placeholder="Buscar socio por nº o parte del nombre" autocomplete="off" style="width:340px;max-width:100%">
        <label style="display:inline-flex;gap:6px;align-items:center;margin:0"><input type="checkbox" id="solo-marcados"> Solo los marcados</label>
        <span id="filtro-info" class="nota"></span>
    </div>
    <div class="tabla-scroll">
    <table>
        <thead><tr><th></th><th>Socio</th><th>Nº orden</th><th style="text-align:right">Importe (€)</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($socios as $s):
            $id = (int) $s['id'];
            $tiene = in_array($id, $yaTienen, true);
            $marcado = $marcados === null ? (!$tiene && $s['cuota'] !== null) : in_array($id, $marcados, true);
            $imp = $importes[$id] ?? $cuotaTxt($s['cuota'] ?? null);
        ?>
            <tr>
                <td><input type="checkbox" class="sel" name="socio[<?= $id ?>]" value="1" <?= $marcado ? 'checked' : '' ?> aria-label="Incluir a <?= htmlspecialchars($s['apellidos']) ?>"></td>
                <td><?= htmlspecialchars($s['apellidos'] . ', ' . $s['nombre']) ?></td>
                <td><?= htmlspecialchars((string) ($s['numero_socio'] ?? '')) ?></td>
                <td style="text-align:right"><input type="text" class="imp" name="importe[<?= $id ?>]" inputmode="decimal" maxlength="10" size="8" style="text-align:right" value="<?= htmlspecialchars((string) $imp) ?>" data-cuota="<?= $s['cuota'] !== null ? '1' : '0' ?>"></td>
                <td><span class="etiqueta neutra aviso-tiene" data-socio="<?= $id ?>" title="Ya tiene un recibo en este periodo; se omitirá al generar" <?= $tiene ? '' : 'hidden' ?>>Ya tiene recibo</span></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>

    <button type="submit" class="btn">Generar recibos</button>
    <a href="<?= Url::to('/recibos') ?>">Cancelar</a>
</form>

<script>
(function () {
    var sel = document.querySelectorAll('input.sel');
    var base = document.getElementById('importe-base');
    var resumen = document.getElementById('resumen-sel');
    function num(v) { v = String(v).replace(',', '.').trim(); return v !== '' && !isNaN(v) ? parseFloat(v) : 0; }
    function actualizar() {
        var n = 0, total = 0;
        document.querySelectorAll('tbody tr').forEach(function (tr) {
            var c = tr.querySelector('input.sel'), i = tr.querySelector('input.imp');
            if (c.checked) { n++; total += num(i.value); }
        });
        resumen.textContent = n + ' seleccionado' + (n === 1 ? '' : 's') + ' · total ' + total.toLocaleString('es-ES', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + ' €';
    }
    // Al cambiar el periodo se vuelve a marcar quién ya tiene recibo en ese periodo
    var porPeriodo = <?= json_encode($porPeriodo ?? new stdClass(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?>;
    var periodo = document.querySelector('input[name=periodo]');
    function marcarExistentes(desmarcar) {
        var ya = porPeriodo[periodo.value.trim()] || [];
        document.querySelectorAll('tbody tr').forEach(function (tr) {
            var et = tr.querySelector('.aviso-tiene'), c = tr.querySelector('input.sel');
            var tiene = ya.indexOf(parseInt(et.dataset.socio, 10)) !== -1;
            et.hidden = !tiene;
            if (desmarcar) c.checked = !tiene && num(tr.querySelector('input.imp').value) > 0;
        });
        actualizar();
    }
    periodo.addEventListener('input', function () { marcarExistentes(true); });
    // El importe base rellena solo los socios sin cuota fijada y con el campo vacío o autorrellenado
    if (base) base.addEventListener('input', function () {
        document.querySelectorAll('input.imp').forEach(function (i) {
            if (i.dataset.cuota === '0' && (i.dataset.auto === '1' || i.value.trim() === '')) {
                i.value = base.value; i.dataset.auto = '1';
                var tr = i.closest('tr'), et = tr.querySelector('.aviso-tiene');
                tr.querySelector('input.sel').checked = et.hidden && num(i.value) > 0;
            }
        });
        actualizar();
    });
    document.querySelectorAll('input.imp').forEach(function (i) { i.addEventListener('input', function () { i.dataset.auto = '0'; actualizar(); }); });
    sel.forEach(function (c) { c.addEventListener('change', actualizar); });
    function visible(c) { return !c.closest('tr').hidden; }
    document.getElementById('marcar-todo').addEventListener('click', function (e) { e.preventDefault(); sel.forEach(function (c) { if (visible(c)) c.checked = true; }); actualizar(); aplicarFiltro(); });
    document.getElementById('marcar-nada').addEventListener('click', function (e) { e.preventDefault(); sel.forEach(function (c) { if (visible(c)) c.checked = false; }); actualizar(); aplicarFiltro(); });

    // Buscador: un número exacto de socio, o parte del nombre/apellidos (sin distinguir mayúsculas ni tildes)
    var filtro = document.getElementById('filtro-socio'), soloMarc = document.getElementById('solo-marcados'), info = document.getElementById('filtro-info');
    function norm(t) { return String(t).normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim(); }
    var filas = Array.prototype.map.call(document.querySelectorAll('tbody tr'), function (tr) {
        return { tr: tr, nombre: norm(tr.children[1].textContent), numero: tr.children[2].textContent.trim() };
    });
    function aplicarFiltro() {
        var q = norm(filtro.value), n = 0;
        var exacto = /^\d+$/.test(q) && filas.some(function (f) { return f.numero === q; });
        filas.forEach(function (f) {
            var ok = q === '' || (/^\d+$/.test(q) ? (exacto ? f.numero === q : f.numero.indexOf(q) === 0)
                : q.split(/\s+/).every(function (p) { return f.nombre.indexOf(p) !== -1; }));
            if (ok && soloMarc.checked && !f.tr.querySelector('input.sel').checked) ok = false;
            f.tr.hidden = !ok;
            if (ok) n++;
        });
        info.textContent = (q !== '' || soloMarc.checked) ? n + ' de ' + filas.length + ' socios a la vista' : '';
    }
    filtro.addEventListener('input', aplicarFiltro);
    soloMarc.addEventListener('change', aplicarFiltro);
    filtro.addEventListener('keydown', function (e) {
        if (e.key !== 'Enter') return;
        e.preventDefault(); // Enter no envía el formulario: marca el socio encontrado si solo hay uno a la vista
        var vis = filas.filter(function (f) { return !f.tr.hidden; });
        if (vis.length === 1) { var c = vis[0].tr.querySelector('input.sel'); c.checked = !c.checked; actualizar(); filtro.select(); }
    });
    if (base && base.value) base.dispatchEvent(new Event('input'));
    marcarExistentes(false);
})();
</script>
