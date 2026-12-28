<?php
use App\Core\Url;

$marcados = $marcados ?? null;      // null = primera visita: se marcan todos los que no tienen recibo
$importes = $importes ?? [];
$yaTienen = array_map('intval', $yaTienen ?? []);
$cuotaTxt = fn($v) => $v === null || $v === '' ? '' : number_format((float) $v, 2, ',', '');
?>
<h1>Generar recibos</h1>
<p>Crea de una vez los recibos de un periodo. Cada socio recibe el importe de su cuota habitual (editable aquí); los que ya tienen recibo en ese periodo se omiten.</p>

<?php if (isset($creados)): ?>
<div class="alerta-ok" id="flash-generado" role="status">
    <?php if ($creados > 0): ?>
        ✔ <?= $creados ?> recibo<?= $creados === 1 ? ' generado' : 's generados' ?>.
    <?php else: ?>
        No se ha generado ningún recibo.
    <?php endif; ?>
    <?php if (!empty($omitidos)): ?> <?= $omitidos ?> omitido<?= $omitidos === 1 ? '' : 's' ?> por tener ya ese recibo (mismo periodo y concepto).<?php endif; ?>
    <a href="<?= Url::to('/recibos?periodo=' . rawurlencode($datos['periodo'])) ?>">Ver recibos del periodo</a>
    <?php if (!empty($reciboId)): ?> · <a href="<?= Url::to('/recibos/forma-pago/' . (int) $reciboId) ?>">Indicar su forma de pago</a><?php endif; ?>
</div>
<?php if (empty($reciboId)): ?><script>setTimeout(function () { var e = document.getElementById('flash-generado'); if (e) e.hidden = true; }, 7000);</script>
<?php endif; ?>
<?php endif; ?>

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
            <input type="date" id="fecha-emision" name="fecha_emision" required value="<?= htmlspecialchars($datos['fecha_emision']) ?>">
            <small class="ayuda" id="fecha-info" aria-live="polite"></small>
        </div>
    </div>
    <label>Concepto *</label>
    <?php $conceptos = \App\Models\ConceptoRecibo::todos(); ?>
    <?php if ($conceptos): ?>
    <select id="elegir-concepto" aria-label="Elegir un concepto de la lista">
        <option value="">— Elegir de la lista de conceptos —</option>
        <?php foreach ($conceptos as $cr): ?><option value="<?= htmlspecialchars($cr['nombre']) ?>"><?= htmlspecialchars($cr['nombre']) ?><?= (float) $cr['importe'] > 0 ? ' · ' . number_format((float) $cr['importe'], 2, ',', '') . ' €' : '' ?></option><?php endforeach; ?>
    </select>
    <?php endif; ?>
    <input type="text" id="campo-concepto" name="concepto" maxlength="255" required value="<?= htmlspecialchars($datos['concepto']) ?>">
    <small class="ayuda">Elige uno de la lista o escribe el que quieras. La lista se edita en Administración → Conceptos de recibo.</small>
    <script>
        (function () {
            var sel = document.getElementById('elegir-concepto'), campo = document.getElementById('campo-concepto');
            if (sel) sel.addEventListener('change', function () { if (sel.value) { campo.value = sel.value; sel.value = ''; campo.dispatchEvent(new Event('input')); campo.focus(); } });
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

    <div class="alerta-error" id="aviso-envio" hidden></div>
    <button type="submit" class="btn">Generar recibos</button>
    <a href="<?= Url::to('/recibos') ?>">Cancelar</a>
</form>

<script>
(function () {
    // Día de la semana y fecha hebrea (el navegador las calcula solas); los eventos del calendario los aporta el servidor.
    var f = document.getElementById('fecha-emision'), infoFecha = document.getElementById('fecha-info'), token = 0;
    var urlInfo = <?= json_encode(Url::to('/recibos/fecha-info')) ?>;
    function pintar() {
        var v = f.value, mi = ++token;
        if (!/^\d{4}-\d{2}-\d{2}$/.test(v)) { infoFecha.textContent = ''; return; }
        var p = v.split('-'), d = new Date(Date.UTC(+p[0], +p[1] - 1, +p[2], 12));
        var dia = new Intl.DateTimeFormat('es-ES', {weekday: 'long', timeZone: 'UTC'}).format(d);
        var heb = '';
        try { heb = new Intl.DateTimeFormat('es-ES-u-ca-hebrew', {day: 'numeric', month: 'long', year: 'numeric', timeZone: 'UTC'}).format(d).replace(/\s*AM$/, ''); } catch (e) {}
        var dow = d.getUTCDay(), extra = dow === 6 ? 'Shabat' : (dow === 5 ? 'Víspera de Shabat' : '');
        function render(ev) {
            var partes = [dia.charAt(0).toUpperCase() + dia.slice(1)];
            if (heb) partes.push(heb);
            var notas = (extra ? [extra] : []).concat(ev || []);
            infoFecha.textContent = partes.join(' · ') + (notas.length ? ' — ' + notas.join(' · ') : '');
            infoFecha.style.color = dow === 6 ? '#B23A2E' : '';
            infoFecha.style.fontWeight = notas.length ? '600' : '';
        }
        render([]);
        fetch(urlInfo + '?fecha=' + encodeURIComponent(v), {credentials: 'same-origin'})
            .then(function (r) { return r.ok ? r.json() : {eventos: []}; })
            .then(function (j) { if (mi === token) render(j.eventos); })
            .catch(function () {});
    }
    // No deja generar si falta concepto, socio o importe (el servidor lo vuelve a comprobar)
    var formulario = f.closest('form');
    formulario.addEventListener('submit', function (e) {
        var aviso = document.getElementById('aviso-envio'), faltas = [];
        if (!document.getElementById('campo-concepto').value.trim()) faltas.push('Escribe el concepto.');
        var marcados = Array.prototype.filter.call(document.querySelectorAll('input.sel'), function (c) { return c.checked; });
        if (!marcados.length) faltas.push('Marca al menos un socio.');
        var sinImporte = marcados.filter(function (c) {
            var v = String(c.closest('tr').querySelector('input.imp').value).replace(',', '.').trim();
            return v === '' || isNaN(v) || parseFloat(v) <= 0;
        });
        if (sinImporte.length) faltas.push('Hay ' + sinImporte.length + ' socio' + (sinImporte.length === 1 ? '' : 's') + ' marcado' + (sinImporte.length === 1 ? '' : 's') + ' sin importe válido: ' +
            sinImporte.slice(0, 5).map(function (c) { return c.closest('tr').children[1].textContent.trim(); }).join('; ') + (sinImporte.length > 5 ? '…' : '') + '.');
        if (faltas.length) {
            e.preventDefault();
            aviso.textContent = faltas.join(' ');
            aviso.hidden = false;
            aviso.scrollIntoView({block: 'center'});
        }
    });
    f.addEventListener('input', pintar); f.addEventListener('change', pintar); pintar();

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
    var campoConcepto = document.getElementById('campo-concepto');
    function marcarExistentes(desmarcar) {
        var ya = porPeriodo[periodo.value.trim() + '|' + campoConcepto.value.trim()] || [];
        document.querySelectorAll('tbody tr').forEach(function (tr) {
            var et = tr.querySelector('.aviso-tiene'), c = tr.querySelector('input.sel');
            var tiene = ya.indexOf(parseInt(et.dataset.socio, 10)) !== -1;
            et.hidden = !tiene;
            if (desmarcar) {
                if (tiene) c.checked = false;
                else if (!conceptoAplicado && tr.querySelector('input.imp').dataset.cuota === '1' && num(tr.querySelector('input.imp').value) > 0) c.checked = true;
            }
        });
        actualizar();
    }
    periodo.addEventListener('input', function () { marcarExistentes(true); });

    // Importe por defecto del concepto: si es > 0 se pone en todos los socios; si es 0 vuelve la cuota habitual de cada uno
    var importesConcepto = <?= json_encode(array_column($conceptos ?? \App\Models\ConceptoRecibo::todos(), 'importe', 'nombre'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?>;
    var conceptoAplicado = false;
    document.querySelectorAll('input.imp').forEach(function (i) { i.dataset.orig = i.value; });
    function aplicarImporteConcepto() {
        var v = parseFloat(importesConcepto[campoConcepto.value.trim()] || 0);
        if (v > 0) {
            document.querySelectorAll('input.imp').forEach(function (i) { i.value = v.toFixed(2).replace('.', ','); i.dataset.auto = '1'; });
            conceptoAplicado = true;
        } else if (conceptoAplicado) {
            document.querySelectorAll('input.imp').forEach(function (i) { i.value = i.dataset.orig; });
            conceptoAplicado = false;
        }
        marcarExistentes(false);
        actualizar();
    }
    campoConcepto.addEventListener('input', aplicarImporteConcepto);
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
    if (parseFloat(importesConcepto[campoConcepto.value.trim()] || 0) > 0) aplicarImporteConcepto();
})();
</script>
