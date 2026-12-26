<?php
use App\Core\Csrf;
use App\Core\Url;
use App\Services\SubvencionPdf;
?>
<h1>Documento de la subvención <?= (int) $anio ?></h1>
<p><a href="<?= Url::to('/subvenciones/' . (int) $anio) ?>">← Volver al repositorio</a></p>
<?php if ($error): ?><div class="alerta-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
<p>Se propone el orden por fecha del gasto. Cambia el orden con las flechas o quita documentos con la casilla; el índice y la numeración de páginas se calculan solos. El PDF no se guarda: se descarga al pulsar el botón.</p>

<form class="formulario" method="POST" action="<?= Url::to('/subvenciones/' . (int) $anio . '/generar') ?>">
    <?= Csrf::campo() ?>
    <label>Título de la portada <input type="text" name="titulo" maxlength="120" value="Justificación de subvención"></label>
    <label>Presentado ante (opcional) <input type="text" name="concedente" maxlength="200" placeholder="Ciudad Autónoma de Ceuta — Consejería de…"></label>

    <div class="tabla-scroll">
    <table id="orden">
        <thead><tr><th>Incluir</th><th>Orden</th><th>Fecha</th><th>Partida</th><th style="text-align:right">Gasto</th><th style="text-align:right">Subvencionable</th><th>Pág.</th></tr></thead>
        <tbody>
        <?php foreach ($gastos as $g): ?>
            <tr>
                <td><input type="checkbox" checked aria-label="Incluir"><input type="hidden" name="orden[]" value="<?= (int) $g['id'] ?>"></td>
                <td style="white-space:nowrap"><button type="button" class="btn btn-sec" data-mover="-1" aria-label="Subir">↑</button> <button type="button" class="btn btn-sec" data-mover="1" aria-label="Bajar">↓</button></td>
                <td><?= date('d/m/Y', strtotime($g['fecha_gasto'])) ?></td>
                <td><?= htmlspecialchars($g['partida']) ?></td>
                <td style="text-align:right;white-space:nowrap"><?= SubvencionPdf::eur((float) $g['importe_gasto']) ?></td>
                <td style="text-align:right;white-space:nowrap"><?= SubvencionPdf::eur((float) $g['importe_subvencionable']) ?></td>
                <td><?= (int) $g['paginas'] ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <button type="submit" class="btn">Generar y descargar PDF</button>
</form>
<script>
(function () {
    var tb = document.querySelector('#orden tbody');
    tb.addEventListener('click', function (e) {
        var b = e.target.closest('[data-mover]');
        if (!b) return;
        var tr = b.closest('tr'), d = parseInt(b.getAttribute('data-mover'), 10);
        if (d < 0 && tr.previousElementSibling) tb.insertBefore(tr, tr.previousElementSibling);
        if (d > 0 && tr.nextElementSibling) tb.insertBefore(tr.nextElementSibling, tr);
    });
    // Una fila sin marcar no se envía
    tb.addEventListener('change', function (e) {
        if (e.target.type !== 'checkbox') return;
        var tr = e.target.closest('tr');
        tr.querySelector('input[type=hidden]').disabled = !e.target.checked;
        tr.style.opacity = e.target.checked ? '' : '0.45';
    });
})();
</script>
