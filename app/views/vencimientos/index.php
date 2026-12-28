<?php
use App\Core\Csrf;
use App\Core\Url;
use App\Models\Vencimiento;

$eur = fn(int $c) => number_format($c / 100, 2, ',', '.') . ' €';
$fecha = fn($d) => date('d/m/Y', strtotime($d));
$meses = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
$dias = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];
$mes = fn(string $ym) => ucfirst($meses[(int) substr($ym, 5, 2) - 1]) . ' ' . substr($ym, 0, 4);
$formas = Vencimiento::formas();
$url = function (array $cambios, string $ruta = '/vencimientos') use ($f): string {
    $q = array_filter(array_merge($f, $cambios), fn($v) => $v !== '');
    if (($q['grupo'] ?? '') === 'dia') { unset($q['grupo']); }
    return htmlspecialchars(Url::to($ruta) . ($q ? '?' . http_build_query($q) : ''));
};
$pl = fn(int $n, string $uno, string $varios) => $n . ' ' . ($n === 1 ? $uno : $varios);
$en30 = date('Y-m-d', strtotime($hoy . ' +30 days'));
$ayer = date('Y-m-d', strtotime($hoy . ' -1 day'));
$vencidos = array_filter($todos, fn($v) => $v['vencimiento'] < $hoy);
$proximos = array_filter($todos, fn($v) => $v['vencimiento'] >= $hoy && $v['vencimiento'] <= $en30);
$despues = array_filter($todos, fn($v) => $v['vencimiento'] > $en30);
$rapidos = [
    'Todo'             => ['', ''],
    'Vencido'          => ['', $ayer],
    'Próximos 30 días' => [$hoy, $en30],
    'Este mes'         => [date('Y-m-01', strtotime($hoy)), date('Y-m-t', strtotime($hoy))],
    'Mes que viene'    => [date('Y-m-d', strtotime('first day of next month', strtotime($hoy))), date('Y-m-d', strtotime('last day of next month', strtotime($hoy)))],
];
$tituloGrupo = function (array $g) use ($f, $fecha, $mes, $dias): string {
    return match ($f['grupo']) {
        'semana' => 'Semana del ' . $fecha($g['desde']) . ' al ' . $fecha($g['hasta']),
        'mes'    => $mes($g['desde']),
        default  => ucfirst($dias[(int) date('w', strtotime($g['desde']))]) . ' ' . $fecha($g['desde']),
    };
};
$hayFiltros = $f['desde'] . $f['hasta'] . $f['forma'] . $f['caja_id'] . $f['q'] !== '';
$hayPlazos = $gestiona && array_filter($filas, fn($v) => $v['plazo_id'] !== null);
?>
<h1>Vencimientos</h1>
<p>Lo que está por cobrar, por fecha y forma de pago, con la previsión de entradas.</p>

<?php if (!$migrado): ?><div class="alerta-error">Falta aplicar una actualización en Administración → Actualizar BD. Hasta entonces solo se ven las domiciliaciones.</div><?php endif; ?>
<?php if ($error !== ''): ?><div class="alerta-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
<?php if ($aviso === 'cobrados'): ?><div class="alerta-ok"><?= $cantidad ? $pl($cantidad, 'plazo cobrado', 'plazos cobrados') . ' por ' . $eur($cobrado) . ', con su entrada en Movimientos.' : 'No se ha cobrado nada: esos plazos ya no estaban pendientes.' ?></div><?php endif; ?>

<div class="kpis">
    <div class="kpi rojo"><span>Vencido</span><strong><?= $eur(Vencimiento::total($vencidos)) ?></strong><small><?= $pl(count($vencidos), 'vencimiento', 'vencimientos') ?></small></div>
    <div class="kpi oro"><span>Próximos 30 días</span><strong><?= $eur(Vencimiento::total($proximos)) ?></strong><small><?= $pl(count($proximos), 'vencimiento', 'vencimientos') ?></small></div>
    <div class="kpi"><span>Más adelante</span><strong><?= $eur(Vencimiento::total($despues)) ?></strong><small><?= $pl(count($despues), 'vencimiento', 'vencimientos') ?></small></div>
    <?php if ($sinFecha): ?><div class="kpi"><span>Sin vencimiento</span><strong><?= $eur(Vencimiento::total($sinFecha)) ?></strong><small><a href="#sin-fecha"><?= $pl(count($sinFecha), 'recibo', 'recibos') ?> fuera de la previsión</a></small></div><?php endif; ?>
</div>

<?php if ($prevision['filas']): $acum = 0; $sumas = []; ?>
<h2>Previsión de entradas</h2>
<div class="tabla-scroll">
<table>
    <thead><tr><th>Vencimiento</th><?php foreach ($prevision['formas'] as $k): ?><th class="num"><?= $formas[$k] ?></th><?php endforeach; ?><th class="num">Total</th><th class="num">Acumulado</th></tr></thead>
    <tbody>
    <?php foreach ($prevision['filas'] as $k => $imp): $t = array_sum($imp); $acum += $t;
        [$d, $h] = $k === 'vencido' ? ['', $ayer] : [max("$k-01", $hoy), date('Y-m-t', strtotime("$k-01"))]; ?>
        <tr>
            <td><a href="<?= $url(['desde' => $d, 'hasta' => $h]) ?>"><?= $k === 'vencido' ? 'Vencido' : $mes($k) ?></a></td>
            <?php foreach ($prevision['formas'] as $fk): $sumas[$fk] = ($sumas[$fk] ?? 0) + ($imp[$fk] ?? 0); ?><td class="num"><?= isset($imp[$fk]) ? $eur($imp[$fk]) : '—' ?></td><?php endforeach; ?>
            <td class="num"><strong><?= $eur($t) ?></strong></td><td class="num"><?= $eur($acum) ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
    <tfoot><tr><th>Total</th><?php foreach ($prevision['formas'] as $fk): ?><th class="num"><?= $eur($sumas[$fk]) ?></th><?php endforeach; ?><th class="num"><?= $eur($acum) ?></th><th></th></tr></tfoot>
</table>
</div>
<?php endif; ?>

<h2>Listado</h2>
<div class="chips-anio no-imprimir" style="margin-top:12px">
    <?php foreach ($rapidos as $t => [$d, $h]): ?><a href="<?= $url(['desde' => $d, 'hasta' => $h]) ?>"<?= $f['desde'] === $d && $f['hasta'] === $h ? ' class="activo" aria-current="true"' : '' ?>><?= $t ?></a><?php endforeach; ?>
</div>
<form method="GET" action="<?= Url::to('/vencimientos') ?>" class="no-imprimir">
    <label>Desde <input type="date" name="desde" value="<?= $f['desde'] ?>"></label>
    <label>Hasta <input type="date" name="hasta" value="<?= $f['hasta'] ?>"></label>
    <label>Forma de pago
        <select name="forma"><option value="">Todas</option><?php foreach ($formas as $k => $t): ?><option value="<?= $k ?>" <?= $f['forma'] === $k ? 'selected' : '' ?>><?= $t ?></option><?php endforeach; ?></select></label>
    <label>Caja o banco
        <select name="caja_id"><option value="">Todas</option><?php foreach ($cajas as $c): ?><option value="<?= $c['id'] ?>" <?= (int) $f['caja_id'] === (int) $c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['nombre']) ?></option><?php endforeach; ?></select></label>
    <label>Agrupar por
        <select name="grupo"><?php foreach (Vencimiento::AGRUPAR as $k => $t): ?><option value="<?= $k ?>" <?= $f['grupo'] === $k ? 'selected' : '' ?>><?= $t ?></option><?php endforeach; ?></select></label>
    <label>Buscar <input type="search" name="q" value="<?= htmlspecialchars($f['q']) ?>" placeholder="Socio, recibo, concepto…"></label>
    <button type="submit" class="btn">Filtrar</button>
    <?php if ($hayFiltros): ?><a href="<?= Url::to('/vencimientos') ?>">Limpiar</a><?php endif; ?>
</form>

<?php if (!$filas): ?>
    <p>No hay vencimientos pendientes<?= $hayFiltros ? ' con estos filtros' : '. Ponlos en Recibos → Forma de pago' ?>.</p>
<?php else: ?>
<p class="nota"><?= $pl(count($filas), 'vencimiento', 'vencimientos') ?> · <strong><?= $eur(Vencimiento::total($filas)) ?></strong>
    <span class="no-imprimir">· <a href="<?= $url([], '/vencimientos/csv') ?>">Exportar a Excel (CSV)</a> · <button type="button" class="enlace" onclick="window.print()">Imprimir</button></span></p>
<form id="cobro" class="en-linea" method="POST" action="<?= Url::to('/vencimientos/cobrar') ?>">
    <?= Csrf::campo() ?>
    <?php foreach ($f as $k => $v): ?><input type="hidden" name="<?= $k ?>" value="<?= htmlspecialchars((string) $v) ?>"><?php endforeach; ?>
</form>
<div class="tabla-scroll">
<table class="tabla-venc">
    <thead><tr><?php if ($gestiona): ?><th class="no-imprimir"><span class="oculto">Marcar</span></th><?php endif; ?><th>Vencimiento</th><th>Socio</th><th>Recibo</th><th>Caja o banco</th><th class="num">Importe</th></tr></thead>
    <?php foreach ($grupos as $i => $g): $titulo = $tituloGrupo($g) . ' · ' . $formas[$g['forma']]; $sepa = $g['forma'] === Vencimiento::DOMICILIACION; ?>
    <tbody>
        <tr class="grupo-venc">
            <?php if ($gestiona): ?><td class="no-imprimir"><?php if (!$sepa): ?><input type="checkbox" class="todo" aria-label="Marcar todo: <?= htmlspecialchars($titulo) ?>"><?php endif; ?></td><?php endif; ?>
            <td colspan="4"><strong><?= htmlspecialchars($titulo) ?></strong> <small class="nota">· <?= $pl(count($g['filas']), 'vencimiento', 'vencimientos') ?></small></td>
            <td class="num"><strong><?= $eur($g['total']) ?></strong></td>
        </tr>
        <?php foreach ($g['filas'] as $v): $c = \App\Models\ReciboPlazo::centimos($v['importe']); ?>
        <tr>
            <?php if ($gestiona): ?><td class="no-imprimir"><?php if ($v['plazo_id'] !== null): ?><input type="checkbox" class="uno" form="cobro" name="ids[]" value="<?= $v['plazo_id'] ?>" data-c="<?= $c ?>" <?= in_array((int) $v['plazo_id'], $marcados, true) ? 'checked' : '' ?> aria-label="Marcar <?= htmlspecialchars($v['numero'] . ', ' . $v['socio']) ?>"><?php endif; ?></td><?php endif; ?>
            <td><?= $fecha($v['vencimiento']) ?><?php if ($v['vencimiento'] < $hoy): ?> <span class="etiqueta mal">Vencido</span><?php endif; ?></td>
            <td><?= htmlspecialchars($v['socio']) ?><?php if ($v['numero_socio']): ?> <small class="nota">· <?= htmlspecialchars($v['numero_socio']) ?></small><?php endif; ?></td>
            <td><a href="<?= Url::to($sepa ? '/recibos/pdf/' . $v['recibo_id'] : '/recibos/forma-pago/' . $v['recibo_id']) ?>"<?= $sepa ? ' target="_blank"' : '' ?>><?= htmlspecialchars($v['numero'] ?? '#' . $v['recibo_id']) ?></a><?php if ((int) $v['n_plazos'] > 1): ?> <small class="nota">plazo <?= (int) $v['orden'] ?> de <?= (int) $v['n_plazos'] ?></small><?php endif; ?>
                <?php if ($v['estado'] === 'impagado'): ?><span class="etiqueta mal">Impagado</span><?php endif; ?><br><small class="nota"><?= htmlspecialchars($v['concepto']) ?></small></td>
            <td><?= htmlspecialchars($v['destino']) ?><?php if ($sepa): ?><br><small><?= $gestiona ? '<a href="' . Url::to('/remesas/' . $v['remesa_id']) . '">' . htmlspecialchars($v['remesa']) . '</a>' : htmlspecialchars($v['remesa']) ?></small><?php endif; ?></td>
            <td class="num"><?= $eur($c) ?></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
    <?php endforeach; ?>
</table>
</div>
<?php if ($hayPlazos): ?>
<div class="barra-cobro no-imprimir">
    <strong id="sel" role="status"></strong>
    <label>Fecha de cobro <input type="date" name="fecha_cobro" form="cobro" required value="<?= htmlspecialchars($fechaCobro) ?>"></label>
    <button type="submit" form="cobro" class="btn" id="cobrar">Cobrar los marcados</button>
</div>
<p class="nota no-imprimir">Cada plazo entra en su caja o banco. Las domiciliaciones se cobran al cerrar su remesa.</p>
<script>
(function () {
    var unos = document.querySelectorAll('.uno'), sel = document.getElementById('sel'), b = document.getElementById('cobrar'), n = 0, texto = '';
    function pinta() {
        var c = 0; n = 0;
        unos.forEach(function (u) { if (u.checked) { n++; c += +u.dataset.c; } });
        texto = n + (n === 1 ? ' plazo marcado' : ' plazos marcados') + ' · ' + (c / 100).toLocaleString('es-ES', {minimumFractionDigits: 2, maximumFractionDigits: 2, useGrouping: 'always'}) + ' €';
        sel.textContent = texto; b.disabled = !n; b.parentNode.classList.toggle('activa', n > 0);
        document.querySelectorAll('.tabla-venc tbody').forEach(function (g) {
            var t = g.querySelector('.todo'); if (!t) return;
            var m = g.querySelectorAll('.uno:checked').length;
            t.checked = m > 0 && m === g.querySelectorAll('.uno').length; t.indeterminate = m > 0 && !t.checked;
        });
    }
    document.querySelector('.tabla-venc').addEventListener('change', function (e) {
        if (e.target.classList.contains('todo')) e.target.closest('tbody').querySelectorAll('.uno').forEach(function (u) { u.checked = e.target.checked; });
        pinta();
    });
    document.getElementById('cobro').addEventListener('submit', function (e) {
        if (!confirm('¿Registrar el cobro? ' + texto)) { e.preventDefault(); return; }
        b.disabled = true;
    });
    window.addEventListener('pageshow', pinta);
    pinta();
})();
</script>
<?php endif; ?>
<?php endif; ?>

<?php if ($sinFecha): ?>
<details id="sin-fecha" class="no-imprimir"<?= $todos ? '' : ' open' ?>>
    <summary><?= $pl(count($sinFecha), 'recibo', 'recibos') ?> por cobrar sin vencimiento · <?= $eur(Vencimiento::total($sinFecha)) ?></summary>
    <p class="nota">No cuentan en la previsión hasta que les pongas forma de pago (vale un solo plazo) o los incluyas en una remesa.</p>
    <div class="tabla-scroll"><table>
        <thead><tr><th>Recibo</th><th>Socio</th><th>Emisión</th><th class="num">Importe</th><th></th></tr></thead>
        <tbody><?php foreach ($sinFecha as $r): ?>
            <tr><td><?= htmlspecialchars($r['numero'] ?? '#' . $r['id']) ?><br><small class="nota"><?= htmlspecialchars($r['concepto']) ?></small></td>
                <td><?= htmlspecialchars($r['socio']) ?></td><td><?= $fecha($r['fecha_emision']) ?></td>
                <td class="num"><?= $eur(\App\Models\ReciboPlazo::centimos($r['importe'])) ?></td>
                <td><?php if ($gestiona && $migrado): ?><a href="<?= Url::to('/recibos/forma-pago/' . $r['id']) ?>">Forma de pago</a><?php endif; ?></td></tr>
        <?php endforeach; ?></tbody>
    </table></div>
</details>
<script>
(function () { var d = document.getElementById('sin-fecha'); function abre() { if (location.hash === '#sin-fecha') d.open = true; } window.addEventListener('hashchange', abre); abre(); })();
</script>
<?php endif; ?>
