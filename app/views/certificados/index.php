<?php
use App\Core\Url;

$eur = fn($n) => number_format((float) $n, 2, ',', '.') . ' €';
?>
<h1>Certificados de aportaciones</h1>
<p>Justificante anual de cuotas y donativos para los socios que han marcado «Solicita justificante de desgravación fiscal». Suma las entradas de Movimientos ligadas a cada socio durante el año.</p>

<?php if ($faltan): ?>
    <div class="alerta-error">Antes de emitir certificados completa en «Config. hebreo» el <strong>CIF</strong> de la entidad y el <strong>firmante</strong> (nombre y cargo).
        Revisa también con vuestro asesor el párrafo sobre el régimen fiscal de la entidad (Ley 49/2002).</div>
<?php endif; ?>

<form method="GET" action="<?= Url::to('/certificados') ?>">
    <label>Año
        <select name="anio" onchange="this.form.submit()">
            <?php foreach ($anios as $a): ?><option value="<?= $a ?>" <?= $a === $anio ? 'selected' : '' ?>><?= $a ?></option><?php endforeach; ?>
        </select></label>
    <noscript><button type="submit" class="btn">Ver</button></noscript>
</form>

<div class="tabla-scroll">
<table>
    <thead><tr><th>Socio</th><th>DNI/NIE</th><th style="text-align:right">Aportaciones <?= $anio ?></th><th style="text-align:right">Total</th><th>Certificado</th><th></th></tr></thead>
    <tbody>
    <?php if (!$filas): ?><tr><td colspan="6" class="vacio">Ningún socio tiene marcada la desgravación fiscal. Se activa en la ficha del socio.</td></tr><?php endif; ?>
    <?php foreach ($filas as $r): $listo = (float) $r['total'] > 0 && $r['dni_nie']; ?>
        <tr>
            <td><?= htmlspecialchars($r['apellidos'] . ', ' . $r['nombre']) ?><?= $r['estado'] === 'baja' ? ' <small class="nota">(baja)</small>' : '' ?>
                <?php if ($r['numero_socio']): ?><br><small class="nota"><?= htmlspecialchars($r['numero_socio']) ?></small><?php endif; ?></td>
            <td><?= $r['dni_nie'] ? htmlspecialchars($r['dni_nie']) : '<span class="etiqueta mal">Falta</span>' ?></td>
            <td style="text-align:right"><?= (int) $r['n'] ?></td>
            <td style="text-align:right" class="num"><?= $eur($r['total']) ?></td>
            <td><?php if ($r['cert_numero']): ?><?= htmlspecialchars($r['cert_numero']) ?>
                <br><small class="nota">emitido el <?= date('d/m/Y', strtotime($r['emitido_en'])) ?><?= abs((float) $r['cert_importe'] - (float) $r['total']) > 0.004 ? ' · <strong>importe distinto al actual</strong>' : '' ?></small>
                <?php else: ?><span class="nota">sin emitir</span><?php endif; ?></td>
            <td><?php if ($listo): ?><a href="<?= Url::to('/certificados/pdf/' . $r['id'] . '/' . $anio) ?>" target="_blank"><?= $r['cert_numero'] ? 'Ver / reemitir PDF' : 'Emitir PDF' ?></a>
                <?php elseif (!$r['dni_nie']): ?><a href="<?= Url::to('/socios/editar/' . $r['id']) ?>">Completar DNI</a>
                <?php else: ?><span class="nota">Sin aportaciones</span><?php endif; ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<p class="nota">Cada emisión queda anotada en el historial de cambios. Si cambian las aportaciones del año, el certificado se reemite con el mismo número y el nuevo importe.</p>
