<?php
use App\Core\Auth;
use App\Core\Html;
use App\Core\Url;
use App\Models\Recibo;

$rol = Auth::usuarioActual()['rol_nombre'] ?? '';
$gestiona = in_array($rol, ['administrador', 'tesorero', 'secretaria'], true);
$eur = fn($n) => number_format((float) $n, 2, ',', '.') . ' €';
$fecha = fn($f) => $f ? date('d/m/Y', strtotime($f)) : '—';
$filas = $resultado['filas'];
$hayFiltros = array_filter(array_diff_key($filtros, ['orden' => 1, 'dir' => 1]), fn($v) => $v !== '' && $v !== null);
$ordenAct = $filtros['orden'] ?: 'emision';
$dirAct = $filtros['dir'] ?: 'desc';
$cab = function (string $clave, string $texto, string $estilo = '') use ($filtros, $ordenAct, $dirAct): string {
    $nueva = ($ordenAct === $clave && $dirAct === 'asc') ? 'desc' : 'asc';
    $q = array_filter(array_merge($filtros, ['orden' => $clave, 'dir' => $nueva, 'pagina' => '']), fn($v) => $v !== '' && $v !== null);
    $flecha = $ordenAct === $clave ? ($dirAct === 'asc' ? ' ▲' : ' ▼') : '';
    return '<th' . ($estilo ? ' style="' . $estilo . '"' : '') . '><a href="' . Url::to('/recibos') . '?' . http_build_query($q) . '" style="color:inherit;text-decoration:none">' . htmlspecialchars($texto) . $flecha . '</a></th>';
};
$enlace = function (array $cambios) use ($filtros): string {
    $q = array_filter(array_merge($filtros, $cambios), fn($v) => $v !== '' && $v !== null);
    return Url::to('/recibos') . ($q ? '?' . http_build_query($q) : '');
};
$clases = ['pendiente' => 'aviso', 'enviado' => '', 'cobrado' => 'ok', 'impagado' => 'mal', 'anulado' => 'neutra'];
$porCobrar = $resumen['pendiente']['n'] + $resumen['enviado']['n'];
$importePorCobrar = $resumen['pendiente']['total'] + $resumen['enviado']['total'];
$omitidos = (int) ($_GET['omitidos'] ?? 0);
$avisos = [
    'generados' => 'Se han generado ' . $cantidad . ' recibo' . ($cantidad === 1 ? '' : 's') . '.'
        . ($omitidos ? ' ' . $omitidos . ' socio' . ($omitidos === 1 ? ' ya tenía' : 's ya tenían') . ' recibo en ese periodo y se ' . ($omitidos === 1 ? 'omitió' : 'omitieron') . '.' : ''),
    'cobrados'  => $cantidad . ' recibo' . ($cantidad === 1 ? ' cobrado' : 's cobrados') . ' y registrado' . ($cantidad === 1 ? '' : 's') . ' en Movimientos.',
    'impagado'  => 'Recibo marcado como impagado.',
    'reabierto' => 'Recibo reabierto (pendiente de cobro).',
    'anulado'   => 'Recibo anulado.',
    'deshecho'  => 'Cobro deshecho: se eliminó el movimiento y el recibo vuelve a estar pendiente.',
];
$errores = [
    'nada_que_cobrar'   => 'No hay recibos cobrables en la selección.',
    'falta_migracion'   => 'Antes de usar la forma de pago hay que aplicar la actualización pendiente en Administración → Actualizar BD.',
    'estado_no_valido'  => 'Esa operación no es posible con el estado actual del recibo.',
];
?>
<h1>Recibos</h1>
<p>Cuotas de los socios: generación, cobro y seguimiento de impagados.</p>

<?php if (isset($avisos[$aviso])): ?><div class="alerta-ok"><?= htmlspecialchars($avisos[$aviso]) ?></div><?php endif; ?>
<?php if (isset($errores[$error])): ?><div class="alerta-error"><?= htmlspecialchars($errores[$error]) ?></div><?php endif; ?>

<div class="kpis">
    <div class="kpi oro"><span>Por cobrar</span><strong><?= $eur($importePorCobrar) ?></strong><small><?= $porCobrar ?> recibo<?= $porCobrar === 1 ? '' : 's' ?></small></div>
    <div class="kpi verde"><span>Cobrado</span><strong><?= $eur($resumen['cobrado']['total']) ?></strong><small><?= $resumen['cobrado']['n'] ?> recibo<?= $resumen['cobrado']['n'] === 1 ? '' : 's' ?></small></div>
    <div class="kpi rojo"><span>Impagado</span><strong><?= $eur($resumen['impagado']['total']) ?></strong><small><?= $resumen['impagado']['n'] ?> recibo<?= $resumen['impagado']['n'] === 1 ? '' : 's' ?></small></div>
</div>

<?php if ($gestiona): ?>
    <p><a href="<?= Url::to('/recibos/generar') ?>" class="btn">+ Generar recibos</a></p>
<?php endif; ?>

<form method="GET" action="<?= Url::to('/recibos') ?>">
    <?php if ($filtros['socio_id']): ?><input type="hidden" name="socio_id" value="<?= (int) $filtros['socio_id'] ?>"><?php endif; ?>
    <?php if ($filtros['orden']): ?><input type="hidden" name="orden" value="<?= htmlspecialchars($filtros['orden']) ?>"><input type="hidden" name="dir" value="<?= htmlspecialchars($filtros['dir']) ?>"><?php endif; ?>
    <label>Buscar
        <input type="search" name="q" value="<?= htmlspecialchars($filtros['q']) ?>" placeholder="Socio, nº de orden, nº de recibo, concepto…" style="min-width:260px;">
    </label>
    <label>Estado
        <select name="estado">
            <option value="">Todos</option>
            <option value="por_cobrar" <?= $filtros['estado'] === 'por_cobrar' ? 'selected' : '' ?>>Por cobrar (pendiente, enviado, impagado)</option>
            <?php foreach (Recibo::ESTADOS as $k => $t): ?>
                <option value="<?= $k ?>" <?= $filtros['estado'] === $k ? 'selected' : '' ?>><?= $t ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Periodo
        <select name="periodo">
            <option value="">Todos</option>
            <?php foreach ($periodos as $p): ?>
                <option value="<?= htmlspecialchars($p) ?>" <?= $filtros['periodo'] === $p ? 'selected' : '' ?>><?= htmlspecialchars($p) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <button type="submit" class="btn">Buscar</button>
    <?php if ($hayFiltros): ?><a href="<?= Url::to('/recibos') ?>">Limpiar</a><?php endif; ?>
</form>

<?php if ($socioFiltro): ?>
    <p class="nota">Recibos del socio <strong><?= htmlspecialchars($socioFiltro['apellidos'] . ', ' . $socioFiltro['nombre']) ?></strong>.
        <a href="<?= $enlace(['socio_id' => '']) ?>">Ver todos</a></p>
<?php endif; ?>

<p class="nota"><?= $resultado['total'] ?> recibo<?= $resultado['total'] === 1 ? '' : 's' ?><?= $hayFiltros ? ' con estos filtros' : '' ?>.</p>

<?php /* Formulario del cobro en lote: las casillas y el botón se enlazan con form="lote" para no anidar formularios
         (los botones de acción de cada fila son formularios POST propios). */ ?>
<form id="lote" class="en-linea" method="GET" action="<?= Url::to('/recibos/cobrar') ?>"></form>
<div class="tabla-scroll">
<table>
    <thead>
        <tr>
            <?php if ($gestiona): ?><th><input type="checkbox" id="marcar-todos" title="Marcar los cobrables de esta página" aria-label="Marcar todos"></th><?php endif; ?>
            <?= $cab('numero', 'Nº') ?>
            <?= $cab('socio', 'Socio') ?>
            <?= $cab('concepto', 'Concepto') ?>
            <?= $cab('emision', 'Emisión') ?>
            <?= $cab('importe', 'Importe', 'text-align:right') ?>
            <?= $cab('estado', 'Estado') ?>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
    <?php if (!$filas): ?><tr><td colspan="8" class="vacio">No hay recibos<?= $hayFiltros ? ' con estos filtros' : ' todavía' ?>.</td></tr><?php endif; ?>
    <?php foreach ($filas as $r): $cobrable = Recibo::cobrableDeUnaVez($r); $conPlazos = (int) $r['n_plazos'] > 0; $abierto = in_array($r['estado'], Recibo::COBRABLES, true); ?>
        <tr>
            <?php if ($gestiona): ?>
                <td><?php if ($cobrable): ?><input type="checkbox" name="ids[]" form="lote" value="<?= $r['id'] ?>" class="cobrable" aria-label="Seleccionar <?= htmlspecialchars($r['numero']) ?>"><?php endif; ?></td>
            <?php endif; ?>
            <td><a href="<?= Url::to('/recibos/pdf/' . $r['id']) ?>" target="_blank" title="Ver PDF del recibo"><?= htmlspecialchars($r['numero'] ?? '#' . $r['id']) ?></a></td>
            <td><?= htmlspecialchars($r['socio_apellidos'] . ', ' . $r['socio_nombre']) ?>
                <?php if ($r['numero_socio']): ?><small class="nota">· <?= htmlspecialchars($r['numero_socio']) ?></small><?php endif; ?></td>
            <td><?= htmlspecialchars($r['concepto'] ?: $r['periodo']) ?><br><small class="nota"><?= htmlspecialchars($r['periodo']) ?></small></td>
            <td><?= $fecha($r['fecha_emision']) ?></td>
            <td style="text-align:right" class="num"><?= $eur($r['importe']) ?></td>
            <td><span class="etiqueta <?= $clases[$r['estado']] ?>"><?= Recibo::ESTADOS[$r['estado']] ?></span>
                <?php if ($r['estado'] === 'cobrado'): ?><br><small class="nota"><?= $fecha($r['fecha_cobro']) ?></small><?php endif; ?>
                <?php if ($conPlazos && $abierto): $vencido = $r['prox_vencimiento'] < date('Y-m-d'); ?>
                    <br><small class="nota"><?= (int) $r['n_plazos_cobrados'] ?> de <?= (int) $r['n_plazos'] ?> plazo<?= (int) $r['n_plazos'] === 1 ? '' : 's' ?> · quedan <?= $eur($r['importe'] - $r['plazos_cobrado']) ?></small>
                    <br><small class="nota"<?= $vencido ? ' style="color:var(--mal);font-weight:700"' : '' ?>><?= $vencido ? 'Vencido el' : 'Próximo:' ?> <?= $fecha($r['prox_vencimiento']) ?></small>
                <?php endif; ?></td>
            <td>
                <?php if ($gestiona): ?>
                    <?php if ($cobrable): ?><a href="<?= Url::to('/recibos/cobrar?ids[]=' . $r['id']) ?>">Cobrar</a> ·<?php endif; ?>
                    <?php if ($abierto || $conPlazos): ?><a href="<?= Url::to('/recibos/forma-pago/' . $r['id']) ?>">Forma de pago</a><?php endif; ?>
                    <?php if (in_array($r['estado'], ['pendiente', 'enviado'], true)): ?>
                        · <?= Html::botonPost(Url::to('/recibos/impagado/' . $r['id']), 'Impagado', 'Marcar el recibo ' . $r['numero'] . ' como impagado?') ?>
                    <?php endif; ?>
                    <?php if (in_array($r['estado'], ['impagado', 'anulado'], true)): ?>
                        · <?= Html::botonPost(Url::to('/recibos/reabrir/' . $r['id']), 'Reabrir', '') ?>
                    <?php endif; ?>
                    <?php if ($abierto && !(int) $r['n_plazos_cobrados']): ?>
                        · <?= Html::botonPost(Url::to('/recibos/anular/' . $r['id']), 'Anular', 'Anular el recibo ' . $r['numero'] . '? Dejará de contar como cuota pendiente.') ?>
                    <?php endif; ?>
                    <?php if ($r['estado'] === 'cobrado'): ?>
                        <?= $conPlazos ? '· ' : '' ?><?= Html::botonPost(Url::to('/recibos/deshacer/' . $r['id']), 'Deshacer cobro', 'Deshacer el cobro de ' . $r['numero'] . '? ' . ($conPlazos ? 'Se eliminarán los movimientos de todos sus plazos y se revertirán los saldos.' : 'Se eliminará el movimiento de entrada asociado y se revertirá el saldo de la caja.')) ?>
                    <?php endif; ?>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php if ($gestiona && $filas): ?>
    <p><button type="submit" form="lote" class="btn btn-sec">Cobrar los recibos marcados</button></p>
<?php endif; ?>

<?php if ($resultado['paginas'] > 1): ?>
    <div class="paginacion">
        <?php for ($p = 1; $p <= $resultado['paginas']; $p++): ?>
            <?php if ($p === $pagina): ?><span class="actual"><?= $p ?></span>
            <?php else: ?><a href="<?= $enlace(['pagina' => $p]) ?>"><?= $p ?></a><?php endif; ?>
        <?php endfor; ?>
    </div>
<?php endif; ?>

<script>
(function () {
    var todos = document.getElementById('marcar-todos');
    if (!todos) return;
    todos.addEventListener('change', function () {
        document.querySelectorAll('input.cobrable').forEach(function (c) { c.checked = todos.checked; });
    });
})();
</script>
