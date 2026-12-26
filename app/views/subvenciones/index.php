<?php
use App\Core\Csrf;
use App\Core\Url;
use App\Services\SubvencionPdf;
?>
<h1>Subvenciones</h1>
<p>Un repositorio por año con los justificantes de gasto de la subvención. Cuando haga falta, se monta el documento final (portada, índice con páginas y justificantes en orden) y se descarga; no se guarda.</p>

<form class="en-linea" method="POST" action="<?= Url::to('/subvenciones/abrir') ?>" style="display:flex;gap:8px;align-items:end;margin:16px 0">
    <?= Csrf::campo() ?>
    <label>Abrir ejercicio <input type="number" name="anio" min="2000" max="2100" value="<?= $actual ?>" style="width:100px"></label>
    <button type="submit" class="btn">Abrir</button>
</form>

<div class="tabla-scroll">
<table>
    <thead><tr><th>Ejercicio</th><th>Justificantes</th><th style="text-align:right">Gasto</th><th style="text-align:right">Subvencionable</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($anios as $a): ?>
        <tr><td><b><?= (int) $a['anio'] ?></b></td><td><?= (int) $a['n'] ?></td>
            <td style="text-align:right"><?= SubvencionPdf::eur((float) $a['gasto']) ?></td>
            <td style="text-align:right"><?= SubvencionPdf::eur((float) $a['subv']) ?></td>
            <td><a class="btn btn-sec" href="<?= Url::to('/subvenciones/' . (int) $a['anio']) ?>">Abrir</a></td></tr>
    <?php endforeach; ?>
    <?php if (!$anios): ?><tr><td colspan="5" class="vacio">Aún no hay justificantes. Abre un ejercicio arriba y sube el primero. (Si es la primera vez, aplica antes «Actualizar BD».)</td></tr><?php endif; ?>
    </tbody>
</table>
</div>
