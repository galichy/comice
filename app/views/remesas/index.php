<?php
use App\Core\Url;

$eur = fn($n) => number_format((float) $n, 2, ',', '.') . ' €';
$fecha = fn($f) => $f ? date('d/m/Y', strtotime($f)) : '—';
$avisos = ['anulada' => 'Remesa anulada: sus recibos vuelven a estar disponibles.'];
$errores = ['sin_recibos' => 'Ninguno de los recibos marcados se podía incluir (¿ya están en otra remesa?).'];
$clases = ['generada' => 'aviso', 'cerrada' => 'ok', 'anulada' => 'neutra'];
$textos = ['generada' => 'Pendiente de cierre', 'cerrada' => 'Cerrada', 'anulada' => 'Anulada'];
$configurado = !empty($config['sepa_nombre_acreedor']) && !empty($config['sepa_identificador_acreedor']);
?>
<h1>Remesas de domiciliación</h1>
<p>Cobro de recibos por adeudo directo SEPA: se genera un fichero para subir a la banca electrónica y, cuando el banco confirma, se cierra la remesa.</p>

<?php if (isset($avisos[$aviso])): ?><div class="alerta-ok"><?= htmlspecialchars($avisos[$aviso]) ?></div><?php endif; ?>
<?php if (isset($errores[$error])): ?><div class="alerta-error"><?= htmlspecialchars($errores[$error]) ?></div><?php endif; ?>
<?php if (!$configurado): ?>
    <div class="alerta-error">Antes de generar remesas hay que indicar el nombre y el identificador del acreedor SEPA en «Config. hebreo».</div>
<?php endif; ?>

<p><a href="<?= Url::to('/remesas/nueva') ?>" class="btn">+ Nueva remesa</a></p>

<div class="tabla-scroll">
<table>
    <thead><tr><th>Referencia</th><th>Banco</th><th>Fecha de cobro</th><th style="text-align:right">Recibos</th><th style="text-align:right">Total</th><th>Estado</th><th></th></tr></thead>
    <tbody>
    <?php if (!$remesas): ?><tr><td colspan="7" class="vacio">Todavía no hay remesas.</td></tr><?php endif; ?>
    <?php foreach ($remesas as $r): ?>
        <tr>
            <td><a href="<?= Url::to('/remesas/' . $r['id']) ?>"><?= htmlspecialchars($r['referencia']) ?></a></td>
            <td><?= htmlspecialchars($r['banco_nombre']) ?></td>
            <td><?= $fecha($r['fecha_cobro']) ?></td>
            <td style="text-align:right"><?= (int) $r['num_recibos'] ?></td>
            <td style="text-align:right" class="num"><?= $eur($r['total']) ?></td>
            <td><span class="etiqueta <?= $clases[$r['estado']] ?>"><?= $textos[$r['estado']] ?></span></td>
            <td><a href="<?= Url::to('/remesas/' . $r['id']) ?>">Ver</a></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
