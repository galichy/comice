<?php
use App\Core\Csrf;
use App\Core\Html;
use App\Core\Url;
use App\Models\Recibo;
use App\Models\ReciboPlazo;

$eur = fn($n) => number_format((float) $n, 2, ',', '.') . ' €';
$fecha = fn($f) => $f ? date('d/m/Y', strtotime($f)) : '—';
$hoy = date('Y-m-d');
$cobrados = array_values(array_filter($plazos, fn($p) => $p['fecha_cobro'] !== null));
$resto = round((float) $r['importe'] - (float) $r['plazos_cobrado'], 2);
$edita = $gestiona && !$impedimento;
$nueva = !$filas;
if ($nueva) {
    $filas = [['vencimiento' => $hoy, 'importe' => number_format($resto, 2, ',', ''), 'forma' => '', 'caja' => '', 'cobrado' => false, 'fecha_cobro' => '']];
}
$avisos = [
    'guardado' => 'Forma de pago guardada.' . ($cantidad ? ' ' . ($cantidad === 1 ? 'Se ha cobrado 1 plazo, registrado' : 'Se han cobrado ' . $cantidad . ' plazos, registrados') . ' en Movimientos.' : ''),
    'quitado'  => 'Reparto eliminado: el recibo se puede volver a cobrar de una vez.',
    'deshecho' => 'Cobro del plazo deshecho: se eliminó su movimiento y vuelve a estar pendiente.',
];
$textosError = [
    'no_quitado'  => 'No se puede quitar el reparto: hay plazos cobrados. Deshaz primero esos cobros.',
    'no_deshecho' => 'Ese plazo no estaba cobrado.',
];
$fila = function ($i, array $f) use ($cajas, $hoy) { ob_start(); ?>
    <tr class="plazo">
        <td class="n"></td>
        <td><input type="date" class="venc" name="plazo[<?= $i ?>][vencimiento]" required aria-label="Vencimiento" value="<?= htmlspecialchars($f['vencimiento']) ?>"></td>
        <td><input type="text" class="imp num" name="plazo[<?= $i ?>][importe]" required inputmode="decimal" autocomplete="off" aria-label="Importe en euros" value="<?= htmlspecialchars($f['importe']) ?>"></td>
        <td><select class="forma" name="plazo[<?= $i ?>][forma]" required aria-label="Forma de pago">
            <option value="">Elige…</option>
            <?php foreach (ReciboPlazo::FORMAS as $k => $t): ?><option value="<?= $k ?>" <?= $f['forma'] === $k ? 'selected' : '' ?>><?= $t ?></option><?php endforeach; ?>
        </select></td>
        <td><select class="caja" name="plazo[<?= $i ?>][caja]" required aria-label="Caja o banco">
            <option value="">Elige…</option>
            <?php foreach ($cajas as $c): ?><option value="<?= (int) $c['id'] ?>" <?= $f['caja'] === (string) $c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['nombre']) ?><?= $c['activa'] ? '' : ' (inactiva)' ?></option><?php endforeach; ?>
        </select></td>
        <td class="celda-cobro"><label><input type="checkbox" class="cob" name="plazo[<?= $i ?>][cobrado]" value="1" <?= $f['cobrado'] ? 'checked' : '' ?>>Cobrado</label>
            <input type="date" class="fcob" name="plazo[<?= $i ?>][fecha_cobro]" aria-label="Fecha de cobro" max="<?= $hoy ?>" value="<?= htmlspecialchars($f['fecha_cobro'] ?: $hoy) ?>" <?= $f['cobrado'] ? '' : 'hidden' ?>></td>
        <td><button type="button" class="enlace quitar" aria-label="Quitar este plazo" title="Quitar este plazo">✕</button></td>
    </tr>
<?php return ob_get_clean(); };
?>
<h1>Forma de pago</h1>
<p>Recibo <strong><?= htmlspecialchars($r['numero'] ?? '#' . $r['id']) ?></strong> · <?= htmlspecialchars($r['socio_apellidos'] . ', ' . $r['socio_nombre']) ?>
    · <?= htmlspecialchars($r['concepto'] ?: $r['periodo']) ?> · <span class="etiqueta"><?= Recibo::ESTADOS[$r['estado']] ?></span>
    · <a href="<?= Url::to('/recibos/pdf/' . $r['id']) ?>" target="_blank">PDF</a></p>

<?php if (isset($avisos[$aviso]) && !$errores): ?><div class="alerta-ok"><?= htmlspecialchars($avisos[$aviso]) ?></div><?php endif; ?>
<?php if (isset($textosError[$error])): ?><div class="alerta-error"><?= htmlspecialchars($textosError[$error]) ?></div><?php endif; ?>
<?php if ($errores): ?><div class="alerta-error"><ul style="margin:0;padding-left:18px;"><?php foreach ($errores as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<?php if ($impedimento && $r['estado'] !== 'cobrado'): ?><div class="alerta-error"><?= htmlspecialchars($impedimento) ?></div><?php endif; ?>

<div class="kpis">
    <div class="kpi"><span>Importe del recibo</span><strong><?= $eur($r['importe']) ?></strong></div>
    <div class="kpi verde"><span>Cobrado</span><strong><?= $eur($r['estado'] === 'cobrado' ? $r['importe'] : $r['plazos_cobrado']) ?></strong></div>
    <div class="kpi oro"><span>Pendiente</span><strong><?= $eur($r['estado'] === 'cobrado' ? 0 : $resto) ?></strong></div>
</div>

<?php $soloVer = $edita ? $cobrados : $plazos; if ($soloVer): ?>
<h2><?= $edita ? 'Plazos cobrados' : 'Plazos' ?></h2>
<div class="tabla-scroll">
<table>
    <thead><tr><th>Vencimiento</th><th style="text-align:right">Importe</th><th>Forma de pago</th><th>Caja o banco</th><th>Cobro</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($soloVer as $p): ?>
        <tr>
            <td><?= $fecha($p['vencimiento']) ?></td>
            <td class="num"><?= $eur($p['importe']) ?></td>
            <td><?= htmlspecialchars(ReciboPlazo::FORMAS[$p['forma_pago']] ?? $p['forma_pago']) ?></td>
            <td><?= htmlspecialchars($p['caja_nombre']) ?></td>
            <td><?= $p['fecha_cobro'] ? '<span class="etiqueta ok">Cobrado</span> ' . $fecha($p['fecha_cobro']) : '<span class="etiqueta aviso">Pendiente</span>' ?></td>
            <td><?php if ($gestiona && $p['fecha_cobro']): ?><?= Html::botonPost(Url::to('/recibos/forma-pago/deshacer/' . $p['id']), 'Deshacer', '¿Deshacer el cobro de este plazo de ' . $eur($p['importe']) . '? Se eliminará su movimiento y se revertirá el saldo.') ?><?php endif; ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php endif; ?>

<?php if ($edita): ?>
<h2><?= $cobrados ? 'Plazos pendientes' : 'Reparto del importe' ?></h2>
<p class="nota">Añade plazos con «+» hasta completar el importe. Marca «Cobrado» en los que ya se hayan pagado: al guardar se registra la entrada en la caja elegida.</p>
<form id="form-plazos" class="en-linea" method="POST" action="<?= Url::to('/recibos/forma-pago/' . $r['id']) ?>" data-resto="<?= (int) round($resto * 100) ?>" data-max="<?= ReciboPlazo::MAXIMO - count($cobrados) ?>">
    <?= Csrf::campo() ?>
    <div class="reparto-rapido">
        <label for="rr-n">Repartir en</label> <input type="number" id="rr-n" min="1" max="<?= ReciboPlazo::MAXIMO - count($cobrados) ?>" value="<?= count($filas) ?>">
        <label for="rr-d">plazos, cada</label> <input type="number" id="rr-d" min="1" max="366" value="30"> <span>días</span>
        <button type="button" class="btn btn-sec" id="rr-ok">Repartir</button>
    </div>
    <div class="tabla-scroll">
    <table class="tabla-plazos">
        <thead><tr><th>Nº</th><th>Vencimiento</th><th style="text-align:right">Importe (€)</th><th>Forma de pago</th><th>Caja o banco</th><th>Cobro</th><th></th></tr></thead>
        <tbody id="plazos"><?php foreach (array_values($filas) as $i => $f) { echo $fila($i, $f); } ?></tbody>
    </table>
    </div>
    <div class="pie-plazos">
        <button type="button" class="btn btn-sec" id="mas">+ Añadir plazo</button>
        <strong id="cuadre" role="status"></strong>
    </div>
    <p><button type="submit" class="btn" id="guardar">Guardar forma de pago</button> <a href="<?= Url::to('/recibos') ?>">Volver a recibos</a></p>
</form>
<template id="fila-nueva"><?= $fila('__I__', ['vencimiento' => '', 'importe' => '', 'forma' => '', 'caja' => '', 'cobrado' => false, 'fecha_cobro' => '']) ?></template>
<?php if ($plazos && !$cobrados): ?>
    <p><?= Html::botonPost(Url::to('/recibos/forma-pago/' . $r['id'] . '/quitar'), 'Quitar el reparto en plazos', '¿Quitar el reparto? El recibo volverá a cobrarse de una vez.') ?></p>
<?php endif; ?>
<script>
(function () {
    var form = document.getElementById('form-plazos'), cuerpo = document.getElementById('plazos'), mas = document.getElementById('mas'),
        cuadre = document.getElementById('cuadre'), plantilla = document.getElementById('fila-nueva').innerHTML,
        resto = +form.dataset.resto, maximo = +form.dataset.max, sig = cuerpo.rows.length;

    function leer(t) {                       // texto -> céntimos (NaN si no es un importe)
        t = t.replace(/[\s€]/g, '');
        if (t.indexOf(',') >= 0) t = t.replace(/\./g, '').replace(',', '.');
        return /^\d+(\.\d{1,2})?$/.test(t) ? Math.round(parseFloat(t) * 100) : NaN;
    }
    function escribir(c) { return (c / 100).toFixed(2).replace('.', ','); }
    function euros(c) { return (c / 100).toLocaleString('es-ES', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' €'; }
    function sumarDias(f, d) {
        var x = new Date((f || '<?= $hoy ?>') + 'T00:00:00Z');
        x.setUTCDate(x.getUTCDate() + d);
        return x.toISOString().slice(0, 10);
    }
    function dias() { return Math.max(1, parseInt(document.getElementById('rr-d').value, 10) || 30); }
    function filas() { return Array.prototype.slice.call(cuerpo.rows); }
    function falta() { return filas().reduce(function (s, f) { return s - (leer(f.querySelector('.imp').value) || 0); }, resto); }

    function anadir(venc, cent, modelo) {
        var t = document.createElement('tbody');
        t.innerHTML = plantilla.replace(/__I__/g, sig++);
        var f = t.querySelector('tr');
        f.querySelector('.venc').value = venc;
        f.querySelector('.imp').value = escribir(cent);
        if (modelo) { f.querySelector('.forma').value = modelo.forma; f.querySelector('.caja').value = modelo.caja; }
        cuerpo.appendChild(f);
        return f;
    }
    function modeloDe(f) { return f ? { forma: f.querySelector('.forma').value, caja: f.querySelector('.caja').value } : null; }

    function refrescar() {
        var fs = filas(), d = falta(), validos = fs.every(function (f) { return leer(f.querySelector('.imp').value) > 0; });
        fs.forEach(function (f, i) {
            f.querySelector('.n').textContent = i + 1;
            f.querySelector('.quitar').hidden = fs.length === 1;
            var c = f.querySelector('.cob').checked, fc = f.querySelector('.fcob');
            fc.hidden = !c; fc.required = c;
        });
        cuadre.textContent = d === 0 ? '✓ Importe completo' : d > 0 ? 'Faltan ' + euros(d) + ' por repartir' : 'Sobran ' + euros(-d);
        cuadre.className = d === 0 ? 'bien' : 'falta';
        mas.disabled = d <= 0 || fs.length >= maximo;
        document.getElementById('guardar').disabled = d !== 0 || !validos;
    }

    mas.addEventListener('click', function () {
        var fs = filas(), ult = fs[fs.length - 1];
        var f = anadir(ult ? sumarDias(ult.querySelector('.venc').value, dias()) : '<?= $hoy ?>', falta(), modeloDe(ult));
        refrescar();
        f.querySelector('.imp').select();
    });
    document.getElementById('rr-ok').addEventListener('click', function () {
        var n = Math.min(maximo, Math.max(1, parseInt(document.getElementById('rr-n').value, 10) || 1)), prim = filas()[0];
        var ini = prim ? prim.querySelector('.venc').value : '', m = modeloDe(prim), base = Math.floor(resto / n);
        if (base < 1) return;
        cuerpo.innerHTML = '';
        for (var i = 0; i < n; i++) anadir(sumarDias(ini, i * dias()), i === n - 1 ? resto - base * (n - 1) : base, m);
        refrescar();
    });
    // Intro en los campos del reparto rápido reparte, no guarda
    form.querySelectorAll('.reparto-rapido input').forEach(function (x) {
        x.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); document.getElementById('rr-ok').click(); } });
    });
    cuerpo.addEventListener('click', function (e) {
        if (e.target.classList.contains('quitar')) { e.target.closest('tr').remove(); refrescar(); }
    });
    cuerpo.addEventListener('input', refrescar);
    cuerpo.addEventListener('change', refrescar);
    refrescar();
})();
</script>
<?php else: ?>
    <p><a href="<?= Url::to('/recibos') ?>">Volver a recibos</a></p>
<?php endif; ?>
