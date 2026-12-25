<?php
use App\Core\Url;
$eur = fn($n) => number_format((float) $n, 2, ',', '.') . ' €';
$meses = ['enero','febrero','marzo','abril','mayo','junio','julio','agosto','septiembre','octubre','noviembre','diciembre'];
$mesActual = $meses[(int) date('n') - 1] . ' ' . date('Y');
$hora = (int) date('G');
$saludo = $hora < 13 ? 'Buenos días' : ($hora < 21 ? 'Buenas tardes' : 'Buenas noches');
?>
<div class="saludo">
    <div>
        <h1><?= $saludo ?>, <?= htmlspecialchars(explode(' ', trim($usuario['nombre']))[0]) ?></h1>
        <p>Resumen de la comunidad · <?= $mesActual ?></p>
    </div>
    <a class="btn" href="<?= Url::to('/movimientos/crear') ?>">+ Nuevo movimiento</a>
</div>

<div class="kpis">
    <div class="kpi"><span>Saldo total</span><strong><?= $eur($saldoTotal) ?></strong><small><?= count($cajas) ?> cajas activas</small></div>
    <div class="kpi verde"><span>Entradas del mes</span><strong><?= $eur($mesEntradas) ?></strong><small><?= $mesActual ?></small></div>
    <div class="kpi rojo"><span>Salidas del mes</span><strong><?= $eur($mesSalidas) ?></strong><small><?= $mesActual ?></small></div>
    <div class="kpi oro"><span>Socios en alta</span><strong><?= $sociosActivos ?></strong><small><?= $aniversarios ?> Najalot/Hilulot registradas</small></div>
</div>

<?php if (!empty($migracionesPendientes)): ?>
<div class="alerta-error">Hay <?= (int) $migracionesPendientes ?> actualización(es) de la base de datos pendiente(s). <a href="<?= Url::to('/mantenimiento') ?>">Aplicarlas ahora</a></div>
<?php endif; ?>
<?php if ($recibos['pendiente']['n'] + $recibos['impagado']['n'] > 0 || $remesasAbiertas): ?>
<div class="kpis">
    <a class="kpi oro" href="<?= Url::to('/recibos?estado=pendiente') ?>" style="text-decoration:none"><span>Recibos pendientes de cobro</span><strong><?= $eur($recibos['pendiente']['total']) ?></strong><small><?= $recibos['pendiente']['n'] ?> recibo<?= $recibos['pendiente']['n'] === 1 ? '' : 's' ?></small></a>
    <a class="kpi rojo" href="<?= Url::to('/recibos?estado=impagado') ?>" style="text-decoration:none"><span>Recibos impagados</span><strong><?= $eur($recibos['impagado']['total']) ?></strong><small><?= $recibos['impagado']['n'] ?> recibo<?= $recibos['impagado']['n'] === 1 ? '' : 's' ?></small></a>
    <?php if ($remesasAbiertas): ?><a class="kpi" href="<?= Url::to('/remesas') ?>" style="text-decoration:none"><span>Remesas por cerrar</span><strong><?= $remesasAbiertas ?></strong><small>pendientes de confirmar con el banco</small></a><?php endif; ?>
</div>
<?php endif; ?>

<div class="paneles">
    <?php if ($impagados): ?>
    <section class="panel">
        <header><h2>Impagados más antiguos</h2><a href="<?= Url::to('/recibos?estado=impagado') ?>">Ver todos</a></header>
        <?php foreach ($impagados as $i): ?>
            <div class="fila">
                <div><strong><?= htmlspecialchars($i['apellidos'] . ', ' . $i['nombre']) ?></strong>
                    <small><?= htmlspecialchars((string) $i['numero']) ?> · emitido el <?= date('d/m/Y', strtotime($i['fecha_emision'])) ?></small></div>
                <strong class="num"><?= $eur($i['importe']) ?></strong>
            </div>
        <?php endforeach; ?>
    </section>
    <?php endif; ?>
    <section class="panel">
        <header><h2>Cajas y bancos</h2><a href="<?= Url::to('/cajas') ?>">Ver todas</a></header>
        <?php if (!$cajas): ?><p class="vacio">Todavía no hay cajas.</p><?php endif; ?>
        <?php foreach ($cajas as $c): ?>
            <div class="fila">
                <div><strong><?= htmlspecialchars($c['nombre']) ?></strong>
                    <small><?= $c['tipo'] === 'banco' ? htmlspecialchars($c['banco_nombre'] ?? 'Banco') : 'Efectivo' ?></small></div>
                <strong class="num"><?= $eur($c['saldo_actual']) ?></strong>
            </div>
        <?php endforeach; ?>
    </section>

    <section class="panel">
        <header><h2>Últimos movimientos</h2><a href="<?= Url::to('/movimientos') ?>">Ver todos</a></header>
        <?php if (!$ultimos): ?><p class="vacio">Todavía no hay movimientos.</p><?php endif; ?>
        <?php foreach ($ultimos as $m): ?>
            <div class="fila">
                <div><strong><?= htmlspecialchars($m['concepto']) ?></strong>
                    <small><?= htmlspecialchars(date('d/m/Y', strtotime($m['fecha']))) ?> · <?= htmlspecialchars($m['caja_nombre']) ?></small></div>
                <strong class="num <?= $m['tipo'] === 'entrada' ? 'entrada' : 'salida' ?>"><?= $m['tipo'] === 'entrada' ? '+' : '−' ?><?= $eur($m['importe']) ?></strong>
            </div>
        <?php endforeach; ?>
    </section>
</div>

<div class="accesos">
    <a class="acceso" href="<?= Url::to('/socios') ?>"><svg viewBox="0 0 24 24"><circle cx="9" cy="7" r="4"/><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>Socios</a>
    <a class="acceso" href="<?= Url::to('/aniversarios') ?>"><svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>Najalot / Hilulot</a>
    <a class="acceso" href="<?= Url::to('/bancos') ?>"><svg viewBox="0 0 24 24"><path d="M3 21h18M5 21V10M9 21V10M15 21V10M19 21V10M12 3L3 9h18z"/></svg>Bancos</a>
    <a class="acceso" href="<?= Url::to('/movimientos') ?>"><svg viewBox="0 0 24 24"><path d="M7 7h13M16 3l4 4-4 4M17 17H4M8 13l-4 4 4 4"/></svg>Movimientos</a>
</div>
